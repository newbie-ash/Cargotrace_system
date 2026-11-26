<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Notifications\ShipmentEventNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EtaService
{
    /**
     * Auto-detection delay threshold in hours.
     * Deviations exceeding this threshold trigger automated alerts and incident creation.
     */
    public const AUTO_DELAY_THRESHOLD_HOURS = 6.0;

    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Calculate delay duration in hours between estimated/actual arrival and expected arrival.
     * Returns 0.0 if on-time.
     */
    public function calculateDelayHours(Shipment $shipment): float
    {
        if (! $shipment->expected_arrival) {
            return 0.0;
        }

        $expectedArrival = Carbon::parse($shipment->expected_arrival);

        // If delivered, calculate against actual arrival timestamp
        if ($shipment->current_status === 'DELIVERED') {
            if (! $shipment->actual_arrival) {
                return 0.0;
            }
            $actualArrival = Carbon::parse($shipment->actual_arrival);
            if ($actualArrival->gt($expectedArrival)) {
                return round($actualArrival->diffInMinutes($expectedArrival, true) / 60.0, 2);
            }
            return 0.0;
        }

        // For cancelled shipments, no delay applies
        if ($shipment->current_status === 'CANCELLED') {
            return 0.0;
        }

        // For in-progress shipments, check estimated_arrival or current time
        $targetArrival = $shipment->estimated_arrival
            ? Carbon::parse($shipment->estimated_arrival)
            : $expectedArrival;

        $delayMinutes = 0;

        if ($targetArrival->gt($expectedArrival)) {
            $delayMinutes = $targetArrival->diffInMinutes($expectedArrival, true);
        }

        // If current time already passed expected arrival and shipment is still active
        if (now()->gt($expectedArrival)) {
            $overdueMinutes = now()->diffInMinutes($expectedArrival, true);
            $delayMinutes = max($delayMinutes, $overdueMinutes);
        }

        return $delayMinutes > 0 ? round($delayMinutes / 60.0, 2) : 0.0;
    }

    /**
     * Determine deterministic severity classification based on config delay thresholds.
     */
    public function determineSeverity(float $delayHours): ?string
    {
        if ($delayHours <= 0) {
            return null;
        }

        $lowMax = (float) config('cargotrace.delay_thresholds.low_max_hours', 12);
        $medMax = (float) config('cargotrace.delay_thresholds.medium_max_hours', 48);

        if ($delayHours <= $lowMax) {
            return 'LOW';
        }
        if ($delayHours <= $medMax) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }

    /**
     * Evaluate shipment delay risk, update shipment record, auto-generate exception if threshold reached.
     */
    public function evaluateDelay(Shipment $shipment, ?string $reason = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $reason) {
            $delayHours = $this->calculateDelayHours($shipment);
            $isDelayed = $delayHours >= self::AUTO_DELAY_THRESHOLD_HOURS;
            $severity = $this->determineSeverity($delayHours);

            $wasDelayed = (bool) $shipment->is_delayed;
            $oldValues = $shipment->only(['is_delayed', 'delay_duration_hours', 'delay_severity', 'delay_reason']);

            $updateData = [
                'delay_duration_hours' => $delayHours,
                'delay_severity' => $severity,
                'is_delayed' => $isDelayed,
            ];

            if ($isDelayed) {
                $defaultReason = "Deviasi jadwal terdeteksi otomatis (+{$delayHours} jam melampaui target SLA).";
                $updateData['delay_reason'] = $reason ?? ($shipment->delay_reason ?: $defaultReason);
            } else {
                // If it recovered to on-time
                if ($wasDelayed) {
                    $updateData['delay_reason'] = null;
                }
            }

            $shipment->update($updateData);

            // If newly delayed, trigger auto-incident and alert
            if ($isDelayed && ! $wasDelayed) {
                $this->auditLogService->log('shipment.delay_detected', $shipment, $oldValues, $updateData);

                // Check if active exception exists
                $hasActiveException = $shipment->exceptions()
                    ->whereIn('status', ['OPEN', 'INVESTIGATING'])
                    ->exists();

                if (! $hasActiveException) {
                    $shipment->exceptions()->create([
                        'reported_by' => auth()->id() ?? $shipment->created_by,
                        'exception_type' => 'WEATHER_DELAY',
                        'severity' => $severity ?? 'MEDIUM',
                        'status' => 'OPEN',
                        'description' => "Peringatan Otomatis: Kargo terdeteksi mengalami keterlambatan {$delayHours} jam.",
                        'detected_at' => now(),
                    ]);
                }

                // Dispatch Customer In-App Notification
                $shipment->customer?->notify(new ShipmentEventNotification(
                    $shipment,
                    "Peringatan Risiko Keterlambatan: {$shipment->shipment_number}",
                    "Estimasi waktu tiba kargo Anda mengalami penyesuaian (+{$delayHours} jam). Tim operasional sedang menginvestigasi rute.",
                    'DELAY_WARNING',
                    $shipment->current_status
                ));
            }

            return $shipment;
        });
    }

    /**
     * Evaluate all active in-progress shipments (for background worker / cron).
     *
     * @return array{total_checked: int, newly_delayed: int, on_time: int}
     */
    public function checkAllActiveShipments(): array
    {
        $activeShipments = Shipment::whereIn('current_status', ['BOOKED', 'PICKED_UP', 'IN_TRANSIT'])->get();

        $totalChecked = $activeShipments->count();
        $newlyDelayed = 0;
        $onTime = 0;

        foreach ($activeShipments as $shipment) {
            $wasDelayed = (bool) $shipment->is_delayed;
            $evaluated = $this->evaluateDelay($shipment);

            if ($evaluated->is_delayed && ! $wasDelayed) {
                $newlyDelayed++;
            } elseif (! $evaluated->is_delayed) {
                $onTime++;
            }
        }

        return [
            'total_checked' => $totalChecked,
            'newly_delayed' => $newlyDelayed,
            'on_time' => $onTime,
        ];
    }
}
