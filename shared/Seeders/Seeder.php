<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Seeders;

use Faker\Generator;
use Faker\Factory;

/**
 * Class Seeder
 * @package Shared\Seeders
 */
abstract class Seeder
{
    protected readonly Generator $faker;

    /**
     * Creates the generator of the fake data
     */
    public function __construct()
    {
        $this->faker = Factory::create();
    }

    /**
     * Seeds its data, reading and adding to what the earlier seeders created
     */
    abstract public function process(SeedContext $context): void;
}
