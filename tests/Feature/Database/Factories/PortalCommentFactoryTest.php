<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Member;
use App\Models\PortalComment;
use App\Models\PortalPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PortalCommentFactoryTest extends TestCase
{
    use RefreshDatabase;

    private PortalPage $portalPage;

    private Collection $memberIds;

    protected function setUp(): void
    {
        parent::setUp();

        $members = Member::factory(3)->create();

        $this->memberIds = $members->pluck('id_member');
        $this->portalPage = PortalPage::factory()->createQuietly(['author_id' => $members->first()->id_member, 'category_id' => 0]);
    }

    public function test_picks_the_page_and_author_from_existing_records(): void
    {
        $comment = PortalComment::factory()->createQuietly();

        $this->assertSame($this->portalPage->page_id, $comment->page_id);
        $this->assertContains($comment->author_id, $this->memberIds->all());
    }

    public function test_comment_is_dated_within_the_last_three_years_but_not_the_last_week(): void
    {
        $createdAt = Carbon::createFromTimestamp(
            PortalComment::factory()->createQuietly($this->onPage())->getRawOriginal('created_at')
        );

        $this->assertTrue($createdAt->between(now()->subYears(3), now()->subWeek()));
    }

    public function test_persists_a_top_level_comment(): void
    {
        $comment = PortalComment::factory()->createQuietly($this->onPage())->fresh();

        $this->assertSame(0, $comment->parent_id);
        $this->assertSame(0, $comment->getRawOriginal('updated_at'), 'The comment has not been edited yet');
    }

    public function test_created_from_state_dates_the_comment_after_the_given_time(): void
    {
        $from = now()->subMonths(2)->timestamp;

        $comment = PortalComment::factory()->createdFrom($from)->createQuietly($this->onPage())->fresh();

        $createdAt = $comment->getRawOriginal('created_at');

        $this->assertGreaterThanOrEqual($from, $createdAt);
        $this->assertLessThanOrEqual(now()->timestamp, $createdAt);
    }

    private function onPage(): array
    {
        return ['page_id' => $this->portalPage->page_id, 'author_id' => $this->memberIds->first()];
    }
}
