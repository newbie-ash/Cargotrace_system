<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ShipmentEventNotification;
use App\Services\EtaService;
use App\Services\TrackingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EtaDelayDetectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $operator;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected EtaService $etaService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etaService = app(EtaService::class);

        $this->customer = User::create([
            'name' => 'PT Ekspor Sejahtera',
            'email' => 'client@ekspor.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $this->operator = User::create([
            'name' => 'Dispatcher Jkt',
            'email' => 'dispatcher@cargotrace.app',
            'password' => bcrypt('password123'),
            'role' => 'operator',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'OCN-01',
            'name' => 'Ocean Express',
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

    public function test_shipment_on_time_calculates_zero_delay_and_no_alert(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-ONTIME-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Garments & Footwear',
            'total_weight_kg' => 5000,
            'total_volume_cbm' => 20,
            'expected_departure' => Carbon::now()->subDays(2),
            'expected_arrival' => Carbon::now()->addDays(10),
            'estimated_arrival' => Carbon::now()->addDays(10),
            'current_status' => 'IN_TRANSIT',
        ]);

        $delayHours = $this->etaService->calculateDelayHours($shipment);
        $this->assertEquals(0.0, $delayHours);

        $evaluated = $this->etaService->evaluateDelay($shipment);
        $this->assertFalse($evaluated->is_delayed);
        $this->assertEquals(0.0, (float) $evaluated->delay_duration_hours);
        $this->assertNull($evaluated->delay_severity);
        $this->assertDatabaseCount('shipment_exceptions', 0);
    }

    public function test_minor_deviation_below_threshold_does_not_trigger_auto_delay_alert(): void
    {
        // 3 hours delay (< 6.0 hours threshold)
        $expectedArrival = Carbon::now()->addDays(5);
        $estimatedArrival = Carbon::now()->addDays(5)->addHours(3);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-MINOR-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Ceramics',
            'expected_departure' => Carbon::now()->subDay(),
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $estimatedArrival,
            'current_status' => 'IN_TRANSIT',
        ]);

        $delayHours = $this->etaService->calculateDelayHours($shipment);
        $this->assertEquals(3.0, $delayHours);

        $evaluated = $this->etaService->evaluateDelay($shipment);
        $this->assertFalse($evaluated->is_delayed);
        $this->assertEquals(3.0, (float) $evaluated->delay_duration_hours);
        $this->assertEquals('LOW', $evaluated->delay_severity);
        $this->assertDatabaseCount('shipment_exceptions', 0);
    }

    public function test_six_hour_boundary_is_configurable_without_creating_a_weather_incident(): void
    {
        $expectedArrival = Carbon::now()->addDays(5)->startOfHour();
        $shipment = Shipment::create([
            'shipment_number' => 'CT-BOUNDARY-006',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'General cargo',
            'expected_departure' => $expectedArrival->copy()->subDays(2),
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $expectedArrival->copy()->addHours(6),
            'current_status' => 'IN_TRANSIT',
        ]);

        config()->set('cargotrace.delay_thresholds.alert_hours', 12);
        $this->assertFalse($this->etaService->evaluateDelay($shipment)->is_delayed);

        config()->set('cargotrace.delay_thresholds.alert_hours', 6);
        $this->assertTrue($this->etaService->evaluateDelay($shipment)->is_delayed);
        $this->assertDatabaseCount('shipment_exceptions', 0);
    }

    public function test_deviation_exceeding_six_hours_flags_delay_without_guessing_exception_cause(): void
    {
        Notification::fake();

        // 18 hours delay (> 6.0 hours threshold -> Medium severity)
        $expectedArrival = Carbon::now()->addDays(4);
        $estimatedArrival = Carbon::now()->addDays(4)->addHours(18);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-DELAY-003',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Coffee Beans',
            'expected_departure' => Carbon::now()->subDays(3),
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $estimatedArrival,
            'current_status' => 'IN_TRANSIT',
        ]);

        $evaluated = $this->etaService->evaluateDelay($shipment);

        $this->assertTrue($evaluated->is_delayed);
        $this->assertEquals(18.0, (float) $evaluated->delay_duration_hours);
        $this->assertEquals('MEDIUM', $evaluated->delay_severity);
        $this->assertNotNull($evaluated->delay_reason);

        $this->assertDatabaseCount('shipment_exceptions', 0);

        // Verify customer notification dispatch
        Notification::assertSentTo(
            $this->customer,
            ShipmentEventNotification::class,
            function (ShipmentEventNotification $notification) use ($shipment) {
                return $notification->shipment->id === $shipment->id
                    && $notification->eventType === 'DELAY_WARNING';
            }
        );
    }

    public function test_major_delay_exceeding_48_hours_classifies_as_high(): void
    {
        // 80 hours delay (> 48 hours -> HIGH severity)
        $expectedArrival = Carbon::now()->addDays(3);
        $estimatedArrival = Carbon::now()->addDays(3)->addHours(80);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-HIGH-004',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Pharmaceutical Vaccines',
            'expected_departure' => Carbon::now()->subDays(5),
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $estimatedArrival,
            'current_status' => 'IN_TRANSIT',
        ]);

        $evaluated = $this->etaService->evaluateDelay($shipment);

        $this->assertTrue($evaluated->is_delayed);
        $this->assertEquals(80.0, (float) $evaluated->delay_duration_hours);
        $this->assertEquals('HIGH', $evaluated->delay_severity);
    }

    public function test_tracking_service_append_event_triggers_eta_evaluation_reactively(): void
    {
        // Overdue active shipment (expected arrival yesterday, still in transit)
        $shipment = Shipment::create([
            'shipment_number' => 'CT-REACTIVE-005',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Electronics Hardware',
            'expected_departure' => Carbon::now()->subDays(5),
            'expected_arrival' => Carbon::now()->subHours(10), // 10 hours overdue
            'estimated_arrival' => Carbon::now()->addHours(6),
            'current_status' => 'IN_TRANSIT',
            'is_delayed' => false,
        ]);

        $trackingService = app(TrackingService::class);
        $trackingService->appendEvent($shipment, [
            'location_id' => $this->destination->id,
            'description' => 'Vessel approached outer anchorage with pilot on standby.',
            'event_type' => 'NORMAL',
            'status' => 'IN_TRANSIT',
            'occurred_at' => now(),
        ]);

        $shipment->refresh();

        $this->assertTrue($shipment->is_delayed);
        $this->assertGreaterThanOrEqual(10.0, (float) $shipment->delay_duration_hours);
        $this->assertDatabaseCount('shipment_exceptions', 0);
    }

    public function test_artisan_command_check_delays_evaluates_active_shipments_in_batch(): void
    {
        // Shipment 1: On-time
        Shipment::create([
            'shipment_number' => 'CT-BATCH-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Textiles',
            'expected_departure' => Carbon::now()->subDays(2),
            'expected_arrival' => Carbon::now()->addDays(5),
            'estimated_arrival' => Carbon::now()->addDays(5),
            'current_status' => 'IN_TRANSIT',
        ]);

        // Shipment 2: Delayed by 15 hours
        Shipment::create([
            'shipment_number' => 'CT-BATCH-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'created_by' => $this->operator->id,
            'cargo_type' => 'Heavy Machinery',
            'expected_departure' => Carbon::now()->subDays(4),
            'expected_arrival' => Carbon::now()->addDays(2),
            'estimated_arrival' => Carbon::now()->addDays(2)->addHours(15),
            'current_status' => 'IN_TRANSIT',
            'is_delayed' => false,
        ]);

        $exitCode = Artisan::call('cargotrace:check-delays');
        $this->assertEquals(0, $exitCode);

        $delayedShipment = Shipment::where('shipment_number', 'CT-BATCH-002')->first();
        $this->assertTrue($delayedShipment->is_delayed);
        $this->assertEquals(15.0, (float) $delayedShipment->delay_duration_hours);
    }
}
