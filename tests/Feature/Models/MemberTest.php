<?php

namespace Tests\Feature\Models;

use App\Models\Member;
use App\Models\Membergroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_be_created_in_the_moderator_group(): void
    {
        $this->saveExpectingRejection(Member::factory()->make(['id_group' => Membergroup::MODERATOR]));

        $this->assertDatabaseCount('members', 0);
    }

    public function test_cannot_be_moved_to_the_moderator_group(): void
    {
        $member = Member::factory()->create(['id_group' => 2]);
        $member->id_group = Membergroup::MODERATOR;

        $this->saveExpectingRejection($member);

        $this->assertDatabaseHas('members', ['id_member' => $member->id_member, 'id_group' => 2]);
    }

    private function saveExpectingRejection(Member $member): void
    {
        try {
            $member->save();
        } catch (ValidationException $e) {
            $this->assertSame(['id_group' => [__('base.group_moderator_forbidden')]], $e->errors());

            return;
        }

        $this->fail('A member must not be saved in the moderator group.');
    }
}
