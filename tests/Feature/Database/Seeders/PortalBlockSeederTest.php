<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\Permission;
use App\Enums\Placement;
use App\Enums\Status;
use App\Models\PortalBlock;
use Bugo\FontAwesome\Icon;
use Database\Seeders\PortalBlockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalBlockSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_one_block_in_every_placement(): void
    {
        $this->seed(PortalBlockSeeder::class);

        $placements = array_map(fn (Placement $placement) => $placement->value, Placement::cases());

        $this->assertSame($placements, DB::table('lp_blocks')->orderBy('block_id')->pluck('placement')->all());
    }

    public function test_seeds_active_html_blocks_visible_to_everyone(): void
    {
        $this->seed(PortalBlockSeeder::class);

        $blocks = DB::table('lp_blocks')->get();

        $this->assertSame([], $blocks->where('type', '!=', 'html')->all());
        $this->assertSame([], $blocks->where('status', '!=', Status::ACTIVE->value)->all());
        $this->assertSame([], $blocks->where('permissions', '!=', Permission::ALL->value)->all());
        $this->assertSame([], $blocks->where('areas', '!=', 'all')->all());
        $this->assertSame([], $blocks->where('priority', '!=', 0)->all());
        $this->assertSame([], $blocks->where('title_class', '!=', 'cat_bar')->all());
        $this->assertSame([], $blocks->where('content_class', '!=', 'roundframe')->all());
    }

    public function test_blocks_get_a_font_awesome_icon(): void
    {
        $this->seed(PortalBlockSeeder::class);

        $icons = Icon::collection(useOldStyle: true);

        $this->assertSame([], DB::table('lp_blocks')->pluck('icon')->diff($icons)->all());
    }

    public function test_every_block_has_a_title_in_both_languages(): void
    {
        $this->seed(PortalBlockSeeder::class);

        foreach (PortalBlock::query()->orderBy('block_id')->get() as $block) {
            $headline = Str::headline($block->placement);

            $this->assertSame("Block {$headline} #{$block->block_id}", $block->translationFor('english')?->title);
            $this->assertSame("Блок {$headline} #{$block->block_id}", $block->translationFor('russian')?->title);
            $this->assertNotSame('', $block->translationFor('english')?->content);
            $this->assertNotSame('', $block->translationFor('russian')?->content);
        }

        $this->assertSame(12, DB::table('lp_translations')->where('type', 'block')->count());
    }
}
