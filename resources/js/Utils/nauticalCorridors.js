/**
 * Global Maritime Sea Lanes, Overland Highway Corridors & Antimeridian Utilities
 * Supports weighted Dijkstra shortest-path across 8+ world ports including Trans-Pacific (180 deg) and Panama Canal.
 */

export const HUB_COORDS = {
    IDJKT: { lat: -6.10, lng: 106.88 },
    IDSUB: { lat: -7.20, lng: 112.73 },
    SGSIN: { lat: 1.29, lng: 103.85 },
    AEDXB: { lat: 25.01, lng: 55.06 },
    NLRTM: { lat: 51.92, lng: 4.48 },
    CNSHA: { lat: 31.23, lng: 121.47 },
    KRPUS: { lat: 35.10, lng: 129.04 },
    USLAX: { lat: 33.74, lng: -118.27 },
};

export const normalizeLng = (lng) => {
    let v = Number(lng);
    while (v > 180) v -= 360;
    while (v < -180) v += 360;
    return v;
};

export const shortestDeltaLng = (lng1, lng2) => {
    let d = normalizeLng(lng2) - normalizeLng(lng1);
    if (d > 180) d -= 360;
    if (d < -180) d += 360;
    return d;
};

/**
 * Keep consecutive longitudes continuous when crossing the 180-degree Antimeridian (e.g. Pacific Ocean).
 */
export const unwrapLongitudeSequence = (points) => {
    if (!Array.isArray(points) || points.length === 0) return [];
    const out = [{ ...points[0], lng: normalizeLng(points[0].lng) }];
    for (let i = 1; i < points.length; i++) {
        const prevLng = out[i - 1].lng;
        let currLng = normalizeLng(points[i].lng);
        while (currLng - prevLng > 180) currLng -= 360;
        while (currLng - prevLng < -180) currLng += 360;
        out.push({ ...points[i], lng: currLng });
    }
    return out;
};

export const haversineKm = (a, b) => {
    const R = 6371;
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(b.lat - a.lat);
    const dLng = toRad(shortestDeltaLng(a.lng, b.lng));
    const s =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(a.lat)) * Math.cos(toRad(b.lat)) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.asin(Math.min(1, Math.sqrt(s)));
};

const SEA_EDGES = [
    {
        from: 'IDJKT',
        to: 'IDSUB',
        points: [
            { lat: -5.95, lng: 106.95 }, { lat: -5.80, lng: 108.40 }, { lat: -6.20, lng: 110.20 },
            { lat: -6.40, lng: 111.70 }, { lat: -6.85, lng: 112.70 },
        ],
    },
    {
        from: 'IDJKT',
        to: 'SGSIN',
        points: [
            { lat: -5.80, lng: 106.85 }, { lat: -3.20, lng: 106.05 }, { lat: -1.40, lng: 105.10 },
            { lat: 0.40, lng: 104.55 }, { lat: 1.20, lng: 103.95 },
        ],
    },
    {
        from: 'IDSUB',
        to: 'SGSIN',
        points: [
            { lat: -6.85, lng: 112.65 }, { lat: -4.80, lng: 109.50 }, { lat: -1.80, lng: 105.70 },
            { lat: 0.60, lng: 104.45 }, { lat: 1.20, lng: 103.95 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'AEDXB',
        points: [
            { lat: 1.30, lng: 103.50 }, { lat: 3.10, lng: 100.70 }, { lat: 5.70, lng: 95.30 },
            { lat: 5.80, lng: 80.50 }, { lat: 12.20, lng: 64.00 }, { lat: 24.50, lng: 58.50 },
            { lat: 26.25, lng: 56.40 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'NLRTM',
        points: [
            { lat: 1.30, lng: 103.50 }, { lat: 5.60, lng: 95.30 }, { lat: 5.80, lng: 80.50 },
            { lat: 12.00, lng: 50.00 }, { lat: 12.60, lng: 43.40 }, { lat: 22.00, lng: 38.00 },
            { lat: 29.90, lng: 32.55 }, { lat: 31.30, lng: 32.30 }, { lat: 35.20, lng: 20.00 },
            { lat: 36.80, lng: 3.00 }, { lat: 35.95, lng: -5.60 }, { lat: 38.80, lng: -9.60 },
            { lat: 46.50, lng: -5.50 }, { lat: 50.60, lng: 0.80 },
        ],
    },
    {
        from: 'AEDXB',
        to: 'NLRTM',
        points: [
            { lat: 26.20, lng: 56.40 }, { lat: 24.40, lng: 58.60 }, { lat: 14.50, lng: 53.00 },
            { lat: 12.60, lng: 43.40 }, { lat: 22.00, lng: 38.00 }, { lat: 29.90, lng: 32.55 },
            { lat: 31.30, lng: 32.30 }, { lat: 35.80, lng: 16.00 }, { lat: 35.95, lng: -5.60 },
            { lat: 38.80, lng: -9.60 }, { lat: 50.40, lng: -0.50 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'CNSHA',
        points: [
            { lat: 3.50, lng: 106.00 }, { lat: 8.50, lng: 110.50 }, { lat: 15.00, lng: 114.50 },
            { lat: 21.50, lng: 118.50 }, { lat: 26.50, lng: 121.60 }, { lat: 30.20, lng: 122.60 },
        ],
    },
    {
        from: 'CNSHA',
        to: 'KRPUS',
        points: [
            { lat: 31.50, lng: 123.00 }, { lat: 33.40, lng: 126.80 }, { lat: 34.70, lng: 128.70 },
        ],
    },
    // Trans-Pacific North Great Circle Ocean Lane (crosses 180 deg ocean, zero land crossings)
    {
        from: 'KRPUS',
        to: 'USLAX',
        points: [
            { lat: 34.60, lng: 129.80 }, { lat: 34.00, lng: 137.00 }, { lat: 37.50, lng: 144.50 },
            { lat: 42.50, lng: 158.00 }, { lat: 45.50, lng: 174.00 }, { lat: 45.20, lng: -168.00 },
            { lat: 42.80, lng: -150.00 }, { lat: 38.80, lng: -134.00 }, { lat: 35.20, lng: -123.00 },
        ],
    },
    {
        from: 'CNSHA',
        to: 'USLAX',
        points: [
            { lat: 31.20, lng: 123.20 }, { lat: 30.40, lng: 131.50 }, { lat: 34.80, lng: 145.00 },
            { lat: 40.50, lng: 164.00 }, { lat: 42.50, lng: -176.00 }, { lat: 40.80, lng: -154.00 },
            { lat: 37.50, lng: -134.00 }, { lat: 34.80, lng: -122.50 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'USLAX',
        points: [
            { lat: 3.50, lng: 106.50 }, { lat: 12.00, lng: 114.00 }, { lat: 20.60, lng: 121.60 },
            { lat: 26.50, lng: 136.00 }, { lat: 34.00, lng: 158.00 }, { lat: 39.20, lng: -178.00 },
            { lat: 39.50, lng: -154.00 }, { lat: 36.80, lng: -134.00 }, { lat: 34.60, lng: -122.20 },
        ],
    },
    // Trans-Atlantic + Panama Canal Ocean Lane (Europe <-> US West Coast)
    {
        from: 'NLRTM',
        to: 'USLAX',
        points: [
            { lat: 50.30, lng: -2.80 }, { lat: 46.50, lng: -14.00 }, { lat: 38.00, lng: -34.00 },
            { lat: 26.00, lng: -56.00 }, { lat: 18.50, lng: -71.50 }, { lat: 9.45, lng: -79.92 },
            { lat: 8.85, lng: -79.52 }, { lat: 12.50, lng: -94.00 }, { lat: 21.00, lng: -109.00 },
            { lat: 29.50, lng: -116.80 },
        ],
    },
];

const OVERLAND_JAKARTA_SURABAYA = [
    { lat: -6.25, lng: 107.00 }, { lat: -6.40, lng: 107.45 }, { lat: -6.55, lng: 107.75 },
    { lat: -6.72, lng: 108.55 }, { lat: -6.88, lng: 109.13 }, { lat: -6.89, lng: 109.67 },
    { lat: -6.99, lng: 110.42 }, { lat: -7.33, lng: 110.50 }, { lat: -7.56, lng: 110.82 },
    { lat: -7.41, lng: 111.45 }, { lat: -7.62, lng: 111.53 }, { lat: -7.60, lng: 111.90 },
    { lat: -7.55, lng: 112.23 }, { lat: -7.47, lng: 112.43 },
];

const OVERLAND_GROUPS = {
    IDJKT: 'JAVA',
    IDSUB: 'JAVA',
    SGSIN: 'MALAY_PENINSULA',
    CNSHA: 'CHINA_MAINLAND',
    KRPUS: 'KOREA_PENINSULA',
    AEDXB: 'ARABIAN_GULF',
    NLRTM: 'WESTERN_EUROPE',
    USLAX: 'NORTH_AMERICA',
};

const edgeDistanceKm = (startPt, pts, endPt) => {
    const seq = [startPt, ...pts, endPt];
    let total = 0;
    for (let i = 0; i < seq.length - 1; i++) total += haversineKm(seq[i], seq[i + 1]);
    return total;
};

export const resolveHubCode = (p) => {
    if (!p) return null;
    if (p.code && HUB_COORDS[p.code]) return p.code;
    let bestCode = null;
    let bestDist = Infinity;
    for (const [code, coord] of Object.entries(HUB_COORDS)) {
        const d = haversineKm({ lat: Number(p.lat), lng: Number(p.lng) }, coord);
        if (d < 350 && d < bestDist) {
            bestDist = d;
            bestCode = code;
        }
    }
    return bestCode;
};

export const findSeaCorridor = (p1, p2) => {
    const startHub = resolveHubCode(p1);
    const endHub = resolveHubCode(p2);

    if (startHub && endHub && startHub !== endHub) {
        const adj = {};
        SEA_EDGES.forEach((edge) => {
            adj[edge.from] = adj[edge.from] || [];
            adj[edge.to] = adj[edge.to] || [];
            const weight = edgeDistanceKm(HUB_COORDS[edge.from], edge.points, HUB_COORDS[edge.to]);
            adj[edge.from].push({ next: edge.to, pts: edge.points, weight });
            adj[edge.to].push({ next: edge.from, pts: [...edge.points].reverse(), weight });
        });

        const dist = { [startHub]: 0 };
        const pathTo = { [startHub]: [] };
        const visited = new Set();
        const nodes = Object.keys(HUB_COORDS);

        while (visited.size < nodes.length) {
            let curr = null;
            for (const n of nodes) {
                if (!visited.has(n) && dist[n] !== undefined && (curr === null || dist[n] < dist[curr])) curr = n;
            }
            if (curr === null || curr === endHub) break;
            visited.add(curr);

            for (const step of adj[curr] || []) {
                if (visited.has(step.next)) continue;
                const cand = dist[curr] + step.weight;
                if (dist[step.next] === undefined || cand < dist[step.next]) {
                    dist[step.next] = cand;
                    const suffix = step.next === endHub ? step.pts : [...step.pts, HUB_COORDS[step.next]];
                    pathTo[step.next] = [...pathTo[curr], ...suffix];
                }
            }
        }
        if (pathTo[endHub]) return pathTo[endHub];
    }

    if (p1.lat < -5.9 && p2.lat < -5.9 && Math.abs(p1.lng - p2.lng) > 1.5 && p1.lat > -8.6 && p2.lat > -8.6) {
        const jktSby = SEA_EDGES[0].points;
        return p1.lng < p2.lng
            ? jktSby.filter((pt) => pt.lng > p1.lng + 0.25 && pt.lng < p2.lng - 0.25)
            : [...jktSby].reverse().filter((pt) => pt.lng < p1.lng - 0.25 && pt.lng > p2.lng + 0.25);
    }

    return [];
};

export const isLandRouteFeasible = (loc1, loc2) => {
    if (!loc1 || !loc2) return false;
    const p1 = { code: loc1.code, lat: Number(loc1.latitude ?? loc1.lat), lng: Number(loc1.longitude ?? loc1.lng) };
    const p2 = { code: loc2.code, lat: Number(loc2.latitude ?? loc2.lat), lng: Number(loc2.longitude ?? loc2.lng) };
    const c1 = resolveHubCode(p1);
    const c2 = resolveHubCode(p2);
    if (c1 && c2) return OVERLAND_GROUPS[c1] && OVERLAND_GROUPS[c1] === OVERLAND_GROUPS[c2];
    if (loc1.country && loc2.country && loc1.country !== loc2.country && haversineKm(p1, p2) > 900) return false;
    return haversineKm(p1, p2) <= 1500;
};

export const findLandCorridor = (p1, p2) => {
    const c1 = resolveHubCode(p1);
    const c2 = resolveHubCode(p2);
    if ((c1 === 'IDJKT' && c2 === 'IDSUB') || (p1.lat < -5.8 && p2.lat < -6.8 && p1.lng < p2.lng)) {
        return OVERLAND_JAKARTA_SURABAYA;
    }
    if ((c1 === 'IDSUB' && c2 === 'IDJKT') || (p1.lat < -6.8 && p2.lat < -5.8 && p1.lng > p2.lng)) {
        return [...OVERLAND_JAKARTA_SURABAYA].reverse();
    }
    return [];
};
