<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoProfiles;

use Shared\Seeders\SeedContext;

/**
 * Class DemoProfile
 * @package Shared\DemoProfiles
 */
abstract class DemoProfile
{
    /**
     * The suffix of the templates the profile's modules are created from
     */
    abstract public function templateSuffix(): string;

    /**
     * The steps that seed the profile's data, in the order they run
     * @return array<int, array{message: string, action: callable}>
     */
    abstract public function steps(SeedContext $context): array;
}
