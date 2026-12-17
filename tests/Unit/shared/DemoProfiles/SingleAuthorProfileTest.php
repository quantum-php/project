<?php

namespace Quantum\Tests\Unit\shared\DemoProfiles;

use Quantum\Service\Factories\ServiceFactory;
use Shared\DemoProfiles\SingleAuthorProfile;
use Shared\Services\AuthService;
use Shared\Services\PostService;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;
use Shared\DemoSteps\DemoStep;

class SingleAuthorProfileTest extends TestCase
{
    private SeedContext $context;

    public function setUp(): void
    {
        parent::setUp();

        $this->context = new SeedContext();
    }

    public function tearDown(): void
    {
        foreach ($this->context->posts() as $post) {
            ServiceFactory::get(PostService::class)->deletePost($post['uuid']);
        }

        parent::tearDown();
    }

    public function testSingleAuthorProfileUsesTheSingleTemplates(): void
    {
        $this->assertSame('Single', (new SingleAuthorProfile())->templateSuffix());
    }

    public function testSingleAuthorProfileSeedsUsersPostsThenImagesWithoutComments(): void
    {
        $steps = (new SingleAuthorProfile())->steps(new SeedContext());

        $this->assertSame(
            ['Generating users', 'Generating posts', 'Downloading images'],
            array_map(fn (DemoStep $step): string => $step->message(), $steps)
        );
    }

    public function testSingleAuthorProfileSeedsOnePageOfPosts(): void
    {
        $this->context->addUser(ServiceFactory::get(AuthService::class)->getAll()->first()->uuid);

        $steps = (new SingleAuthorProfile())->steps($this->context);
        $steps[1]->process();

        // the Web demo shows 8 posts per page (PostController::POSTS_PER_PAGE)
        $this->assertCount(8, $this->context->posts());
    }
}
