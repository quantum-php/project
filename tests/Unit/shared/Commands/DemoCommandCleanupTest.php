<?php

namespace Quantum\Tests\Unit\shared\Commands;

use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\NullOutput;
use Quantum\Database\Adapters\Idiorm\IdiormDbal;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Command\Command;
use Quantum\Service\Factories\ServiceFactory;
use Symfony\Component\Console\Application;
use Shared\Commands\CommentDeleteCommand;
use Shared\Commands\PostDeleteCommand;
use Shared\Commands\UserDeleteCommand;
use Shared\Services\CommentService;
use Shared\Seeders\CommentSeeder;
use Shared\Commands\DemoCommand;
use Shared\Services\AuthService;
use Shared\Services\PostService;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;
use Shared\DemoSteps\DemoStep;
use Quantum\Database\Database;
use Quantum\App\Enums\AppType;
use Shared\Seeders\PostSeeder;
use Shared\Seeders\UserSeeder;
use Quantum\App\AppContext;
use Quantum\Di\DiContainer;
use RuntimeException;
use Quantum\App\App;
use Quantum\Di\Di;
use Mockery;

/**
 * Runs only the cleanup step of the demo
 */
class DemoCommandRunningCleanup extends DemoCommand
{
    protected function getSteps(): array
    {
        return array_values(array_filter(
            parent::getSteps(),
            fn (DemoStep $step): bool => $step->message() === 'Cleaning up uploads & rebuilding database'
        ));
    }
}

/**
 * Stands in for migration:migrate: records each direction, and fails when asked to;
 * like the real command, it does not migrate down without --yes, nor on a database that was never migrated
 */
class MigrateCommandRecorder extends Command
{
    /**
     * @var array<int, string>
     */
    public array $directions = [];

    private int $status;

    private bool $migrated;

    public function __construct(int $status = Command::SUCCESS, bool $migrated = false)
    {
        parent::__construct('migration:migrate');

        $this->status = $status;
        $this->migrated = $migrated;
    }

    protected function configure(): void
    {
        $this->addArgument('direction', InputArgument::REQUIRED);
        $this->addOption('yes', 'y', InputOption::VALUE_NONE);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $direction = $input->getArgument('direction');
        $this->directions[] = $direction;

        if ($this->status !== Command::SUCCESS) {
            $output->writeln('Migration failed');

            return $this->status;
        }

        if ($direction === 'down' && !$input->getOption('yes')) {
            $output->writeln('Migrating down needs --yes, the question cannot be answered');

            return Command::FAILURE;
        }

        if ($direction === 'down' && !$this->migrated) {
            $output->writeln('The table `migrations` does not exists');

            return Command::FAILURE;
        }

        $this->migrated = $direction === 'up';

        return Command::SUCCESS;
    }
}

class DemoCommandCleanupTest extends TestCase
{
    private ?SeedContext $seeded = null;

    private ?AppContext $context = null;

    public function tearDown(): void
    {
        if ($this->context !== null) {
            App::setContext($this->context);
            Mockery::close();
        }

        if ($this->seeded !== null) {
            $this->removeSeeded();
            $user = createUser();
            createPostComments($user, createUserPosts($user));
        }

        foreach (ServiceFactory::get(AuthService::class)->getAll() as $user) {
            if (!is_dir(uploads_dir() . DS . $user->uuid)) {
                mkdir(uploads_dir() . DS . $user->uuid, 0777, true);
            }
        }

        parent::tearDown();
    }

    public function testMigratedSqlDatabaseRerunsItsMigrations(): void
    {
        $this->useSqlDatabase();
        $migrate = new MigrateCommandRecorder(migrated: true);

        $this->runCleanup($migrate);

        $this->assertSame(['up', 'down', 'up'], $migrate->directions);
    }

    public function testNeverMigratedSqlDatabaseGetsItsTablesBeforeTheRollback(): void
    {
        $this->useSqlDatabase();
        $migrate = new MigrateCommandRecorder();

        $this->runCleanup($migrate);

        $this->assertSame(['up', 'down', 'up'], $migrate->directions);
    }

    public function testSleekDbEmptiesUsersPostsAndCommentsForTheSeeders(): void
    {
        $migrate = new MigrateCommandRecorder();

        $this->runCleanup($migrate);

        // The seeders write through new services, as in the demo: SleekDB reopens the emptied stores
        $this->seeded = new SeedContext();
        (new UserSeeder(2))->process($this->seeded);
        (new PostSeeder(1))->process($this->seeded);
        (new CommentSeeder(1))->process($this->seeded);

        $this->assertSame([], $migrate->directions);
        // SleekDB returns the users in file system order, which differs between systems
        $this->assertEqualsCanonicalizing($this->seeded->users(), $this->uuids(ServiceFactory::create(AuthService::class)->getAll()));
        $this->assertSame(2, ServiceFactory::create(PostService::class)->getPosts()->count());
        $this->assertCount(2, $this->commentUuids());
    }

    public function testFailingMigrationStopsTheDemo(): void
    {
        $this->useSqlDatabase();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Migration failed');

        $this->runCleanup(new MigrateCommandRecorder(Command::FAILURE));
    }

    /**
     * Runs the next steps in a new app context whose database is an SQL one, without connecting to it
     */
    private function useSqlDatabase(): void
    {
        $this->context = App::getContext();
        App::setContext(new AppContext(App::getBaseDir(), new DiContainer(), AppType::CONSOLE));

        $database = Mockery::mock(Database::class);
        $database->shouldReceive('getOrmClass')->andReturn(IdiormDbal::class);

        Di::set(Database::class, $database);
    }

    private function runCleanup(MigrateCommandRecorder $migrate): void
    {
        $application = new Application();
        $application->setAutoExit(false);
        $application->setCatchExceptions(false);
        $application->add(new DemoCommandRunningCleanup());
        $application->add($migrate);
        $application->add(new CommentDeleteCommand());
        $application->add(new PostDeleteCommand());
        $application->add(new UserDeleteCommand());

        $input = new ArrayInput(['command' => 'install:demo', '--yes' => true]);
        $input->setInteractive(false);

        $application->run($input, new NullOutput());
    }

    /**
     * @param iterable<object> $items
     * @return array<int, string>
     */
    private function uuids(iterable $items): array
    {
        $uuids = [];

        foreach ($items as $item) {
            $uuids[] = $item->uuid;
        }

        return $uuids;
    }

    /**
     * The comments of the seeded posts
     * @return array<int, string>
     */
    private function commentUuids(): array
    {
        $uuids = [];

        foreach ($this->seeded->posts() as $post) {
            $uuids = [...$uuids, ...$this->uuids(ServiceFactory::create(CommentService::class)->getCommentsByPost($post['uuid']))];
        }

        return $uuids;
    }

    /**
     * Removes what the seeders created, keeping the reopened stores
     */
    private function removeSeeded(): void
    {
        foreach ($this->commentUuids() as $uuid) {
            ServiceFactory::create(CommentService::class)->deleteComment($uuid);
        }

        foreach ($this->seeded->posts() as $post) {
            ServiceFactory::create(PostService::class)->deletePost($post['uuid']);
        }

        foreach ($this->seeded->users() as $uuid) {
            ServiceFactory::create(AuthService::class)->delete($uuid);
            deleteDirectory(uploads_dir() . DS . $uuid);
        }
    }
}
