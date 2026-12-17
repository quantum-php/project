<?php

namespace Quantum\Tests\Unit\shared\DemoPlatforms;

use Shared\DemoPlatforms\ApiPlatform;
use PHPUnit\Framework\TestCase;
use Shared\DemoSteps\DemoStep;

class ApiPlatformTest extends TestCase
{
    public function testApiPlatformCreatesTheModuleThenItsOpenApiDocs(): void
    {
        $steps = (new ApiPlatform())->steps('Single', function (): void {
        });

        $this->assertSame(
            ['Creating Api module from DemoApiSingle', 'Generating OpenAPI docs for Api'],
            array_map(fn (DemoStep $step): string => $step->message(), $steps)
        );
    }

    public function testApiPlatformStepsRunModuleGenerateThenInstallOpenApi(): void
    {
        $commands = [];

        $steps = (new ApiPlatform())->steps('Multi', function (string $command, array $arguments) use (&$commands): void {
            $commands[] = [$command, $arguments];
        });

        foreach ($steps as $step) {
            $step->process();
        }

        $this->assertSame([
            ['module:generate', ['module' => 'Api', '--yes' => true, '--template' => 'DemoApiMulti']],
            ['install:openapi', ['module' => 'Api']],
        ], $commands);
    }
}
