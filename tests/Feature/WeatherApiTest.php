<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_weather_endpoint_returns_live_weather_for_valid_coordinates(): void
    {
        Http::fake([
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'current_weather' => [
                    'temperature' => 29.5,
                    'windspeed' => 18.2,
                    'weathercode' => 2,
                    'is_day' => 1,
                    'time' => '2026-12-01T10:00',
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/weather?latitude=-6.1028&longitude=106.8833');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.temperature', 29.5)
            ->assertJsonPath('data.windspeed', 18.2)
            ->assertJsonPath('data.condition', 'Partly Cloudy')
            ->assertJsonPath('data.safety_status', 'SAFE')
            ->assertJsonPath('data.icon', 'cloud')
            ->assertJsonPath('data.latitude', -6.1028)
            ->assertJsonPath('data.longitude', 106.8833);
    }

    public function test_weather_endpoint_validates_required_and_bounded_coordinates(): void
    {
        // Missing parameters
        $this->getJson('/api/weather')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        // Out of bounds coordinates
        $this->getJson('/api/weather?latitude=105.0&longitude=200.0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    public function test_weather_endpoint_caches_result_preventing_external_api_spam(): void
    {
        Http::fake([
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'current_weather' => [
                    'temperature' => 27.0,
                    'windspeed' => 12.0,
                    'weathercode' => 0,
                    'is_day' => 1,
                    'time' => '2026-12-01T11:00',
                ],
            ], 200),
        ]);

        $res1 = $this->getJson('/api/weather?latitude=-7.1994&longitude=112.7303');
        $res1->assertOk();

        // Second request should hit cache
        $res2 = $this->getJson('/api/weather?latitude=-7.1994&longitude=112.7303');
        $res2->assertOk();

        Http::assertSentCount(1);
    }

    public function test_weather_endpoint_returns_503_when_external_api_is_down(): void
    {
        Http::fake([
            'api.open-meteo.com/v1/forecast*' => Http::response(null, 500),
        ]);

        $response = $this->getJson('/api/weather?latitude=1.29027&longitude=103.851959');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'error');
    }
}
