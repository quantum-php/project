<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Seeders;

use Bluemmb\Faker\PicsumPhotosProvider;
use Shared\Services\PostService;
use Shared\DTOs\PostDTO;

/**
 * Class PostSeeder
 * @package Shared\Seeders
 */
class PostSeeder extends Seeder
{
    /**
     * The maximum length of a post's title
     */
    private const TITLE_MAX_LENGTH = 50;

    /**
     * The maximum length of a post's content
     */
    private const CONTENT_MAX_LENGTH = 1000;

    /**
     * The size of a post's image
     */
    private const IMAGE_WIDTH = 640;

    private const IMAGE_HEIGHT = 480;

    private readonly int $perUser;

    public function __construct(int $perUser)
    {
        parent::__construct();

        $this->perUser = $perUser;
    }

    /**
     * Creates the posts of each user and queues their images
     */
    public function process(SeedContext $context): void
    {
        foreach ($context->users() as $userUuid) {
            for ($i = 0; $i < $this->perUser; $i++) {
                $uuid = $this->faker->uuid();
                $title = textCleanUp($this->faker->realText(self::TITLE_MAX_LENGTH));

                service(PostService::class)->addPost(new PostDTO(
                    $title,
                    textCleanUp($this->faker->realText(self::CONTENT_MAX_LENGTH)),
                    $userUuid,
                    $context->addImage(PicsumPhotosProvider::imageUrl(self::IMAGE_WIDTH, self::IMAGE_HEIGHT, true), $userUuid, $title),
                    $uuid
                ));

                $context->addPost($uuid, $userUuid);
            }
        }
    }
}
