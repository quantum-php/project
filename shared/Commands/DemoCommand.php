<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Commands;

use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Console\Exception\ExceptionInterface;
use Quantum\HttpClient\Exceptions\HttpClientException;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Helper\ProgressBar;
use Quantum\Storage\Factories\FileSystemFactory;
use Quantum\Service\Exceptions\ServiceException;
use Quantum\Database\Adapters\Idiorm\IdiormDbal;
use Quantum\Database\Adapters\Sleekdb\SleekDbal;
use Symfony\Component\Console\Input\ArrayInput;
use Quantum\Config\Exceptions\ConfigException;
use Symfony\Component\Console\Command\Command;
use Shared\DemoProfiles\SingleAuthorProfile;
use Shared\DemoProfiles\MultiAuthorProfile;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Symfony\Component\Process\Process;
use Shared\DemoPlatforms\DemoPlatform;
use Shared\DemoPlatforms\ApiPlatform;
use Shared\DemoPlatforms\WebPlatform;
use Shared\DemoProfiles\DemoProfile;
use Quantum\Console\CliCommand;
use Shared\Seeders\SeedContext;
use Shared\DemoSteps\DemoStep;
use InvalidArgumentException;
use ReflectionException;
use RuntimeException;
use ErrorException;

/**
 * Class DemoCommand
 * @package Shared\Commands
 */
class DemoCommand extends CliCommand
{
    /**
     * Repository the visitors are asked to star
     */
    public const REPOSITORY_URL = 'https://github.com/quantum-php/framework';

    /**
     * Message shown after the demo is created successfully, %1$s is the repository link
     */
    public const STAR_MESSAGE = PHP_EOL
        . '<fg=yellow;options=bold>★</> Would you like to show some love by starring Quantum on GitHub?' . PHP_EOL
        . '  <href=%1$s;fg=cyan;options=underscore>%1$s</>';

    /**
     * Command name
     * @var string|null
     */
    protected ?string $name = 'install:demo';

    /**
     * Command description
     * @var string|null
     */
    protected ?string $description = 'Generates demo users and posts';

    /**
     * Command help text
     * @var string|null
     */
    protected ?string $help = 'The command will create demo users and posts for your project';

    /**
     * The default action for all confirmations
     * @var array<int, array<int|string, mixed>>
     */
    protected array $options = [
        ['yes', 'y', 'none', 'Acceptance of the confirmations'],
        ['platform', null, 'optional', 'The demos to install, separated by a comma: web, api', 'web'],
        ['profile', null, 'optional', 'The authoring profile: single or multi', 'single'],
    ];

    /**
     * The class of each platform, in the order their steps run
     */
    private const PLATFORMS = [
        'api' => ApiPlatform::class,
        'web' => WebPlatform::class,
    ];

    /**
     * The class of each authoring profile
     */
    private const PROFILES = [
        'single' => SingleAuthorProfile::class,
        'multi' => MultiAuthorProfile::class,
    ];

    /**
     * The platforms chosen with --platform, in the order of PLATFORMS
     * @var array<int, DemoPlatform>
     */
    private array $platforms = [];

    /**
     * The profile chosen with --profile
     */
    private DemoProfile $profile;

    /**
     * Predefined command mappings.
     */
    private const COMMANDS = [
        'migrate' => 'migration:migrate',
        'user_delete' => 'user:delete',
        'post_delete' => 'post:delete',
        'comment_delete' => 'comment:delete',
    ];

    /**
     * Executes the command
     * @throws BaseException
     * @throws ConfigException
     * @throws DiException
     * @throws ErrorException
     * @throws ExceptionInterface
     * @throws HttpClientException
     * @throws ReflectionException
     * @throws ServiceException
     */
    public function exec(): void
    {
        try {
            $this->platforms = $this->resolvePlatforms();
            $this->profile = $this->resolveProfile();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return;
        }

        if (!$this->getOption('yes')) {
            if (!$this->confirm('The operation will remove all previously created data and will create new dataset. Continue?')) {
                $this->info('Operation was canceled!');
                return;
            }
        }

        $steps = $this->getSteps();
        $progress = $this->initProgressBar(count($steps));

        foreach ($steps as $step) {
            $this->updateProgress($progress, $step->message());
            $step->process();
            $progress->advance();
        }

        $progress->finish();
        $this->info(PHP_EOL . 'Demo project created successfully');
        $this->output(sprintf(self::STAR_MESSAGE, self::REPOSITORY_URL));
    }

    /**
     * Provides the sequence of defined tasks to be executed.
     * @return array<int, DemoStep>
     */
    protected function getSteps(): array
    {
        return [
            ...$this->platformSteps(),
            new DemoStep('Cleaning up uploads & rebuilding database', $this->resetDatabase(...)),
            ...$this->profileSteps(),
        ];
    }

    /**
     * The steps of the chosen platforms, in their order
     * @return array<int, DemoStep>
     */
    private function platformSteps(): array
    {
        $steps = [];

        foreach ($this->platforms as $platform) {
            $steps = [
                ...$steps,
                ...$platform->steps($this->profile->templateSuffix(), $this->runCommandExternally(...)),
            ];
        }

        return $steps;
    }

    /**
     * The steps of the chosen profile, sharing one seed context
     * @return array<int, DemoStep>
     */
    private function profileSteps(): array
    {
        return $this->profile->steps(new SeedContext());
    }

    /**
     * The platforms named by --platform, in the order of PLATFORMS
     * @return array<int, DemoPlatform>
     * @throws InvalidArgumentException
     */
    private function resolvePlatforms(): array
    {
        $option = (string) $this->getOption('platform');

        if (trim($option) === '') {
            throw new InvalidArgumentException('No platform given: use web, api or web,api');
        }

        $names = array_map(trim(...), explode(',', $option));

        foreach ($names as $index => $name) {
            if ($name === '') {
                throw new InvalidArgumentException('Empty platform name in `' . $option . '`');
            }

            if (!isset(self::PLATFORMS[$name])) {
                throw new InvalidArgumentException('Unknown platform `' . $name . '`: use web or api');
            }

            if (array_search($name, $names, true) !== $index) {
                throw new InvalidArgumentException('Platform `' . $name . '` is listed twice');
            }
        }

        return array_values(array_map(
            fn (string $class): DemoPlatform => new $class(),
            array_intersect_key(self::PLATFORMS, array_flip($names))
        ));
    }

    /**
     * The profile named by --profile
     * @throws InvalidArgumentException
     */
    private function resolveProfile(): DemoProfile
    {
        $name = (string) $this->getOption('profile');

        if (!isset(self::PROFILES[$name])) {
            throw new InvalidArgumentException('Unknown profile `' . $name . '`: use single or multi');
        }

        return new (self::PROFILES[$name])();
    }

    /**
     * Initializes a progress bar.
     */
    private function initProgressBar(int $steps): ProgressBar
    {
        $progress = new ProgressBar($this->output, $steps);
        $progress->setFormat(sprintf('%s <info>%%item%%</info>', $progress->getFormatDefinition('verbose')));
        $progress->setBarCharacter('■');
        $progress->setEmptyBarCharacter('-');
        $progress->setProgressCharacter('►');
        $progress->start();
        return $progress;
    }

    /**
     * Generates demo users and posts.
     * @param ProgressBar $progress
     * @param string $message
     */
    private function updateProgress(ProgressBar $progress, string $message): void
    {
        $progress->setMessage($message, 'item');
        $progress->display();
    }

    /**
     * Rebuilds the configured database: SleekDB has no migrations, the SQL databases have
     * @throws ExceptionInterface
     */
    private function rebuildDatabase(): void
    {
        $ormClass = db()->getOrmClass();

        match ($ormClass) {
            SleekDbal::class => $this->deleteAllData(),
            IdiormDbal::class => $this->rerunMigrations(),
            default => throw new RuntimeException('The database of `' . $ormClass . '` cannot be rebuilt'),
        };
    }

    /**
     * Empties the comments, posts and users
     * @throws ExceptionInterface
     */
    private function deleteAllData(): void
    {
        $this->runCommandInternally(self::COMMANDS['comment_delete'], ['--yes' => true]);
        $this->runCommandInternally(self::COMMANDS['post_delete'], ['--yes' => true]);
        $this->runCommandInternally(self::COMMANDS['user_delete'], ['--yes' => true]);
    }

    /**
     * Applies the migrations first, so a never-migrated database has its tables to roll back,
     * then rolls them all back and applies them again
     * @throws ExceptionInterface
     */
    private function rerunMigrations(): void
    {
        $this->runCommandInternally(self::COMMANDS['migrate'], ['direction' => 'up']);
        $this->runCommandInternally(self::COMMANDS['migrate'], ['direction' => 'down', '--yes' => true]);
        $this->runCommandInternally(self::COMMANDS['migrate'], ['direction' => 'up']);
    }

    /**
     * Removes uploaded folders and files.
     * @throws BaseException
     * @throws ConfigException
     * @throws DiException
     * @throws ReflectionException
     */
    private function removeUploads(): void
    {
        $fs = FileSystemFactory::get();

        foreach ($fs->glob(uploads_dir() . DS . '*') as $folder) {
            foreach ($fs->glob($folder . DS . '*') as $file) {
                $fs->remove($file);
            }

            $fs->removeDirectory($folder);
        }
    }

    /**
     * Cleans the uploads and resets the database.
     * @throws BaseException
     * @throws ConfigException
     * @throws DiException
     * @throws ExceptionInterface
     * @throws ReflectionException
     */
    private function resetDatabase(): void
    {
        $this->removeUploads();
        $this->rebuildDatabase();
    }

    /**
     * @throws ExceptionInterface
     */
    private function runCommandInternally(string $commandName, array $arguments = []): void
    {
        $output = new BufferedOutput();

        if ($this->getApplication()->find($commandName)->run(new ArrayInput($arguments), $output) !== Command::SUCCESS) {
            throw new RuntimeException(trim($output->fetch()) ?: 'The command `' . $commandName . '` failed');
        }
    }

    /**
     * Runs command externally
     */
    private function runCommandExternally(string $commandName, array $arguments = []): void
    {
        $command = $this->buildCommand($commandName, $arguments);

        try {
            $this->runExternalProcess($command);
        } catch (ProcessFailedException $e) {
            throw new RuntimeException(
                trim((string) $e->getProcess()->getOutput()) ?: $e->getMessage()
            );
        }
    }

    /**
     * Runs separate process
     */
    private function runExternalProcess(array $command): void
    {
        $process = new Process($command, base_dir());
        $process->setTimeout(null);

        $process->mustRun();
    }

    /**
     * Builds command string
     * @return string[]
     */
    private function buildCommand(string $commandName, array $arguments): array
    {
        $command = ['php', 'qt', $commandName];

        foreach ($arguments as $key => $value) {
            if (!is_int($key) && !str_starts_with($key, '--')) {
                $command[] = (string) $value;
                continue;
            }

            if (is_bool($value)) {
                if ($value) {
                    $command[] = $key;
                }
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    $command[] = $key;
                    $command[] = (string) $item;
                }
                continue;
            }

            $command[] = $key;

            if ($value === null) {
                continue;
            }

            $command[] = (string) $value;
        }

        return $command;
    }
}
