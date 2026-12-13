<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Board;
use App\Models\Member;
use Database\Seeders\TopicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TopicSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_three_to_six_topics_in_every_board(): void
    {
        $this->insertForum();

        $this->seed(TopicSeeder::class);

        $topicsPerBoard = DB::table('topics')->selectRaw('id_board, count(*) as total')->groupBy('id_board')->pluck('total', 'id_board');

        $this->assertSame([1, 2, 3], $topicsPerBoard->keys()->all());

        foreach ($topicsPerBoard as $total) {
            $this->assertGreaterThanOrEqual(3, $total);
            $this->assertLessThanOrEqual(6, $total);
        }
    }

    public function test_topics_are_started_by_existing_members(): void
    {
        $this->insertForum();

        $memberIds = DB::table('members')->pluck('id_member');

        $this->seed(TopicSeeder::class);

        $starters = DB::table('topics')->pluck('id_member_started');

        $this->assertNotEmpty($starters);
        $this->assertSame([], $starters->unique()->diff($memberIds->all())->all());
        $this->assertSame($memberIds->count(), DB::table('members')->count(), 'No new members must be created');
    }

    public function test_every_topic_gets_a_first_message_and_four_to_sixteen_replies(): void
    {
        $this->insertForum();

        $this->seed(TopicSeeder::class);

        $messagesPerTopic = DB::table('messages')
            ->selectRaw('id_topic, count(*) as total, min(id_msg) as first_msg, max(id_msg) as last_msg')
            ->groupBy('id_topic')
            ->get()
            ->keyBy('id_topic');

        $topics = DB::table('topics')->orderBy('id_topic')->get();

        $this->assertNotEmpty($topics);

        foreach ($topics as $topic) {
            $messages = $messagesPerTopic->get($topic->id_topic);

            $this->assertNotNull($messages, "Topic {$topic->id_topic} has no messages");
            $this->assertGreaterThanOrEqual(5, $messages->total, "Topic {$topic->id_topic} must have at least 5 messages");
            $this->assertLessThanOrEqual(17, $messages->total, "Topic {$topic->id_topic} must have at most 17 messages");

            $this->assertSame((int) $messages->first_msg, $topic->id_first_msg);
            $this->assertSame((int) $messages->last_msg, $topic->id_last_msg);
            $this->assertSame($messages->total - 1, $topic->num_replies);
            $this->assertSame(1, $topic->approved);
        }
    }

    public function test_messages_are_posted_in_their_topic_board_in_chronological_order(): void
    {
        $this->insertForum();

        $this->seed(TopicSeeder::class);

        $topics = DB::table('topics')->get()->keyBy('id_topic');
        $members = DB::table('members')->get()->keyBy('id_member');
        $previous = ['id_topic' => 0, 'poster_time' => 0];
        $messages = DB::table('messages')->orderBy('id_topic')->orderBy('id_msg')->get();

        $this->assertNotEmpty($messages);

        foreach ($messages as $message) {
            $this->assertSame($topics[$message->id_topic]->id_board, $message->id_board);
            $this->assertSame($members[$message->id_member]->real_name, $message->poster_name);
            $this->assertSame($members[$message->id_member]->email_address, $message->poster_email);
            $this->assertSame(1, $message->approved);
            $this->assertNotSame('', $message->subject);
            $this->assertNotSame('', $message->body);

            if ($message->id_topic === $previous['id_topic']) {
                $this->assertGreaterThan($previous['poster_time'], $message->poster_time, "Message {$message->id_msg} must be posted after the previous one");
            }

            $previous = ['id_topic' => $message->id_topic, 'poster_time' => $message->poster_time];
        }
    }

    public function test_only_the_first_message_of_a_topic_carries_an_image(): void
    {
        $this->insertForum();

        $this->seed(TopicSeeder::class);

        $firstMessages = DB::table('topics')->pluck('id_first_msg')->all();
        $withImage = DB::table('messages')->where('body', 'like', '[img alt=%')->pluck('id_msg');

        $this->assertNotEmpty($firstMessages);
        $this->assertSame($firstMessages, $withImage->all());
        $this->assertSame(count($firstMessages), count($this->pexels->requestedQueries));
        $this->assertSame([], $this->pexels->fallbackQueries);
    }

    public function test_member_and_board_counters_match_the_seeded_messages(): void
    {
        $this->insertForum();

        $this->seed(TopicSeeder::class);

        $postsPerMember = DB::table('messages')->selectRaw('id_member, count(*) as total')->groupBy('id_member')->pluck('total', 'id_member');
        $topicsPerBoard = DB::table('topics')->selectRaw('id_board, count(*) as total')->groupBy('id_board')->pluck('total', 'id_board');
        $postsPerBoard = DB::table('messages')->selectRaw('id_board, count(*) as total')->groupBy('id_board')->pluck('total', 'id_board');

        $this->assertNotEmpty($postsPerMember);

        foreach (DB::table('members')->get() as $member) {
            $this->assertSame($postsPerMember->get($member->id_member, 0), $member->posts, "Wrong post counter for member {$member->id_member}");
        }

        foreach (DB::table('boards')->get() as $board) {
            $this->assertSame($topicsPerBoard->get($board->id_board, 0), $board->num_topics);
            $this->assertSame($postsPerBoard->get($board->id_board, 0), $board->num_posts);
        }
    }

    public function test_seeds_nothing_until_both_members_and_boards_exist(): void
    {
        $this->seed(TopicSeeder::class);
        Member::factory()->create();
        $this->seed(TopicSeeder::class);

        $this->assertSame(0, DB::table('topics')->count());
        $this->assertSame(0, DB::table('messages')->count());

        Board::factory()->create();
        $this->seed(TopicSeeder::class);

        $this->assertNotSame(0, DB::table('topics')->count());
        $this->assertNotSame(0, DB::table('messages')->count());
    }

    /** Three members and three boards: everything the seeder needs. */
    private function insertForum(): void
    {
        Member::factory(3)->create();
        Board::factory(3)->create();
    }
}
