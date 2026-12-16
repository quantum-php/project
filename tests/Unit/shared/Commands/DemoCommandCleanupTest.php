<?php

namespace Quantum\Tests\Unit\shared\Commands;

use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Input\ArrayInput;
use PHPUnit\Framework\Attributes\DataProvider;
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
use Shared\Seeders\PostSeeder;
use Shared\Seeders\UserSeeder;
use RuntimeException;

/**
 * Runs only the cleanup step of the demo
 */
class DemoCommandRunningCleanup extends DemoCommand
{
    protected function getSteps(): array
    {
        return array_values(array_filter(
            parent::getSteps(),
            fn (array $step): bool => $step['message'] === 'Cleaning up uploads & rebuilding database'
        ));
    }
}

/**
 * Stands in for migration:migrate: records each direction, and fails when asked to
 */
class MigrateCommandRecorder extends Command
{
    /**
     * @var array<int, string>
     */
    public array $directions = [];

    private int $status;

    public function __construct(int $status = Command::SUCCESS)
    {
        parent::__construct('migration:migrate');

        $this->status = $status;
    }

    protected function configure(): void
    {
        $this->addArgument('direction', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->directions[] = $input->getArgument('direction');

        if ($this->status !== Command::SUCCESS) {
            $output->writeln('Migration failed');
        }

        return $this->status;
    }
}

class DemoCommandCleanupTest extends TestCase
{
    private string $database;

    private ?SeedContext $seeded = null;

    public function setUp(): void
    {
        parent::setUp();

        $this->database = (string) config()->get('database.default');
    }

    public function tearDown(): void
    {
        config()->set('database.default', $this->database);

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

    #[DataProvider('sqlDatabasesProvider')]
    public function testSqlDatabasesRerunTheMigrations(string $database): void
    {
        $this->useDatabase($database);
        $migrate = new MigrateCommandRecorder();

        $this->runCleanup($migrate);

        $this->assertSame(['down', 'up'], $migrate->directions);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function sqlDatabasesProvider(): array
    {
        return [
            'mysql' => ['mysql'],
            'sqlite' => ['sqlite'],
            'pgsql' => ['pgsql'],
        ];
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
        $this->assertSame($this->seeded->users(), $this->uuids(ServiceFactory::create(AuthService::class)->getAll()));
        $this->assertSame(2, ServiceFactory::create(PostService::class)->getPosts()->count());
        $this->assertCount(2, $this->commentUuids());
    }
    public function testFailingMigrationStopsTheDemo(): void
    {
        $this->useDatabase('sqlite');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Migration failed');

        $this->runCleanup(new MigrateCommandRecorder(Command::FAILURE));
    }

    private function useDatabase(string $database): void
    {
        config()->set('database.default', $database);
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
