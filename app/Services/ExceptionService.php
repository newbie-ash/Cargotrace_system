<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Retrieve the actionable incident queue for Operators and Admins.
     */
    public function getPendingActionQueue(): Collection
    {
        return ShipmentException::where('status', '!=', 'RESOLVED')
            ->with([
                'shipment.carrier',
                'shipment.originLocation',
                'shipment.destinationLocation',
                'reporter',
            ])
            ->latest('detected_at')
            ->get();
    }

    /**
     * Resolve an active shipment exception with audit trail recording.
     */
    public function resolveException(
        ShipmentException $exception,
        ?string $resolutionNotes = null,
        ?int $resolvedBy = null
    ): ShipmentException {
        return DB::transaction(function () use ($exception, $resolutionNotes, $resolvedBy) {
            $oldValues = $exception->only(['status', 'resolution_notes', 'resolved_at', 'resolved_by']);

            $exception->update([
                'status' => 'RESOLVED',
                'resolution_notes' => $resolutionNotes,
                'resolved_by' => $resolvedBy ?? auth()->id(),
                'resolved_at' => now(),
            ]);

            $newValues = $exception->only(['status', 'resolution_notes', 'resolved_at', 'resolved_by']);

            $this->auditLogService->log(
                action: 'exception.resolved',
                auditable: $exception,
                oldValues: $oldValues,
                newValues: $newValues
            );

            return $exception;
        });
    }

    /**
     * Log a new exception for a shipment.
     */
    public function createException(
        Shipment $shipment,
        array $data,
        ?int $reportedBy = null
    ): ShipmentException {
        return DB::transaction(function () use ($shipment, $data, $reportedBy) {
            $exception = $shipment->exceptions()->create([
                'reported_by' => $reportedBy ?? auth()->id(),
                'exception_type' => $data['exception_type'] ?? 'CUSTOMS_HOLD',
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'description' => $data['description'] ?? 'Operational exception detected.',
                'detected_at' => now(),
            ]);

            $this->auditLogService->log(
                action: 'exception.created',
                auditable: $exception,
                oldValues: null,
                newValues: $exception->toArray()
            );

            return $exception;
        });
    }
}
