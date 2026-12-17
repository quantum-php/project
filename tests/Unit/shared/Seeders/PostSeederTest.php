<?php

namespace Quantum\Tests\Unit\shared\Seeders;

use Quantum\Service\Factories\ServiceFactory;
use Shared\Services\AuthService;
use Shared\Services\PostService;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;
use Shared\Seeders\PostSeeder;

class PostSeederTest extends TestCase
{
    private SeedContext $context;

    private string $userUuid;

    public function setUp(): void
    {
        parent::setUp();

        $this->context = new SeedContext();
        $this->userUuid = ServiceFactory::get(AuthService::class)->getAll()->first()->uuid;
        $this->context->addUser($this->userUuid);
    }

    public function tearDown(): void
    {
        foreach ($this->context->posts() as $post) {
            ServiceFactory::get(PostService::class)->deletePost($post['uuid']);
        }

        parent::tearDown();
    }

    public function testPostSeederCreatesTheGivenNumberOfPostsPerUser(): void
    {
        (new PostSeeder(2))->process($this->context);

        $posts = $this->context->posts();

        $this->assertCount(2, $posts);

        foreach ($posts as $post) {
            $this->assertSame($this->userUuid, $post['user_uuid']);
            $this->assertSame($this->userUuid, ServiceFactory::get(PostService::class)->getPost($post['uuid'])->user_uuid);
        }
    }

    public function testPostSeederQueuesThePostImagesWithoutDownloadingThem(): void
    {
        (new PostSeeder(2))->process($this->context);

        $images = $this->context->images();

        $this->assertCount(2, $images);

        foreach ($this->context->posts() as $index => $post) {
            $image = ServiceFactory::get(PostService::class)->getPost($post['uuid'])->image;

            $this->assertSame($this->userUuid, $images[$index]['directory']);
            $this->assertSame($image, image_file_name($images[$index]['name']));
            $this->assertFileDoesNotExist(uploads_dir() . DS . $this->userUuid . DS . $image);
        }
    }
}
