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
}
