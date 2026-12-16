<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoProfiles;

use Shared\Seeders\CommentSeeder;
use Shared\Seeders\ImageSeeder;
use Shared\Seeders\SeedContext;
use Shared\Seeders\PostSeeder;
use Shared\Seeders\UserSeeder;

/**
 * Class MultiAuthorProfile
 * @package Shared\DemoProfiles
 */
class MultiAuthorProfile extends DemoProfile
{
    private const USERS = 3;

    private const POSTS_PER_USER = 8;

    private const COMMENTS_PER_POST = 3;

    public function templateSuffix(): string
    {
        return 'Multi';
    }

    /**
     * Users, their posts, comments by the other users, then the images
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
                'message' => 'Generating comments',
                'action' => fn () => (new CommentSeeder(self::COMMENTS_PER_POST))->process($context),
            ],
            [
                'message' => 'Downloading images',
                'action' => fn () => (new ImageSeeder())->process($context),
            ],
        ];
    }
}
