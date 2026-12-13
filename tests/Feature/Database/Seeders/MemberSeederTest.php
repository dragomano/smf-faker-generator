<?php

namespace Tests\Feature\Database\Seeders;

use Database\Seeders\MemberSeeder;
use Database\Seeders\MembergroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_the_admin_account(): void
    {
        $this->seedMembers();

        $admin = DB::table('members')->where('member_name', 'Test')->first();

        $this->assertNotNull($admin);
        $this->assertSame(1, $admin->id_member, 'The first member of a forum is its admin');
        $this->assertSame('Test', $admin->real_name);
        $this->assertSame('admin@test.com', $admin->email_address);
        $this->assertSame(1, $admin->id_group, 'Administrators');
        $this->assertSame(1, $admin->is_activated);
        $this->assertTrue(password_verify(Str::lower('Test') . 'test', $admin->passwd), 'The admin must log in with the "test" password');
        $this->assertEqualsWithDelta(now()->getTimestamp(), $admin->date_registered, 60);
    }

    public function test_seeds_fifty_members_of_the_regular_groups(): void
    {
        $this->seedMembers();

        $members = DB::table('members')->where('member_name', '!=', 'Test')->get();

        $this->assertCount(50, $members);

        // Generated members never get the administrator, global moderator or moderator groups
        $regularGroups = DB::table('membergroups')->whereNotIn('id_group', [1, 2, 3])->pluck('id_group')->all();

        $this->assertSame([], $members->pluck('id_group')->unique()->diff($regularGroups)->values()->all());
        $this->assertSame([], $members->where('is_activated', '!=', 1)->all());

        foreach (['member_name', 'real_name', 'email_address'] as $column) {
            $this->assertCount(50, $members->pluck($column)->unique(), "[$column] must be unique");
        }
    }

    private function seedMembers(): void
    {
        $this->seed(MembergroupSeeder::class);
        $this->seed(MemberSeeder::class);
    }
}
