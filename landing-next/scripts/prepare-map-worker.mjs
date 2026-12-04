import { copyFile } from 'node:fs/promises';

const source = new URL(import.meta.resolve('maplibre-gl/dist/maplibre-gl-worker.mjs'));
const destination = new URL('../public/maplibre-gl-worker.mjs', import.meta.url);
await copyFile(source, destination);
