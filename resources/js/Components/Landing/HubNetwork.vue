<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { LngLatBounds, Map, Marker, NavigationControl, Popup } from 'maplibre-gl';
import '@/Utils/maplibreWorker';
import 'maplibre-gl/dist/maplibre-gl.css';
import { feature } from 'topojson-client';
import topology from 'world-atlas/land-110m.json';
import { useI18n } from '@/Utils/i18n';
import { hubCorridorFeatures, hubWaypoint } from '@/Utils/publicShipmentRoute';
import { useHubMapMotion } from './useHubMapMotion';
import { useLandingRoadRoute } from './useLandingRoadRoute';

const props = defineProps({
    locations: { type: Array, required: true },
    route: { type: Object, default: null },
    showCorridors: { type: Boolean, default: false },
    autoRotate: { type: Boolean, default: false },
    hubSelection: { type: Object, default: null },
});
const emit = defineEmits(['select-hub']);

const { t } = useI18n();
const container = ref(null);
const available = ref(true);
const overview = { center: [105, 3], zoom: 0.95, bearing: 0, pitch: 0 };
let flatZoom = 6;
const isFlat = ref(false);
const { route: activeRoute, lockGeometry } = useLandingRoadRoute(() => props.route);
const mode = computed(() => activeRoute.value?.mode);
const emptyRoute = { type: 'FeatureCollection', features: [] };
const corridorData = computed(() => ({
    type: 'FeatureCollection',
    features: props.showCorridors && !props.route ? hubCorridorFeatures(props.locations) : [],
}));

const style = {
    version: 8,
    glyphs: 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf',
    projection: {
        type: ['interpolate', ['linear'], ['zoom'], 5, 'vertical-perspective', flatZoom, 'mercator'],
    },
    sources: {
        land: { type: 'geojson', data: feature(topology, topology.objects.land) },
        'shipment-route': { type: 'geojson', data: emptyRoute },
        'network-corridors': { type: 'geojson', data: emptyRoute },
        'geographic-labels': { type: 'vector', url: 'https://tiles.openfreemap.org/planet' },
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
            id: 'corridor-halo', type: 'line', source: 'network-corridors',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#390b34', 'line-opacity': 0.85, 'line-width': 4 },
        },
        {
            id: 'corridor-line', type: 'line', source: 'network-corridors',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#ff9acd', 'line-width': 1.8, 'line-dasharray': [2, 2] },
        },
        {
            id: 'route-outline', type: 'line', source: 'shipment-route',
            filter: ['==', ['get', 'recorded'], true],
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#43012a', 'line-opacity': 0.8, 'line-width': 7 },
        },
        {
            id: 'route-recorded', type: 'line', source: 'shipment-route',
            filter: ['==', ['get', 'recorded'], true],
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#ff65ac', 'line-width': 4 },
        },
        {
            id: 'route-estimated', type: 'line', source: 'shipment-route',
            filter: ['==', ['get', 'recorded'], false],
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#ffb6d9', 'line-width': 3, 'line-dasharray': [2, 2] },
        },
        ...[
            { id: 'continents', sourceLayer: 'place', classes: ['continent'], minzoom: 0, maxzoom: 4, size: 12, color: '#fff' },
            { id: 'oceans', sourceLayer: 'water_name', classes: ['ocean', 'sea'], minzoom: 0, maxzoom: 10, size: 11, color: '#c3e5ff' },
            { id: 'countries', sourceLayer: 'place', classes: ['country'], minzoom: 2, maxzoom: 11, size: 13, color: '#fff' },
            { id: 'cities', sourceLayer: 'place', classes: ['city', 'town', 'village'], minzoom: 5, maxzoom: 24, size: 12, color: '#f4f6fa' },
        ].map(({ id, sourceLayer, classes, minzoom, maxzoom, size, color }) => ({
            id, type: 'symbol', source: 'geographic-labels', 'source-layer': sourceLayer, minzoom, maxzoom,
            filter: ['in', ['get', 'class'], ['literal', classes]],
            layout: {
                'text-field': ['coalesce', ['get', 'name:latin'], ['get', 'name_en'], ['get', 'name'], ''],
                'text-font': ['Noto Sans Regular'], 'text-size': size, 'text-padding': 4,
            },
            paint: { 'text-color': color, 'text-halo-color': '#101820', 'text-halo-width': 1.35 },
        })),
    ],
};

const networkStyle = {
    ...style,
    light: { anchor: 'viewport', position: [1, 260, 55] },
    sky: {
        'sky-color': 'transparent',
        'horizon-color': 'transparent',
        'fog-color': 'transparent',
        'fog-ground-blend': 0,
        'atmosphere-blend': ['interpolate', ['linear'], ['zoom'], 0, 0.85, 3.5, 0.55, 6, 0],
    },
};

let map;
let markers = [];

function syncScrollZoom(event) {
    if (!map) return;
    if (event.ctrlKey || event.metaKey) map.scrollZoom.enable();
    else map.scrollZoom.disable();
}
const motion = useHubMapMotion({
    getMap: () => map,
    isFlat,
    demoRoute: activeRoute,
    mode,
    autoRotate: () => props.autoRotate,
    animateOverview: props.showCorridors,
});
const { playing, progress } = motion;

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function travel(view) {
    if (reducedMotion()) map.jumpTo(view);
    else map.easeTo({ ...view, duration: 1200 });
}

function routeBounds(route) {
    return route.coordinates.reduce((bounds, point) => bounds.extend(point), new LngLatBounds());
}

function focusRoute() {
    if (!map || !activeRoute.value) return;
    motion.pause();
    const { clientWidth, clientHeight } = map.getContainer();
    const padding = Math.round(Math.min(55, clientWidth * 0.15, clientHeight * 0.15));

    map.fitBounds(routeBounds(activeRoute.value), { padding, maxZoom: 13, duration: reducedMotion() ? 0 : 1000, linear: true });
}

function showWorld() {
    if (!map) return;
    motion.reset();
    if (props.showCorridors && !props.route) {
        emit('select-hub', null);
    }
    const center = activeRoute.value ? routeBounds(activeRoute.value).getCenter() : overview.center;
    travel({ ...overview, center });
}

function updateZoomMode() {
    isFlat.value = map.getZoom() >= flatZoom;
}

function togglePlayback() {
    if (!map || !activeRoute.value) return;
    lockGeometry();
    if (!isFlat.value) map.jumpTo({ zoom: flatZoom, center: activeRoute.value.coordinates[0] });
    motion.toggle();
}

function updateSelection() {
    const hub = props.hubSelection?.hub;
    markers.forEach(marker => marker.getElement().classList.toggle(
        'map-pin--active', marker.getElement().dataset.hubCode === hub?.code,
    ));

    const point = hubWaypoint(hub);
    if (!map || !point) return;
    motion.pause();
    travel({
        center: [point.lng, point.lat],
        zoom: isFlat.value ? Math.max(map.getZoom(), 10) : Math.max(map.getZoom(), 2.3),
    });
}

function updateRoute() {
    const source = map?.getSource('shipment-route');
    if (!source) return;
    source.setData(activeRoute.value?.line ?? emptyRoute);
    if (activeRoute.value) focusRoute();
    else if (!props.showCorridors) map.stop();
}

function updateCorridors() {
    map?.getSource('network-corridors')?.setData(corridorData.value);
}

function updateMarkers() {
    if (!map) return;
    markers.forEach((marker) => marker.remove());
    markers = [];
    for (const hub of props.locations) {
        const point = hubWaypoint(hub);
        if (!point) continue;
        const { lat, lng } = point;

        const pin = document.createElement('button');
        pin.type = 'button';
        pin.className = 'map-pin';
        pin.dataset.hubCode = hub.code;
        pin.classList.toggle('map-pin--active', props.hubSelection?.hub.code === hub.code);
        pin.setAttribute('aria-label', hub.name);
        pin.addEventListener('click', () => {
            if (props.showCorridors) emit('select-hub', hub);
            else travel({ center: [lng, lat], zoom: Math.max(map.getZoom(), 12.5) });
        });
        const popup = new Popup({ offset: 15 }).setText([hub.name, hub.city, hub.country].filter(Boolean).join(' • '));
        markers.push(new Marker({ element: pin }).setLngLat([lng, lat]).setPopup(popup).addTo(map));
    }
}

onMounted(() => {
    try {
        const mapStyle = props.showCorridors ? networkStyle : style;
        const mobile = window.matchMedia('(max-width: 47.999rem)').matches;
        if (mobile) flatZoom = 4.5;
        map = new Map({
            ...overview, container: container.value, minZoom: 0, maxZoom: 17,
            style: mobile ? {
                ...mapStyle,
                projection: { type: ['interpolate', ['linear'], ['zoom'], 3, 'vertical-perspective', flatZoom, 'mercator'] },
                layers: mapStyle.layers.filter(layer => layer.id !== 'satellite'),
            } : mapStyle,
            maxPitch: 0,
            scrollZoom: false,
            ...(props.showCorridors ? {
                attributionControl: { compact: true }, dragRotate: false, touchPitch: false,
            } : {}),
        });
        map.addControl(new NavigationControl({ showCompass: false }), 'top-right');
        map.on('style.load', updateRoute);
        map.on('error', event => {
            if (event.sourceId === 'imagery' && map.getLayer('satellite')) map.removeLayer('satellite');
        });
        map.on('style.load', updateCorridors);
        map.on('zoom', updateZoomMode);
        if (props.showCorridors) {
            map.touchZoomRotate.disableRotation();
            map.keyboard.disableRotation();
        }
        updateMarkers();
        updateSelection();
        motion.connect(container.value);
    } catch {
        map?.remove();
        map = undefined;
        available.value = false;
    }
});

watch(activeRoute, (route, previous) => {
    updateRoute();
    if (!route && previous && props.showCorridors && !props.hubSelection) showWorld();
});
watch(corridorData, updateCorridors);
watch(() => props.hubSelection, updateSelection);
watch(() => props.locations, updateMarkers);
onBeforeUnmount(() => {
    motion.disconnect();
    markers.forEach((marker) => marker.remove());
    map?.remove();
});
</script>

<template>
    <div class="network-map" :class="{ 'network-map--overview': showCorridors }">
        <div class="map-space" aria-hidden="true">
            <span class="space-moon"></span>
            <span class="space-planet"></span>
        </div>
        <div
            ref="container" class="map-canvas" role="region"
            :aria-label="t(route ? 'landing.tracking_map' : 'landing.map_label')"
            @pointerdown="motion.pause" @wheel.capture.passive="syncScrollZoom" @keydown="motion.pause"
        ></div>
        <div v-if="available" class="map-actions">
            <button type="button" @click="showWorld">{{ t('landing.show_world') }}</button>
            <button v-if="route" type="button" @click="focusRoute">{{ t('landing.focus_route') }}</button>
        </div>
        <p v-else class="map-unavailable" role="status">{{ t('landing.map_unavailable') }}</p>

        <div v-if="available && route" class="hub-demo">
            <span class="hub-demo-route">
                {{ t('landing.demo_modes.' + mode) }}
                <template v-if="route.origin && route.destination"> · {{ route.origin.code }} → {{ route.destination.code }}</template>
            </span>
            <div class="hub-demo-controls">
                <button type="button" @click="togglePlayback">
                    <i :class="playing ? 'bi bi-pause-fill' : 'bi bi-play-fill'" aria-hidden="true"></i>
                    {{ t(playing ? 'landing.demo_pause' : 'landing.demo_play') }}
                </button>
            </div>
            <progress v-if="playing || progress" :aria-label="t('landing.demo_progress')" max="100" :value="progress"></progress>
        </div>
    </div>
</template>

<style scoped src="./HubNetwork.css"></style>
