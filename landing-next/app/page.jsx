import { connection } from 'next/server';
import Landing from './landing';

export default async function Page() {
  await connection();
  const backend = process.env.DELIXIE_BACKEND_URL || 'http://127.0.0.1:8000';
  const portal = process.env.DELIXIE_PORTAL_URL || backend;
  let hubs = [];

  try {
    const response = await fetch(new URL('/', backend), {
      cache: 'no-store',
      signal: AbortSignal.timeout(3500),
    });
    if (response.ok) {
      const html = await response.text();
      const pageData = html.match(/<script\b[^>]*\bdata-page="app"[^>]*>([\s\S]*?)<\/script>/i)?.[1];
      const locations = pageData ? JSON.parse(pageData).props?.locations : null;
      if (Array.isArray(locations)) {
        hubs = locations.flatMap(({ id, code, name, city, country, latitude, longitude }) => {
          if (latitude == null || longitude == null || latitude === '' || longitude === '') return [];
          const lat = Number(latitude);
          const lng = Number(longitude);
          if (!Number.isFinite(lat) || Math.abs(lat) > 85 || !Number.isFinite(lng) || Math.abs(lng) > 180) return [];
          return [{ id, code, name, city, country, lat, lng }];
        });
      }
    }
  } catch {
    // The map and public tracking form can still render while the backend is offline.
  }

  return <Landing hubs={hubs} loginUrl={new URL('/login', portal).href} />;
}
