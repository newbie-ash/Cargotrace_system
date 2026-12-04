import maplibreWorkerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';
import * as maplibregl from 'maplibre-gl';

// Emit a .js worker so the production static server serves it as JavaScript.
maplibregl.setWorkerUrl(maplibreWorkerUrl);
