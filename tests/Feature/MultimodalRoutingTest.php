<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use App\Services\RoutePathService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultimodalRoutingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private Carrier $seaCarrier;
    private Carrier $airCarrier;
    private Carrier $landCarrier;
    private Location $krpus;
    private Location $uslax;
    private Location $idjkt;
    private Location $idsub;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Route Admin',
            'email' => 'route.admin@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
        $this->customer = User::create([
            'name' => 'Route Customer',
            'email' => 'route.cust@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->seaCarrier = Carrier::create(['code' => 'MAERSK', 'name' => 'Maersk', 'transport_mode' => 'SEA', 'is_active' => true]);
        $this->airCarrier = Carrier::create(['code' => 'SQCARGO', 'name' => 'SQ Cargo', 'transport_mode' => 'AIR', 'is_active' => true]);
        $this->landCarrier = Carrier::create(['code' => 'INLANDEX', 'name' => 'Inland Express', 'transport_mode' => 'LAND', 'is_active' => true]);

        $this->krpus = Location::create([
            'code' => 'KRPUS', 'name' => 'Port of Busan', 'city' => 'Busan', 'country' => 'South Korea',
            'type' => 'PORT', 'latitude' => 35.1028, 'longitude' => 129.0403, 'is_active' => true,
        ]);
        $this->uslax = Location::create([
            'code' => 'USLAX', 'name' => 'Port of Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States',
            'type' => 'PORT', 'latitude' => 33.7432, 'longitude' => -118.2673, 'is_active' => true,
        ]);
        $this->idjkt = Location::create([
            'code' => 'IDJKT', 'name' => 'Port of Tanjung Priok', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1028, 'longitude' => 106.8833, 'is_active' => true,
        ]);
        $this->idsub = Location::create([
            'code' => 'IDSUB', 'name' => 'Port of Tanjung Perak', 'city' => 'Surabaya', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -7.1994, 'longitude' => 112.7303, 'is_active' => true,
        ]);
    }

    public function test_land_shipment_is_rejected_across_oceans_like_korea_to_usa(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post('/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->landCarrier->id,
            'origin_location_id' => $this->krpus->id,
            'destination_location_id' => $this->uslax->id,
            'cargo_type' => 'Container FCL',
            'expected_departure' => now()->toDateTimeString(),
            'expected_arrival' => now()->addDays(10)->toDateTimeString(),
        ]);

        $response->assertSessionHasErrors(['carrier_id']);
    }

    public function test_api_rejects_cross_ocean_land_shipment_with_422(): void
    {
        $token = $this->admin->createToken('routing-test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/shipments', [
                'customer_id' => $this->customer->id,
                'carrier_id' => $this->landCarrier->id,
                'origin_location_id' => $this->krpus->id,
                'destination_location_id' => $this->uslax->id,
                'cargo_type' => 'Container FCL',
                'expected_departure' => now()->toDateTimeString(),
                'expected_arrival' => now()->addDays(10)->toDateTimeString(),
            ])->assertUnprocessable()->assertJsonPath('status', 'error');

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_land_shipment_succeeds_for_connected_overland_hubs_like_jakarta_to_surabaya(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post('/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->landCarrier->id,
            'origin_location_id' => $this->idjkt->id,
            'destination_location_id' => $this->idsub->id,
            'cargo_type' => 'Electronics & Tech',
            'expected_departure' => now()->toDateTimeString(),
            'expected_arrival' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                ['sku' => 'SKU-1', 'description' => 'Server Rack', 'quantity' => 2, 'weight_kg' => 50, 'volume_cbm' => 1, 'declared_value' => 1000],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_transpacific_sea_and_air_checkpoints_cross_pacific_not_eurasia(): void
    {
        $routePathService = app(RoutePathService::class);
        foreach (['SEA', 'AIR'] as $mode) {
            foreach ([0.2, 0.5, 0.8] as $fraction) {
                $pt = $routePathService->interpolateWaypoint($this->krpus, $this->uslax, $mode, $fraction);
                $crossesPacific = ($pt['lng'] >= 129.0 || $pt['lng'] <= -118.0);
                $this->assertTrue($crossesPacific, "Expected {$mode} point at {$pt['lng']} to stay over Pacific Ocean");
            }
        }

        $this->actingAs($this->admin);
        $shipment = app(ShipmentService::class)->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->seaCarrier->id,
            'origin_location_id' => $this->krpus->id,
            'destination_location_id' => $this->uslax->id,
            'cargo_type' => 'Container FCL',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(14),
        ], creatorId: $this->admin->id);

        $evt = app(TrackingService::class)->simulateNextCheckpoint($shipment);
        $this->assertTrue($evt->longitude >= 129.0 || $evt->longitude <= -118.0);
    }
}
