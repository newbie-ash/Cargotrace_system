import maplibreWorkerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?url';
import * as maplibregl from 'maplibre-gl';

// MapLibre's default worker URL is relative to its module. Vite bundles that
// module into app assets, so supply the emitted worker asset explicitly.
maplibregl.setWorkerUrl(maplibreWorkerUrl);
