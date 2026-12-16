<?php

namespace Quantum\Tests\Unit\shared\DemoProfiles;

use Shared\DemoProfiles\MultiAuthorProfile;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;
use Shared\DemoSteps\DemoStep;

class MultiAuthorProfileTest extends TestCase
{
    public function testMultiAuthorProfileUsesTheMultiTemplates(): void
    {
        $this->assertSame('Multi', (new MultiAuthorProfile())->templateSuffix());
    }

    public function testMultiAuthorProfileSeedsUsersPostsCommentsThenImages(): void
    {
        $steps = (new MultiAuthorProfile())->steps(new SeedContext());

        $this->assertSame(
            ['Generating users', 'Generating posts', 'Generating comments', 'Downloading images'],
            array_map(fn (DemoStep $step): string => $step->message(), $steps)
        );
    }
}
