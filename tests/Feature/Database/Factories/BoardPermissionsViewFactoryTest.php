<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Board;
use App\Models\BoardPermissionsView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoardPermissionsViewFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_an_allow_rule_by_default(): void
    {
        $this->assertSame(0, BoardPermissionsView::factory()->make()->deny);
    }

    public function test_creates_a_view_rule_for_a_board(): void
    {
        $board = Board::factory()->create();

        $rule = BoardPermissionsView::factory()->create(['id_board' => $board->id_board, 'id_group' => 2]);

        // Like in SMF, a rule is identified by the group, board and deny flag: Eloquent has no single key to load it by.
        $this->assertFalse($rule->incrementing);

        $this->assertSame(
            [['id_board' => $board->id_board, 'id_group' => 2, 'deny' => 0]],
            DB::table('board_permissions_view')
                ->where('id_group', 2)
                ->get()
                ->map(fn (object $row) => ['id_board' => $row->id_board, 'id_group' => $row->id_group, 'deny' => $row->deny])
                ->all()
        );
    }
}
