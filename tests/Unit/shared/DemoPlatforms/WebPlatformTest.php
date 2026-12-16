<?php

namespace Quantum\Tests\Unit\shared\DemoPlatforms;

use Shared\DemoPlatforms\WebPlatform;
use PHPUnit\Framework\TestCase;
use Shared\DemoSteps\DemoStep;

class WebPlatformTest extends TestCase
{
    public function testWebPlatformCreatesTheModule(): void
    {
        $steps = (new WebPlatform())->steps('Single', function (): void {
        });

        $this->assertSame(['Creating Web module from DemoWebSingle'], array_map(fn (DemoStep $step): string => $step->message(), $steps));
    }

    public function testWebPlatformStepRunsModuleGenerateWithAssets(): void
    {
        $commands = [];

        $steps = (new WebPlatform())->steps('Multi', function (string $command, array $arguments) use (&$commands): void {
            $commands[] = [$command, $arguments];
        });

        foreach ($steps as $step) {
            $step->process();
        }

        $this->assertSame([
            ['module:generate', ['module' => 'Web', '--yes' => true, '--template' => 'DemoWebMulti', '--with-assets' => true]],
        ], $commands);
    }
}
