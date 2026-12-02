<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationApiController extends Controller
{
    /**
     * List locations with geo coordinates.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Location::query();

        if ($request->filled('type')) {
            $query->where('type', strtoupper($request->type));
        }

        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }

        $locations = $query->orderBy('name')->get();

        return LocationResource::collection($locations);
    }

    /**
     * Show a location by ID or Code.
     */
    public function show(string $id): LocationResource
    {
        $location = is_numeric($id)
            ? Location::findOrFail($id)
            : Location::where('code', strtoupper($id))->firstOrFail();

        return new LocationResource($location);
    }

    /**
     * Create a new location (Admin only).
     */
    public function store(LocationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $location = Location::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'city' => $validated['city'],
            'country' => $validated['country'],
            'type' => strtoupper($validated['type']),
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
        ]);

        return (new LocationResource($location))
            ->response()
            ->setStatusCode(201);
    }
}
