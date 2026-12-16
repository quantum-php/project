<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Seeders;

/**
 * Class SeedContext
 * @package Shared\Seeders
 */
class SeedContext
{
    /**
     * @var array<int, string>
     */
    private array $users = [];

    /**
     * @var array<int, array{uuid: string, user_uuid: string}>
     */
    private array $posts = [];

    /**
     * @var array<int, array{url: string, directory: string, name: string}>
     */
    private array $images = [];

    /**
     * Adds a created user
     */
    public function addUser(string $uuid): void
    {
        $this->users[] = $uuid;
    }

    /**
     * Gets the created users
     * @return array<int, string>
     */
    public function users(): array
    {
        return $this->users;
    }

    /**
     * Adds a created post
     */
    public function addPost(string $uuid, string $userUuid): void
    {
        $this->posts[] = ['uuid' => $uuid, 'user_uuid' => $userUuid];
    }

    /**
     * Gets the created posts
     * @return array<int, array{uuid: string, user_uuid: string}>
     */
    public function posts(): array
    {
        return $this->posts;
    }

    /**
     * Queues an image to download and returns the file name it will be saved under
     */
    public function addImage(string $url, string $directory, string $name): string
    {
        $this->images[] = ['url' => $url, 'directory' => $directory, 'name' => $name];

        return image_file_name($name);
    }

    /**
     * Gets the queued images
     * @return array<int, array{url: string, directory: string, name: string}>
     */
    public function images(): array
    {
        return $this->images;
    }
}
