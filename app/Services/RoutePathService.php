<?php

namespace App\Services;

use App\Models\Location;

class RoutePathService
{
    private const OVERLAND_GROUPS = [
        'IDJKT' => 'JAVA',
        'IDSUB' => 'JAVA',
        'SGSIN' => 'MALAY_PENINSULA',
        'CNSHA' => 'CHINA_MAINLAND',
        'KRPUS' => 'KOREA_PENINSULA',
        'AEDXB' => 'ARABIAN_GULF',
        'NLRTM' => 'WESTERN_EUROPE',
        'USLAX' => 'NORTH_AMERICA',
    ];

    private const SEA_CORRIDORS = [
        'KRPUS|USLAX' => [
            [35.10, 129.04], [34.00, 137.00], [37.50, 144.50], [42.50, 158.00],
            [45.50, 174.00], [45.20, 192.00], [42.80, 210.00], [38.80, 226.00], [33.74, 241.73],
        ],
        'CNSHA|USLAX' => [
            [31.23, 121.47], [30.40, 131.50], [34.80, 145.00], [40.50, 164.00],
            [42.50, 184.00], [40.80, 206.00], [37.50, 226.00], [33.74, 241.73],
        ],
        'SGSIN|USLAX' => [
            [1.29, 103.85], [12.00, 114.00], [20.60, 121.60], [26.50, 136.00],
            [34.00, 158.00], [39.20, 182.00], [39.50, 206.00], [36.80, 226.00], [33.74, 241.73],
        ],
        'NLRTM|USLAX' => [
            [51.92, 4.48], [46.50, -14.00], [38.00, -34.00], [26.00, -56.00],
            [18.50, -71.50], [9.45, -79.92], [8.85, -79.52], [12.50, -94.00], [21.00, -109.00], [33.74, -118.27],
        ],
        'IDJKT|NLRTM' => [
            [-6.10, 106.88], [1.29, 103.85], [5.80, 80.50], [12.60, 43.40],
            [29.90, 32.55], [35.20, 20.00], [35.95, -5.60], [46.50, -5.50], [51.92, 4.48],
        ],
        'SGSIN|NLRTM' => [
            [1.29, 103.85], [5.80, 80.50], [12.60, 43.40], [29.90, 32.55],
            [35.20, 20.00], [35.95, -5.60], [46.50, -5.50], [51.92, 4.48],
        ],
        'AEDXB|NLRTM' => [
            [25.01, 55.06], [14.50, 53.00], [12.60, 43.40], [29.90, 32.55],
            [35.80, 16.00], [35.95, -5.60], [51.92, 4.48],
        ],
        'SGSIN|AEDXB' => [
            [1.29, 103.85], [5.70, 95.30], [5.80, 80.50], [12.20, 64.00], [25.01, 55.06],
        ],
    ];

    public function normalizeLng(float $lng): float
    {
        while ($lng > 180.0) {
            $lng -= 360.0;
        }
        while ($lng < -180.0) {
            $lng += 360.0;
        }

        return $lng;
    }

    public function shortestDeltaLng(float $lng1, float $lng2): float
    {
        $d = $this->normalizeLng($lng2) - $this->normalizeLng($lng1);
        if ($d > 180.0) {
            $d -= 360.0;
        }
        if ($d < -180.0) {
            $d += 360.0;
        }

        return $d;
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($this->shortestDeltaLng($lng1, $lng2));
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        return 2 * 6371.0 * asin(min(1.0, sqrt($a)));
    }

    /**
     * Validate whether LAND (overland trucking) can physically traverse between origin and destination.
     */
    public function isOverlandConnected(?Location $origin, ?Location $destination): bool
    {
        if (! $origin || ! $destination) {
            return false;
        }

        $code1 = strtoupper((string) $origin->code);
        $code2 = strtoupper((string) $destination->code);

        if (isset(self::OVERLAND_GROUPS[$code1], self::OVERLAND_GROUPS[$code2])) {
            return self::OVERLAND_GROUPS[$code1] === self::OVERLAND_GROUPS[$code2];
        }

        $dist = $this->haversineKm(
            (float) $origin->latitude,
            (float) $origin->longitude,
            (float) $destination->latitude,
            (float) $destination->longitude
        );

        if ($origin->country && $destination->country && strcasecmp($origin->country, $destination->country) !== 0 && $dist > 900.0) {
            return false;
        }

        return $dist <= 1500.0;
    }

    /**
     * Interpolate realistic next coordinate using maritime sea corridors or shortest spherical arc across 180 deg.
     *
     * @return array{lat: float, lng: float}
     */
    public function interpolateWaypoint(?Location $origin, ?Location $destination, string $mode, float $fraction): array
    {
        $lat1 = $origin ? (float) $origin->latitude : -6.1042;
        $lng1 = $origin ? (float) $origin->longitude : 106.8833;
        $lat2 = $destination ? (float) $destination->latitude : 35.1796;
        $lng2 = $destination ? (float) $destination->longitude : 129.0756;

        $f = max(0.0, min(1.0, $fraction));
        if ($f >= 1.0) {
            return ['lat' => $lat2, 'lng' => $this->normalizeLng($lng2)];
        }

        $upperMode = strtoupper($mode);
        if ($upperMode === 'SEA' && $origin && $destination) {
            $poly = $this->resolveSeaPolyline($origin->code, $destination->code);
            if ($poly !== null) {
                return $this->samplePolyline($poly, $f);
            }
        }

        if ($upperMode === 'AIR') {
            return $this->sampleGreatCircle($lat1, $lng1, $lat2, $lng2, $f);
        }

        $deltaLng = $this->shortestDeltaLng($lng1, $lng2);
        return [
            'lat' => round($lat1 + $f * ($lat2 - $lat1), 6),
            'lng' => round($this->normalizeLng($lng1 + $f * $deltaLng), 6),
        ];
    }

    private function resolveSeaPolyline(?string $c1, ?string $c2): ?array
    {
        if (! $c1 || ! $c2) {
            return null;
        }
        $k1 = strtoupper($c1) . '|' . strtoupper($c2);
        if (isset(self::SEA_CORRIDORS[$k1])) {
            return self::SEA_CORRIDORS[$k1];
        }
        $k2 = strtoupper($c2) . '|' . strtoupper($c1);
        if (isset(self::SEA_CORRIDORS[$k2])) {
            return array_reverse(self::SEA_CORRIDORS[$k2]);
        }

        return null;
    }

    private function samplePolyline(array $points, float $fraction): array
    {
        $count = count($points);
        if ($count < 2) {
            return ['lat' => $points[0][0], 'lng' => $this->normalizeLng($points[0][1])];
        }
        $scaled = $fraction * ($count - 1);
        $idx = min($count - 2, (int) floor($scaled));
        $segF = $scaled - $idx;

        $p1 = $points[$idx];
        $p2 = $points[$idx + 1];

        return [
            'lat' => round($p1[0] + $segF * ($p2[0] - $p1[0]), 6),
            'lng' => round($this->normalizeLng($p1[1] + $segF * ($p2[1] - $p1[1])), 6),
        ];
    }

    private function sampleGreatCircle(float $lat1, float $lng1, float $lat2, float $lng2, float $f): array
    {
        $rLat1 = deg2rad($lat1);
        $rLon1 = deg2rad($lng1);
        $rLat2 = deg2rad($lat2);
        $rLon2 = deg2rad($lng1 + $this->shortestDeltaLng($lng1, $lng2));

        $d = 2 * asin(min(1.0, sqrt(
            sin(($rLat2 - $rLat1) / 2) ** 2
            + cos($rLat1) * cos($rLat2) * (sin(($rLon2 - $rLon1) / 2) ** 2)
        )));

        if ($d < 0.0001) {
            return ['lat' => $lat1, 'lng' => $this->normalizeLng($lng1)];
        }

        $A = sin((1 - $f) * $d) / sin($d);
        $B = sin($f * $d) / sin($d);

        $x = $A * cos($rLat1) * cos($rLon1) + $B * cos($rLat2) * cos($rLon2);
        $y = $A * cos($rLat1) * sin($rLon1) + $B * cos($rLat2) * sin($rLon2);
        $z = $A * sin($rLat1) + $B * sin($rLat2);

        return [
            'lat' => round(rad2deg(atan2($z, sqrt($x ** 2 + $y ** 2))), 6),
            'lng' => round($this->normalizeLng(rad2deg(atan2($y, $x))), 6),
        ];
    }
}
