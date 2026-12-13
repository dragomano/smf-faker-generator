<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Category;
use Database\Seeders\BoardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoardSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_one_or_two_boards_in_every_category(): void
    {
        Category::factory(4)->create();

        $this->seed(BoardSeeder::class);

        $boards = DB::table('boards')->get();

        $this->assertGreaterThanOrEqual(4, $boards->count());
        $this->assertLessThanOrEqual(8, $boards->count());
        $this->assertSame([1, 2, 3, 4], $boards->pluck('id_cat')->unique()->sort()->values()->all());
    }

    public function test_seeds_nothing_without_categories(): void
    {
        $this->seed(BoardSeeder::class);

        $this->assertSame(0, DB::table('boards')->count());
        $this->assertSame(0, DB::table('board_permissions_view')->count());
    }

    public function test_seeds_top_level_boards_visible_to_everyone(): void
    {
        Category::factory(3)->create();

        $this->seed(BoardSeeder::class);

        $boards = DB::table('boards')->orderBy('id_board')->get();

        $this->assertSame(range(1, $boards->count()), $boards->pluck('board_order')->all());
        $this->assertSame([], $boards->where('member_groups', '!=', '-1,0')->all());
        $this->assertSame([], $boards->where('child_level', '!=', 0)->all());
        $this->assertSame([], $boards->where('id_parent', '!=', 0)->all());
        $this->assertSame([], $boards->where('num_topics', '!=', 0)->all());
        $this->assertSame([], $boards->where('num_posts', '!=', 0)->all());
        $this->assertSame([], $boards->where('name', '')->all());
    }

    public function test_lets_guests_and_regular_members_view_every_board(): void
    {
        Category::factory(3)->create();

        $this->seed(BoardSeeder::class);

        $rules = DB::table('board_permissions_view')->get();

        $this->assertSame(2 * DB::table('boards')->count(), $rules->count());
        $this->assertSame([-1, 0], $rules->pluck('id_group')->unique()->sort()->values()->all());
        $this->assertSame([], $rules->where('deny', '!=', 0)->all());
    }
}
