<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use DomainException;

class TrackingEventController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    public function store(TrackingEventRequest $request, Shipment $shipment)
    {
        $user = auth()->user();
        if (! $user || (! $user->isAdmin() && ! $user->isOperator())) {
            abort(403, 'Unauthorized. Checkpoint registration requires administrator or operator privileges.');
        }

        try {
            $this->trackingService->appendEvent($shipment, $request->validated());

            return back()->with('success', 'Checkpoint tracking event successfully recorded.');
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Trigger a progressive simulated tracking checkpoint for live presentation demo.
     */
    public function simulate(Shipment $shipment)
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        $user = auth()->user();
        if (! $user || (! $user->isAdmin() && ! $user->isOperator())) {
            abort(403, 'Unauthorized. Checkpoint simulation requires administrator or operator privileges.');
        }

        try {
            $event = $this->trackingService->simulateNextCheckpoint($shipment);

            return back()->with('success', "Simulasi berhasil: Checkpoint baru ({$event->status}) tercatat di koordinat {$event->latitude}, {$event->longitude}.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
