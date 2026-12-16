<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoProfiles;

use Shared\Seeders\ImageSeeder;
use Shared\Seeders\SeedContext;
use Shared\Seeders\PostSeeder;
use Shared\Seeders\UserSeeder;

/**
 * Class SingleAuthorProfile
 * @package Shared\DemoProfiles
 */
class SingleAuthorProfile extends DemoProfile
{
    private const USERS = 1;

    private const POSTS_PER_USER = 5;

    public function templateSuffix(): string
    {
        return 'Single';
    }

    /**
     * One author and their posts, then the images; the single-author templates have no comments
     * @return array<int, array{message: string, action: callable}>
     */
    public function steps(SeedContext $context): array
    {
        return [
            [
                'message' => 'Generating users',
                'action' => fn () => (new UserSeeder(self::USERS))->process($context),
            ],
            [
                'message' => 'Generating posts',
                'action' => fn () => (new PostSeeder(self::POSTS_PER_USER))->process($context),
            ],
            [
                'message' => 'Downloading images',
                'action' => fn () => (new ImageSeeder())->process($context),
            ],
        ];
    }
}
