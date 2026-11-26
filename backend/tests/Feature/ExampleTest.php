<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_guest_can_open_the_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }

    public function test_dashboard_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
