<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Member;
use App\Models\PortalPage;
use Database\Seeders\PortalCommentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalCommentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_comments_are_only_added_to_published_pages(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $this->assertNotSame(0, DB::table('lp_comments')->count());
        $this->assertSame(0, DB::table('lp_comments')->whereIn('page_id', $this->unpublishedPageIds())->count());
    }

    public function test_comments_are_written_by_existing_members(): void
    {
        $this->insertPages();

        $memberIds = DB::table('members')->pluck('id_member');

        $this->seed(PortalCommentSeeder::class);

        $this->assertSame($memberIds->count(), DB::table('members')->count(), 'No new members must be created');
        $this->assertSame([], DB::table('lp_comments')->pluck('author_id')->diff($memberIds->all())->all());
    }

    public function test_replies_belong_to_the_thread_of_their_parent_and_are_at_most_two_levels_deep(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $comments = DB::table('lp_comments')->orderBy('id')->get()->keyBy('id');

        $replies = $comments->where('parent_id', '!=', 0);
        $replyIds = $replies->pluck('id')->all();

        $this->assertNotEmpty($replies, 'The seeder must produce replies');
        $this->assertNotEmpty($replies->filter(fn (object $reply) => in_array($reply->parent_id, $replyIds)), 'The seeder must produce replies to replies');

        foreach ($replies as $comment) {
            $parent = $comments->get($comment->parent_id);

            $this->assertNotNull($parent, "Comment {$comment->id} answers a comment that does not exist");
            $this->assertSame($comment->page_id, $parent->page_id, "Comment {$comment->id} must be in the thread of its parent");
            $this->assertLessThan($comment->id, $parent->id, "Comment {$comment->id} must come after its parent");

            if ($parent->parent_id !== 0) {
                $this->assertSame(0, $comments[$parent->parent_id]->parent_id, "Comment {$comment->id} is nested deeper than two levels");
            }
        }
    }

    public function test_root_comments_get_at_most_three_answers_and_answers_at_most_four(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $repliesPerParent = DB::table('lp_comments')->where('parent_id', '!=', 0)
            ->selectRaw('parent_id, count(*) as total')
            ->groupBy('parent_id')
            ->get();

        $this->assertNotEmpty($repliesPerParent);

        $parents = DB::table('lp_comments')->whereIn('id', $repliesPerParent->pluck('parent_id')->all())->pluck('parent_id', 'id');

        foreach ($repliesPerParent as $replies) {
            $limit = $parents[$replies->parent_id] === 0 ? 3 : 4;

            $this->assertLessThanOrEqual($limit, $replies->total, "Comment {$replies->parent_id} has too many answers");
        }
    }

    public function test_every_page_gets_at_most_twenty_root_comments(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $rootsPerPage = DB::table('lp_comments')->where('parent_id', 0)->selectRaw('page_id, count(*) as total')->groupBy('page_id')->get();

        $this->assertNotEmpty($rootsPerPage);

        foreach ($rootsPerPage as $roots) {
            $this->assertLessThanOrEqual(20, $roots->total, "Page {$roots->page_id} has too many root comments");
        }
    }

    public function test_comments_are_dated_after_their_page_and_parent(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $pageDates = DB::table('lp_pages')->pluck('created_at', 'page_id');
        $comments = DB::table('lp_comments')->get()->keyBy('id');

        $this->assertNotEmpty($comments);

        foreach ($comments as $comment) {
            $earliest = $comment->parent_id === 0 ? $pageDates[$comment->page_id] : $comments[$comment->parent_id]->created_at;

            $this->assertGreaterThan($earliest, $comment->created_at, "Comment {$comment->id} is dated before the page or the comment it answers");
        }
    }

    public function test_every_comment_has_unique_text_in_both_languages(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $commentIds = DB::table('lp_comments')->pluck('id')->all();
        $translations = DB::table('lp_translations')->where('type', 'comment')->get();

        $this->assertNotEmpty($commentIds);
        $this->assertSame($commentIds, $translations->pluck('item_id')->unique()->sort()->values()->all());

        foreach (['english', 'russian'] as $lang) {
            $contents = $translations->where('lang', $lang)->pluck('content');

            $this->assertCount(count($commentIds), $contents);
            $this->assertCount(count($commentIds), $contents->unique());
        }
    }

    public function test_page_counters_match_the_comments(): void
    {
        $this->insertPages();

        $this->seed(PortalCommentSeeder::class);

        $stats = DB::table('lp_comments')->selectRaw('page_id, count(*) as total, max(id) as last_id')->groupBy('page_id')->get()->keyBy('page_id');

        foreach (DB::table('lp_pages')->get() as $page) {
            $this->assertSame($stats[$page->page_id]->total ?? 0, $page->num_comments, "Wrong comment counter for page {$page->page_id}");
            $this->assertSame((int) ($stats[$page->page_id]->last_id ?? 0), $page->last_comment_id, "Wrong last comment for page {$page->page_id}");
        }
    }

    public function test_seeds_nothing_without_members_or_published_pages(): void
    {
        $this->seed(PortalCommentSeeder::class);
        Member::factory()->create();
        $this->seed(PortalCommentSeeder::class);

        $this->assertSame(0, DB::table('lp_comments')->count());
    }

    /** Ten pages dated a year ago; eight pages are published, one is internal and one is a draft. */
    private function insertPages(): void
    {
        $member = Member::factory()->create();
        $entryTypes = array_merge(
            array_fill(0, 8, ['entry_type' => 'default']),
            [['entry_type' => 'internal'], ['entry_type' => 'draft']],
        );

        PortalPage::factory()->forEachSequence(...$entryTypes)->createQuietly([
            'author_id' => $member->id_member,
            'category_id' => 0,
            'created_at' => now()->subYear()->startOfYear()->timestamp,
        ]);
    }

    private function unpublishedPageIds(): array
    {
        return DB::table('lp_pages')->where('entry_type', '!=', 'default')->pluck('page_id')->all();
    }
}
