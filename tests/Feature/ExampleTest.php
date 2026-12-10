<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FEATURE: LANDING-PAGE (not counted) | OWNER: Adiyat Shaik
 */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_returns_200_for_guest_with_login_and_register_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('Hire for skills,')
            ->assertDontSee(route('dashboard'), false);
    }

    public function test_landing_page_shows_dashboard_link_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200)
            ->assertSee(route('dashboard'), false)
            ->assertDontSee(route('login'), false)
            ->assertDontSee(route('register'), false);
    }
}
