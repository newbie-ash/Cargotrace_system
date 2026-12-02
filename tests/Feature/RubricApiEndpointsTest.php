<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RubricApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Rubric',
            'email' => 'admin.rubric@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->operator = User::create([
            'name' => 'Operator Rubric',
            'email' => 'operator.rubric@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'operator',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Rubric',
            'email' => 'customer.rubric@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'company_name' => 'PT Rubric Logistik',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'EVERGREEN',
            'name' => 'Evergreen Marine Corp',
            'transport_mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDJKT',
            'name' => 'Tanjung Priok Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1028,
            'longitude' => 106.8833,
        ]);

        $this->destination = Location::create([
            'code' => 'NLRTM',
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'type' => 'PORT',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
        ]);
    }

    public function test_auth_rubric_endpoints_register_login_user_logout(): void
    {
        // 1. POST /api/register
        $regResponse = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'email' => 'new.customer@cargotrace.app',
            'password' => 'secret12345',
            'company_name' => 'PT Global Maju',
        ]);

        $regResponse->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email', 'name']]]);

        // 2. POST /api/login
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'new.customer@cargotrace.app',
            'password' => 'secret12345',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $token = $loginResponse->json('data.token');

        // 3. GET /api/user
        $userResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user');

        $userResponse->assertStatus(200)
            ->assertJsonPath('data.email', 'new.customer@cargotrace.app');

        // 4. POST /api/logout
        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $logoutResponse->assertStatus(200);

        // Clear resolved guard in test runner
        $this->app['auth']->forgetGuards();

        // 5. Subsequent access returns 401
        $unauthResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user');

        $unauthResponse->assertStatus(401);
    }

    public function test_carriers_and_locations_crud_endpoints(): void
    {
        $token = $this->admin->createToken('admin-test')->plainTextToken;

        // POST /api/carriers
        $newCarrier = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/carriers', [
                'code' => 'HAPAG',
                'name' => 'Hapag-Lloyd AG',
                'transport_mode' => 'SEA',
            ]);

        $newCarrier->assertStatus(201)
            ->assertJsonPath('data.code', 'HAPAG');

        // GET /api/carriers
        $listCarriers = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/carriers');

        $listCarriers->assertStatus(200)
            ->assertJsonFragment(['code' => 'HAPAG']);

        // POST /api/locations
        $newLocation = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/locations', [
                'code' => 'SGSIN',
                'name' => 'Port of Singapore',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'type' => 'PORT',
                'latitude' => 1.29027,
                'longitude' => 103.851959,
            ]);

        $newLocation->assertStatus(201)
            ->assertJsonPath('data.code', 'SGSIN');

        // GET /api/locations
        $listLocations = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/locations');

        $listLocations->assertStatus(200)
            ->assertJsonFragment(['code' => 'SGSIN']);
    }

    public function test_shipments_crud_lifecycle_and_tracking_endpoints(): void
    {
        $token = $this->operator->createToken('operator-test')->plainTextToken;

        // 1. POST /api/shipments
        $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/shipments', [
                'customer_id' => $this->customer->id,
                'carrier_id' => $this->carrier->id,
                'origin_location_id' => $this->origin->id,
                'destination_location_id' => $this->destination->id,
                'cargo_type' => 'Garment Commodities',
                'expected_departure' => now()->addDays(1)->toDateTimeString(),
                'expected_arrival' => now()->addDays(15)->toDateTimeString(),
            ]);

        $createResponse->assertStatus(201);
        $shipmentId = $createResponse->json('data.id');
        $shipmentNumber = $createResponse->json('data.shipment_number');

        // 2. GET /api/shipments/{id}
        $showResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/shipments/{$shipmentId}");

        $showResponse->assertStatus(200)
            ->assertJsonPath('data.shipment_number', $shipmentNumber);

        // 3. PATCH /api/shipments/{id}
        $patchResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/shipments/{$shipmentId}", [
                'cargo_type' => 'High-Grade Garment Commodities',
            ]);

        $patchResponse->assertStatus(200)
            ->assertJsonPath('data.cargo_type', 'High-Grade Garment Commodities');

        // Advance status to PICKED_UP so IN_TRANSIT is valid
        Shipment::where('id', $shipmentId)->update(['current_status' => 'PICKED_UP']);

        // 4. POST /api/shipments/{id}/tracking
        $trackResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/shipments/{$shipmentId}/tracking", [
                'status' => 'IN_TRANSIT',
                'location_id' => $this->origin->id,
                'latitude' => -6.05,
                'longitude' => 106.90,
                'occurred_at' => now()->addDays(2)->toDateTimeString(),
                'event_type' => 'NORMAL',
                'description' => 'Vessel departed harbour waters.',
            ]);

        $trackResponse->assertStatus(201)
            ->assertJsonPath('data.status', 'IN_TRANSIT');

        // 5. GET /api/shipments/{id}/tracking
        $listTrack = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/shipments/{$shipmentId}/tracking");

        $listTrack->assertStatus(200)
            ->assertJsonFragment(['status' => 'IN_TRANSIT']);

        // 6. POST /api/shipments/{id}/exceptions
        $excResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/shipments/{$shipmentId}/exceptions", [
                'exception_type' => 'WEATHER_DELAY',
                'severity' => 'HIGH',
                'description' => 'Tropical storm in Sunda Strait requiring anchor.',
            ]);

        $excResponse->assertStatus(201)
            ->assertJsonPath('data.exception_type', 'WEATHER_DELAY');

        $exceptionId = $excResponse->json('data.id');

        // 7. GET /api/shipments/{id}/exceptions
        $listExc = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/shipments/{$shipmentId}/exceptions");

        $listExc->assertStatus(200)
            ->assertJsonFragment(['exception_type' => 'WEATHER_DELAY']);

        // 8. PATCH /api/exceptions/{id}
        $resolveResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/exceptions/{$exceptionId}", [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Storm cleared, vessel resumed voyage at 18 knots.',
            ]);

        $resolveResponse->assertStatus(200)
            ->assertJsonPath('data.status', 'RESOLVED')
            ->assertJsonPath('data.resolution_notes', 'Storm cleared, vessel resumed voyage at 18 knots.');

        // 9. Active in-transit shipments cannot be cancelled.
        $deleteResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/shipments/{$shipmentId}");

        $deleteResponse->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('shipments', [
            'id' => $shipmentId,
            'current_status' => 'IN_TRANSIT',
        ]);
    }

    public function test_api_can_cancel_created_shipment_and_cannot_edit_terminal_status(): void
    {
        $shipment = app(\App\Services\ShipmentService::class)->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Test cargo',
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(3),
        ], creatorId: $this->operator->id);

        $token = $this->operator->createToken('cancel-test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/shipments/{$shipment->id}")
            ->assertOk()->assertJsonPath('status', 'success');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'Changed cargo'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'current_status' => 'CANCELLED',
            'cargo_type' => 'Test cargo',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_id' => $shipment->id,
            'action' => 'shipment.status_changed',
        ]);
    }
}
