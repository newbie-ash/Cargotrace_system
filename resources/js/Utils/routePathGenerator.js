/**
 * CargoTrace (Delixie) - Realistic Transport Route & Nautical Corridor Engine
 *
 * Prevents maritime cargo (SEA) from cutting across landmasses (e.g., across Java island),
 * routes overland freight (LAND) along highway corridors, and generates great-circle
 * flight paths for air freight (AIR).
 */

// Calculate heading angle in degrees between two LatLng points
export const calculateBearing = (startLat, startLng, endLat, endLng) => {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const toDeg = (rad) => (rad * 180) / Math.PI;

    const lat1 = toRad(startLat);
    const lat2 = toRad(endLat);
    const dLng = toRad(endLng - startLng);

    const y = Math.sin(dLng) * Math.cos(lat2);
    const x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng);
    const brng = toDeg(Math.atan2(y, x));
    return (brng + 360) % 360;
};

// Spherical Great-Circle Interpolation for AIR routes
const interpolateGreatCircle = (p1, p2, steps = 30) => {
    const toRad = (d) => (d * Math.PI) / 180;
    const toDeg = (r) => (r * 180) / Math.PI;

    const lat1 = toRad(p1.lat);
    const lon1 = toRad(p1.lng);
    const lat2 = toRad(p2.lat);
    const lon2 = toRad(p2.lng);

    const d = 2 * Math.asin(Math.sqrt(
        Math.sin((lat2 - lat1) / 2) ** 2 +
        Math.cos(lat1) * Math.cos(lat2) * (Math.sin((lon2 - lon1) / 2) ** 2)
    ));

    if (d < 0.0001) {
        return [{ lat: p1.lat, lng: p1.lng }];
    }

    const points = [];
    for (let i = 0; i <= steps; i++) {
        const f = i / steps;
        const A = Math.sin((1 - f) * d) / Math.sin(d);
        const B = Math.sin(f * d) / Math.sin(d);

        const x = A * Math.cos(lat1) * Math.cos(lon1) + B * Math.cos(lat2) * Math.cos(lon2);
        const y = A * Math.cos(lat1) * Math.sin(lon1) + B * Math.cos(lat2) * Math.sin(lon2);
        const z = A * Math.sin(lat1) + B * Math.sin(lat2);

        const lat = Math.atan2(z, Math.sqrt(x ** 2 + y ** 2));
        const lon = Math.atan2(y, x);

        points.push({ lat: toDeg(lat), lng: toDeg(lon) });
    }
    return points;
};

// =========================================================================
// Standard Maritime Sea Lanes (Nautical Corridors)
// =========================================================================

// 1. Java Sea Corridor: Jakarta (Tanjung Priok) <-> Surabaya (Tanjung Perak)
// Strictly sails in the water of Java Sea north of Java island
const NAUTICAL_JAKARTA_SURABAYA = [
    { lat: -6.00, lng: 106.92 }, // Teluk Jakarta (Keluar Pelabuhan Tanjung Priok)
    { lat: -5.85, lng: 107.50 }, // Laut Jawa lepas Karawang
    { lat: -5.80, lng: 108.40 }, // Laut Jawa lepas Indramayu
    { lat: -6.15, lng: 109.15 }, // Laut Jawa utara Cirebon
    { lat: -6.35, lng: 109.90 }, // Laut Jawa utara Tegal & Pekalongan
    { lat: -6.20, lng: 110.50 }, // Laut Jawa utara Semarang
    { lat: -6.10, lng: 111.00 }, // Laut Jawa memutari Tanjung Jati (Jepara)
    { lat: -6.40, lng: 111.60 }, // Laut Jawa utara Rembang
    { lat: -6.55, lng: 112.15 }, // Laut Jawa utara Tuban
    { lat: -6.80, lng: 112.65 }, // Selat Madura utara (Ujung Pangkah)
    { lat: -7.05, lng: 112.72 }, // Alur Pelayaran Barat Surabaya (APBS)
];

// 2. Jakarta (Tanjung Priok) <-> Singapore (PSA Singapore)
const NAUTICAL_JAKARTA_SINGAPORE = [
    { lat: -5.80, lng: 106.85 }, // Laut Jawa barat daya
    { lat: -3.30, lng: 106.10 }, // Selat Bangka selatan
    { lat: -2.10, lng: 105.40 }, // Selat Bangka tengah
    { lat: -1.40, lng: 105.10 }, // Selat Bangka utara
    { lat: -0.20, lng: 104.80 }, // Laut Natuna lepas Lingga
    { lat: 0.90, lng: 104.30 },  // Selat Riau utara
    { lat: 1.20, lng: 103.95 },  // Selat Singapura timur
];

// 3. Surabaya (Tanjung Perak) <-> Singapore (PSA Singapore)
const NAUTICAL_SURABAYA_SINGAPORE = [
    { lat: -6.85, lng: 112.65 }, // Selat Madura utara
    { lat: -5.60, lng: 110.50 }, // Laut Jawa tengah (Karimunjawa utara)
    { lat: -3.50, lng: 108.00 }, // Selat Karimata
    { lat: -1.50, lng: 105.50 }, // Selat Bangka utara
    { lat: 0.80, lng: 104.40 },  // Kepulauan Riau
    { lat: 1.20, lng: 103.95 },  // Selat Singapura
];

// 4. Singapore <-> Jebel Ali (Dubai)
const NAUTICAL_SINGAPORE_DUBAI = [
    { lat: 1.30, lng: 103.50 },  // Selat Malaka selatan
    { lat: 2.50, lng: 101.50 },  // Selat Malaka tengah
    { lat: 5.60, lng: 95.30 },   // Pintu Keluar Selat Malaka (Sabang, Aceh)
    { lat: 5.80, lng: 80.50 },   // Samudera Hindia selatan Sri Lanka
    { lat: 11.50, lng: 65.00 },  // Laut Arab tengah
    { lat: 24.50, lng: 58.50 },  // Teluk Oman barat daya
    { lat: 26.15, lng: 56.40 },  // Selat Hormuz
];

// 5. Singapore <-> Rotterdam (Europe via Malacca & Suez)
const NAUTICAL_SINGAPORE_ROTTERDAM = [
    { lat: 1.30, lng: 103.50 },  // Selat Malaka selatan
    { lat: 2.50, lng: 101.50 },  // Selat Malaka tengah
    { lat: 5.60, lng: 95.30 },   // Sabang, Aceh
    { lat: 5.80, lng: 80.50 },   // Samudera Hindia selatan Sri Lanka
    { lat: 11.50, lng: 55.00 },  // Laut Arab barat
    { lat: 12.60, lng: 48.00 },  // Teluk Aden tengah
    { lat: 12.60, lng: 43.40 },  // Selat Bab-el-Mandeb
    { lat: 17.00, lng: 40.50 },  // Laut Merah selatan
    { lat: 23.00, lng: 37.50 },  // Laut Merah tengah
    { lat: 27.50, lng: 34.00 },  // Teluk Suez
    { lat: 29.90, lng: 32.55 },  // Terusan Suez selatan
    { lat: 31.25, lng: 32.30 },  // Terusan Suez utara (Port Said)
    { lat: 34.50, lng: 25.00 },  // Laut Mediterania timur (Kreta selatan)
    { lat: 36.50, lng: 15.00 },  // Laut Mediterania tengah (Sisilia selatan)
    { lat: 36.80, lng: 1.00 },   // Laut Mediterania barat
    { lat: 35.95, lng: -5.60 },  // Selat Gibraltar
    { lat: 38.70, lng: -9.50 },  // Samudera Atlantik lepas Portugal (Lisbon)
    { lat: 45.50, lng: -5.50 },  // Teluk Biscay lepas pantai Prancis
    { lat: 49.50, lng: -3.00 },  // Pintu Masuk Selat Inggris
    { lat: 51.00, lng: 1.50 },   // Selat Dover
];

// 6. Dubai (Jebel Ali) <-> Rotterdam (via Suez)
const NAUTICAL_DUBAI_ROTTERDAM = [
    { lat: 26.15, lng: 56.40 },  // Selat Hormuz
    { lat: 24.50, lng: 58.50 },  // Teluk Oman
    { lat: 15.00, lng: 54.00 },  // Laut Arab barat
    { lat: 12.60, lng: 48.00 },  // Teluk Aden
    { lat: 12.60, lng: 43.40 },  // Bab-el-Mandeb
    { lat: 23.00, lng: 37.50 },  // Laut Merah tengah
    { lat: 29.90, lng: 32.55 },  // Terusan Suez
    { lat: 31.25, lng: 32.30 },  // Port Said
    { lat: 36.50, lng: 15.00 },  // Mediterania
    { lat: 35.95, lng: -5.60 },  // Gibraltar
    { lat: 38.70, lng: -9.50 },  // Atlantik
    { lat: 50.00, lng: -1.00 },  // Selat Inggris
    { lat: 51.00, lng: 1.50 },   // Dover
];

// 7. Singapore / Jakarta <-> Shanghai (via South China Sea & Taiwan Strait)
const NAUTICAL_SEASIA_SHANGHAI = [
    { lat: 3.50, lng: 106.00 },  // Laut Natuna
    { lat: 8.00, lng: 110.00 },  // Laut Cina Selatan selatan
    { lat: 13.50, lng: 113.00 }, // Laut Cina Selatan tengah
    { lat: 18.50, lng: 117.00 }, // Lepas Filipina barat
    { lat: 23.50, lng: 120.00 }, // Selat Taiwan
    { lat: 28.00, lng: 122.50 }, // Laut Cina Timur
];

// 8. Shanghai <-> Busan (via Korea Strait)
const NAUTICAL_SHANGHAI_BUSAN = [
    { lat: 32.00, lng: 123.50 }, // Laut Cina Timur
    { lat: 33.50, lng: 127.00 }, // Selat Korea selatan (Jeju timur)
    { lat: 34.80, lng: 128.80 }, // Menuju Pelabuhan Busan
];

// =========================================================================
// Overland Highway Corridors (LAND Mode)
// =========================================================================

// Tol Trans-Jawa: Jakarta <-> Surabaya
const OVERLAND_JAKARTA_SURABAYA = [
    { lat: -6.25, lng: 107.00 }, // Bekasi
    { lat: -6.40, lng: 107.45 }, // Cikampek
    { lat: -6.55, lng: 107.75 }, // Subang (Cipali)
    { lat: -6.72, lng: 108.55 }, // Cirebon
    { lat: -6.87, lng: 109.05 }, // Brebes
    { lat: -6.88, lng: 109.13 }, // Tegal
    { lat: -6.89, lng: 109.67 }, // Pekalongan
    { lat: -6.99, lng: 110.42 }, // Semarang
    { lat: -7.33, lng: 110.50 }, // Salatiga
    { lat: -7.56, lng: 110.82 }, // Solo
    { lat: -7.41, lng: 111.45 }, // Ngawi
    { lat: -7.62, lng: 111.53 }, // Madiun
    { lat: -7.60, lng: 111.90 }, // Nganjuk
    { lat: -7.55, lng: 112.23 }, // Jombang
    { lat: -7.47, lng: 112.43 }, // Mojokerto
    { lat: -7.26, lng: 112.74 }, // Surabaya
];

/**
 * Identify matching nautical or overland corridor between two locations
 */
const findIntermediateCorridor = (p1, p2, transportMode) => {
    const code1 = p1.code || '';
    const code2 = p2.code || '';

    // ================= AIR MODE =================
    if (transportMode === 'AIR') {
        // Great-Circle Arc through the sky
        const gcPoints = interpolateGreatCircle(p1, p2, 25);
        // Exclude first and last to prevent duplication
        return gcPoints.slice(1, -1);
    }

    // ================= LAND MODE =================
    if (transportMode === 'LAND') {
        if ((code1 === 'IDJKT' && code2 === 'IDSUB') ||
            (Math.abs(p1.lat - (-6.1)) < 0.3 && Math.abs(p2.lat - (-7.2)) < 0.3 && p1.lng < p2.lng)) {
            return OVERLAND_JAKARTA_SURABAYA;
        }
        if ((code1 === 'IDSUB' && code2 === 'IDJKT') ||
            (Math.abs(p1.lat - (-7.2)) < 0.3 && Math.abs(p2.lat - (-6.1)) < 0.3 && p1.lng > p2.lng)) {
            return [...OVERLAND_JAKARTA_SURABAYA].reverse();
        }
        return []; // Standard direct line for overland if no custom corridor
    }

    // ================= SEA MODE =================
    // 1. Jakarta <-> Surabaya (Crucial: Sails strictly in Java Sea, NO land crossing)
    const isJakarta = (p) => (p.code === 'IDJKT') || (Math.abs(p.lat - (-6.10)) < 0.3 && Math.abs(p.lng - 106.88) < 0.4);
    const isSurabaya = (p) => (p.code === 'IDSUB') || (Math.abs(p.lat - (-7.20)) < 0.3 && Math.abs(p.lng - 112.73) < 0.4);

    if (isJakarta(p1) && isSurabaya(p2)) {
        return NAUTICAL_JAKARTA_SURABAYA;
    }
    if (isSurabaya(p1) && isJakarta(p2)) {
        return [...NAUTICAL_JAKARTA_SURABAYA].reverse();
    }

    // General Java Sea routing: if both points are on Java north coast (lng 106 to 114, lat -8 to -6)
    if (p1.lat < -6.0 && p2.lat < -6.0 && Math.abs(p1.lng - p2.lng) > 2.0 && p1.lat > -8.5 && p2.lat > -8.5) {
        // Eastward in Java Sea
        if (p1.lng < p2.lng) {
            return NAUTICAL_JAKARTA_SURABAYA.filter((pt) => pt.lng > p1.lng + 0.3 && pt.lng < p2.lng - 0.3);
        } else {
            // Westward in Java Sea
            return [...NAUTICAL_JAKARTA_SURABAYA]
                .reverse()
                .filter((pt) => pt.lng < p1.lng - 0.3 && pt.lng > p2.lng + 0.3);
        }
    }

    // 2. Jakarta <-> Singapore
    const isSingapore = (p) => (p.code === 'SGSIN') || (Math.abs(p.lat - 1.29) < 0.4 && Math.abs(p.lng - 103.85) < 0.4);
    if (isJakarta(p1) && isSingapore(p2)) {
        return NAUTICAL_JAKARTA_SINGAPORE;
    }
    if (isSingapore(p1) && isJakarta(p2)) {
        return [...NAUTICAL_JAKARTA_SINGAPORE].reverse();
    }

    // 3. Surabaya <-> Singapore
    if (isSurabaya(p1) && isSingapore(p2)) {
        return NAUTICAL_SURABAYA_SINGAPORE;
    }
    if (isSingapore(p1) && isSurabaya(p2)) {
        return [...NAUTICAL_SURABAYA_SINGAPORE].reverse();
    }

    // 4. Singapore <-> Dubai
    const isDubai = (p) => (p.code === 'AEDXB') || (Math.abs(p.lat - 25.01) < 0.5 && Math.abs(p.lng - 55.06) < 0.5);
    if (isSingapore(p1) && isDubai(p2)) {
        return NAUTICAL_SINGAPORE_DUBAI;
    }
    if (isDubai(p1) && isSingapore(p2)) {
        return [...NAUTICAL_SINGAPORE_DUBAI].reverse();
    }

    // 5. Singapore / Jakarta <-> Rotterdam
    const isRotterdam = (p) => (p.code === 'NLRTM') || (Math.abs(p.lat - 51.92) < 0.5 && Math.abs(p.lng - 4.47) < 0.5);
    if ((isSingapore(p1) || isJakarta(p1)) && isRotterdam(p2)) {
        const pre = isJakarta(p1) ? NAUTICAL_JAKARTA_SINGAPORE : [];
        return [...pre, ...NAUTICAL_SINGAPORE_ROTTERDAM];
    }
    if (isRotterdam(p1) && (isSingapore(p2) || isJakarta(p2))) {
        const post = isJakarta(p2) ? [...NAUTICAL_JAKARTA_SINGAPORE].reverse() : [];
        return [...[...NAUTICAL_SINGAPORE_ROTTERDAM].reverse(), ...post];
    }

    // 6. Dubai <-> Rotterdam
    if (isDubai(p1) && isRotterdam(p2)) {
        return NAUTICAL_DUBAI_ROTTERDAM;
    }
    if (isRotterdam(p1) && isDubai(p2)) {
        return [...NAUTICAL_DUBAI_ROTTERDAM].reverse();
    }

    // 7. SE Asia <-> Shanghai
    const isShanghai = (p) => (p.code === 'CNSHA') || (Math.abs(p.lat - 31.23) < 0.5 && Math.abs(p.lng - 121.47) < 0.5);
    if ((isSingapore(p1) || isJakarta(p1)) && isShanghai(p2)) {
        return NAUTICAL_SEASIA_SHANGHAI;
    }
    if (isShanghai(p1) && (isSingapore(p2) || isJakarta(p2))) {
        return [...NAUTICAL_SEASIA_SHANGHAI].reverse();
    }

    // 8. Shanghai <-> Busan
    const isBusan = (p) => (p.code === 'KRPUS') || (Math.abs(p.lat - 35.10) < 0.5 && Math.abs(p.lng - 129.04) < 0.5);
    if (isShanghai(p1) && isBusan(p2)) {
        return NAUTICAL_SHANGHAI_BUSAN;
    }
    if (isBusan(p1) && isShanghai(p2)) {
        return [...NAUTICAL_SHANGHAI_BUSAN].reverse();
    }

    // Default: no additional intermediate corridor
    return [];
};

/**
 * Build the full ordered list of coordinates for the route, inserting
 * maritime sea lanes or highway corridors between consecutive waypoint stops.
 */
export const buildFullRouteWaypoints = (rawWaypoints, transportMode = 'SEA') => {
    if (!rawWaypoints || rawWaypoints.length < 2) {
        return rawWaypoints || [];
    }

    const fullList = [];

    for (let i = 0; i < rawWaypoints.length - 1; i++) {
        const start = rawWaypoints[i];
        const end = rawWaypoints[i + 1];

        // Push start stop
        fullList.push(start);

        // Find intermediate navigational corridor
        const corridor = findIntermediateCorridor(start, end, transportMode);
        corridor.forEach((pt) => {
            fullList.push({
                ...pt,
                isNavigational: true,
                type: 'SEA_LANE',
                name: 'Alur Pelayaran Laut',
            });
        });
    }

    // Push final destination stop
    fullList.push(rawWaypoints[rawWaypoints.length - 1]);

    return fullList;
};

/**
 * Generate interpolated dense coordinates for smooth 60 FPS vehicle motion
 */
export const buildDenseRoute = (waypoints) => {
    const dense = [];
    if (!waypoints || waypoints.length < 2) return dense;

    for (let i = 0; i < waypoints.length - 1; i++) {
        const p1 = waypoints[i];
        const p2 = waypoints[i + 1];

        const steps = 30; // 30 smooth interpolated steps per route segment
        for (let s = 0; s < steps; s++) {
            const t = s / steps;
            const lat = p1.lat + (p2.lat - p1.lat) * t;
            const lng = p1.lng + (p2.lng - p1.lng) * t;
            dense.push({ lat, lng, segmentStart: p1, segmentEnd: p2 });
        }
    }
    const last = waypoints[waypoints.length - 1];
    dense.push({ lat: last.lat, lng: last.lng, segmentStart: last, segmentEnd: last });
    return dense;
};
