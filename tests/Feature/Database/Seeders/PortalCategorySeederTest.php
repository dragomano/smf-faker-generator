<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\Status;
use Bugo\FontAwesome\Icon;
use Database\Seeders\PortalCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalCategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_ten_active_root_categories(): void
    {
        $this->seed(PortalCategorySeeder::class);

        $categories = DB::table('lp_categories')->get();

        $this->assertCount(10, $categories);
        $this->assertCount(10, $categories->pluck('slug')->unique());
        $this->assertSame([], $categories->where('parent_id', '!=', 0)->all());
        $this->assertSame([], $categories->where('priority', '!=', 0)->all());
        $this->assertSame([], $categories->where('status', '!=', Status::ACTIVE->value)->all());

        foreach ($categories as $category) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $category->slug);
        }
    }

    public function test_categories_get_a_font_awesome_icon(): void
    {
        $this->seed(PortalCategorySeeder::class);

        $icons = Icon::collection(useOldStyle: true);

        $this->assertSame([], DB::table('lp_categories')->pluck('icon')->diff($icons)->all());
    }

    public function test_every_category_has_a_title_and_description_in_both_languages(): void
    {
        $this->seed(PortalCategorySeeder::class);

        $translations = DB::table('lp_translations')->where('type', 'category')->get();

        $this->assertSame(['english' => 10, 'russian' => 10], $translations->countBy('lang')->all());
        $this->assertSame(range(1, 10), $translations->pluck('item_id')->unique()->sort()->values()->all());

        foreach ($translations as $translation) {
            $this->assertNotSame('', $translation->title);
            $this->assertNotSame('', $translation->description);
            $this->assertLessThanOrEqual(500, mb_strlen($translation->description));
        }

        $this->assertCount(10, $translations->where('lang', 'english')->pluck('title')->unique());
        $this->assertCount(10, $translations->where('lang', 'russian')->pluck('title')->unique());
    }
}
