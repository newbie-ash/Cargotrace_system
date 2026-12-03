const EMISSION_FACTORS = {
    SEA: 0.015,
    AIR: 0.500,
    LAND: 0.095,
};

function calculateDistanceKm(lat1, lon1, lat2, lon2) {
    const radians = Math.PI / 180;
    const dLat = (lat2 - lat1) * radians;
    const dLon = (lon2 - lon1) * radians;
    const a = Math.sin(dLat / 2) ** 2
        + Math.cos(lat1 * radians) * Math.cos(lat2 * radians) * Math.sin(dLon / 2) ** 2;

    return 6371 * 2 * Math.asin(Math.sqrt(Math.min(1, a)));
}

export function estimateCarbonFootprint(shipment) {
    const factor = EMISSION_FACTORS[shipment?.carrier?.transport_mode];
    const weight = Number(shipment?.total_weight_kg ?? shipment?.weight_kg);
    const origin = shipment?.origin_location;
    const destination = shipment?.destination_location;
    const coordinates = [origin?.latitude, origin?.longitude, destination?.latitude, destination?.longitude];

    if (!factor || !Number.isFinite(weight) || weight <= 0) return null;
    if (coordinates.some((value, index) => value == null || value === ''
        || !Number.isFinite(Number(value)) || Math.abs(Number(value)) > (index % 2 === 0 ? 90 : 180))) return null;

    const distanceKm = calculateDistanceKm(...coordinates.map(Number));
    return {
        emissionsKg: Math.round(distanceKm * (weight / 1000) * factor * 10) / 10,
        factorLabel: (factor * 1000).toFixed(1) + ' g CO₂e/tkm',
    };
}

export function formatEmissionEstimate(estimate) {
    return estimate ? estimate.emissionsKg + ' kg CO₂e' : 'Belum tersedia';
}
