<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_category(): void
    {
        $category = Category::factory()->create()->fresh();

        $this->assertMatchesRegularExpression('/^[A-Z][a-z]+( [a-z]+){0,2}$/', $category->name);
        $this->assertNotSame('', $category->description);
        $this->assertLessThanOrEqual(250, mb_strlen($category->description));
        $this->assertSame(1, $category->can_collapse);
    }

    public function test_generates_unique_names(): void
    {
        $categories = Category::factory(3)->create();

        $this->assertSame(3, $categories->pluck('name')->unique()->count());
    }

    public function test_created_categories_are_numbered_in_order(): void
    {
        Category::factory(3)->create();

        $this->assertSame([1, 2, 3], Category::orderBy('id_cat')->pluck('cat_order')->all());
    }
}
