<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MissionControlActionQueueTest extends TestCase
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
            'email' => 'admin.ops@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->operator = User::create([
            'name' => 'Field Operator',
            'email' => 'operator.field@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $this->customer = User::create([
            'name' => 'Customer B2B',
            'email' => 'customer.b2b@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'company_name' => 'Global Logistics BV',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'MAERSK',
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
            'latitude' => -6.10,
            'longitude' => 106.88,
        ]);

        $this->destination = Location::create([
            'code' => 'SGSIN',
            'name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.28,
            'longitude' => 103.85,
        ]);

        $shipmentService = app(ShipmentService::class);
        $this->shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Industrial Machinery',
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
        ], creatorId: $this->admin->id);
    }

    public function test_operator_dashboard_renders_action_queue_with_pending_exceptions(): void
    {
        $exception = ShipmentException::create([
            'shipment_id' => $this->shipment->id,
            'reported_by' => $this->admin->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => 'OPEN',
            'description' => 'Fumigation certification discrepancy requiring physical inspection.',
            'detected_at' => now(),
        ]);

        $this->actingAs($this->operator)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Index')
                ->has('stats.pending_exceptions', 1)
                ->where('stats.pending_exceptions.0.id', $exception->id)
                ->where('stats.pending_exceptions.0.exception_type', 'CUSTOMS_HOLD')
                ->where('stats.pending_exceptions.0.severity', 'HIGH')
                ->has('stats.locations_catalog')
            );
    }

    public function test_operator_can_resolve_incident_exception_with_audit_log(): void
    {
        $exception = ShipmentException::create([
            'shipment_id' => $this->shipment->id,
            'reported_by' => $this->admin->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => 'OPEN',
            'description' => 'Discrepancy inspection in progress.',
            'detected_at' => now(),
        ]);

        $this->actingAs($this->operator)
            ->post("/exceptions/{$exception->id}/resolve", [
                'resolution_notes' => 'Fumigation documents re-verified and customs cleared.',
            ])
            ->assertRedirect();

        $exception->refresh();
        $this->assertEquals('RESOLVED', $exception->status);
        $this->assertEquals('Fumigation documents re-verified and customs cleared.', $exception->resolution_notes);
        $this->assertEquals($this->operator->id, $exception->resolved_by);
        $this->assertNotNull($exception->resolved_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exception.resolved',
            'auditable_type' => ShipmentException::class,
            'auditable_id' => $exception->id,
            'user_id' => $this->operator->id,
        ]);
    }

    public function test_customer_cannot_resolve_incident_exceptions(): void
    {
        $exception = ShipmentException::create([
            'shipment_id' => $this->shipment->id,
            'reported_by' => $this->admin->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => 'OPEN',
            'description' => 'Restricted clearance.',
            'detected_at' => now(),
        ]);

        $this->actingAs($this->customer)
            ->post("/exceptions/{$exception->id}/resolve", [
                'resolution_notes' => 'Attempting unauthorized bypass.',
            ])
            ->assertForbidden();
    }

    public function test_operator_can_append_quick_checkpoint_from_dashboard(): void
    {
        app(ShipmentService::class)->transitionStatus($this->shipment, 'BOOKED');

        $this->actingAs($this->operator)
            ->post("/shipments/{$this->shipment->id}/tracking", [
                'location_id' => $this->origin->id,
                'status' => 'PICKED_UP',
                'event_type' => 'NORMAL',
                'occurred_at' => now()->toIso8601String(),
                'latitude' => -6.10,
                'longitude' => 106.88,
                'description' => 'Kapal memuat kontainer di Tanjung Priok.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $this->shipment->id,
            'status' => 'PICKED_UP',
            'created_by' => $this->operator->id,
        ]);
    }
}
