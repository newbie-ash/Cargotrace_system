/**
 * Maritime Sea Lanes & Overland Highway Corridors Database + BFS Stitcher
 */

const SEA_EDGES = [
    {
        from: 'IDJKT',
        to: 'IDSUB',
        points: [
            { lat: -6.00, lng: 106.92 },
            { lat: -5.85, lng: 107.50 },
            { lat: -5.80, lng: 108.40 },
            { lat: -6.15, lng: 109.15 },
            { lat: -6.35, lng: 109.90 },
            { lat: -6.20, lng: 110.50 },
            { lat: -6.10, lng: 111.00 },
            { lat: -6.40, lng: 111.60 },
            { lat: -6.55, lng: 112.15 },
            { lat: -6.80, lng: 112.65 },
            { lat: -7.05, lng: 112.72 },
        ],
    },
    {
        from: 'IDJKT',
        to: 'SGSIN',
        points: [
            { lat: -5.80, lng: 106.85 },
            { lat: -3.30, lng: 106.10 },
            { lat: -2.10, lng: 105.40 },
            { lat: -1.40, lng: 105.10 },
            { lat: -0.20, lng: 104.80 },
            { lat: 0.90, lng: 104.30 },
            { lat: 1.20, lng: 103.95 },
        ],
    },
    {
        from: 'IDSUB',
        to: 'SGSIN',
        points: [
            { lat: -6.85, lng: 112.65 },
            { lat: -5.60, lng: 110.50 },
            { lat: -3.50, lng: 108.00 },
            { lat: -1.50, lng: 105.50 },
            { lat: 0.80, lng: 104.40 },
            { lat: 1.20, lng: 103.95 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'AEDXB',
        points: [
            { lat: 1.30, lng: 103.50 },
            { lat: 2.50, lng: 101.50 },
            { lat: 5.60, lng: 95.30 },
            { lat: 5.80, lng: 80.50 },
            { lat: 11.50, lng: 65.00 },
            { lat: 24.50, lng: 58.50 },
            { lat: 26.15, lng: 56.40 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'NLRTM',
        points: [
            { lat: 1.30, lng: 103.50 },
            { lat: 2.50, lng: 101.50 },
            { lat: 5.60, lng: 95.30 },
            { lat: 5.80, lng: 80.50 },
            { lat: 11.50, lng: 55.00 },
            { lat: 12.60, lng: 48.00 },
            { lat: 12.60, lng: 43.40 },
            { lat: 17.00, lng: 40.50 },
            { lat: 23.00, lng: 37.50 },
            { lat: 27.50, lng: 34.00 },
            { lat: 29.90, lng: 32.55 },
            { lat: 31.25, lng: 32.30 },
            { lat: 34.50, lng: 25.00 },
            { lat: 36.50, lng: 15.00 },
            { lat: 36.80, lng: 1.00 },
            { lat: 35.95, lng: -5.60 },
            { lat: 38.70, lng: -9.50 },
            { lat: 45.50, lng: -5.50 },
            { lat: 49.50, lng: -3.00 },
            { lat: 51.00, lng: 1.50 },
        ],
    },
    {
        from: 'AEDXB',
        to: 'NLRTM',
        points: [
            { lat: 26.15, lng: 56.40 },
            { lat: 24.50, lng: 58.50 },
            { lat: 15.00, lng: 54.00 },
            { lat: 12.60, lng: 48.00 },
            { lat: 12.60, lng: 43.40 },
            { lat: 23.00, lng: 37.50 },
            { lat: 29.90, lng: 32.55 },
            { lat: 31.25, lng: 32.30 },
            { lat: 36.50, lng: 15.00 },
            { lat: 35.95, lng: -5.60 },
            { lat: 38.70, lng: -9.50 },
            { lat: 50.00, lng: -1.00 },
            { lat: 51.00, lng: 1.50 },
        ],
    },
    {
        from: 'SGSIN',
        to: 'CNSHA',
        points: [
            { lat: 3.50, lng: 106.00 },
            { lat: 8.00, lng: 110.00 },
            { lat: 13.50, lng: 113.00 },
            { lat: 18.50, lng: 117.00 },
            { lat: 23.50, lng: 120.00 },
            { lat: 28.00, lng: 122.50 },
        ],
    },
    {
        from: 'CNSHA',
        to: 'KRPUS',
        points: [
            { lat: 32.00, lng: 123.50 },
            { lat: 33.50, lng: 127.00 },
            { lat: 34.80, lng: 128.80 },
        ],
    },
];

const HUB_COORDS = {
    IDJKT: { lat: -6.10, lng: 106.88 },
    IDSUB: { lat: -7.20, lng: 112.73 },
    SGSIN: { lat: 1.29, lng: 103.85 },
    AEDXB: { lat: 25.01, lng: 55.06 },
    NLRTM: { lat: 51.92, lng: 4.47 },
    CNSHA: { lat: 31.23, lng: 121.47 },
    KRPUS: { lat: 35.10, lng: 129.04 },
};

const OVERLAND_JAKARTA_SURABAYA = [
    { lat: -6.25, lng: 107.00 },
    { lat: -6.40, lng: 107.45 },
    { lat: -6.55, lng: 107.75 },
    { lat: -6.72, lng: 108.55 },
    { lat: -6.88, lng: 109.13 },
    { lat: -6.89, lng: 109.67 },
    { lat: -6.99, lng: 110.42 },
    { lat: -7.33, lng: 110.50 },
    { lat: -7.56, lng: 110.82 },
    { lat: -7.41, lng: 111.45 },
    { lat: -7.62, lng: 111.53 },
    { lat: -7.60, lng: 111.90 },
    { lat: -7.55, lng: 112.23 },
    { lat: -7.47, lng: 112.43 },
];

const resolveHubCode = (p) => {
    if (p.code && HUB_COORDS[p.code]) return p.code;
    for (const [code, coord] of Object.entries(HUB_COORDS)) {
        if (Math.abs(p.lat - coord.lat) < 0.45 && Math.abs(p.lng - coord.lng) < 0.45) return code;
    }
    return null;
};

export const findSeaCorridor = (p1, p2) => {
    const startHub = resolveHubCode(p1);
    const endHub = resolveHubCode(p2);

    if (startHub && endHub && startHub !== endHub) {
        const adj = {};
        SEA_EDGES.forEach((edge) => {
            adj[edge.from] = adj[edge.from] || [];
            adj[edge.to] = adj[edge.to] || [];
            adj[edge.from].push({ next: edge.to, pts: edge.points });
            adj[edge.to].push({ next: edge.from, pts: [...edge.points].reverse() });
        });

        const queue = [[startHub, []]];
        const visited = new Set([startHub]);
        while (queue.length) {
            const [curr, pathPts] = queue.shift();
            if (curr === endHub) return pathPts;
            for (const step of adj[curr] || []) {
                if (!visited.has(step.next)) {
                    visited.add(step.next);
                    const nextPts = step.next === endHub ? step.pts : [...step.pts, HUB_COORDS[step.next]];
                    queue.push([step.next, [...pathPts, ...nextPts]]);
                }
            }
        }
    }

    if (p1.lat < -5.9 && p2.lat < -5.9 && Math.abs(p1.lng - p2.lng) > 1.5 && p1.lat > -8.6 && p2.lat > -8.6) {
        const jktSby = SEA_EDGES[0].points;
        return p1.lng < p2.lng
            ? jktSby.filter((pt) => pt.lng > p1.lng + 0.25 && pt.lng < p2.lng - 0.25)
            : [...jktSby].reverse().filter((pt) => pt.lng < p1.lng - 0.25 && pt.lng > p2.lng + 0.25);
    }

    return [];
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
