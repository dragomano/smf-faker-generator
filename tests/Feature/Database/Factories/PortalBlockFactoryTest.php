<?php

namespace Tests\Feature\Database\Factories;

use App\Enums\ContentClass;
use App\Enums\Permission;
use App\Enums\Placement;
use App\Enums\TitleClass;
use App\Models\PortalBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalBlockFactoryTest extends TestCase
{
    use RefreshDatabase;

    private const ICONS = [
        'fas fa-thumbs-up',
        'fas fa-thumbs-down',
        'fas fa-heart',
        'fas fa-star',
        'fas fa-flag',
        'fas fa-cat',
    ];

    public function test_makes_an_html_block(): void
    {
        $block = PortalBlock::factory()->make();

        $this->assertContains($block->icon, self::ICONS);
        $this->assertSame('html', $block->type);
        $this->assertContains($block->placement, array_map(fn (Placement $placement) => $placement->value, Placement::cases()));
        $this->assertSame(Permission::ALL->value, $block->permissions);
        $this->assertSame(TitleClass::CAT_BAR->value, $block->title_class);
        $this->assertSame(ContentClass::ROUNDFRAME->value, $block->content_class);
    }

    public function test_uses_a_different_icon_for_every_block(): void
    {
        $icons = PortalBlock::factory(6)->make()->pluck('icon');

        $this->assertSame(6, $icons->unique()->count());
        $this->assertSame([], $icons->diff(self::ICONS)->all());
    }

    public function test_type_state(): void
    {
        $this->assertSame('php', PortalBlock::factory()->type('php')->make()->type);
    }

    public function test_persists_an_active_block_shown_on_all_pages(): void
    {
        $block = PortalBlock::factory()->create()->fresh();

        $this->assertSame(1, $block->status);
        $this->assertSame(0, $block->priority);
        $this->assertSame('all', $block->areas);
    }
}
