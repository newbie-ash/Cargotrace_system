<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('127.0.0.1');

        $this->admin = User::create([
            'name' => 'Sec Admin',
            'email' => 'admin.sec@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);
    }

    public function test_security_headers_are_present_in_responses(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_xss_scripts_are_stripped_from_input_by_sanitizing_middleware(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'code' => 'XSS_TEST',
            'name' => '<script>alert("Hacked")</script>Pacific Star Lines',
            'transport_mode' => 'SEA',
            'contact_email' => 'safe@carrier.com',
        ];

        $response = $this->post('/carriers', $payload);
        $response->assertRedirect('/carriers');

        // Verify the <script> tags were completely stripped and harmless
        $this->assertDatabaseHas('carriers', [
            'code' => 'XSS_TEST',
            'name' => 'alert("Hacked")Pacific Star Lines',
        ]);

        $this->assertDatabaseMissing('carriers', [
            'name' => '<script>alert("Hacked")</script>Pacific Star Lines',
        ]);
    }

    public function test_web_login_rate_limiting_locks_out_brute_force(): void
    {
        // 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', [
                'email' => 'admin.sec@cargotrace.app',
                'password' => 'wrong-password',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // 6th attempt must trigger rate limiter lockout
        $blockedResponse = $this->post('/login', [
            'email' => 'admin.sec@cargotrace.app',
            'password' => 'wrong-password',
        ]);

        $blockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
    }

    public function test_api_auth_token_rate_limiting_returns_429(): void
    {
        // 5 failed API attempts
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/token', [
                'email' => 'admin.sec@cargotrace.app',
                'password' => 'wrong-password',
            ]);
        }

        // 6th attempt must return 429 Too Many Requests
        $response = $this->postJson('/api/v1/auth/token', [
            'email' => 'admin.sec@cargotrace.app',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(429)
            ->assertJsonPath('status', 'error');
    }

    public function test_mock_sso_endpoint_is_blocked_in_non_local_environments(): void
    {
        // Testing environment is 'testing', not 'local'
        $response = $this->get('/auth/google');
        $response->assertStatus(404);
    }

    public function test_open_redirect_is_rejected_on_login(): void
    {
        // Attempt external open redirect via ?intended=https://evil.com
        $this->get('/login?intended=https://evil.com');
        $this->assertNull(session('url.intended'));

        // Protocol-relative URL //evil.com must also be rejected
        $this->get('/login?intended=//evil.com');
        $this->assertNull(session('url.intended'));

        // Valid internal relative path is allowed
        $this->get('/login?intended=/shipments');
        $this->assertEquals('/shipments', session('url.intended'));
    }

    public function test_csv_formula_injection_is_sanitized_with_single_quote(): void
    {
        $this->actingAs($this->admin);

        $origin = \App\Models\Location::create([
            'code' => 'SEC-ORG',
            'name' => 'Origin Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ]);

        $destination = \App\Models\Location::create([
            'code' => 'SEC-DST',
            'name' => 'Dest Port',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.2,
            'longitude' => 103.8,
        ]);

        $carrier = Carrier::create([
            'code' => 'SEC-CAR',
            'name' => 'Carrier Sec',
            'transport_mode' => 'SEA',
            'contact_email' => 'sec@carrier.com',
        ]);

        $shipment = \App\Models\Shipment::create([
            'shipment_number' => 'SHP-SEC-001',
            'customer_id' => $this->admin->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'current_status' => 'BOOKED',
            'cargo_type' => '=CMD|"/C calc"!A0', // Dangerous formula in cargo_type
            'total_weight_kg' => 100,
            'total_volume_cbm' => 2,
            'expected_departure' => now()->toDateString(),
            'expected_arrival' => now()->addDays(5)->toDateString(),
            'estimated_arrival' => now()->addDays(5)->toDateString(),
            'created_by' => $this->admin->id,
        ]);

        \App\Models\ShipmentItem::create([
            'shipment_id' => $shipment->id,
            'sku' => '+SUM(A1:A10)', // Dangerous formula in SKU
            'description' => '@cmd|\'/C calc\'!A0', // Dangerous formula in description
            'quantity' => 10,
            'weight_kg' => 100,
            'volume_cbm' => 2,
            'declared_value' => 500,
        ]);

        // Test main export
        $exportResponse = $this->get('/shipments/export');
        $exportResponse->assertStatus(200);
        $exportContent = $exportResponse->streamedContent();

        // Formula indicator must be prefixed with single quote
        $this->assertStringContainsString("'=CMD|", $exportContent);

        // Test manifest export
        $manifestResponse = $this->get("/shipments/{$shipment->id}/export-manifest");
        $manifestResponse->assertStatus(200);
        $manifestContent = $manifestResponse->streamedContent();

        $this->assertStringContainsString("'+SUM(A1:A10)", $manifestContent);
        $this->assertStringContainsString("'@cmd|", $manifestContent);
    }

    public function test_system_settings_are_cached_and_invalidated_on_change(): void
    {
        \Illuminate\Support\Facades\Cache::flush();

        // 1. Set initial setting
        \App\Models\SystemSetting::set('platform_alert', 'System operational', 'string');
        $this->assertEquals('System operational', \App\Models\SystemSetting::get('platform_alert'));

        // 2. Direct DB update without set() does not alter cache until invalidated
        \Illuminate\Support\Facades\DB::table('system_settings')
            ->where('key', 'platform_alert')
            ->update(['value' => 'Sneaky DB Update']);

        // Cache must still return the cached value
        $this->assertEquals('System operational', \App\Models\SystemSetting::get('platform_alert'));

        // 3. Official set() invalidates cache immediately
        \App\Models\SystemSetting::set('platform_alert', 'Maintenance upcoming', 'string');
        $this->assertEquals('Maintenance upcoming', \App\Models\SystemSetting::get('platform_alert'));
    }

    public function test_maintenance_mode_triggers_from_cached_system_setting(): void
    {
        \Illuminate\Support\Facades\Cache::flush();

        \App\Models\SystemSetting::set('maintenance_mode', true, 'boolean');

        $response = $this->get('/');
        $response->assertRedirect('/maintenance');

        // Turn off
        \App\Models\SystemSetting::set('maintenance_mode', false, 'boolean');

        $responseLive = $this->get('/');
        $responseLive->assertStatus(200);
    }
}
