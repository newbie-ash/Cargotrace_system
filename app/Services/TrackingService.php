<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Notifications\ShipmentEventNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    public const STATUS_RANKS = [
        'CREATED' => 1,
        'BOOKED' => 2,
        'PICKED_UP' => 3,
        'IN_TRANSIT' => 4,
        'DELIVERED' => 5,
    ];

    public function __construct(
        protected ShipmentService $shipmentService,
        protected AuditLogService $auditLogService,
        protected ExternalIntegrationService $externalIntegrationService,
        protected ?EtaService $etaService = null
    ) {
        $this->etaService = $etaService ?? app(EtaService::class);
    }

    /**
     * Append a new immutable tracking event with chronological validation.
     *
     * @throws DomainException
     */
    public function appendEvent(Shipment $shipment, array $data, ?int $creatorId = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $creatorId) {
            $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();

            // Chronological Validation: Cannot be earlier than the most recent existing event
            $latestEvent = $shipment->trackingEvents()->reorder()->latest('occurred_at')->first();
            if ($latestEvent && $occurredAt->lt(Carbon::parse($latestEvent->occurred_at))) {
                throw new DomainException(
                    "Chronological violation: Event timestamp ({$occurredAt->toDateTimeString()}) cannot be earlier than the latest event recorded at {$latestEvent->occurred_at->toDateTimeString()}."
                );
            }

            $eventStatus = $data['status'] ?? $shipment->current_status;

            // Sequential Status Validation: Reject backward status regressions or actions on terminal states
            if ($eventStatus !== $shipment->current_status) {
                if (in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
                    throw new DomainException(
                        "Terminal state violation: Cannot transition shipment {$shipment->shipment_number} from terminal status '{$shipment->current_status}'."
                    );
                }

                if ($eventStatus !== 'CANCELLED') {
                    $currentRank = self::STATUS_RANKS[$shipment->current_status] ?? 0;
                    $targetRank = self::STATUS_RANKS[$eventStatus] ?? 0;

                    if ($targetRank < $currentRank) {
                        throw new DomainException(
                            "Status sequence violation: Cannot regress shipment status from '{$shipment->current_status}' to '{$eventStatus}'. Status progression must be monotonic."
                        );
                    }
                }
            }

            // Fetch live weather snapshot if coordinates are provided and snapshot is absent
            $weatherSnapshot = $data['weather_snapshot'] ?? null;
            if ($weatherSnapshot === null && ! empty($data['latitude']) && ! empty($data['longitude'])) {
                $weatherSnapshot = $this->externalIntegrationService->getWeather((float) $data['latitude'], (float) $data['longitude']);
            }

            $trackingEvent = $shipment->trackingEvents()->create([
                'location_id' => $data['location_id'] ?? null,
                'created_by' => $creatorId ?? auth()->id(),
                'status' => $eventStatus,
                'event_type' => $data['event_type'] ?? 'NORMAL',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => $data['description'],
                'weather_snapshot' => $weatherSnapshot,
                'occurred_at' => $occurredAt,
            ]);

            // Sync shipment current coordinates if provided
            $shipmentUpdates = [];
            if (! empty($data['latitude']) && ! empty($data['longitude'])) {
                $shipmentUpdates['current_lat'] = $data['latitude'];
                $shipmentUpdates['current_lng'] = $data['longitude'];
            }

            // Forward status transition if applicable
            if ($eventStatus !== $shipment->current_status) {
                $shipmentUpdates['current_status'] = $eventStatus;
                if ($eventStatus === 'DELIVERED') {
                    $shipmentUpdates['actual_arrival'] = $occurredAt;
                }
            }

            if (! empty($shipmentUpdates)) {
                $shipment->update($shipmentUpdates);
            }

            // Real-time deterministic ETA & delay evaluation
            $this->etaService->evaluateDelay($shipment);

            $this->auditLogService->log('tracking_event.appended', $trackingEvent, null, $trackingEvent->toArray());

            // Dispatch customer in-app notification
            $shipment->customer?->notify(new ShipmentEventNotification(
                $shipment,
                "Checkpoint {$shipment->shipment_number}: {$eventStatus}",
                $data['description'],
                $data['event_type'] ?? 'NORMAL',
                $eventStatus
            ));

            return $trackingEvent->load('location');
        });
    }

    /**
     * Automatically simulate and append the next realistic tracking waypoint for demo presentations.
     *
     * @throws DomainException
     */
    public function simulateNextCheckpoint(Shipment $shipment): TrackingEvent
    {
        if (in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
            throw new DomainException("Pengiriman {$shipment->shipment_number} sudah berada dalam status terminal '{$shipment->current_status}' dan tidak dapat disimulasikan lebih lanjut.");
        }

        $origin = $shipment->originLocation;
        $dest = $shipment->destinationLocation;

        $originLat = $origin ? (float) $origin->latitude : -6.1042;
        $originLng = $origin ? (float) $origin->longitude : 106.8833;
        $destLat = $dest ? (float) $dest->latitude : 35.1796;
        $destLng = $dest ? (float) $dest->longitude : 129.0756;

        $existingEventsCount = $shipment->trackingEvents()->where('event_type', 'NORMAL')->count();
        $stepIndex = $existingEventsCount + 1;
        $totalSteps = 5;

        $fraction = min(1.0, $stepIndex / (float) $totalSteps);

        $mode = strtoupper($shipment->carrier?->transport_mode ?? 'SEA');
        $carrierName = $shipment->carrier?->name ?? 'Carrier';

        // Subtle arc per transport mode
        $arcOffset = $mode === 'AIR' ? (sin($fraction * M_PI) * 0.45) : (sin($stepIndex) * 0.06);
        $nextLat = round($originLat + $fraction * ($destLat - $originLat) + $arcOffset, 6);
        $nextLng = round($originLng + $fraction * ($destLng - $originLng) + (cos($stepIndex) * 0.06), 6);

        if ($fraction >= 1.0) {
            $nextStatus = 'DELIVERED';
            $nextLat = $destLat;
            $nextLng = $destLng;
            $locationId = $dest?->id;
            $destLabel = ($dest?->name ?? 'Tujuan') . ' (' . ($dest?->code ?? 'DEST') . ')';
            $desc = match ($mode) {
                'AIR' => "Simulasi Selesai: Pesawat kargo {$carrierName} mendarat dan bongkar muat di bandara tujuan {$destLabel}.",
                'LAND' => "Simulasi Selesai: Armada truk {$carrierName} tiba dan bongkar muat di terminal darat tujuan {$destLabel}.",
                default => "Simulasi Selesai: Kapal kontainer {$carrierName} bersandar dan dibongkar di pelabuhan tujuan {$destLabel}.",
            };
        } else {
            $nextStatus = 'IN_TRANSIT';
            $locationId = null;
            $desc = match ($mode) {
                'AIR' => "Simulasi Waypoint #{$stepIndex}: Pesawat kargo {$carrierName} melintasi jalur penerbangan udara. Telemetri transmisi normal.",
                'LAND' => "Simulasi Waypoint #{$stepIndex}: Truk logistik {$carrierName} melintasi koridor jalan tol darat. Telemetri transmisi normal.",
                default => "Simulasi Waypoint #{$stepIndex}: Kapal {$carrierName} melintasi alur pelayaran laut. Telemetri transmisi normal.",
            };
        }

        $latestEvent = $shipment->trackingEvents()->reorder()->latest('occurred_at')->first();
        $occurredAt = $latestEvent
            ? Carbon::parse($latestEvent->occurred_at)->addHours(2)
            : now()->subHours(4);

        if ($latestEvent && $occurredAt->lte(Carbon::parse($latestEvent->occurred_at))) {
            $occurredAt = Carbon::parse($latestEvent->occurred_at)->addMinutes(30);
        }

        return $this->appendEvent($shipment, [
            'status' => $nextStatus,
            'location_id' => $locationId,
            'latitude' => $nextLat,
            'longitude' => $nextLng,
            'description' => $desc,
            'event_type' => 'NORMAL',
            'occurred_at' => $occurredAt,
        ], auth()->id());
    }
}
