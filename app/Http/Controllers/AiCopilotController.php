<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\GeminiAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiCopilotController extends Controller
{
    public function __construct(
        protected GeminiAiService $geminiService
    ) {}

    /**
     * Handle contextual logistics AI copilot queries.
     */
    public function query(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:500'],
            'context_shipment_id' => ['nullable', 'integer'],
        ]);

        $user = auth()->user();
        $rawQuery = trim($validated['query']);
        $q = strtolower($rawQuery);

        if (! $user) {
            return response()->json([
                'reply' => 'Fixie: Gunakan Cek Resi untuk mencari nomor pengiriman atau referensi. Untuk menghitung biaya dari rute dan berat muatan, buka Kalkulator Tarif.',
                'suggestions' => [],
            ]);
        }

        if (preg_match('/\b(cuaca|weather|ombak|angin|badai)\b/u', $q)) {
            return response()->json([
                'reply' => 'Buka peta pengiriman dan pilih checkpoint untuk melihat data cuaca yang tersedia.',
                'suggestions' => ['Ringkasan pengiriman'],
            ]);
        }

        $shipmentsQuery = Shipment::with(['carrier', 'originLocation', 'destinationLocation']);
        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }
        $allShipments = $shipmentsQuery->get();

        // 1. Try Gemini AI First if Configured
        if ($this->geminiService->isConfigured()) {
            $geminiResult = $this->geminiService->ask($rawQuery, $user, $allShipments);
            if ($geminiResult !== null) {
                $relatedId = null;
                if (preg_match('/(ct-\d{4}-[a-z0-9]+)/i', $rawQuery, $matches)) {
                    $found = $allShipments->firstWhere('shipment_number', strtoupper($matches[1]));
                    $relatedId = $found?->id;
                }

                return response()->json([
                    'reply' => $geminiResult['reply'],
                    'suggestions' => $geminiResult['suggestions'],
                    'related_shipment_id' => $relatedId,
                    'provider' => 'gemini',
                ]);
            }
        }

        // 2. Deterministic Fallback Logic (Zero-Downtime Resilience)
        $total = $allShipments->count();
        $inTransit = $allShipments->where('current_status', 'IN_TRANSIT')->count();
        $delayedShipments = $allShipments->where('is_delayed', true);
        $delivered = $allShipments->where('current_status', 'DELIVERED')->count();

        // 1. Specific Shipment Number Detection
        if (preg_match('/(ct-\d{4}-[a-z0-9]+)/i', $q, $matches)) {
            $searchedNumber = strtoupper($matches[1]);
            $found = $allShipments->firstWhere('shipment_number', $searchedNumber);

            if ($found) {
                $status = $found->current_status;
                $origin = $found->originLocation?->name ?? 'Origin';
                $dest = $found->destinationLocation?->name ?? 'Destination';
                $carrier = $found->carrier?->name ?? 'Armada';
                $eta = $found->actual_arrival ?? $found->estimated_arrival ?? $found->expected_arrival;
                $etaStr = $eta ? date('d M Y H:i', strtotime($eta)) : '-';
                $delayInfo = $found->is_delayed ? "Terlambat {$found->delay_duration_hours} jam" : 'Tidak ada keterlambatan tercatat';

                $reply = "**Informasi Kargo {$found->shipment_number}**\n\n"
                    . "- **Status:** `{$status}` ({$delayInfo})\n"
                    . "- **Rute:** {$origin} ({$found->originLocation?->code}) &rarr; {$dest} ({$found->destinationLocation?->code})\n"
                    . "- **Carrier:** {$carrier} ({$found->carrier?->transport_mode})\n"
                    . "- **Estimasi Tiba (ETA):** {$etaStr} WIB\n"
                    . "- **Muatan:** {$found->cargo_type} ({$found->total_weight_kg} kg)\n\n"
                    . "*Ketik 'cuaca {$found->shipment_number}' untuk pantauan maritim.*";

                return response()->json([
                    'reply' => $reply,
                    'suggestions' => ["Cuaca {$found->shipment_number}", "Cek Kargo Terlambat", "Ringkasan Operasional"],
                    'related_shipment_id' => $found->id,
                ]);
            }
        }

        // 2. Delay / Terlambat Inquiry
        if (str_contains($q, 'delay') || str_contains($q, 'terlambat') || str_contains($q, 'kendala')) {
            if ($delayedShipments->isEmpty()) {
                $reply = "**Kabar Baik!** Saat ini **tidak ada pengiriman yang mengalami delay** dari total {$total} kargo Anda. ";
            } else {
                $count = $delayedShipments->count();
                $reply = "**Peringatan Operasional: Ditemukan {$count} Kargo Terlambat:**\n\n";
                foreach ($delayedShipments->take(3) as $ds) {
                    $reply .= "- **{$ds->shipment_number}** ({$ds->carrier?->name}): Delay **+{$ds->delay_duration_hours} jam**. Rute {$ds->originLocation?->code} &rarr; {$ds->destinationLocation?->code}.\n";
                }
                $reply .= "\n💡 *Rekomendasi Copilot:* Koordinasikan dengan operator carrier atau buat notifikasi reschedule kepada consignee.";
            }

            return response()->json([
                'reply' => $reply,
                'suggestions' => ["Ringkasan Operasional", "Analisis Risiko Cuaca", "Status Kargo Saya"],
            ]);
        }

        // 4. Default / Executive Summary
        $displayName = $user ? $user->name : 'Pengunjung';
        $reply = "**Halo {$displayName}! Saya Fixie (CargoTrace AI Copilot).**\n\n"
            . "Ringkasan operasional logistik Delixie:\n"
            . "- **Total Kargo Terdaftar:** `{$total}` unit\n"
            . "- **Dalam Pelayaran (In-Transit):** `{$inTransit}` armada\n"
            . "- **Tuntas Terkirim:** `{$delivered}` kargo\n"
            . "- **Status Keterlambatan:** " . ($delayedShipments->count() > 0 ? "`{$delayedShipments->count()}` terlambat" : "`0` terlambat") . "\n\n"
            . "Anda dapat bertanya nomor resi spesifik, analisis cuaca maritim, atau estimasi tarif.";

        return response()->json([
            'reply' => $reply,
            'suggestions' => ["Cek Kargo Terlambat", "Analisis Risiko Cuaca", "Ringkasan Operasional"],
        ]);
    }
}
