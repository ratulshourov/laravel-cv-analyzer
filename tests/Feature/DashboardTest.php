<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('CV screening dashboard');
    }

    public function test_health_page_renders(): void
    {
        $this->get('/health')
            ->assertOk()
            ->assertSee('Stack health');
    }
}
