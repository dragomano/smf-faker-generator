<?php

namespace Tests\Feature\Database\Factories;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_activated_member(): void
    {
        $member = Member::factory()->create()->fresh();

        $this->assertSame(Str::slug($member->real_name, '_'), $member->member_name);
        $this->assertNotSame('', $member->real_name);
        $this->assertLessThanOrEqual(80, mb_strlen($member->member_name));
        $this->assertLessThanOrEqual(255, mb_strlen($member->real_name));
        $this->assertMatchesRegularExpression('/@example\.(com|net|org)$/', $member->email_address);

        $this->assertSame(0, $member->id_group, 'Not assigned to any group');
        $this->assertSame(0, $member->posts);
        $this->assertSame(1, $member->is_activated);
    }

    public function test_password_is_a_bcrypt_hash_of_the_login_name_and_a_fixed_salt(): void
    {
        $member = Member::factory()->create()->fresh();
        $password = Str::lower($member->member_name) . 'Sbs)2id(Pep5I!2A' . $member->member_name;

        $this->assertSame('bcrypt', password_get_info($member->passwd)['algoName']);
        $this->assertTrue(password_verify($password, $member->passwd));
    }

    public function test_password_cost_follows_the_configured_rounds(): void
    {
        $member = Member::factory()->create();

        $this->assertSame((int) config('hashing.bcrypt.rounds'), password_get_info($member->passwd)['options']['cost']);
    }

    public function test_registration_date_is_within_the_last_five_years(): void
    {
        $member = Member::factory()->create()->fresh();

        $registered = Carbon::createFromTimestamp($member->getRawOriginal('date_registered'));

        $this->assertTrue($registered->between(now()->subYears(5), now()));
    }

    public function test_birthdate_is_between_twenty_and_fifty_years_ago(): void
    {
        $member = Member::factory()->create()->fresh();

        $birthdate = Carbon::parse($member->getRawOriginal('birthdate'));

        $this->assertTrue($birthdate->between(now()->subYears(50), now()->subYears(20)));
    }

    public function test_generates_unique_login_names_display_names_and_emails(): void
    {
        $members = Member::factory(3)->create();

        foreach (['member_name', 'real_name', 'email_address'] as $column) {
            $this->assertSame(3, $members->pluck($column)->unique()->count(), "[$column] must be unique");
        }
    }

    public function test_unactivated_state(): void
    {
        $member = Member::factory()->unactivated()->create()->fresh();

        $this->assertSame(0, $member->is_activated);
    }

    public function test_password_is_not_exposed_in_serialized_data(): void
    {
        $member = Member::factory()->create()->fresh();

        $this->assertArrayNotHasKey('passwd', $member->toArray());
    }
}
