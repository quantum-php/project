<?php

namespace Quantum\Tests\Unit\shared\Seeders;

use Quantum\Service\Factories\ServiceFactory;
use Shared\Services\CommentService;
use Shared\Seeders\CommentSeeder;
use Shared\Services\AuthService;
use Shared\Services\PostService;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class CommentSeederTest extends TestCase
{
    private SeedContext $context;

    private string $authorUuid;

    private string $postUuid;

    /**
     * @var array<int, string>
     */
    private array $commentsBefore;

    public function setUp(): void
    {
        parent::setUp();

        $this->authorUuid = ServiceFactory::get(AuthService::class)->getAll()->first()->uuid;
        $this->postUuid = ServiceFactory::get(PostService::class)->getMyPosts($this->authorUuid)->first()->uuid;
        $this->commentsBefore = $this->commentUuids();

        $this->context = new SeedContext();
        $this->context->addUser($this->authorUuid);
        $this->context->addPost($this->postUuid, $this->authorUuid);
    }

    public function tearDown(): void
    {
        foreach (array_diff($this->commentUuids(), $this->commentsBefore) as $uuid) {
            ServiceFactory::get(CommentService::class)->deleteComment($uuid);
        }

        foreach (array_diff($this->context->users(), [$this->authorUuid]) as $uuid) {
            ServiceFactory::get(AuthService::class)->delete($uuid);
            deleteDirectory(uploads_dir() . DS . $uuid);
        }

        parent::tearDown();
    }

    public function testCommentSeederCreatesTheGivenNumberOfCommentsPerPostByOtherUsers(): void
    {
        $this->context->addUser(createUser(['email' => 'commenter@quantumphp.io'])->uuid);

        (new CommentSeeder(3))->process($this->context);

        $created = array_diff($this->commentUuids(), $this->commentsBefore);

        $this->assertCount(3, $created);

        foreach ($created as $uuid) {
            $this->assertNotSame($this->authorUuid, ServiceFactory::get(CommentService::class)->getComment($uuid)->user_uuid);
        }
    }

    public function testCommentSeederNeedsAUserOtherThanThePostAuthor(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No user other than the author to comment on post');

        (new CommentSeeder(1))->process($this->context);
    }

    /**
     * @return array<int, string>
     */
    private function commentUuids(): array
    {
        $uuids = [];

        foreach (ServiceFactory::get(CommentService::class)->getCommentsByPost($this->postUuid) as $comment) {
            $uuids[] = $comment->uuid;
        }

        return $uuids;
    }
}
