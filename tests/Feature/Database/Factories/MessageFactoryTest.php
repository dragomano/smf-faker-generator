<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Board;
use App\Models\Member;
use App\Models\Message;
use App\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MessageFactoryTest extends TestCase
{
    use RefreshDatabase;

    /** Attributes placing a message into an existing topic of an existing board, posted by an existing member. */
    private array $inTopic;

    protected function setUp(): void
    {
        parent::setUp();

        $member = Member::factory()->create();
        $board = Board::factory()->create();
        $topic = Topic::factory()->create(['id_board' => $board->id_board, 'id_member_started' => $member->id_member]);

        $this->inTopic = ['id_topic' => $topic->id_topic, 'id_board' => $board->id_board, 'id_member' => $member->id_member];
    }

    public function test_makes_a_message(): void
    {
        $message = Message::factory()->make($this->inTopic);

        $this->assertNotSame('', $message->subject);
        $this->assertDoesNotMatchRegularExpression('/[.]$/', $message->subject);
        $this->assertLessThanOrEqual(255, mb_strlen($message->subject));
        $this->assertNotSame('', $message->body);
    }

    public function test_message_is_dated_within_the_last_four_years(): void
    {
        $posted = Carbon::createFromTimestamp(Message::factory()->make($this->inTopic)->getAttributes()['poster_time']);

        $this->assertTrue($posted->between(now()->subYears(4), now()));
    }

    public function test_persists_a_message_with_smf_defaults(): void
    {
        $message = Message::factory()->createQuietly($this->inTopic)->fresh();

        $this->assertSame(1, $message->approved);
        $this->assertSame(0, $message->modified_time);
        $this->assertSame('', $message->poster_name);
        $this->assertSame('', $message->poster_email);
    }

    public function test_unapproved_state(): void
    {
        $message = Message::factory()->unapproved()->createQuietly($this->inTopic)->fresh();

        $this->assertSame(0, $message->approved);
    }

    public function test_with_sequential_date_advances_a_shared_timestamp(): void
    {
        $timestamp = 1700000000;

        $messages = Message::factory(5)->withSequentialDate($timestamp)->make($this->inTopic);

        $previous = 1700000000;
        foreach ($messages as $message) {
            $step = $message->getAttributes()['poster_time'] - $previous;

            $this->assertGreaterThanOrEqual(600, $step, 'At least 10 minutes after the previous message');
            $this->assertLessThanOrEqual(86400, $step, 'At most a day after the previous message');

            $previous += $step;
        }

        $this->assertSame($previous, $timestamp, 'The shared timestamp must follow the last message');
    }

    public function test_with_random_image_prepends_a_bbc_image_to_the_body(): void
    {
        $message = Message::factory()->withRandomImage('bbc', 'body')->make($this->inTopic);

        $this->assertStringStartsWith('[img alt=', $message->body);
        $this->assertStringContainsString('[url=https://www.pexels.test/@', $message->body);
        $this->assertStringContainsString(']Pexels[/url][/size][br]', $message->body);
        $this->assertCount(1, $this->pexels->requestedQueries);
    }
}
