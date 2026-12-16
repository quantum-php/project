<?php

namespace Quantum\Tests\Unit\shared\Seeders;

use Quantum\Service\Factories\ServiceFactory;
use Shared\Services\AuthService;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;
use Shared\Seeders\UserSeeder;
use Quantum\Hasher\Hasher;
use Shared\Enums\Role;

class UserSeederTest extends TestCase
{
    private SeedContext $context;

    public function setUp(): void
    {
        parent::setUp();

        $this->context = new SeedContext();
    }

    public function tearDown(): void
    {
        foreach ($this->context->users() as $uuid) {
            ServiceFactory::get(AuthService::class)->delete($uuid);
            deleteDirectory(uploads_dir() . DS . $uuid);
        }

        parent::tearDown();
    }

    public function testUserSeederCreatesTheGivenNumberOfEditors(): void
    {
        (new UserSeeder(2))->process($this->context);

        $this->assertCount(2, $this->context->users());

        foreach ($this->context->users() as $uuid) {
            $user = ServiceFactory::get(AuthService::class)->getUserByUuid($uuid);

            $this->assertSame(Role::EDITOR, $user->role);
            $this->assertTrue((new Hasher())->check(UserSeeder::DEFAULT_PASSWORD, $user->password));
        }
    }

    public function testUserSeederQueuesTheAvatarsWithoutDownloadingThem(): void
    {
        (new UserSeeder(2))->process($this->context);

        $images = $this->context->images();

        $this->assertCount(2, $images);

        foreach ($this->context->users() as $index => $uuid) {
            $user = ServiceFactory::get(AuthService::class)->getUserByUuid($uuid);

            $this->assertSame($uuid, $images[$index]['directory']);
            $this->assertSame($user->image, image_file_name($images[$index]['name']));
            $this->assertFileDoesNotExist(uploads_dir() . DS . $uuid . DS . $user->image);
        }
    }
}
