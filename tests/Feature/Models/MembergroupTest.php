<?php

namespace Tests\Feature\Models;

use App\Models\Membergroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembergroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignable_scope_excludes_only_the_moderator_group(): void
    {
        Membergroup::factory(4)->create();

        $this->assertSame([1, 2, 4], Membergroup::assignable()->orderBy('id_group')->pluck('id_group')->all());
        $this->assertSame(4, Membergroup::count(), 'The moderator group itself stays in the list of groups');
    }
}
