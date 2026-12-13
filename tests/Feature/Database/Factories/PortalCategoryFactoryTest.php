<?php

namespace Tests\Feature\Database\Factories;

use App\Models\PortalCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalCategoryFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_root_category(): void
    {
        $category = PortalCategory::factory()->create()->fresh();

        $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $category->slug);
        $this->assertSame('fas fa-folder', $category->icon);
        $this->assertSame(0, $category->parent_id);
        $this->assertSame(0, $category->priority);
        $this->assertSame(1, $category->status);
    }

    public function test_generates_unique_slugs(): void
    {
        $categories = PortalCategory::factory(3)->create();

        $this->assertSame(3, $categories->pluck('slug')->unique()->count());
    }
}
