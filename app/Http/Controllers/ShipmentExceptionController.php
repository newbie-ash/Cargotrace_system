<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShipmentExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Resolve an active shipment exception (Operator / Admin only).
     */
    public function resolve(Request $request, ShipmentException $exception): RedirectResponse
    {
        $validated = $request->validate([
            'resolution_notes' => 'nullable|string|max:1000',
        ]);

        $this->exceptionService->resolveException(
            exception: $exception,
            resolutionNotes: $validated['resolution_notes'] ?? 'Insiden diverifikasi dan diselesaikan melalui Mission Control Dashboard.',
            resolvedBy: auth()->id()
        );

        return back()->with('success', 'Pengecualian kargo (Incident Exception) berhasil diselesaikan.');
    }
}
