<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\ShippingTariff;
use App\Models\User;
use App\Services\TariffEstimatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TariffEstimatorTest extends TestCase
{
    use RefreshDatabase;

    protected Location $origin;

    protected Location $destination;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget(TariffEstimatorService::FX_CACHE_KEY);

        $this->origin = Location::create([
            'code' => 'IDJKT',
            'name' => 'Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1045,
            'longitude' => 106.8832,
        ]);

        $this->destination = Location::create([
            'code' => 'SGSIN',
            'name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.2903,
            'longitude' => 103.8520,
        ]);

        ShippingTariff::create([
            'transport_mode' => 'SEA',
            'service_name' => 'Ocean Freight FCL/LCL',
            'benchmark_source' => 'Freightos Baltic Index (FBX) & Drewry WCI',
            'base_fee_usd' => 165.00,
            'rate_per_kg_usd' => 0.1800,
            'rate_per_km_usd' => 0.0320,
            'min_weight_kg' => 50,
            'avg_speed_kmh' => 35,
            'handling_hours' => 48,
            'is_active' => true,
        ]);

        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    public function test_primary_frankfurter_rate_is_used_and_cached(): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response([
                'amount' => 1,
                'base' => 'USD',
                'date' => '2026-12-05',
                'rates' => ['IDR' => 16250.5],
            ], 200),
            'open.er-api.com/*' => Http::response([], 500),
        ]);

        $service = app(TariffEstimatorService::class);
        $first = $service->estimate($this->origin, $this->destination, 'SEA', 100);
        $second = $service->estimate($this->origin, $this->destination, 'SEA', 100);

        $this->assertTrue($first['exchange_rate']['is_live']);
        $this->assertSame('Frankfurter (ECB)', $first['exchange_rate']['source']);
        $this->assertSame(16250.5, (float) $first['exchange_rate']['rate']);
        $this->assertSame((int) round($first['total_cost_usd'] * 16250.5), $first['total_cost_idr']);
        $this->assertSame($first['total_cost_idr'], $second['total_cost_idr']);

        Http::assertSentCount(1);
    }

    public function test_failover_to_open_er_api_when_frankfurter_fails(): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response(['error' => 'upstream down'], 500),
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['IDR' => 16110.25],
            ], 200),
        ]);

        $result = app(TariffEstimatorService::class)->estimate($this->origin, $this->destination, 'SEA', 100);

        $this->assertTrue($result['exchange_rate']['is_live']);
        $this->assertSame('ExchangeRate-API (open.er-api)', $result['exchange_rate']['source']);
        $this->assertSame(16110.25, (float) $result['exchange_rate']['rate']);
        $this->assertSame((int) round($result['total_cost_usd'] * 16110.25), $result['total_cost_idr']);
        Http::assertSentCount(2);
    }

    public function test_fallback_static_rate_is_used_when_all_fx_providers_fail(): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response([], 503),
            'open.er-api.com/*' => Http::response([], 503),
        ]);

        $result = app(TariffEstimatorService::class)->estimate($this->origin, $this->destination, 'SEA', 100);

        $this->assertFalse($result['exchange_rate']['is_live']);
        $this->assertSame((float) TariffEstimatorService::USD_TO_IDR_RATE, (float) $result['exchange_rate']['rate']);
        $this->assertStringContainsString('Fallback', $result['exchange_rate']['source']);
        $this->assertSame((int) round($result['total_cost_usd'] * TariffEstimatorService::USD_TO_IDR_RATE), $result['total_cost_idr']);
    }

    public function test_public_and_authenticated_calculators_return_exchange_rate_and_benchmark_source(): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response([
                'amount' => 1,
                'base' => 'USD',
                'date' => '2026-12-05',
                'rates' => ['IDR' => 16000],
            ], 200),
        ]);

        $public = $this->getJson('/estimate-tariff?' . http_build_query([
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'transport_mode' => 'SEA',
            'weight_kg' => 120,
        ]));

        $public->assertOk()
            ->assertJsonPath('data.exchange_rate.source', 'Frankfurter (ECB)')
            ->assertJsonPath('data.exchange_rate.is_live', true)
            ->assertJsonPath('data.benchmark_source', 'Freightos Baltic Index (FBX) & Drewry WCI');

        $auth = $this->actingAs($this->customer)->postJson('/calculator/estimate', [
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'transport_mode' => 'SEA',
            'weight_kg' => 120,
        ]);

        $auth->assertOk()
            ->assertJsonPath('data.exchange_rate.source', 'Frankfurter (ECB)')
            ->assertJsonPath('data.exchange_rate.is_live', true)
            ->assertJsonPath('data.benchmark_source', 'Freightos Baltic Index (FBX) & Drewry WCI');
    }
}
