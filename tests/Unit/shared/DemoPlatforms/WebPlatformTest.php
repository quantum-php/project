<?php

namespace Quantum\Tests\Unit\shared\DemoPlatforms;

use Shared\DemoPlatforms\WebPlatform;
use PHPUnit\Framework\TestCase;

class WebPlatformTest extends TestCase
{
    public function testWebPlatformCreatesTheModule(): void
    {
        $steps = (new WebPlatform())->steps('Single', function (): void {
        });

        $this->assertSame(['Creating Web module from DemoWebSingle'], array_column($steps, 'message'));
    }

    public function testWebPlatformStepRunsModuleGenerateWithAssets(): void
    {
        $commands = [];

        $steps = (new WebPlatform())->steps('Multi', function (string $command, array $arguments) use (&$commands): void {
            $commands[] = [$command, $arguments];
        });

        foreach ($steps as $step) {
            $step['action']();
        }

        $this->assertSame([
            ['module:generate', ['module' => 'Web', '--yes' => true, '--template' => 'DemoWebMulti', '--with-assets' => true]],
        ], $commands);
    }
}
