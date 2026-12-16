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
use Symfony\Component\Console\Helper\ProgressBar;
use Quantum\Storage\Factories\FileSystemFactory;
use Quantum\Service\Exceptions\ServiceException;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Input\ArrayInput;
use Quantum\Config\Exceptions\ConfigException;
use Shared\DemoProfiles\SingleAuthorProfile;
use Shared\DemoProfiles\MultiAuthorProfile;
use Quantum\App\Exceptions\BaseException;
use Quantum\Di\Exceptions\DiException;
use Symfony\Component\Process\Process;
use Shared\DemoProfiles\DemoProfile;
use Quantum\Console\CliCommand;
use Shared\Seeders\SeedContext;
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
     * The module of each platform and its template, without the profile, in the order they are created
     */
    private const PLATFORMS = [
        'api' => ['module' => 'Api', 'template' => 'DemoApi', 'assets' => false],
        'web' => ['module' => 'Web', 'template' => 'DemoWeb', 'assets' => true],
    ];

    /**
     * The class of each authoring profile
     */
    private const PROFILES = [
        'single' => SingleAuthorProfile::class,
        'multi' => MultiAuthorProfile::class,
    ];

    /**
     * The platforms chosen with --platform
     * @var array<int, string>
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
        'module_generate' => 'module:generate',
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
        if (!$this->resolveChoices()) {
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
            $this->updateProgress($progress, $step['message']);
            $step['action']();
            $progress->advance();
        }

        $progress->finish();
        $this->info(PHP_EOL . 'Demo project created successfully');
        $this->output(sprintf(self::STAR_MESSAGE, self::REPOSITORY_URL));
    }

    /**
     * Provides the sequence of defined tasks to be executed.
     * @return array[]
     */
    protected function getSteps(): array
    {
        $modules = $this->chosenModules();

        $modulesMessage = 'Creating ' . implode(', ', array_map(
            fn (array $module): string => $module['module'] . ' module from ' . $module['template'],
            $modules
        ));

        return [
            [
                'message' => $modulesMessage,
                'action' => fn () => $this->createModules($modules),
            ],
            [
                'message' => 'Cleaning up uploads & rebuilding database',
                'action' => $this->resetDatabase(...),
            ],
            ...$this->profile->steps(new SeedContext()),
        ];
    }

    /**
     * The modules of the chosen platforms, with the templates of the chosen profile, in the order they are created
     * @return array<int, array{module: string, template: string, assets: bool}>
     */
    private function chosenModules(): array
    {
        $modules = [];

        foreach (self::PLATFORMS as $platform => $demo) {
            if (in_array($platform, $this->platforms, true)) {
                $modules[] = [
                    'module' => $demo['module'],
                    'template' => $demo['template'] . $this->profile->templateSuffix(),
                    'assets' => $demo['assets'],
                ];
            }
        }

        return $modules;
    }

    /**
     * Reads --platform and --profile; reports the first invalid value and returns false
     */
    private function resolveChoices(): bool
    {
        $platformOption = (string) $this->getOption('platform');

        if (trim($platformOption) === '') {
            $this->error('No platform given: use web, api or web,api');
            return false;
        }

        $platforms = [];

        foreach (explode(',', $platformOption) as $name) {
            $name = trim($name);

            if ($name === '') {
                $this->error('Empty platform name in `' . $platformOption . '`');
                return false;
            }

            if (!array_key_exists($name, self::PLATFORMS)) {
                $this->error('Unknown platform `' . $name . '`: use web or api');
                return false;
            }

            if (in_array($name, $platforms, true)) {
                $this->error('Platform `' . $name . '` is listed twice');
                return false;
            }

            $platforms[] = $name;
        }

        $profile = (string) $this->getOption('profile');

        if (trim($profile) === '') {
            $this->error('No profile given: use single or multi');
            return false;
        }

        if (!array_key_exists($profile, self::PROFILES)) {
            $this->error('Unknown profile `' . $profile . '`: use single or multi');
            return false;
        }

        $this->platforms = $platforms;
        $this->profile = new (self::PROFILES[$profile])();

        return true;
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
     * Creates the given modules, in their order
     * @param array<int, array{module: string, template: string, assets: bool}> $modules
     */
    private function createModules(array $modules): void
    {
        foreach ($modules as $module) {
            $this->createModule($module['module'], $module['template'], $module['assets']);
        }
    }

    /**
     * Creates module
     */
    private function createModule(string $moduleName, string $template, bool $withAssets): void
    {
        try {
            $this->runCommandExternally(self::COMMANDS['module_generate'], [
                'module' => $moduleName,
                '--yes' => true,
                '--template' => $template,
                '--with-assets' => $withAssets,
            ]);
        } catch (ProcessFailedException $e) {
            throw new RuntimeException(
                trim((string) $e->getProcess()->getOutput()) ?: $e->getMessage()
            );
        }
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
     * Rebuilds the database
     * @throws ExceptionInterface
     */
    private function rebuildDatabase(): void
    {
        switch (db()->getConfigs()['driver']) {
            case 'mysql':
                $this->runCommandInternally(self::COMMANDS['migrate'], ['direction' => 'down']);
                $this->runCommandInternally(self::COMMANDS['migrate'], ['direction' => 'up']);
                break;

            case 'sleekdb':
                $this->runCommandInternally(self::COMMANDS['comment_delete'], ['--yes' => true]);
                $this->runCommandInternally(self::COMMANDS['post_delete'], ['--yes' => true]);
                $this->runCommandInternally(self::COMMANDS['user_delete'], ['--yes' => true]);
                break;
        }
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
        $command = $this->getApplication()->find($commandName);
        $command->run(new ArrayInput($arguments), new NullOutput());
    }

    /**
     * Runs command externally
     */
    private function runCommandExternally(string $commandName, array $arguments = []): void
    {
        $command = $this->buildCommand($commandName, $arguments);
        $this->runExternalProcess($command);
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
