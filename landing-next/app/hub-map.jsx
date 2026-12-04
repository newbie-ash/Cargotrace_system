'use client';

import { useEffect, useRef, useState } from 'react';
import { LngLatBounds, Map, Marker, NavigationControl, Popup, setWorkerUrl } from 'maplibre-gl';
import { feature } from 'topojson-client';
import topology from 'world-atlas/land-110m.json';

const land = feature(topology, topology.objects.land);
const overview = { center: [105, 3], zoom: 0.95, bearing: 0, pitch: 0 };
const emptyRoute = { type: 'FeatureCollection', features: [] };
const style = {
  version: 8,
  projection: { type: 'globe' },
  sources: {
    land: { type: 'geojson', data: land },
    'shipment-route': { type: 'geojson', data: emptyRoute },
    imagery: {
      type: 'raster',
      tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
      tileSize: 256,
      maxzoom: 19,
      attribution: 'Imagery &copy; Esri and its data providers',
    },
  },
  layers: [
    { id: 'ocean', type: 'background', paint: { 'background-color': '#12303e' } },
    { id: 'land', type: 'fill', source: 'land', paint: { 'fill-color': '#547363', 'fill-outline-color': '#829989' } },
    { id: 'satellite', type: 'raster', source: 'imagery', paint: { 'raster-fade-duration': 180 } },
    { id: 'route-outline', type: 'line', source: 'shipment-route',
      layout: { 'line-cap': 'round', 'line-join': 'round' },
      paint: { 'line-color': '#43012a', 'line-opacity': 0.8, 'line-width': 7 } },
    { id: 'route-line', type: 'line', source: 'shipment-route',
      layout: { 'line-cap': 'round', 'line-join': 'round' },
      paint: { 'line-color': '#ff65ac', 'line-width': 3, 'line-dasharray': [2, 1.3] } },
  ],
};

function travel(map, view) {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) map.jumpTo(view);
  else map.easeTo({ ...view, duration: 1200 });
}

function routeBounds(route) {
  return route.coordinates.reduce((bounds, point) => bounds.extend(point), new LngLatBounds());
}

function focusRoute(map, route) {
  const animate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const padding = Math.round(Math.min(55, map.getContainer().clientWidth * 0.15, map.getContainer().clientHeight * 0.15));
  map.fitBounds(routeBounds(route), { padding, maxZoom: 13, duration: animate ? 1000 : 0, linear: true });
}

export default function HubMap({ hubs, route }) {
  const container = useRef(null);
  const mapRef = useRef(null);
  const [available, setAvailable] = useState(true);

  useEffect(() => {
    let map;
    try {
      setWorkerUrl('/maplibre-gl-worker.mjs');
      map = new Map({
        ...overview, container: container.current, style, minZoom: 0, maxZoom: 17,
        maxPitch: 0, cooperativeGestures: true,
      });
      mapRef.current = map;
      map.addControl(new NavigationControl({ showCompass: false }), 'top-right');
    } catch {
      setAvailable(false);
      map?.remove();
      mapRef.current = null;
      return;
    }

    const markers = hubs.map((hub) => {
      const pin = document.createElement('button');
      pin.type = 'button';
      pin.className = 'map-pin';
      pin.setAttribute('aria-label', hub.name);
      const popup = new Popup({ offset: 15 }).setText([hub.name, hub.city, hub.country].filter(Boolean).join(' · '));
      const marker = new Marker({ element: pin }).setLngLat([hub.lng, hub.lat]).setPopup(popup).addTo(map);
      pin.addEventListener('click', () => {
        travel(map, { center: [hub.lng, hub.lat], zoom: Math.max(map.getZoom(), 12.5) });
      });
      return marker;
    });

    return () => {
      markers.forEach((marker) => marker.remove());
      map.remove();
      mapRef.current = null;
    };
  }, [hubs]);

  useEffect(() => {
    const map = mapRef.current;
    if (!map) return;
    const update = () => {
      map.getSource('shipment-route').setData(route?.line ?? emptyRoute);
      if (route) focusRoute(map, route);
    };
    if (map.getSource('shipment-route')) update();
    else map.once('load', update);
    return () => map.off('load', update);
  }, [hubs, route]);

  return (
    <div className="network-map">
      <div className="map-space" aria-hidden="true">
        <span className="space-moon" />
        <span className="space-planet" />
      </div>
      <div ref={container} className="map-canvas" role="region" aria-label="Peta interaktif jaringan hub" />
      {available ? (
        <div className="map-actions">
          <button type="button" onClick={() => {
            if (mapRef.current) travel(mapRef.current, route ? { ...overview, center: routeBounds(route).getCenter() } : overview);
          }}>Lihat dunia</button>
          {route && <button type="button" onClick={() => {
            if (mapRef.current) focusRoute(mapRef.current, route);
          }}>Fokus rute</button>}
        </div>
      ) : <p className="map-unavailable" role="status">Peta tidak dapat ditampilkan di perangkat ini.</p>}
    </div>
  );
}
