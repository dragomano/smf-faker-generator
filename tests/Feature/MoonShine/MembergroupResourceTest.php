<?php

namespace Tests\Feature\MoonShine;

use App\MoonShine\Resources\Forum\Membergroup\MembergroupResource;
use App\Models\Membergroup;
use Database\Seeders\MembergroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembergroupResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_the_moderator_group(): void
    {
        $this->seed(MembergroupSeeder::class);

        // The table of the groups page takes its rows from this endpoint
        $groups = $this->getJson(route('moonshine.crud.index', ['resourceUri' => app(MembergroupResource::class)->getUriKey()]))
            ->assertOk()
            ->json('data');

        $names = array_column($groups, 'group_name', 'id_group');

        $this->assertSame('Moderator', $names[Membergroup::MODERATOR] ?? null);
    }

    public function test_cannot_delete_the_moderator_group(): void
    {
        Membergroup::factory()->create(['id_group' => Membergroup::MODERATOR]);

        $this->deleteJson(route('moonshine.crud.destroy', [
            'resourceUri' => app(MembergroupResource::class)->getUriKey(),
            'resourceItem' => Membergroup::MODERATOR,
        ]))->assertForbidden();

        $this->assertDatabaseHas('membergroups', ['id_group' => Membergroup::MODERATOR]);
    }

    public function test_rejects_bulk_deletion_that_includes_the_moderator_group(): void
    {
        Membergroup::factory()->create(['id_group' => Membergroup::MODERATOR]);
        $group = Membergroup::factory()->create();

        $this->deleteJson(route('moonshine.crud.massDelete', [
            'resourceUri' => app(MembergroupResource::class)->getUriKey(),
        ]), ['ids' => [$group->getKey(), Membergroup::MODERATOR]])->assertForbidden();

        $this->assertDatabaseHas('membergroups', ['id_group' => Membergroup::MODERATOR]);
        $this->assertModelExists($group);
    }

    public function test_can_bulk_delete_other_groups(): void
    {
        Membergroup::factory()->create(['id_group' => Membergroup::MODERATOR]);
        $groups = Membergroup::factory()->count(2)->create();

        $this->deleteJson(route('moonshine.crud.massDelete', [
            'resourceUri' => app(MembergroupResource::class)->getUriKey(),
        ]), ['ids' => $groups->modelKeys()])->assertOk();

        foreach ($groups as $group) {
            $this->assertModelMissing($group);
        }
        $this->assertDatabaseHas('membergroups', ['id_group' => Membergroup::MODERATOR]);
    }
}
