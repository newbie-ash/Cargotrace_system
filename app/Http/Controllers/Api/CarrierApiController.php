<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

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
     * Create a new carrier (Admin/Operator only).
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->user()->isCustomer()) {
            abort(403, 'Customer tidak memiliki otorisasi untuk menambahkan carrier.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:255'],
            'transport_mode' => ['required', 'string', Rule::in(['SEA', 'AIR', 'LAND', 'MULTIMODAL'])],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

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
