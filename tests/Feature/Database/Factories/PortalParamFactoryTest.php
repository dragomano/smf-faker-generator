<?php

namespace Tests\Feature\Database\Factories;

use App\Models\PortalParam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalParamFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_empty_by_default(): void
    {
        $param = PortalParam::factory()->make();

        $this->assertSame('', $param->name);
        $this->assertSame('', $param->value);
    }

    public function test_stores_a_parameter_of_an_item(): void
    {
        $param = PortalParam::factory()
            ->create(['item_id' => 5, 'type' => 'page', 'name' => 'allow_comments', 'value' => '1'])
            ->fresh();

        $this->assertSame(5, $param->item_id);
        $this->assertSame('page', $param->type);
        $this->assertSame('allow_comments', $param->name);
        $this->assertSame('1', $param->value);
    }
}
