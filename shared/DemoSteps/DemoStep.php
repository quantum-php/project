<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoSteps;

use Closure;

/**
 * Class DemoStep
 * @package Shared\DemoSteps
 */
readonly class DemoStep
{
    private string $message;

    private Closure $action;

    public function __construct(string $message, Closure $action)
    {
        $this->message = $message;
        $this->action = $action;
    }

    /**
     * The message shown while the step runs
     */
    public function message(): string
    {
        return $this->message;
    }

    /**
     * Runs the step
     */
    public function process(): void
    {
        ($this->action)();
    }
}
