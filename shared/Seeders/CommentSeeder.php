<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Seeders;

use Shared\Services\CommentService;
use Shared\DTOs\CommentDTO;
use RuntimeException;

/**
 * Class CommentSeeder
 * @package Shared\Seeders
 */
class CommentSeeder extends Seeder
{
    /**
     * The range of a comment's maximum length
     */
    private const CONTENT_MIN_LENGTH = 20;

    private const CONTENT_MAX_LENGTH = 100;

    private readonly int $perPost;

    public function __construct(int $perPost)
    {
        parent::__construct();

        $this->perPost = $perPost;
    }

    /**
     * Creates the comments of each post, each by a user other than the post's author
     */
    public function process(SeedContext $context): void
    {
        foreach ($context->posts() as $post) {
            for ($i = 0; $i < $this->perPost; $i++) {
                service(CommentService::class)->addComment(new CommentDTO(
                    $post['uuid'],
                    $this->commenter($context->users(), $post),
                    trim(textCleanUp($this->faker->realText(random_int(self::CONTENT_MIN_LENGTH, self::CONTENT_MAX_LENGTH))))
                ));
            }
        }
    }

    /**
     * Gets a random user other than the post's author
     * @param array<int, string> $users
     * @param array{uuid: string, user_uuid: string} $post
     */
    private function commenter(array $users, array $post): string
    {
        $others = array_values(array_diff($users, [$post['user_uuid']]));

        if ($others === []) {
            throw new RuntimeException('No user other than the author to comment on post `' . $post['uuid'] . '`');
        }

        return $others[array_rand($others)];
    }
}
