<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_redirects_to_reports_page(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/relatorios-remessas');
    }

    public function test_reports_page_returns_a_successful_response(): void
    {
        $response = $this->get('/relatorios-remessas');

        $response->assertOk();
        $response->assertSee('reports-app');
    }
}
