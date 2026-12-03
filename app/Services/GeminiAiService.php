<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAiService
{
    protected ?string $apiKey;
    protected string $model;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->model = config('services.gemini.model', 'gemini-3.5-flash-lite');
        $this->baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
    }

    /**
     * Check if Gemini API is configured.
     */
    public function isConfigured(): bool
    {
        return ! empty($this->apiKey);
    }

    /**
     * Generate contextual response using Google Gemini AI Studio.
     *
     * @param string $userQuery
     * @param User|null $user
     * @param Collection $scopedShipments
     * @return array{reply: string, suggestions: array<int, string>}|null
     */
    public function ask(string $userQuery, ?User $user, Collection $scopedShipments): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        // Build compact cargo telemetry summary for grounding LLM facts
        $cargoContext = $scopedShipments->take(15)->map(function ($s) {
            $eta = $s->actual_arrival ?? $s->estimated_arrival ?? $s->expected_arrival;
            $etaStr = $eta ? date('d M Y H:i', strtotime($eta)) : '-';
            return [
                'shipment_number' => $s->shipment_number,
                'status' => $s->current_status,
                'carrier' => $s->carrier?->name ?? 'N/A',
                'mode' => $s->carrier?->transport_mode,
                'origin' => ($s->originLocation?->city ?? 'Origin') . " ({$s->originLocation?->code})",
                'destination' => ($s->destinationLocation?->city ?? 'Dest') . " ({$s->destinationLocation?->code})",
                'eta' => $etaStr,
                'is_delayed' => (bool) $s->is_delayed,
                'delay_hours' => (float) $s->delay_duration_hours,
                'cargo_type' => $s->cargo_type,
                'weight_kg' => (float) $s->total_weight_kg,
            ];
        })->values()->all();

        if ($user && $user->isCustomer()) {
            $userRoleDesc = "Customer ('{$user->name}', Company: '{$user->company_name}') — HANYA dapat melihat kargo miliknya sendiri";
        } elseif ($user) {
            $userRoleDesc = "Internal Operator/Admin ('{$user->name}') — Memiliki akses armada operasional global";
        } else {
            $userRoleDesc = "Pengunjung Publik (Tamu Landing Page) — Menanyakan informasi fitur, cara pelacakan publik, dan estimasi rute/tarif";
        }

        $systemInstruction = "Anda adalah Fixie, asisten AI logistik resmi untuk platform pelacakan kargo global Delixie & CargoTrace.
PENGGUNA AKTIF: {$userRoleDesc}.
DATA KARGO AKTIF PENGGUNA SAAT INI (JSON):
" . json_encode($cargoContext, JSON_PRETTY_PRINT) . "

PANDUAN JAWABAN:
1. Jawab secara ringkas, profesional, berbasis fakta logistik maritim/udara nyata, menggunakan Markdown tebal/miring yang rapi.
2. Selalu gunakan data kargo di atas jika pengguna menanyakan status, delay, resi, rute, atau muatan.
3. JANGAN mengarang nomor resi atau status di luar data di atas. Jika data tidak ada, sampaikan dengan sopan bahwa resi tersebut tidak terdaftar pada akun pengguna.
4. Gunakan data yang tersedia. Jika tidak ada koordinat atau data cuaca, nyatakan bahwa data tersebut belum tersedia. Jangan membuat posisi, cuaca, tarif, atau jadwal.
5. Pada baris paling akhir dari jawaban, sertakan baris berformat: `SUGGESTIONS: Saran 1 | Saran 2 | Saran 3` (maksimal 3 saran singkat untuk tombol quick reply).";

        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/{$this->model}:generateContent?key={$this->apiKey}", [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => "{$systemInstruction}\n\nPERTANYAAN PENGGUNA:\n{$userQuery}"]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.4,
                    'topP' => 0.95,
                    'maxOutputTokens' => 800,
                ],
            ]);

            if ($response->successful()) {
                $rawText = $response->json('candidates.0.content.parts.0.text');
                if (! empty($rawText)) {
                    return $this->parseResponse($rawText);
                }
            }

            Log::warning('Gemini API call returned non-successful response', [
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 300),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('Gemini AI Service exception, falling back to local heuristic', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Parse raw Gemini output and extract dynamic suggestions.
     *
     * @param string $rawText
     * @return array{reply: string, suggestions: array<int, string>}
     */
    protected function parseResponse(string $rawText): array
    {
        $suggestions = [
            '⚡ Cek Kargo Terlambat',
            '📦 Ringkasan Operasional',
            '🌊 Analisis Risiko Cuaca',
        ];

        $reply = trim($rawText);

        if (preg_match('/SUGGESTIONS:\s*(.+)$/i', $reply, $matches)) {
            $extracted = array_map('trim', explode('|', $matches[1]));
            $valid = array_filter($extracted, fn ($s) => strlen($s) > 2 && strlen($s) < 40);
            if (! empty($valid)) {
                $suggestions = array_values(array_slice($valid, 0, 3));
            }
            // Strip the SUGGESTIONS line from user reply
            $reply = trim(preg_replace('/SUGGESTIONS:\s*.+$/i', '', $reply));
        }

        return [
            'reply' => $reply,
            'suggestions' => $suggestions,
        ];
    }
}
