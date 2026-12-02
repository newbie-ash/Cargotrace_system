<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ShipmentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected AuditLogService $auditLogService
    ) {}

    public function index(Request $request): Response
    {
        $user = auth()->user();
        $query = Shipment::with(['carrier', 'originLocation', 'destinationLocation', 'customer']);

        // Customer access isolation
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // Multi-parameter Filters
        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('current_status', $request->query('status'));
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->query('carrier_id'));
        }

        if ($request->filled('origin_id')) {
            $query->where('origin_location_id', $request->query('origin_id'));
        }

        if ($request->filled('destination_id')) {
            $query->where('destination_location_id', $request->query('destination_id'));
        }

        if ($request->filled('delay')) {
            if ($request->query('delay') === 'delayed') {
                $query->where('is_delayed', true);
            } elseif ($request->query('delay') === 'on_time') {
                $query->where('is_delayed', false);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expected_departure', '>=', $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expected_departure', '<=', $request->query('date_to'));
        }

        // Dynamic Sorting
        $allowedSorts = ['id', 'shipment_number', 'expected_departure', 'expected_arrival', 'current_status', 'is_delayed'];
        $sortBy = in_array($request->query('sort_by'), $allowedSorts, true) ? $request->query('sort_by') : 'id';
        $sortDirection = strtolower($request->query('sort_direction')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDirection);

        $shipments = $query->paginate(15)->withQueryString();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return Inertia::render('Shipments/Index', [
            'shipments' => $shipments,
            'carriers' => $carriers,
            'locations' => $locations,
            'filters' => $request->only([
                'search', 'status', 'carrier_id', 'origin_id', 'destination_id',
                'delay', 'date_from', 'date_to', 'sort_by', 'sort_direction'
            ]),
        ]);
    }

    public function create(): Response
    {
        $this->authorizeAdminOrOperator();

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return Inertia::render('Shipments/Create', [
            'carriers' => $carriers,
            'locations' => $locations,
            'customers' => $customers,
        ]);
    }

    public function store(ShipmentRequest $request): RedirectResponse
    {
        $this->authorizeAdminOrOperator();

        $data = $request->safe()->except('items');
        $items = $request->input('items', []);

        $shipment = $this->shipmentService->createShipment($data, $items);

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} successfully registered.");
    }

    public function show(Shipment $shipment): Response
    {
        $user = auth()->user();
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'Unauthorized access to this shipment.');
        }

        $shipment->load([
            'carrier',
            'originLocation',
            'destinationLocation',
            'customer',
            'creator',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions',
        ]);

        return Inertia::render('Shipments/Show', [
            'shipment' => $shipment,
            'locations' => fn () => Location::orderBy('name')->get(),
        ]);
    }

    public function edit(Shipment $shipment): Response
    {
        $this->authorizeAdminOrOperator();

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return Inertia::render('Shipments/Edit', [
            'shipment' => $shipment,
            'carriers' => $carriers,
            'locations' => $locations,
            'customers' => $customers,
        ]);
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorizeAdminOrOperator();

        $validated = $request->validate([
            'reference_number' => ['nullable', 'string', 'max:100'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'expected_arrival' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $this->shipmentService->updateShipment($shipment, $validated);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} updated successfully.");
    }

    public function transition(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorizeAdminOrOperator();

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->shipmentService->transitionStatus($shipment, $validated['status'], $validated['reason'] ?? null);

            return redirect()->route('shipments.show', $shipment)
                ->with('success', "Shipment status changed to {$validated['status']}.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isAdmin()) {
            abort(403, 'Only administrators can delete shipments.');
        }

        $old = $shipment->toArray();
        $number = $shipment->shipment_number;

        // Cascade delete relations
        $shipment->items()->delete();
        $shipment->trackingEvents()->delete();
        $shipment->delete();

        $this->auditLogService->log('shipment.deleted', null, $old, null);

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$number} deleted successfully.");
    }

    /**
     * Stream CSV export of shipment records respecting customer data boundaries.
     */
    public function export(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $query = Shipment::with(['carrier', 'originLocation', 'destinationLocation', 'customer']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('current_status', $request->query('status'));
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->query('carrier_id'));
        }

        if ($request->filled('origin_id')) {
            $query->where('origin_location_id', $request->query('origin_id'));
        }

        if ($request->filled('destination_id')) {
            $query->where('destination_location_id', $request->query('destination_id'));
        }

        if ($request->filled('delay')) {
            if ($request->query('delay') === 'delayed') {
                $query->where('is_delayed', true);
            } elseif ($request->query('delay') === 'on_time') {
                $query->where('is_delayed', false);
            }
        }

        $filename = 'cargotrace_shipments_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        // ponytail: streamed chunking avoids memory exhaustion on large sets; add queue if > 50k rows
        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, [
                'Shipment Number',
                'Customer',
                'Carrier',
                'Transport Mode',
                'Origin Code',
                'Origin Port',
                'Destination Code',
                'Destination Port',
                'Current Status',
                'Cargo Type',
                'Total Weight (kg)',
                'Total Volume (CBM)',
                'Delay Status',
                'Delay (hours)',
                'ETD Departure',
                'ETA Arrival',
                'Actual Arrival',
                'Created At',
            ]);

            $query->chunk(200, function ($shipments) use ($handle) {
                foreach ($shipments as $s) {
                    fputcsv($handle, $this->sanitizeCsvRow([
                        $s->shipment_number,
                        $s->customer?->name ?? 'N/A',
                        $s->carrier?->name ?? 'N/A',
                        $s->carrier?->transport_mode ?? 'SEA',
                        $s->originLocation?->code ?? '',
                        $s->originLocation?->name ?? '',
                        $s->destinationLocation?->code ?? '',
                        $s->destinationLocation?->name ?? '',
                        $s->current_status,
                        $s->cargo_type ?? '',
                        $s->total_weight_kg,
                        $s->total_volume_cbm,
                        $s->is_delayed ? 'DELAYED' : 'ON-TIME',
                        $s->delay_duration_hours ?? 0,
                        $s->expected_departure,
                        $s->estimated_arrival ?? $s->expected_arrival,
                        $s->actual_arrival ?? '',
                        $s->created_at,
                    ]));
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Stream CSV export of cargo line items (Bill of Lading manifest items).
     */
    public function exportManifest(Shipment $shipment): StreamedResponse
    {
        $user = auth()->user();
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'Unauthorized access to this shipment manifest.');
        }

        $shipment->load('items');

        $filename = "manifest_{$shipment->shipment_number}_" . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($shipment) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, [
                'Shipment Number',
                'SKU',
                'Description',
                'Quantity',
                'Weight (kg)',
                'Volume (CBM)',
                'Declared Value (USD)',
            ]);

            foreach ($shipment->items as $item) {
                fputcsv($handle, $this->sanitizeCsvRow([
                    $shipment->shipment_number,
                    $item->sku ?? '-',
                    $item->description,
                    $item->quantity,
                    $item->weight_kg,
                    $item->volume_cbm,
                    $item->declared_value,
                ]));
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Sanitize a CSV row to prevent CSV Formula Injection (CWE-1236).
     * Prepends a single quote to cells beginning with formula trigger characters (=, +, -, @, \t, \r).
     */
    protected function sanitizeCsvRow(array $row): array
    {
        return array_map(function ($value) {
            if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $value;
            }
            return $value;
        }, $row);
    }

    protected function authorizeAdminOrOperator(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isAdmin() && ! $user->isOperator())) {
            abort(403, 'Unauthorized. Requires administrator or operator privileges.');
        }
    }
}
