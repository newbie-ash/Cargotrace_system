import { buildFullRouteWaypoints, fetchOverlandRoadGeometry } from './routePathGenerator.js';
import { haversineKm, isLandRouteFeasible, unwrapLongitudeSequence } from './nauticalCorridors.js';

const sampleCorridors = [
  ['IDJKT', 'SGSIN', 'SEA'],
  ['SGSIN', 'KRPUS', 'AIR'],
  ['KRPUS', 'USLAX', 'SEA'],
];

export function hubWaypoint(location) {
  if (!location || [location.latitude, location.longitude].some((value) => value == null || value === '')) return null;
  const lat = Number(location.latitude);
  const lng = Number(location.longitude);
  if (!Number.isFinite(lat) || Math.abs(lat) > 90 || !Number.isFinite(lng) || Math.abs(lng) > 180) return null;
  return { lat, lng, code: location.code, country: location.country };
}

// Each displayed segment stays on one side of the date line. The camera uses the continuous coordinates.
function splitAtDateLine(coordinates) {
  const segments = [[coordinates[0]]];
  let offset = 0;

  for (let i = 1; i < coordinates.length; i++) {
    const [lng, lat] = coordinates[i];
    const localLng = lng - offset;
    if (localLng > 180 || localLng < -180) {
      const boundary = localLng > 180 ? 180 : -180;
      const [previousLng, previousLat] = coordinates[i - 1];
      const fraction = (boundary + offset - previousLng) / (lng - previousLng);
      const crossingLat = previousLat + (lat - previousLat) * fraction;
      segments.at(-1).push([boundary, crossingLat]);
      segments.push([[-boundary, crossingLat]]);
      offset += boundary * 2;
    }
    segments.at(-1).push([lng - offset, lat]);
  }
  return segments;
}

export function shipmentRoute(shipment, locations = []) {
  if (!shipment) return null;
  const origin = hubWaypoint(shipment.origin);
  const destination = hubWaypoint(shipment.destination);
  if (!origin || !destination) return null;

  const mode = shipment.carrier?.transport_mode?.toUpperCase() ?? 'SEA';
  if (mode === 'LAND' && !isLandRouteFeasible(origin, destination)) return null;
  const locationsByCode = new Map(locations.map(location => [location.code, location]));
  const checkpoints = (shipment.recent_events ?? [])
    .filter(event => event.occurred_at && Number.isFinite(Date.parse(event.occurred_at)))
    .sort((first, second) => Date.parse(first.occurred_at) - Date.parse(second.occurred_at))
    .map(event => hubWaypoint(event.location)
      ?? hubWaypoint(locationsByCode.get(event.location?.code))
      ?? (event.status === 'DELIVERED' ? destination : null))
    .filter(Boolean);

  const legs = (checkpoints.length ? [
    { points: [origin, checkpoints[0]], recorded: false },
    { points: checkpoints, recorded: true },
    ...(shipment.current_status === 'CANCELLED' ? [] : [
      { points: [checkpoints.at(-1), destination], recorded: false },
    ]),
  ] : shipment.current_status === 'CANCELLED' ? [] : [{ points: [origin, destination], recorded: false }])
    .map(({ points, recorded }) => ({
      recorded,
      points: points.filter((point, index) =>
        index === 0 || point.lat !== points[index - 1].lat || point.lng !== points[index - 1].lng),
    })).filter(({ points }) => points.length >= 2);
  if (!legs.length) return null;
  if (mode === 'LAND' && legs.some(({ points }) =>
    points.some((point, index) => index > 0 && !isLandRouteFeasible(points[index - 1], point)))) return null;

  return buildRoute(mode, legs);
}

function buildRoute(mode, legs, roadPaths = []) {
  const features = [];
  const path = [];
  for (const [index, { points, recorded }] of legs.entries()) {
    // Checkpoints are observations; the line between them follows the mode's corridor.
    const leg = roadPaths[index] ?? buildFullRouteWaypoints(points, mode);
    const coordinates = unwrapLongitudeSequence(leg).map(({ lng, lat }) =>
      [lng, Math.max(-85, Math.min(85, lat))]);
    features.push({
      type: 'Feature',
      properties: { recorded },
      geometry: { type: 'MultiLineString', coordinates: splitAtDateLine(coordinates) },
    });
    path.push(...(path.length ? leg.slice(1) : leg));
  }
  const coordinates = unwrapLongitudeSequence(path).map(({ lng, lat }) => [lng, Math.max(-85, Math.min(85, lat))]);
  return { coordinates, mode, legs, line: { type: 'FeatureCollection', features } };
}

export async function refineLandRoute(route, signal) {
  if (route?.mode !== 'LAND') return null;
  const paths = await Promise.all(route.legs.map(async ({ points }) => {
    const road = await fetchOverlandRoadGeometry(points, signal);
    if (!road?.every(({ lng, lat }) => Number.isFinite(lng) && Number.isFinite(lat))) return null;
    return [points[0], ...road, points.at(-1)];
  }));
  if (signal.aborted || !paths.some(Boolean)) return null;
  return { ...route, ...buildRoute('LAND', route.legs, paths) };
}

export function hubCorridorFeatures(locations) {
  const hubsByCode = new Map(locations.map(hub => [hub.code, hub]));
  return sampleCorridors.flatMap(([from, to, mode]) => {
    const route = shipmentRoute({
      origin: hubsByCode.get(from),
      destination: hubsByCode.get(to),
      carrier: { transport_mode: mode },
    });
    return route?.line.features ?? [];
  });
}

export function hubSimulationRoutes(locations) {
  const hubsByCode = new Map(locations.map(hub => [hub.code, hub]));
  const examples = {
    LAND: ['IDJKT', 'IDSUB'],
    AIR: ['SGSIN', 'KRPUS'],
    SEA: ['IDJKT', 'SGSIN'],
  };
  return Object.fromEntries(Object.entries(examples).flatMap(([mode, [from, to]]) => {
    const origin = hubsByCode.get(from);
    const destination = hubsByCode.get(to);
    const route = shipmentRoute({ origin, destination, carrier: { transport_mode: mode } });
    return route ? [[mode, { ...route, origin, destination }]] : [];
  }));
}

// Distance-based progress keeps the vehicle moving at a steady pace between uneven waypoints.
export function routePositionSampler(coordinates) {
  let length = 0;
  const distances = coordinates.map(([lng, lat], index) => {
    if (index > 0) {
      const [previousLng, previousLat] = coordinates[index - 1];
      length += haversineKm({ lng: previousLng, lat: previousLat }, { lng, lat });
    }
    return length;
  });

  return fraction => {
    if (fraction <= 0) return coordinates[0];
    if (fraction >= 1) return coordinates.at(-1);
    const distance = fraction * length;
    const next = distances.findIndex((cumulative, index) => index > 0 && cumulative >= distance);
    const previous = next - 1;
    const segmentLength = distances[next] - distances[previous];
    const ratio = segmentLength > 0 ? (distance - distances[previous]) / segmentLength : 0;
    return coordinates[previous].map((value, axis) => value + (coordinates[next][axis] - value) * ratio);
  };
}
