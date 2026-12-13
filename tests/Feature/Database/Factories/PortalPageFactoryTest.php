<?php

namespace Tests\Feature\Database\Factories;

use App\Enums\EntryType;
use App\Enums\Permission;
use App\Models\Member;
use App\Models\PortalCategory;
use App\Models\PortalPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPageFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_picks_the_author_and_category_from_existing_records(): void
    {
        $memberIds = Member::factory(3)->create()->pluck('id_member');
        PortalCategory::factory(2)->create();

        $page = PortalPage::factory()->createQuietly();

        $this->assertContains($page->author_id, $memberIds->all());
        $this->assertNotNull(PortalCategory::find($page->category_id));
    }

    public function test_creates_pages_with_unique_slugs_and_valid_types(): void
    {
        $member = Member::factory()->create();
        $category = PortalCategory::factory()->create();

        $pages = PortalPage::factory(5)->createQuietly(['author_id' => $member->id_member, 'category_id' => $category->category_id]);

        $this->assertSame(5, $pages->pluck('slug')->unique()->count());

        $contentTypes = ['bbc', 'html', 'markdown'];
        $entryTypes = array_map(fn (EntryType $type) => $type->value, EntryType::cases());

        foreach ($pages as $page) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $page->slug);
            $this->assertContains($page->type, $contentTypes);
            $this->assertContains($page->entry_type, $entryTypes);
            $this->assertSame(Permission::ALL->value, $page->permissions);
            $this->assertGreaterThanOrEqual(0, $page->num_views);
            $this->assertLessThanOrEqual(9999, $page->num_views);
        }
    }

    public function test_persists_an_active_page(): void
    {
        $member = Member::factory()->create();

        $page = PortalPage::factory()->createQuietly(['author_id' => $member->id_member, 'category_id' => 0])->fresh();

        $this->assertSame(1, $page->status);
        $this->assertSame(0, $page->num_comments);
        $this->assertSame(0, $page->last_comment_id);
        $this->assertSame(0, $page->deleted_at);
    }
}
