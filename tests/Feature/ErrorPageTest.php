<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_web_route_renders_inertia_404_error_page(): void
    {
        $this->get('/halaman-yang-tidak-tersedia-404')
            ->assertStatus(404)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404)
                ->where('sessionActive', false)
            );
    }

    public function test_unauthorized_role_renders_inertia_403_error_page(): void
    {
        $customer = User::create([
            'name' => 'Customer Tester',
            'email' => 'customer.err@delixie.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get('/users')
            ->assertStatus(403)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 403)
                ->where('sessionActive', true)
            );
    }

    public function test_admin_can_end_the_session_from_a_missing_page_and_return_to_public_home(): void
    {
        $admin = User::create([
            'name' => 'Admin Tester',
            'email' => 'admin.err@delixie.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('https://localhost/halaman-admin-tidak-tersedia');

        $response->assertStatus(404)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404)
                ->where('sessionActive', true)
            );
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->post('/logout')->assertRedirect(route('landing'));
        $this->assertGuest();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('auth.user', null)
        );
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_missing_api_route_still_returns_json_404(): void
    {
        $this->getJson('/api/endpoint-tidak-ada')
            ->assertStatus(404)
            ->assertJsonStructure(['message']);
    }
}
