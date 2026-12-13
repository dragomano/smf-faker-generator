<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\Status;
use Bugo\FontAwesome\Icon;
use Database\Seeders\PortalTagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalTagSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_thirty_active_tags(): void
    {
        $this->seed(PortalTagSeeder::class);

        $tags = DB::table('lp_tags')->get();

        $this->assertCount(30, $tags);
        $this->assertCount(30, $tags->pluck('slug')->unique());
        $this->assertSame([], $tags->where('status', '!=', Status::ACTIVE->value)->all());

        foreach ($tags as $tag) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $tag->slug);
        }
    }

    public function test_tags_get_a_font_awesome_icon(): void
    {
        $this->seed(PortalTagSeeder::class);

        $icons = Icon::collection(useOldStyle: true);

        $this->assertSame([], DB::table('lp_tags')->pluck('icon')->diff($icons)->all());
    }

    public function test_every_tag_has_a_unique_title_in_both_languages(): void
    {
        $this->seed(PortalTagSeeder::class);

        $translations = DB::table('lp_translations')->where('type', 'tag')->get();

        $this->assertSame(['english' => 30, 'russian' => 30], $translations->countBy('lang')->all());
        $this->assertSame(range(1, 30), $translations->pluck('item_id')->unique()->sort()->values()->all());

        foreach (['english', 'russian'] as $lang) {
            $titles = $translations->where('lang', $lang)->pluck('title');

            $this->assertCount(30, $titles);
            $this->assertCount(30, $titles->unique());
            $this->assertSame([], $titles->filter(fn (?string $title) => $title === null || $title === '')->all());
        }
    }
}
