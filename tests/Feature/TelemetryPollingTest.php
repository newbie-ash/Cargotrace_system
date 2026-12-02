<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TelemetryPollingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customer;
    protected User $otherCustomer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected Shipment $shipment;
    protected TrackingService $trackingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->trackingService = app(TrackingService::class);

        $this->admin = User::create([
            'name' => 'Admin Telemetry',
            'email' => 'admin.telemetry@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Telemetry',
            'email' => 'customer.telemetry@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'company_name' => 'PT Telemetri Ekspor',
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'company_name' => 'PT Mitra Lain',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'EVERGREEN',
            'name' => 'Evergreen Marine Corp',
            'transport_mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDJKT',
            'name' => 'Tanjung Priok',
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

        $shipmentService = app(ShipmentService::class);
        $this->shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'High-Precision Electronic Sensors',
            'expected_departure' => Carbon::now()->subDays(2),
            'expected_arrival' => Carbon::now()->addDays(12),
        ], creatorId: $this->admin->id);
    }

    protected function inertiaHeaders(array $custom = []): array
    {
        $version = (new \App\Http\Middleware\HandleInertiaRequests)->version(request());

        return array_merge([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
            'X-Inertia-Partial-Component' => 'Shipments/Show',
            'X-Inertia-Partial-Data' => 'shipment',
        ], $custom);
    }

    public function test_shipment_show_supports_inertia_partial_reload_for_live_telemetry_polling(): void
    {
        $response = $this->actingAs($this->admin)
            ->get("/shipments/{$this->shipment->id}", $this->inertiaHeaders());

        $response->assertOk()
            ->assertJsonPath('component', 'Shipments/Show')
            ->assertJsonPath('props.shipment.id', $this->shipment->id)
            ->assertJsonPath('props.shipment.shipment_number', $this->shipment->shipment_number)
            ->assertJsonMissingPath('props.locations'); // Lazy closure ensures locations catalog query is skipped during polling
    }

    public function test_customer_can_poll_own_shipment_telemetry_via_partial_reload(): void
    {
        $response = $this->actingAs($this->customer)
            ->get("/shipments/{$this->shipment->id}", $this->inertiaHeaders());

        $response->assertOk()
            ->assertJsonPath('component', 'Shipments/Show')
            ->assertJsonPath('props.shipment.id', $this->shipment->id);

        // Access to another customer's shipment must be strictly forbidden
        $this->actingAs($this->otherCustomer)
            ->get("/shipments/{$this->shipment->id}")
            ->assertForbidden();
    }

    public function test_public_tracking_endpoint_returns_live_telemetry_payload(): void
    {
        $response = $this->getJson("/track-public?tracking_number={$this->shipment->shipment_number}");

        $response->assertOk()
            ->assertJson([
                'found' => true,
                'shipment' => [
                    'shipment_number' => $this->shipment->shipment_number,
                    'current_status' => 'CREATED',
                    'is_delayed' => false,
                ],
            ])
            ->assertJsonStructure([
                'found',
                'shipment' => [
                    'shipment_number',
                    'reference_number',
                    'current_status',
                    'is_delayed',
                    'carrier',
                    'origin',
                    'destination',
                    'recent_events',
                ],
            ]);
    }

    public function test_public_tracking_endpoint_reflects_new_tracking_event_immediately(): void
    {
        $shipmentService = app(ShipmentService::class);
        $shipmentService->transitionStatus($this->shipment, 'BOOKED');
        $shipmentService->transitionStatus($this->shipment, 'PICKED_UP');

        // Advance shipment to IN_TRANSIT with a new maritime coordinate
        $this->trackingService->appendEvent($this->shipment, [
            'status' => 'IN_TRANSIT',
            'latitude' => 1.29027,
            'longitude' => 103.85195,
            'description' => 'Vessel transiting Singapore Strait fairway.',
            'occurred_at' => Carbon::now()->subHours(5),
        ], creatorId: $this->admin->id);

        $response = $this->getJson("/track-public?tracking_number={$this->shipment->shipment_number}");

        $response->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('shipment.current_status', 'IN_TRANSIT')
            ->assertJsonPath('shipment.recent_events.0.status', 'IN_TRANSIT')
            ->assertJsonMissingPath('shipment.recent_events.0.description');
    }

    public function test_public_tracking_returns_404_on_unknown_consignment(): void
    {
        $response = $this->getJson('/track-public?tracking_number=CT-UNKNOWN-9999');

        $response->assertStatus(404)
            ->assertJson([
                'found' => false,
            ]);
    }
}
