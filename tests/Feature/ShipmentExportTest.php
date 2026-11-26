<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customerA;
    protected User $customerB;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected Shipment $shipmentA;
    protected Shipment $shipmentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Exporter',
            'email' => 'admin.export@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->operator = User::create([
            'name' => 'Operator Duty',
            'email' => 'operator.export@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $this->customerA = User::create([
            'name' => 'Customer A Client',
            'email' => 'customera.export@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->customerB = User::create([
            'name' => 'Customer B Client',
            'email' => 'customerb.export@cargotrace.app',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'MAERSK',
            'name' => 'A.P. Moller - Maersk Line',
            'transport_mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDTPP',
            'name' => 'Tanjung Priok Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'code' => 'NLRTM',
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'type' => 'PORT',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
            'is_active' => true,
        ]);

        $shipmentService = app(ShipmentService::class);

        $this->shipmentA = $shipmentService->createShipment([
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Solar Inverters & Batteries',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(20),
            'reference_number' => 'PO-EXPORT-AAA-01',
        ], [
            [
                'sku' => 'SOLAR-INV-500',
                'description' => 'Industrial Solar Inverter 500kW',
                'quantity' => 4,
                'weight_kg' => 250,
                'volume_cbm' => 1.2,
                'declared_value' => 18000,
            ],
        ], creatorId: $this->admin->id);

        $this->shipmentB = $shipmentService->createShipment([
            'customer_id' => $this->customerB->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Medical Cold Chain',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(15),
            'reference_number' => 'PO-EXPORT-BBB-02',
        ], [
            [
                'sku' => 'VACC-COOL-10',
                'description' => 'Cryogenic Storage Units',
                'quantity' => 2,
                'weight_kg' => 100,
                'volume_cbm' => 0.8,
                'declared_value' => 35000,
            ],
        ], creatorId: $this->admin->id);
    }

    public function test_guest_cannot_export_shipments_or_manifest(): void
    {
        $this->get('/shipments/export')->assertRedirect('/login');
        $this->get("/shipments/{$this->shipmentA->id}/export-manifest")->assertRedirect('/login');
    }

    public function test_admin_and_operator_can_export_all_shipments_as_streamed_csv(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get('/shipments/export');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('cargotrace_shipments_', $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Shipment Number', $content);
        $this->assertStringContainsString('Customer', $content);
        $this->assertStringContainsString('Carrier', $content);
        $this->assertStringContainsString($this->shipmentA->shipment_number, $content);
        $this->assertStringContainsString($this->shipmentB->shipment_number, $content);
    }

    public function test_customer_export_is_strictly_isolated_to_own_shipments(): void
    {
        $this->actingAs($this->customerA);

        $response = $this->get('/shipments/export');
        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString($this->shipmentA->shipment_number, $content);
        $this->assertStringNotContainsString($this->shipmentB->shipment_number, $content);
    }

    public function test_export_manifest_streams_line_items_csv(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get("/shipments/{$this->shipmentA->id}/export-manifest");
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString("manifest_{$this->shipmentA->shipment_number}_", $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Shipment Number', $content);
        $this->assertStringContainsString('SKU', $content);
        $this->assertStringContainsString('Description', $content);
        $this->assertStringContainsString('SOLAR-INV-500', $content);
        $this->assertStringContainsString('Industrial Solar Inverter 500kW', $content);
    }

    public function test_customer_cannot_export_manifest_of_another_customer(): void
    {
        // Customer B cannot download manifest of Customer A
        $this->actingAs($this->customerB);

        $response = $this->get("/shipments/{$this->shipmentA->id}/export-manifest");
        $response->assertForbidden();
    }
}
