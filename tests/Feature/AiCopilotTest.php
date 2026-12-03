<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiCopilotTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customerA;
    protected User $customerB;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['services.gemini.api_key' => null]);

        $this->admin = User::create([
            'name' => 'Admin Logistics',
            'email' => 'admin.copilot@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->customerA = User::create([
            'name' => 'PT Surya Samudra',
            'email' => 'customer.a@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'company_name' => 'PT Surya Samudra Logistik',
        ]);

        $this->customerB = User::create([
            'name' => 'Global Pharma Inc',
            'email' => 'customer.b@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'company_name' => 'Global Pharma Inc',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'MSK',
            'name' => 'A.P. Moller - Maersk Line',
            'transport_mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDJKT',
            'name' => 'Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'code' => 'SGSIN',
            'name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.2902,
            'longitude' => 103.8519,
            'is_active' => true,
        ]);
    }

    public function test_guest_can_query_copilot_on_landing_page_without_authentication(): void
    {
        $response = $this->postJson('/copilot/query', [
            'query' => 'Halo Fixie, apa saja fitur utama Delixie?',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'reply',
                'suggestions',
            ]);

        $this->assertStringContainsString('Fixie', $response->json('reply'));
    }

    public function test_authenticated_user_receives_copilot_overview_summary(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson('/copilot/query', [
            'query' => 'Ringkasan Operasional Hari Ini',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'reply',
                'suggestions',
            ]);

        $this->assertStringContainsString('CargoTrace AI Copilot', $response->json('reply'));
    }

    public function test_querying_specific_shipment_number_returns_detailed_metadata(): void
    {
        $this->actingAs($this->admin);

        $shipmentService = app(ShipmentService::class);
        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Electronic Microchips',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ], creatorId: $this->admin->id);

        $response = $this->postJson('/copilot/query', [
            'query' => "Tolong lacak status {$shipment->shipment_number}",
        ]);

        $response->assertOk()
            ->assertJson([
                'related_shipment_id' => $shipment->id,
            ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString($shipment->shipment_number, $reply);
        $this->assertStringContainsString('Maersk', $reply);
        $this->assertStringContainsString('IDJKT', $reply);
    }

    public function test_customer_isolation_customer_b_cannot_inspect_customer_a_shipment_via_copilot(): void
    {
        $shipmentService = app(ShipmentService::class);
        $shipmentA = $shipmentService->createShipment([
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Confidential High Value Goods',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ], creatorId: $this->admin->id);

        // Acting as Customer B
        $this->actingAs($this->customerB);

        $response = $this->postJson('/copilot/query', [
            'query' => "Lacak {$shipmentA->shipment_number}",
        ]);

        $response->assertOk();
        // Should not expose customer A's shipment details or ID
        $this->assertNull($response->json('related_shipment_id'));
        $this->assertStringNotContainsString('Confidential High Value Goods', $response->json('reply'));
    }

    public function test_delay_inquiry_identifies_delayed_shipments(): void
    {
        $this->actingAs($this->admin);

        $shipmentService = app(ShipmentService::class);
        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Perishable Produce',
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->subDay(),
        ], creatorId: $this->admin->id);

        $shipment->update([
            'is_delayed' => true,
            'delay_duration_hours' => 14,
        ]);

        $response = $this->postJson('/copilot/query', [
            'query' => 'Apakah ada kargo yang delay atau terlambat?',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('Kargo Terlambat', $reply);
        $this->assertStringContainsString($shipment->shipment_number, $reply);
        $this->assertStringContainsString('+14', $reply);
    }

    public function test_weather_inquiry_points_to_checkpoint_data(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson('/copilot/query', [
            'query' => 'Bagaimana kondisi cuaca dan angin rute pelayaran maritim?',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('pilih checkpoint', $reply);
        $this->assertStringNotContainsString('Selat Malaka', $reply);
    }

    public function test_gemini_api_integration_returns_live_ai_response_when_successful(): void
    {
        $this->actingAs($this->admin);

        config(['services.gemini.api_key' => 'test-key']);
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => "Halo! Berdasarkan telemetri, armada Maersk sedang melintasi Selat Malaka sesuai jadwal.\nSUGGESTIONS: Status Kargo | Analisis Cuaca | Hubungi Operator"]
                            ]
                        ]
                    ]
                ]
            ], 200),
        ]);

        $response = $this->postJson('/copilot/query', [
            'query' => 'Dimana posisi armada saya saat ini?',
        ]);

        $response->assertOk()
            ->assertJson([
                'provider' => 'gemini',
                'reply' => "Halo! Berdasarkan telemetri, armada Maersk sedang melintasi Selat Malaka sesuai jadwal.",
                'suggestions' => ['Status Kargo', 'Analisis Cuaca', 'Hubungi Operator'],
            ]);
    }

    public function test_gemini_api_failure_gracefully_falls_back_to_local_heuristic(): void
    {
        $this->actingAs($this->admin);

        config(['services.gemini.api_key' => 'test-key']);
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Service Unavailable']
            ], 503),
        ]);

        $response = $this->postJson('/copilot/query', [
            'query' => 'Ringkasan Operasional Hari Ini',
        ]);

        $response->assertOk();
        $this->assertNull($response->json('provider'));
        $this->assertStringContainsString('CargoTrace AI Copilot', $response->json('reply'));
    }
}
