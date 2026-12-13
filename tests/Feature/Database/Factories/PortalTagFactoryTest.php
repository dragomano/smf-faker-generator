<?php

namespace Tests\Feature\Database\Factories;

use App\Models\PortalTag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTagFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_active_tag(): void
    {
        $tag = PortalTag::factory()->create()->fresh();

        $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $tag->slug);
        $this->assertSame('fas fa-tag', $tag->icon);
        $this->assertSame(1, $tag->status);
    }

    public function test_generates_unique_slugs(): void
    {
        $tags = PortalTag::factory(3)->create();

        $this->assertSame(3, $tags->pluck('slug')->unique()->count());
    }
}
