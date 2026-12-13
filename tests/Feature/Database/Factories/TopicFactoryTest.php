<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Board;
use App\Models\Member;
use App\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TopicFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_topic_with_its_own_board_and_starter(): void
    {
        $topic = Topic::factory()->create()->fresh();

        $this->assertSame(1, Board::count());
        $this->assertSame(1, Member::count());
        $this->assertSame(Board::value('id_board'), $topic->id_board);
        $this->assertSame(DB::table('members')->value('id_member'), $topic->id_member_started);

        $this->assertContains($topic->locked, [0, 1]);
        $this->assertGreaterThanOrEqual(0, $topic->num_views);
        $this->assertLessThanOrEqual(9999, $topic->num_views);

        $this->assertSame(0, $topic->is_sticky);
        $this->assertSame(0, $topic->id_first_msg, 'The topic has no messages yet');
        $this->assertSame(0, $topic->id_last_msg);
        $this->assertSame(0, $topic->num_replies);
        $this->assertSame(1, $topic->approved);
    }

    public function test_reuses_the_given_board_and_members_instead_of_creating_new_ones(): void
    {
        $members = Member::factory(3)->create();
        $board = Board::factory()->create();

        Topic::factory(3)->recycle($members)->create(['id_board' => $board->id_board]);

        $this->assertSame(1, Board::count());
        $this->assertSame(3, Member::count());
        $this->assertSame([$board->id_board], Topic::pluck('id_board')->unique()->values()->all());
        $this->assertSame([], Topic::pluck('id_member_started')->diff($members->pluck('id_member'))->all());
    }

    public function test_stickied_state(): void
    {
        $this->assertSame(1, Topic::factory()->stickied()->make()->is_sticky);
    }

    public function test_locked_state(): void
    {
        $this->assertSame(1, Topic::factory()->locked()->make()->locked);
    }
}
