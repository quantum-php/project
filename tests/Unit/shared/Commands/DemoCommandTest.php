<?php

namespace Quantum\Tests\Unit\shared\Commands;

use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Input\ArrayInput;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Application;
use Shared\Commands\DemoCommand;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Runs the command with the given steps instead of the real demo installation
 */
class DemoCommandWithSteps extends DemoCommand
{
    /**
     * @var array<int, array{message: string, action: callable}>
     */
    public array $steps = [];

    protected function getSteps(): array
    {
        return $this->steps;
    }
}

/**
 * Records the steps the command would run, without running them
 */
class DemoCommandRecordingSteps extends DemoCommand
{
    /**
     * @var array<int, string>
     */
    public array $messages = [];

    protected function getSteps(): array
    {
        $this->messages = array_column(parent::getSteps(), 'message');

        return [];
    }
}

class DemoCommandTest extends TestCase
{
    private const REPOSITORY_URL = 'https://github.com/quantum-php/framework';

    public function testStarMessageIsShownAfterTheSuccessMessage(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), ['--yes' => true]);

        $this->assertStringContainsString('Demo project created successfully', $output);
        $this->assertStringContainsString(self::REPOSITORY_URL, $output);
        $this->assertStringContainsString('starring Quantum on GitHub', $output);
        $this->assertGreaterThan(
            strpos($output, 'Demo project created successfully'),
            strpos($output, self::REPOSITORY_URL)
        );
    }

    public function testStarMessageLinkIsClickableInATerminal(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), ['--yes' => true], [], true);

        $this->assertStringContainsString("\033]8;;" . self::REPOSITORY_URL . "\033\\", $output);
        $this->assertStringContainsString(self::REPOSITORY_URL, $output);
        $this->assertStringContainsString("\033]8;;\033\\", $output);
    }

    public function testStarMessageHasAColoredStarAndAnUnderlinedLink(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), ['--yes' => true], [], true);

        $this->assertStringContainsString("\033[33;1m★\033[39;22m", $output);
        $this->assertStringContainsString(
            "\033[36;4m\033]8;;" . self::REPOSITORY_URL . "\033\\" . self::REPOSITORY_URL . "\033]8;;\033\\\033[39;24m",
            $output
        );
    }

    public function testStarMessageIsPlainTextWhenTheOutputIsNotATerminal(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), ['--yes' => true]);

        $this->assertStringNotContainsString("\033", $output);
        $this->assertStringNotContainsString('<href', $output);
        $this->assertStringNotContainsString('<fg=', $output);
        $this->assertStringContainsString('★ Would you like to show some love by starring Quantum on GitHub?', $output);
    }

    public function testStarMessageHasTheLinkOnItsOwnLineAfterABlankLine(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), ['--yes' => true]);

        $this->assertMatchesRegularExpression(
            '/Demo project created successfully\R\R★ [^\r\n]+\R {2}' . preg_quote(self::REPOSITORY_URL, '/') . '\R/',
            $output
        );
    }

    public function testStarMessageIsNotShownWhenTheOperationIsCancelled(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), [], ['no']);

        $this->assertStringContainsString('Operation was canceled!', $output);
        $this->assertStringNotContainsString(self::REPOSITORY_URL, $output);
    }

    public function testStarMessageIsNotShownWhenAStepFails(): void
    {
        $command = new DemoCommandWithSteps();
        $command->steps = [
            [
                'message' => 'Failing step',
                'action' => function (): void {
                    throw new RuntimeException('step failed');
                },
            ],
        ];

        $output = new BufferedOutput();

        try {
            $this->application($command)->run(new ArrayInput(['command' => 'install:demo', '--yes' => true]), $output);
            $this->fail('The failing step did not stop the command');
        } catch (RuntimeException $e) {
            $this->assertSame('step failed', $e->getMessage());
        }

        $this->assertStringNotContainsString('Demo project created successfully', $output->fetch());
    }

    public function testStarMessageDoesNotUseTheOldRepositoryName(): void
    {
        $output = $this->runCommand(new DemoCommandWithSteps(), ['--yes' => true]);

        $this->assertStringNotContainsString('softberg', $output);
    }

    public function testDefaultInstallsTheSingleAuthorWebDemo(): void
    {
        $command = new DemoCommandRecordingSteps();

        $this->runCommand($command, ['--yes' => true]);

        $this->assertSame(['Creating Web module from DemoWebSingle'], $this->platformSteps($command));
    }

    /**
     * @param array<string, string> $options
     * @param array<int, string> $expected
     */
    #[DataProvider('validChoicesProvider')]
    public function testPlatformAndProfileChooseTheModules(array $options, array $expected): void
    {
        $command = new DemoCommandRecordingSteps();

        $this->runCommand($command, ['--yes' => true] + $options);

        $this->assertSame($expected, $this->platformSteps($command));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: array<int, string>}>
     */
    public static function validChoicesProvider(): array
    {
        $api = ['Creating Api module from DemoApiSingle', 'Generating OpenAPI docs for Api'];
        $web = ['Creating Web module from DemoWebSingle'];

        return [
            'web' => [['--platform' => 'web'], $web],
            'api' => [['--platform' => 'api'], $api],
            'web and api' => [['--platform' => 'web,api'], [...$api, ...$web]],
            'api and web' => [['--platform' => 'api,web'], [...$api, ...$web]],
            'spaces around names' => [['--platform' => ' web , api '], [...$api, ...$web]],
            'single profile' => [['--profile' => 'single'], $web],
            'multi profile' => [['--profile' => 'multi'], ['Creating Web module from DemoWebMulti']],
            'web and api, multi' => [
                ['--platform' => 'web,api', '--profile' => 'multi'],
                ['Creating Api module from DemoApiMulti', 'Generating OpenAPI docs for Api', 'Creating Web module from DemoWebMulti'],
            ],
        ];
    }

    public function testSingleProfileRunsTheStepsOfTheSingleAuthorProfile(): void
    {
        $command = new DemoCommandRecordingSteps();

        $this->runCommand($command, ['--yes' => true, '--profile' => 'single']);

        $this->assertSame([
            'Creating Web module from DemoWebSingle',
            'Cleaning up uploads & rebuilding database',
            'Generating users',
            'Generating posts',
            'Downloading images',
        ], $command->messages);
    }

    public function testMultiProfileRunsTheStepsOfTheMultiAuthorProfile(): void
    {
        $command = new DemoCommandRecordingSteps();

        $this->runCommand($command, ['--yes' => true, '--profile' => 'multi']);

        $this->assertSame([
            'Creating Web module from DemoWebMulti',
            'Cleaning up uploads & rebuilding database',
            'Generating users',
            'Generating posts',
            'Generating comments',
            'Downloading images',
        ], $command->messages);
    }

    /**
     * @param array<string, string> $options
     */
    #[DataProvider('invalidChoicesProvider')]
    public function testInvalidPlatformOrProfileStopsBeforeAnything(array $options, string $error): void
    {
        $command = new DemoCommandRecordingSteps();
        $output = new BufferedOutput();

        // Without --yes: the validation must come before the confirmation, which would cancel the command
        $input = new ArrayInput(['command' => 'install:demo'] + $options);
        $input->setInteractive(false);

        $status = $this->application($command)->run($input, $output);
        $text = $output->fetch();

        $this->assertSame(1, $status);
        $this->assertStringContainsString($error, $text);
        $this->assertStringNotContainsString('Operation was canceled!', $text);
        $this->assertSame([], $command->messages);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function invalidChoicesProvider(): array
    {
        return [
            'empty platform' => [['--platform' => ''], 'No platform given: use web, api or web,api'],
            'trailing comma' => [['--platform' => 'web,'], 'Empty platform name in `web,`'],
            'leading comma' => [['--platform' => ',api'], 'Empty platform name in `,api`'],
            'double comma' => [['--platform' => 'web,,api'], 'Empty platform name in `web,,api`'],
            'unknown platform' => [['--platform' => 'mobile'], 'Unknown platform `mobile`: use web or api'],
            'unknown platform in a list' => [['--platform' => 'web,mobile'], 'Unknown platform `mobile`: use web or api'],
            'capitalized platform' => [['--platform' => 'Web'], 'Unknown platform `Web`: use web or api'],
            'upper case platform' => [['--platform' => 'API'], 'Unknown platform `API`: use web or api'],
            'repeated platform' => [['--platform' => 'web,web'], 'Platform `web` is listed twice'],
            'empty profile' => [['--profile' => ''], 'Unknown profile ``: use single or multi'],
            'capitalized profile' => [['--profile' => 'Multi'], 'Unknown profile `Multi`: use single or multi'],
            'unknown profile' => [['--profile' => 'many'], 'Unknown profile `many`: use single or multi'],
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<int, string> $answers
     */
    private function runCommand(DemoCommand $command, array $input, array $answers = [], bool $decorated = false): string
    {
        $output = new BufferedOutput(BufferedOutput::VERBOSITY_NORMAL, $decorated);

        $arrayInput = new ArrayInput(['command' => 'install:demo'] + $input);
        $arrayInput->setInteractive($answers !== []);

        if ($answers !== []) {
            $stream = fopen('php://memory', 'r+');
            fwrite($stream, implode(PHP_EOL, $answers) . PHP_EOL);
            rewind($stream);
            $arrayInput->setStream($stream);
        }

        $this->application($command)->run($arrayInput, $output);

        return $output->fetch();
    }

    /**
     * The platform steps of the recorded steps: the ones before the cleanup
     * @return array<int, string>
     */
    private function platformSteps(DemoCommandRecordingSteps $command): array
    {
        return array_slice($command->messages, 0, (int) array_search('Cleaning up uploads & rebuilding database', $command->messages, true));
    }

    private function application(DemoCommand $command): Application
    {
        $application = new Application();
        $application->setAutoExit(false);
        $application->setCatchExceptions(false);
        $application->add($command);

        return $application;
    }
}
