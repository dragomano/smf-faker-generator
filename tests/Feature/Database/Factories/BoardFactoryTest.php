<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Board;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoardFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_board_inside_a_new_category(): void
    {
        $board = Board::factory()->create()->fresh();

        $this->assertSame(1, Category::count());
        $this->assertSame(Category::value('id_cat'), $board->id_cat);
        $this->assertNotSame('', $board->name);
        $this->assertDoesNotMatchRegularExpression('/[.]$/', $board->name);
        $this->assertNotSame('', $board->description);
        $this->assertSame('-1,0', $board->member_groups, 'Visible to guests and regular members');
        $this->assertSame(0, $board->child_level);
        $this->assertSame(0, $board->id_parent);
        $this->assertSame(0, $board->num_topics);
        $this->assertSame(0, $board->num_posts);
    }

    public function test_can_be_placed_into_an_existing_category(): void
    {
        $category = Category::factory()->create();

        $board = Board::factory()->create(['id_cat' => $category->id_cat]);

        $this->assertSame(1, Category::count());
        $this->assertSame($category->id_cat, $board->id_cat);
    }

    public function test_created_boards_are_numbered_in_order(): void
    {
        Board::factory(3)->create();

        $this->assertSame([1, 2, 3], Board::orderBy('id_board')->pluck('board_order')->all());
    }

    public function test_every_created_board_is_open_to_guests_and_regular_members(): void
    {
        $boards = Board::factory(2)->create();

        $permissions = DB::table('board_permissions_view')
            ->orderBy('id_board')
            ->orderByDesc('id_group')
            ->get()
            ->map(fn (object $row) => [$row->id_board, $row->id_group, $row->deny])
            ->all();

        $this->assertSame([
            [$boards[0]->id_board, 0, 0],
            [$boards[0]->id_board, -1, 0],
            [$boards[1]->id_board, 0, 0],
            [$boards[1]->id_board, -1, 0],
        ], $permissions);
    }
}
