<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckpointSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Ops',
            'email' => 'admin.sim@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->operator = User::create([
            'name' => 'Operator Ops',
            'email' => 'operator.sim@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Client',
            'email' => 'customer.sim@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'MSC',
            'name' => 'Mediterranean Shipping Company',
            'transport_mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDJKT',
            'name' => 'Port of Tanjung Priok',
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
            'latitude' => 1.29027,
            'longitude' => 103.851959,
            'is_active' => true,
        ]);

        $shipmentService = app(ShipmentService::class);
        $this->shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Container High-Value',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
            'reference_number' => 'PO-SIM-2026',
        ], creatorId: $this->admin->id);
    }

    public function test_guest_and_customer_cannot_trigger_checkpoint_simulation(): void
    {
        // Guest redirected
        $this->post("/shipments/{$this->shipment->id}/simulate-checkpoint")
            ->assertRedirect('/login');

        // Customer forbidden (403)
        $this->actingAs($this->customer);
        $this->post("/shipments/{$this->shipment->id}/simulate-checkpoint")
            ->assertForbidden();
    }

    public function test_operator_and_admin_can_simulate_next_waypoint(): void
    {
        $this->actingAs($this->operator);

        $initialEventCount = $this->shipment->trackingEvents()->count();

        $response = $this->post("/shipments/{$this->shipment->id}/simulate-checkpoint");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->shipment->refresh();
        $this->assertEquals($initialEventCount + 1, $this->shipment->trackingEvents()->count());
        $this->assertNotNull($this->shipment->current_lat);
        $this->assertNotNull($this->shipment->current_lng);

        // Audit log created for the simulation event
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'tracking_event.appended',
        ]);
    }

    public function test_simulation_locks_at_delivered_terminal_status(): void
    {
        $this->actingAs($this->admin);

        // Simulate multiple times to reach DELIVERED
        for ($i = 0; $i < 6; $i++) {
            $this->post("/shipments/{$this->shipment->id}/simulate-checkpoint");
            $this->shipment->refresh();
            if ($this->shipment->current_status === 'DELIVERED') {
                break;
            }
        }

        $this->assertEquals('DELIVERED', $this->shipment->current_status);
        $this->assertNotNull($this->shipment->actual_arrival);

        // Further simulation on terminal state must return error session flash without throwing 500
        $response = $this->post("/shipments/{$this->shipment->id}/simulate-checkpoint");
        $response->assertSessionHas('error');
    }
}
