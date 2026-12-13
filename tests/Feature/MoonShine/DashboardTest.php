<?php

namespace Tests\Feature\MoonShine;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_the_custom_dashboard_in_the_custom_layout(): void
    {
        $this->get(route('moonshine.index'))
            ->assertOk()
            ->assertSee('vendor/moonshine-apexcharts/apexcharts.js', false)
            ->assertSee('https://github.com/dragomano/Light-Portal', false);
    }
}
