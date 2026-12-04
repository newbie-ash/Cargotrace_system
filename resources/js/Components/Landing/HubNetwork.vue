<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { LngLatBounds, Map, Marker, NavigationControl, Popup, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?url';
import 'maplibre-gl/dist/maplibre-gl.css';
import { feature } from 'topojson-client';
import topology from 'world-atlas/land-110m.json';
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    locations: { type: Array, required: true },
    route: { type: Object, default: null },
});

const { t } = useI18n();
const container = ref(null);
const available = ref(true);
const overview = { center: [105, 3], zoom: 0.95, bearing: 0, pitch: 0 };
const emptyRoute = { type: 'FeatureCollection', features: [] };
const style = {
    version: 8,
    projection: {
        type: ['interpolate', ['linear'], ['zoom'], 5, 'vertical-perspective', 6, 'mercator'],
    },
    sources: {
        land: { type: 'geojson', data: feature(topology, topology.objects.land) },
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
        {
            id: 'route-outline', type: 'line', source: 'shipment-route',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#43012a', 'line-opacity': 0.8, 'line-width': 7 },
        },
        {
            id: 'route-line', type: 'line', source: 'shipment-route',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#ff65ac', 'line-width': 4 },
        },
    ],
};

let map;
let markers = [];

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function travel(view) {
    if (reducedMotion()) map.jumpTo(view);
    else map.easeTo({ ...view, duration: 1200 });
}

function routeBounds(route) {
    return route.coordinates.reduce((bounds, point) => bounds.extend(point), new LngLatBounds());
}

function focusRoute() {
    if (!map || !props.route) return;
    const { clientWidth, clientHeight } = map.getContainer();
    const padding = Math.round(Math.min(55, clientWidth * 0.15, clientHeight * 0.15));

    map.fitBounds(routeBounds(props.route), { padding, maxZoom: 13, duration: reducedMotion() ? 0 : 1000, linear: true });
}

function showWorld() {
    if (!map) return;
    const center = props.route ? routeBounds(props.route).getCenter() : overview.center;
    travel({ ...overview, center });
}

function updateRoute() {
    const source = map?.getSource('shipment-route');
    if (!source) return;
    source.setData(props.route?.line ?? emptyRoute);
    if (props.route) focusRoute();
    else map.stop();
}

function updateMarkers() {
    if (!map) return;
    markers.forEach((marker) => marker.remove());
    markers = [];
    for (const hub of props.locations) {
        const { latitude, longitude } = hub;
        if ([latitude, longitude].some((value) => value == null || value === '')) continue;
        const lat = Number(latitude);
        const lng = Number(longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) continue;

        const pin = document.createElement('button');
        pin.type = 'button';
        pin.className = 'map-pin';
        pin.setAttribute('aria-label', hub.name);
        pin.addEventListener('click', () => travel({ center: [lng, lat], zoom: Math.max(map.getZoom(), 12.5) }));
        const popup = new Popup({ offset: 15 }).setText([hub.name, hub.city, hub.country].filter(Boolean).join(' • '));
        markers.push(new Marker({ element: pin }).setLngLat([lng, lat]).setPopup(popup).addTo(map));
    }
}

onMounted(() => {
    try {
        setWorkerUrl(workerUrl);
        map = new Map({
            ...overview, container: container.value, style, minZoom: 0, maxZoom: 17,
            maxPitch: 0, cooperativeGestures: true,
        });
        map.addControl(new NavigationControl({ showCompass: false }), 'top-right');
        map.on('style.load', updateRoute);
        updateMarkers();
    } catch {
        map?.remove();
        map = undefined;
        available.value = false;
    }
});

watch(() => props.route, updateRoute);
watch(() => props.locations, updateMarkers);
onBeforeUnmount(() => {
    markers.forEach((marker) => marker.remove());
    map?.remove();
});
</script>

<template>
    <div class="network-map">
        <div class="map-space" aria-hidden="true">
            <span class="space-moon"></span>
            <span class="space-planet"></span>
        </div>
        <div ref="container" class="map-canvas" role="region" :aria-label="t(route ? 'landing.tracking_map' : 'landing.map_label')"></div>
        <div v-if="available" class="map-actions">
            <button type="button" @click="showWorld">{{ t('landing.show_world') }}</button>
            <button v-if="route" type="button" @click="focusRoute">{{ t('landing.focus_route') }}</button>
        </div>
        <p v-else class="map-unavailable" role="status">{{ t('landing.map_unavailable') }}</p>
    </div>
</template>

<style scoped>
.network-map > .map-canvas {
    position: absolute;
    inset: 0;
}

.map-space {
    z-index: -1;
}
</style>
