<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CarrierApiController extends Controller
{
    /**
     * List active carriers.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Carrier::query();

        if ($request->boolean('active_only', true)) {
            $query->active();
        }

        if ($request->filled('mode')) {
            $query->where('transport_mode', strtoupper($request->mode));
        }

        $carriers = $query->orderBy('name')->get();

        return CarrierResource::collection($carriers);
    }

    /**
     * Show a carrier by ID or Code.
     */
    public function show(string $id): CarrierResource
    {
        $carrier = is_numeric($id)
            ? Carrier::findOrFail($id)
            : Carrier::where('code', strtoupper($id))->firstOrFail();

        return new CarrierResource($carrier);
    }

    /**
     * Create a new carrier (Admin only).
     */
    public function store(CarrierRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $carrier = Carrier::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'transport_mode' => strtoupper($validated['transport_mode']),
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return (new CarrierResource($carrier))
            ->response()
            ->setStatusCode(201);
    }
}
