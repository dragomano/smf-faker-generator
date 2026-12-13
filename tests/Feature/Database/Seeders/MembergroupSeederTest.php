<?php

namespace Tests\Feature\Database\Seeders;

use Database\Seeders\MembergroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MembergroupSeederTest extends TestCase
{
    use RefreshDatabase;

    /** Groups created by the SMF installer, in the order SMF assigns their ids. */
    private const DEFAULT_GROUPS = [
        'Administrator',
        'Global Moderator',
        'Moderator',
        'Newbie',
        'Jr. Member',
        'Full Member',
        'Sr. Member',
        'Hero Member',
    ];

    public function test_seeds_the_default_groups_with_the_ids_smf_expects(): void
    {
        $this->seed(MembergroupSeeder::class);

        $groups = DB::table('membergroups')->orderBy('id_group')->limit(8)->get();

        $this->assertSame(self::DEFAULT_GROUPS, $groups->pluck('group_name')->all());
        $this->assertSame(range(1, 8), $groups->pluck('id_group')->all());
    }

    public function test_staff_groups_are_not_post_based(): void
    {
        $this->seed(MembergroupSeeder::class);

        $groups = DB::table('membergroups')->whereIn('id_group', [1, 2, 3])->get()->keyBy('id_group');

        $this->assertSame([-1, -1, -1], $groups->sortKeys()->values()->pluck('min_posts')->all());
        $this->assertSame(1, $groups[1]->group_type, 'Administrators are a protected group');
        $this->assertSame(0, $groups[2]->group_type);
        $this->assertSame(0, $groups[3]->group_type);
        $this->assertSame('#FF0000', $groups[1]->online_color);
        $this->assertSame('#0000FF', $groups[2]->online_color);
        $this->assertSame('5#iconadmin.png', $groups[1]->icons);
        $this->assertSame('5#icongmod.png', $groups[2]->icons);
    }

    public function test_post_based_groups_promote_members_by_their_post_count(): void
    {
        $this->seed(MembergroupSeeder::class);

        $groups = DB::table('membergroups')->whereBetween('id_group', [4, 8])->orderBy('id_group')->get();

        $this->assertSame([0, 50, 100, 250, 500], $groups->pluck('min_posts')->all());
        $this->assertSame([], $groups->where('group_type', '!=', 0)->all());
        $this->assertSame(['1#icon.png', '2#icon.png', '3#icon.png', '4#icon.png', '5#icon.png'], $groups->pluck('icons')->all());
    }

    public function test_default_groups_have_no_description(): void
    {
        $this->seed(MembergroupSeeder::class);

        $this->assertSame(0, DB::table('membergroups')->whereBetween('id_group', [1, 8])->where('description', '!=', '')->count());
    }

    public function test_seeds_ten_more_uniquely_named_groups(): void
    {
        $this->seed(MembergroupSeeder::class);

        $this->assertSame(18, DB::table('membergroups')->count());

        $extra = DB::table('membergroups')->where('id_group', '>', 8)->get();

        $this->assertCount(10, $extra);
        $this->assertSame(10, $extra->pluck('group_name')->unique()->count());
        $this->assertSame(10, $extra->pluck('online_color')->unique()->count());
        $this->assertSame([], $extra->where('description', '')->all());
        $this->assertSame([], $extra->where('icons', '!=', '1#icon.png')->all());
        $this->assertSame([], $extra->where('min_posts', '!=', -1)->all());
    }
}
