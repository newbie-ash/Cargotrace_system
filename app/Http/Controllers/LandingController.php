<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\TariffEstimatorService;
use DateTimeImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function __construct(
        protected TariffEstimatorService $tariffService
    ) {}

    /**
     * Render the scheduled maintenance page.
     */
    public function maintenance(Request $request): Response
    {
        $configuredEnd = (string) config('app.maintenance_end_at');
        $end = DateTimeImmutable::createFromFormat(DATE_ATOM, trim($configuredEnd));

        return Inertia::render('Maintenance', [
            'maintenanceActive' => $request->attributes->getBoolean('maintenanceActive'),
            'estimatedEndAt' => $end && DateTimeImmutable::getLastErrors() === false
                ? $end->format(DATE_ATOM)
                : null,
            'serverTime' => now()->getTimestampMs(),
        ]);
    }

    public function index(): Response
    {
        $shipments = Shipment::with([
            'carrier:id,code,name,transport_mode',
            'originLocation:id,code,name,city,country,latitude,longitude',
            'destinationLocation:id,code,name,city,country,latitude,longitude',
        ])
            ->where('current_status', '!=', 'CANCELLED')
            ->whereNotNull('origin_location_id')
            ->whereNotNull('destination_location_id')
            ->latest('id')
            ->take(30)
            ->get()
            ->filter(fn ($s) => $s->originLocation && $s->destinationLocation)
            ->values()
            ->map(fn ($s) => [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'current_status' => $s->current_status,
                'is_delayed' => (bool) $s->is_delayed,
                'mode' => strtoupper($s->carrier?->transport_mode ?? 'SEA'),
                'origin' => $s->originLocation,
                'destination' => $s->destinationLocation,
            ]);

        return Inertia::render('Welcome', [
            'carriers' => Carrier::active()->orderBy('name')->get(['id', 'code', 'name', 'transport_mode']),
            'locations' => Location::orderBy('name')->get(['id', 'code', 'name', 'city', 'country', 'type', 'latitude', 'longitude']),
            'shipments' => $shipments,
        ]);
    }

    /**
     * Publicly track a consignment with strict PII data sanitization.
     */
    public function trackPublic(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'max:50'],
        ]);

        $queryNumber = trim($validated['tracking_number']);

        $shipment = Shipment::with([
            'carrier:id,code,name,transport_mode',
            'originLocation:id,code,name,city,country,latitude,longitude',
            'destinationLocation:id,code,name,city,country,latitude,longitude',
            'trackingEvents' => function ($q) {
                $q->with('location:id,code,name,city,country')
                    ->reorder()
                    ->latest('occurred_at')
                    ->take(3);
            },
        ])
        ->where('shipment_number', $queryNumber)
        ->orWhere('reference_number', $queryNumber)
        ->first();

        if (! $shipment) {
            return response()->json([
                'found' => false,
                'message' => "Nomor pengiriman atau referensi '{$queryNumber}' tidak ditemukan dalam sistem.",
            ], 404);
        }

        // Strictly sanitized public payload — zero customer PII or confidential cargo value exposed
        return response()->json([
            'found' => true,
            'shipment' => [
                'shipment_number' => $shipment->shipment_number,
                'reference_number' => $shipment->reference_number,
                'current_status' => $shipment->current_status,
                'is_delayed' => (bool) $shipment->is_delayed,
                'delay_duration_hours' => (int) $shipment->delay_duration_hours,
                'delay_severity' => $shipment->delay_severity,
                'expected_departure' => $shipment->expected_departure?->toISOString(),
                'estimated_arrival' => ($shipment->actual_arrival ?? $shipment->estimated_arrival ?? $shipment->expected_arrival)?->toISOString(),
                'carrier' => $shipment->carrier,
                'origin' => $shipment->originLocation,
                'destination' => $shipment->destinationLocation,
                'recent_events' => $shipment->trackingEvents->map(fn ($e) => [
                    'id' => $e->id,
                    'status' => $e->status,
                    'event_type' => $e->event_type,
                    'occurred_at' => $e->occurred_at?->toISOString(),
                    'location' => $e->location,
                ]),
            ],
        ]);
    }

    /**
     * Public tariff estimation calculation backed by database shipping_tariffs.
     */
    public function estimateTariff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => ['required', 'exists:locations,id', 'different:origin_id'],
            'transport_mode' => ['required', 'string', 'in:SEA,AIR,LAND'],
            'weight_kg' => ['required', 'numeric', 'min:1', 'max:500000'],
        ]);

        $origin = Location::findOrFail($validated['origin_id']);
        $destination = Location::findOrFail($validated['destination_id']);

        try {
            $estimate = $this->tariffService->estimate(
                $origin,
                $destination,
                $validated['transport_mode'],
                (float) $validated['weight_kg']
            );

            return response()->json([
                'success' => true,
                'data' => $estimate,
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
