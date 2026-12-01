import {
    findSeaCorridor,
    findLandCorridor,
    isLandRouteFeasible,
    unwrapLongitudeSequence,
    shortestDeltaLng,
    normalizeLng,
} from '@/Utils/nauticalCorridors';

/**
 * CargoTrace (Delixie) - Mode-Aware Transport Route Engine
 * - AIR: Shortest-path Great-Circle flight arcs (Antimeridian-aware)
 * - SEA: Weighted Dijkstra maritime sea lanes (Trans-Pacific, Panama, Suez, Malacca)
 * - LAND: Real road geometry via OSRM with curated toll fallback
 */

export const calculateBearing = (startLat, startLng, endLat, endLng) => {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const toDeg = (rad) => (rad * 180) / Math.PI;

    const lat1 = toRad(startLat);
    const lat2 = toRad(endLat);
    const dLng = toRad(shortestDeltaLng(startLng, endLng));

    const y = Math.sin(dLng) * Math.cos(lat2);
    const x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng);
    return (toDeg(Math.atan2(y, x)) + 360) % 360;
};

const interpolateGreatCircle = (p1, p2, steps = 28) => {
    const toRad = (d) => (d * Math.PI) / 180;
    const toDeg = (r) => (r * 180) / Math.PI;

    const lat1 = toRad(p1.lat);
    const lon1 = toRad(p1.lng);
    const lat2 = toRad(p2.lat);
    const lon2 = toRad(p2.lng);

    const d = 2 * Math.asin(Math.min(1, Math.sqrt(
        Math.sin((lat2 - lat1) / 2) ** 2 +
        Math.cos(lat1) * Math.cos(lat2) * (Math.sin(toRad(shortestDeltaLng(p1.lng, p2.lng)) / 2) ** 2)
    )));

    if (d < 0.0001) return [{ lat: p1.lat, lng: p1.lng }];

    const points = [];
    for (let i = 0; i <= steps; i++) {
        const f = i / steps;
        const A = Math.sin((1 - f) * d) / Math.sin(d);
        const B = Math.sin(f * d) / Math.sin(d);

        const x = A * Math.cos(lat1) * Math.cos(lon1) + B * Math.cos(lat2) * Math.cos(lon2);
        const y = A * Math.cos(lat1) * Math.sin(lon1) + B * Math.cos(lat2) * Math.sin(lon2);
        const z = A * Math.sin(lat1) + B * Math.sin(lat2);

        points.push({
            lat: toDeg(Math.atan2(z, Math.sqrt(x ** 2 + y ** 2))),
            lng: toDeg(Math.atan2(y, x)),
        });
    }
    return unwrapLongitudeSequence(points);
};

const CORRIDOR_META = {
    AIR: { type: 'AIRWAY', name: 'Jalur Penerbangan Udara' },
    LAND: { type: 'ROAD_CORRIDOR', name: 'Jalur Darat / Tol' },
    SEA: { type: 'SEA_LANE', name: 'Alur Pelayaran Laut' },
};

const findIntermediateCorridor = (p1, p2, transportMode) => {
    const mode = (transportMode || 'SEA').toUpperCase();
    if (mode === 'AIR') return interpolateGreatCircle(p1, p2, 30).slice(1, -1);
    if (mode === 'LAND') return findLandCorridor(p1, p2);
    return findSeaCorridor(p1, p2);
};

export const buildFullRouteWaypoints = (rawWaypoints, transportMode = 'SEA') => {
    if (!rawWaypoints || rawWaypoints.length < 2) return unwrapLongitudeSequence(rawWaypoints || []);

    const mode = (transportMode || 'SEA').toUpperCase();
    const meta = CORRIDOR_META[mode] || CORRIDOR_META.SEA;
    const fullList = [];

    for (let i = 0; i < rawWaypoints.length - 1; i++) {
        const start = rawWaypoints[i];
        const end = rawWaypoints[i + 1];
        fullList.push(start);

        const corridor = findIntermediateCorridor(start, end, mode);
        corridor.forEach((pt) => {
            fullList.push({
                ...pt,
                isNavigational: true,
                type: meta.type,
                name: meta.name,
            });
        });
    }

    fullList.push(rawWaypoints[rawWaypoints.length - 1]);
    return unwrapLongitudeSequence(fullList);
};

/**
 * Fetch real road geometry from public OSRM driving engine for overland-connected LAND shipments.
 */
export const fetchOverlandRoadGeometry = async (rawWaypoints, signal) => {
    if (!rawWaypoints || rawWaypoints.length < 2) return null;
    if (!isLandRouteFeasible(rawWaypoints[0], rawWaypoints[rawWaypoints.length - 1])) return null;

    try {
        const coordsParam = rawWaypoints.map((w) => `${normalizeLng(w.lng)},${w.lat}`).join(';');
        const url = `https://router.project-osrm.org/route/v1/driving/${coordsParam}?overview=simplified&geometries=geojson`;
        const res = await fetch(url, { signal });
        if (!res.ok) return null;

        const data = await res.json();
        const coords = data?.routes?.[0]?.geometry?.coordinates;
        if (!Array.isArray(coords) || coords.length < 2) return null;

        return coords.map(([lng, lat]) => ({
            lat,
            lng,
            isNavigational: true,
            type: 'ROAD_CORRIDOR',
            name: 'Jalur Darat / Tol',
        }));
    } catch {
        return null;
    }
};

export const buildDenseRoute = (waypoints) => {
    const dense = [];
    const safeWaypoints = unwrapLongitudeSequence(waypoints);
    if (safeWaypoints.length < 2) return dense;

    const totalWaypoints = safeWaypoints.length;
    const stepsPerSeg = totalWaypoints > 80 ? 4 : (totalWaypoints > 35 ? 10 : 24);

    for (let i = 0; i < totalWaypoints - 1; i++) {
        const p1 = safeWaypoints[i];
        const p2 = safeWaypoints[i + 1];
        for (let s = 0; s < stepsPerSeg; s++) {
            const t = s / stepsPerSeg;
            dense.push({
                lat: p1.lat + (p2.lat - p1.lat) * t,
                lng: p1.lng + (p2.lng - p1.lng) * t,
                segmentStart: p1,
                segmentEnd: p2,
            });
        }
    }
    const last = safeWaypoints[totalWaypoints - 1];
    dense.push({ lat: last.lat, lng: last.lng, segmentStart: last, segmentEnd: last });
    return dense;
};
