<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Seeders;

/**
 * Class ImageSeeder
 * @package Shared\Seeders
 */
class ImageSeeder extends Seeder
{
    /**
     * Downloads the queued images in one batch
     */
    public function process(SeedContext $context): void
    {
        save_remote_images($context->images());
    }
}
