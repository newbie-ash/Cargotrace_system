<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExternalIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherApiController extends Controller
{
    public function __construct(
        protected ExternalIntegrationService $weatherService
    ) {}

    /**
     * Get live or cached weather conditions for given coordinates.
     */
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];

        $weather = $this->weatherService->getWeather($lat, $lng);

        if (! $weather) {
            return response()->json([
                'status' => 'error',
                'message' => 'Weather service currently unavailable for these coordinates.',
                'data' => null,
            ], 503);
        }

        return response()->json([
            'status' => 'success',
            'data' => array_merge($weather, [
                'latitude' => $lat,
                'longitude' => $lng,
            ]),
        ]);
    }
}
