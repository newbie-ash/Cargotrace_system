import { buildFullRouteWaypoints } from './routePathGenerator.js';

function waypoint(location) {
  if (!location || [location.latitude, location.longitude].some((value) => value == null || value === '')) return null;
  const lat = Number(location.latitude);
  const lng = Number(location.longitude);
  if (!Number.isFinite(lat) || Math.abs(lat) > 90 || !Number.isFinite(lng) || Math.abs(lng) > 180) return null;
  return { lat, lng, code: location.code };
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

export function shipmentRoute(shipment) {
  if (!shipment) return null;
  const origin = waypoint(shipment.origin);
  const destination = waypoint(shipment.destination);
  if (!origin || !destination || (origin.lat === destination.lat && origin.lng === destination.lng)) return null;
  const mode = shipment.carrier?.transport_mode ?? 'SEA';
  const coordinates = buildFullRouteWaypoints([origin, destination], mode)
    .filter(({ lat, lng }) => Number.isFinite(lat) && Number.isFinite(lng))
    .map(({ lng, lat }) => [lng, Math.max(-85, Math.min(85, lat))]);
  if (coordinates.length < 2) return null;

  return {
    coordinates,
    line: {
      type: 'Feature',
      properties: {},
      geometry: { type: 'MultiLineString', coordinates: splitAtDateLine(coordinates) },
    },
  };
}
