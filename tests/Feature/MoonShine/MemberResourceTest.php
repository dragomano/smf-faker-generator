<?php

namespace Tests\Feature\MoonShine;

use App\MoonShine\Resources\Forum\Member\MemberResource;
use App\Models\Member;
use App\Models\Membergroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MemberResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_field_offers_only_assignable_groups(): void
    {
        $this->createGroups();

        $response = $this->get(app(MemberResource::class)->getFormPageUrl());

        $response->assertOk();
        $this->assertSame(
            [1 => 'Administrator', 2 => 'Global Moderator', 4 => 'Newbie'],
            $this->groupOptions($response->getContent()),
        );
    }

    public function test_accepts_an_assignable_group_when_creating_a_member(): void
    {
        $this->createGroups();

        $this->storeMember(2)->assertCreated();

        $this->assertDatabaseHas('members', ['member_name' => 'John', 'id_group' => 2]);
    }

    public function test_rejects_the_moderator_group_when_creating_a_member(): void
    {
        $this->createGroups();

        $this->storeMember(Membergroup::MODERATOR)
            ->assertStatus(422)
            ->assertJsonPath('errors.id_group', [__('base.group_moderator_forbidden')]);

        $this->assertDatabaseCount('members', 0);
    }

    public function test_rejects_the_moderator_group_when_updating_a_member(): void
    {
        $this->createGroups();
        $member = Member::factory()->create(['id_group' => 2]);

        $this->updateMember($member, Membergroup::MODERATOR)
            ->assertStatus(422)
            ->assertJsonPath('errors.id_group', [__('base.group_moderator_forbidden')]);

        $this->assertDatabaseHas('members', ['id_member' => $member->id_member, 'id_group' => 2]);
    }

    private function createGroups(): void
    {
        foreach (['Administrator', 'Global Moderator', 'Moderator', 'Newbie'] as $index => $name) {
            Membergroup::factory()->create(['id_group' => $index + 1, 'group_name' => $name]);
        }
    }

    /** The options of the "Group" selector of the member form, as the browser receives them. */
    private function groupOptions(string $html): array
    {
        $this->assertSame(1, preg_match('/<select[^>]*name="id_group"[^>]*>(.*?)<\/select>/s', $html, $select));

        preg_match_all('/<option\s+value="(\d+)"[^>]*>\s*(.*?)\s*<\/option>/s', $select[1], $options, PREG_SET_ORDER);

        return array_column($options, 2, 1);
    }

    private function storeMember(int $idGroup): TestResponse
    {
        return $this->submit(
            'postJson',
            route('moonshine.crud.store', ['resourceUri' => $this->resource()->getUriKey()]),
            $idGroup,
            ['passwd' => 'secret123', 'password_repeat' => 'secret123'],
        );
    }

    private function updateMember(Member $member, int $idGroup): TestResponse
    {
        return $this->submit(
            'putJson',
            route('moonshine.crud.update', ['resourceUri' => $this->resource()->getUriKey(), 'resourceItem' => $member->id_member]),
            $idGroup,
        );
    }

    private function submit(string $method, string $url, int $idGroup, array $extra = []): TestResponse
    {
        // The create and edit forms open in modals and are submitted over AJAX
        return $this->{$method}($url, [
            'member_name' => 'John',
            'real_name' => 'John Doe',
            'email_address' => 'john@example.com',
            'id_group' => $idGroup,
            'birthdate' => '1990-01-01',
            'is_activated' => 1,
            ...$extra,
        ], ['X-Requested-With' => 'XMLHttpRequest']);
    }

    private function resource(): MemberResource
    {
        return app(MemberResource::class);
    }
}
