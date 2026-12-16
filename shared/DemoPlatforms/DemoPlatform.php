<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoPlatforms;

/**
 * Class DemoPlatform
 * @package Shared\DemoPlatforms
 */
abstract class DemoPlatform
{
    /**
     * The steps that install the platform's module, in the order they run
     * @param callable(string, array<string, mixed>): void $run runs a console command in a new process
     * @return array<int, array{message: string, action: callable}>
     */
    abstract public function steps(string $templateSuffix, callable $run): array;
}
