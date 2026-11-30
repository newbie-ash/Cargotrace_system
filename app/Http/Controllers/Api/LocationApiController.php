<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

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
     * Create a new location (Admin/Operator only).
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->user()->isCustomer()) {
            abort(403, 'Customer tidak memiliki otorisasi untuk menambahkan lokasi.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(['PORT', 'AIRPORT', 'WAREHOUSE', 'HUB', 'CHECKPOINT'])],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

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
