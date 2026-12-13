<?php

namespace Tests\Feature\Database\Seeders;

use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_three_to_six_uniquely_named_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $categories = DB::table('categories')->get();

        $this->assertGreaterThanOrEqual(3, $categories->count());
        $this->assertLessThanOrEqual(6, $categories->count());
        $this->assertCount($categories->count(), $categories->pluck('name')->unique());
        $this->assertSame([], $categories->where('name', '')->all());
    }

    public function test_seeds_empty_collapsible_categories_numbered_in_order(): void
    {
        $this->seed(CategorySeeder::class);

        $categories = DB::table('categories')->orderBy('id_cat')->get();

        $this->assertSame(range(1, $categories->count()), $categories->pluck('cat_order')->all());
        $this->assertSame([], $categories->where('description', '!=', '')->all());
        $this->assertSame([], $categories->where('can_collapse', '!=', 1)->all());
    }
}
