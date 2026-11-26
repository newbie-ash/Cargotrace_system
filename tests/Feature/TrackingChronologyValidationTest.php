<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\TrackingService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingChronologyValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $operator;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected TrackingService $trackingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->trackingService = app(TrackingService::class);

        $this->customer = User::create([
            'name' => 'PT Global Logistik Prima',
            'email' => 'client@globallog.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $this->operator = User::create([
            'name' => 'Port Operator Tanjung Priok',
            'email' => 'operator@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'operator',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'MSC-SEA',
            'name' => 'Mediterranean Shipping Company',
            'transport_mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDTPP',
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
    }

    protected function createActiveShipment(string $status = 'IN_TRANSIT', ?Carbon $initialEventTime = null): Shipment
    {
        $time = $initialEventTime ?? Carbon::now()->subDays(3);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-CHRONO-' . rand(1000, 9999),
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Export Coffee & Spices',
            'total_weight_kg' => 12000,
            'total_volume_cbm' => 35,
            'expected_departure' => $time->copy()->subDay(),
            'expected_arrival' => $time->copy()->addDays(14),
            'estimated_arrival' => $time->copy()->addDays(14),
            'current_status' => $status,
        ]);

        $shipment->trackingEvents()->create([
            'location_id' => $this->origin->id,
            'created_by' => $this->operator->id,
            'status' => $status,
            'event_type' => 'NORMAL',
            'latitude' => $this->origin->latitude,
            'longitude' => $this->origin->longitude,
            'description' => 'Initial milestone recorded at port of origin.',
            'occurred_at' => $time,
        ]);

        return $shipment;
    }

    public function test_cannot_append_event_with_earlier_timestamp_than_latest_event(): void
    {
        $baseTime = Carbon::now()->subDays(2);
        $shipment = $this->createActiveShipment('IN_TRANSIT', $baseTime);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Chronological violation');

        // Attempting to append an event 1 hour earlier than baseTime
        $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->origin->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Out-of-order event attempt',
            'occurred_at' => $baseTime->copy()->subHour(),
        ]);
    }

    public function test_cannot_append_out_of_order_event_in_multi_checkpoint_sequence(): void
    {
        $baseTime = Carbon::now()->subDays(2);
        $shipment = $this->createActiveShipment('IN_TRANSIT', $baseTime);

        // Append valid second checkpoint
        $secondCheckpoint = $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->origin->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Second milestone',
            'occurred_at' => $baseTime->copy()->addHours(4),
        ]);

        $this->assertNotNull($secondCheckpoint);

        // Attempting to insert an event between baseTime and secondCheckpoint (earlier than secondCheckpoint)
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Chronological violation');

        $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->origin->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Out-of-order intermediate milestone',
            'occurred_at' => $baseTime->copy()->addHours(2),
        ]);
    }

    public function test_cannot_transition_status_backwards(): void
    {
        $shipment = $this->createActiveShipment('IN_TRANSIT', Carbon::now()->subDays(2));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Status sequence violation');

        // IN_TRANSIT cannot transition backwards to BOOKED or CREATED
        $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->origin->id,
            'status' => 'BOOKED',
            'description' => 'Illegal backward transition attempt',
            'occurred_at' => Carbon::now()->subDay(),
        ]);
    }

    public function test_cannot_transition_from_terminal_status(): void
    {
        $shipment = $this->createActiveShipment('DELIVERED', Carbon::now()->subDay());

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Terminal state violation');

        // Cannot transition from DELIVERED back to IN_TRANSIT
        $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->destination->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Re-opening delivered shipment attempt',
            'occurred_at' => Carbon::now(),
        ]);
    }

    public function test_valid_forward_status_progression_and_in_route_milestones_succeed(): void
    {
        $time1 = Carbon::now()->subDays(3);
        $shipment = $this->createActiveShipment('PICKED_UP', $time1);

        // 1. Valid forward transition: PICKED_UP -> IN_TRANSIT
        $time2 = $time1->copy()->addDay();
        $event1 = $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->origin->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Vessel departed outer harbor channel towards Singapore Strait.',
            'latitude' => 1.2500,
            'longitude' => 104.0000,
            'occurred_at' => $time2,
        ]);

        $shipment->refresh();
        $this->assertEquals('IN_TRANSIT', $shipment->current_status);
        $this->assertEquals('IN_TRANSIT', $event1->status);

        // 2. In-route milestone (same status, chronological forward)
        $time3 = $time2->copy()->addDay();
        $event2 = $this->trackingService->appendEvent($shipment, [
            'description' => 'Transiting Malacca Strait at 19 knots under clear sky.',
            'latitude' => 2.5000,
            'longitude' => 101.5000,
            'status' => 'IN_TRANSIT',
            'occurred_at' => $time3,
        ]);

        $shipment->refresh();
        $this->assertEquals('IN_TRANSIT', $shipment->current_status);
        $this->assertEquals('2.5000000', (string) $shipment->current_lat);

        // 3. Terminal transition: IN_TRANSIT -> DELIVERED
        $time4 = $time3->copy()->addHours(12);
        $event3 = $this->trackingService->appendEvent($shipment, [
            'location_id' => $this->destination->id,
            'status' => 'DELIVERED',
            'description' => 'Container safely discharged at berth 7, consignee acknowledged receipt.',
            'occurred_at' => $time4,
        ]);

        $shipment->refresh();
        $this->assertEquals('DELIVERED', $shipment->current_status);
        $this->assertNotNull($shipment->actual_arrival);
    }
}
