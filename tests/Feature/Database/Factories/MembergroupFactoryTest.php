<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Membergroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembergroupFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_membergroup_with_smf_defaults(): void
    {
        $group = Membergroup::factory()->create()->fresh();

        $this->assertMatchesRegularExpression('/^[\p{L} .\-]+$/u', $group->group_name);
        $this->assertLessThanOrEqual(80, mb_strlen($group->group_name));
        $this->assertNotSame('', $group->description);
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $group->online_color);
        $this->assertSame('1#icon.png', $group->icons);

        $this->assertSame(-1, $group->min_posts, 'Not a post based group');
        $this->assertSame(0, $group->max_messages);
        $this->assertSame(0, $group->group_type, 'Regular group');
        $this->assertSame(0, $group->hidden);
        $this->assertSame(-2, $group->id_parent);
    }

    public function test_generates_unique_names_and_colors(): void
    {
        $groups = Membergroup::factory(10)->create();

        $this->assertSame(10, $groups->pluck('group_name')->unique()->count());
        $this->assertSame(10, $groups->pluck('online_color')->unique()->count());
    }
}
