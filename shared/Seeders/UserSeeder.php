<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\Seeders;

use Shared\Services\AuthService;
use Ottaviano\Faker\Gravatar;
use Quantum\Hasher\Hasher;
use Shared\DTOs\UserDTO;
use Shared\Enums\Role;

/**
 * Class UserSeeder
 * @package Shared\Seeders
 */
class UserSeeder extends Seeder
{
    /**
     * The password of every seeded user
     */
    public const DEFAULT_PASSWORD = 'password';

    private readonly int $count;

    public function __construct(int $count)
    {
        parent::__construct();

        $this->count = $count;
    }

    /**
     * Creates the editors and queues their avatars
     */
    public function process(SeedContext $context): void
    {
        for ($i = 0; $i < $this->count; $i++) {
            $uuid = $this->faker->uuid();
            $email = $this->faker->safeEmail();

            service(AuthService::class)->add((new UserDTO(
                $email,
                (string) (new Hasher())->hash(self::DEFAULT_PASSWORD),
                $this->faker->name(),
                $this->faker->lastName(),
                Role::EDITOR,
                $uuid,
                $context->addImage(Gravatar::gravatarUrl(), $uuid, $email)
            ))->toArray());

            $context->addUser($uuid);
        }
    }
}
