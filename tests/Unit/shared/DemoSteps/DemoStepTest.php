<?php

namespace Quantum\Tests\Unit\shared\DemoSteps;

use PHPUnit\Framework\TestCase;
use Shared\DemoSteps\DemoStep;

class DemoStepTest extends TestCase
{
    public function testDemoStepHasItsMessage(): void
    {
        $step = new DemoStep('Generating users', function (): void {
        });

        $this->assertSame('Generating users', $step->message());
    }

    public function testDemoStepProcessRunsItsAction(): void
    {
        $runs = 0;

        $step = new DemoStep('Generating users', function () use (&$runs): void {
            $runs++;
        });

        $step->process();

        $this->assertSame(1, $runs);
    }
}
