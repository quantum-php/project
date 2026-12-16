<?php

namespace Quantum\Tests\Unit\shared\DemoProfiles;

use Shared\DemoProfiles\SingleAuthorProfile;
use Shared\Seeders\SeedContext;
use PHPUnit\Framework\TestCase;

class SingleAuthorProfileTest extends TestCase
{
    public function testSingleAuthorProfileUsesTheSingleTemplates(): void
    {
        $this->assertSame('Single', (new SingleAuthorProfile())->templateSuffix());
    }

    public function testSingleAuthorProfileSeedsUsersPostsThenImagesWithoutComments(): void
    {
        $steps = (new SingleAuthorProfile())->steps(new SeedContext());

        $this->assertSame(
            ['Generating users', 'Generating posts', 'Downloading images'],
            array_column($steps, 'message')
        );
    }
}
