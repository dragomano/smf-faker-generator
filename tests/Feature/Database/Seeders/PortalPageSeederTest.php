<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\Permission;
use App\Enums\Status;
use App\Models\Member;
use Database\Seeders\PortalCategorySeeder;
use Database\Seeders\PortalPageSeeder;
use Database\Seeders\PortalTagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalPageSeederTest extends TestCase
{
    use RefreshDatabase;

    /** How RandomImageTrait renders an image in each page type. */
    private const IMAGE_MARKUP = [
        'bbc' => '[img alt=',
        'html' => '<img src="',
        'markdown' => '!',
    ];

    public function test_seeds_fifty_pages_written_by_existing_members(): void
    {
        $this->seedPrerequisites();

        $this->seed(PortalPageSeeder::class);

        $pages = DB::table('lp_pages')->get();

        $this->assertCount(50, $pages);
        $this->assertCount(50, $pages->pluck('slug')->unique());
        $this->assertSame([], $pages->pluck('author_id')->diff(DB::table('members')->pluck('id_member')->all())->all());
        $this->assertSame([], $pages->pluck('category_id')->diff(DB::table('lp_categories')->pluck('category_id')->all())->all());
    }

    public function test_seeds_active_pages_of_every_content_and_entry_type(): void
    {
        $this->seedPrerequisites();

        $this->seed(PortalPageSeeder::class);

        $pages = DB::table('lp_pages')->get();

        $this->assertSame(['bbc', 'html', 'markdown'], $pages->pluck('type')->unique()->sort()->values()->all());
        $this->assertSame(['default', 'draft', 'internal'], $pages->pluck('entry_type')->unique()->sort()->values()->all());
        $this->assertSame([], $pages->where('status', '!=', Status::ACTIVE->value)->all());
        $this->assertSame([], $pages->where('permissions', '!=', Permission::ALL->value)->all());
        $this->assertSame([], $pages->where('deleted_at', '!=', 0)->all());
    }

    public function test_pages_are_published_in_order_over_a_period_before_today(): void
    {
        $this->seedPrerequisites();

        $this->seed(PortalPageSeeder::class);

        $pages = DB::table('lp_pages')->orderBy('page_id')->get();

        $this->assertCount(50, $pages);

        $previous = now()->subYears(2)->startOfDay()->getTimestamp();

        foreach ($pages as $page) {
            $gap = $page->created_at - $previous;

            $this->assertGreaterThanOrEqual(4 * 60 * 60, $gap, "Page {$page->page_id} must be published at least 4 hours after the previous one");
            $this->assertLessThanOrEqual(3 * 24 * 60 * 60, $gap, "Page {$page->page_id} must be published at most 3 days after the previous one");

            $previous = $page->created_at;
        }

        $this->assertLessThanOrEqual(now()->getTimestamp(), $previous, 'Pages must be published in the past');
    }

    public function test_every_page_is_translated_to_english_and_russian_with_an_image(): void
    {
        $this->seedPrerequisites();

        $this->seed(PortalPageSeeder::class);

        $pages = DB::table('lp_pages')->get()->keyBy('page_id');
        $translations = DB::table('lp_translations')->where('type', 'page')->get();

        $this->assertSame(['english' => 50, 'russian' => 50], $translations->countBy('lang')->sortKeys()->all());
        $this->assertSame(range(1, 50), $translations->pluck('item_id')->unique()->sort()->values()->all());

        foreach ($translations as $translation) {
            $type = $pages[$translation->item_id]->type;

            $this->assertStringStartsWith(self::IMAGE_MARKUP[$type], $translation->content, "Page {$translation->item_id} ({$type}) must start with an image in its own format");
            $this->assertNotSame('', $translation->title);
            $this->assertNotSame('', $translation->description);
        }

        $this->assertSame(100, count($this->pexels->requestedQueries));
    }

    public function test_every_page_gets_one_to_five_distinct_tags(): void
    {
        $this->seedPrerequisites();

        $this->seed(PortalPageSeeder::class);

        $tagsPerPage = DB::table('lp_page_tag')
            ->selectRaw('page_id, count(*) as total, count(distinct tag_id) as distinct_tags')
            ->groupBy('page_id')
            ->get();

        $this->assertCount(50, $tagsPerPage, 'Every page must be tagged');

        foreach ($tagsPerPage as $tags) {
            $this->assertSame($tags->total, $tags->distinct_tags, "Page {$tags->page_id} must not have the same tag twice");
            $this->assertGreaterThanOrEqual(1, $tags->total);
            $this->assertLessThanOrEqual(5, $tags->total);
        }

        $this->assertSame([], DB::table('lp_page_tag')->pluck('tag_id')->diff(DB::table('lp_tags')->pluck('tag_id')->all())->all());
    }

    public function test_every_page_gets_the_standard_params(): void
    {
        $this->seedPrerequisites();

        $this->seed(PortalPageSeeder::class);

        $params = DB::table('lp_params')->get();

        $this->assertCount(150, $params);
        $this->assertSame(['allow_comments', 'show_author_and_date', 'show_related_pages'], $params->pluck('name')->unique()->sort()->values()->all());
        $this->assertSame([], $params->where('type', '!=', 'page')->all());
        $this->assertSame([], $params->where('value', '!=', '1')->all());
        $this->assertSame(range(1, 50), $params->pluck('item_id')->unique()->sort()->values()->all());
    }

    public function test_seeds_nothing_until_members_categories_and_tags_exist(): void
    {
        $this->seed(PortalPageSeeder::class);
        Member::factory()->create();
        $this->seed(PortalCategorySeeder::class);
        $this->seed(PortalPageSeeder::class);

        $this->assertSame(0, DB::table('lp_pages')->count());

        $this->seed(PortalTagSeeder::class);
        $this->seed(PortalPageSeeder::class);

        $this->assertSame(50, DB::table('lp_pages')->count());
    }

    private function seedPrerequisites(): void
    {
        Member::factory()->create();
        $this->seed(PortalCategorySeeder::class);
        $this->seed(PortalTagSeeder::class);
    }
}
