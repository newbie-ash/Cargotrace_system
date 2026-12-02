<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import * as L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { buildDenseRoute, buildFullRouteWaypoints, calculateBearing } from '@/Utils/routePathGenerator';
import { unwrapLongitudeSequence } from '@/Utils/nauticalCorridors';
import { get3DVehicleMarkerHtml, getModeVisualMeta } from '@/Utils/vehicleMarkers3d';
import { feature } from 'topojson-client';

const props = defineProps({ shipment: { type: Object, required: true } });
const container = ref(null);
const baseLayerName = ref('Peta');
const tileFailed = ref(false);
const tilesLoaded = ref(false);
const mapError = ref('');
const progress = ref(0);
const playing = ref(false);
const mode = computed(() => (props.shipment.carrier?.transport_mode || 'SEA').toUpperCase());
const visual = computed(() => getModeVisualMeta(mode.value));

const tileUrls = {
    Peta: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    Gelap: 'https://basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
};
let map = null;
let tileLayer = null;
let vehicle = null;
let route = [];
let timer = null;
let index = 0;
let resizeObserver = null;
let tileFallbackUsed = false;
let offlineLayer = null;

const showOfflineBase = async () => {
    if (offlineLayer || !map) return;
    const currentMap = map;
    try {
        const world = await import('world-atlas/land-110m.json');
        if (map !== currentMap || offlineLayer || tilesLoaded.value) return;
        offlineLayer = L.geoJSON(feature(world.default, world.default.objects.land), {
            pane: 'offlineLand',
            interactive: false,
            style: { color: '#547380', weight: 0.6, fillColor: '#354b50', fillOpacity: 1 },
        }).addTo(map);
    } catch (error) {
        console.error('Offline map geometry failed:', error);
    }
};

const stop = () => {
    if (timer) clearInterval(timer);
    timer = null;
    playing.value = false;
};

const setTiles = (name) => {
    if (!map) return;
    if (tileLayer) map.removeLayer(tileLayer);
    baseLayerName.value = name;
    tileFailed.value = false;
    tilesLoaded.value = false;
    tileLayer = L.tileLayer(tileUrls[name], {
        maxZoom: 18,
        attribution: name === 'Peta' ? '&copy; OpenStreetMap contributors' : '&copy; OpenStreetMap contributors &copy; CARTO',
    });
    tileLayer.on('tileload', () => {
        tilesLoaded.value = true;
        tileFailed.value = false;
        if (offlineLayer) {
            map.removeLayer(offlineLayer);
            offlineLayer = null;
        }
    });
    tileLayer.on('tileerror', () => {
        if (!tileFallbackUsed) {
            tileFallbackUsed = true;
            setTiles(name === 'Peta' ? 'Gelap' : 'Peta');
        } else {
            tileFailed.value = true;
            showOfflineBase();
        }
    });
    tileLayer.addTo(map);
    showOfflineBase();
};

const routePoints = () => {
    const shipment = props.shipment;
    const from = shipment.origin_location;
    const to = shipment.destination_location;
    const points = [];
    const add = (place, type) => {
        const lat = Number(place?.latitude);
        const lng = Number(place?.longitude);
        if (Number.isFinite(lat) && Number.isFinite(lng) && place?.latitude != null && place?.longitude != null) {
            points.push({ lat, lng, name: place.name || type, type });
        }
    };
    add(from, 'Asal');
    [...(shipment.tracking_events || [])]
        .sort((a, b) => new Date(a.occurred_at) - new Date(b.occurred_at))
        .forEach((event) => {
            const lat = Number(event.latitude ?? event.location?.latitude);
            const lng = Number(event.longitude ?? event.location?.longitude);
            if (Number.isFinite(lat) && Number.isFinite(lng) && (event.latitude ?? event.location?.latitude) != null) {
                points.push({ lat, lng, name: event.location?.name || 'Checkpoint', type: 'Checkpoint' });
            }
        });
    add(to, 'Tujuan');
    return unwrapLongitudeSequence(points);
};

const moveVehicle = (position) => {
    if (!map || !route.length) return;
    const next = route[Math.min(position + 1, route.length - 1)];
    const current = route[position];
    const heading = calculateBearing(current.lat, current.lng, next.lat, next.lng);
    const icon = L.divIcon({
        className: 'mobile-cargo-icon',
        html: get3DVehicleMarkerHtml(mode.value, heading),
        iconSize: [40, 40], iconAnchor: [20, 20],
    });
    if (!vehicle) vehicle = L.marker([current.lat, current.lng], { icon }).addTo(map);
    else vehicle.setLatLng([current.lat, current.lng]).setIcon(icon);
};

const init = () => {
    stop();
    if (map) map.remove();
    map = null;
    vehicle = null;
    offlineLayer = null;
    route = [];
    index = 0;
    progress.value = 0;
    mapError.value = '';
    if (!container.value) return;

    try {
    const points = routePoints();
    map = L.map(container.value, { zoomControl: false, worldCopyJump: false });
    map.createPane('offlineLand').style.zIndex = 250;
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    tileFallbackUsed = false;
    setTiles('Peta');

    if (!points.length) {
        map.setView([0, 0], 2);
        return;
    }
    const full = buildFullRouteWaypoints(points, mode.value);
    route = buildDenseRoute(full);
    const path = full.map((point) => [point.lat, point.lng]);
    if (path.length > 1) {
        L.polyline(path, { color: '#101820', weight: 8, opacity: 0.8 }).addTo(map);
        L.polyline(path, { color: visual.value.color, weight: 4, opacity: 0.95 }).addTo(map);
        map.fitBounds(L.latLngBounds(path), { padding: [28, 28], maxZoom: 10, animate: false });
    } else map.setView(path[0], 6);

    points.forEach((point) => {
        const color = point.type === 'Asal' ? '#10b981' : point.type === 'Tujuan' ? '#F43F5E' : '#B8D0DE';
        const marker = L.circleMarker([point.lat, point.lng], {
            radius: 7, color: '#101820', weight: 2, fillColor: color, fillOpacity: 1,
        }).addTo(map);
        const label = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = point.type;
        label.append(title, document.createElement('br'), document.createTextNode(point.name));
        marker.bindPopup(label);
    });
    if (route.length) moveVehicle(props.shipment.current_status === 'DELIVERED' ? route.length - 1 : 0);
    nextTick(() => map?.invalidateSize());
    } catch (error) {
        console.error('Mobile route map initialization failed:', error);
        mapError.value = 'Peta gagal dibuka. Muat ulang halaman untuk mencoba lagi.';
    }
};

const toggleSimulation = () => {
    if (playing.value) return stop();
    if (route.length < 2) return;
    if (index >= route.length - 1) index = 0;
    playing.value = true;
    timer = setInterval(() => {
        index = Math.min(index + 1, route.length - 1);
        progress.value = Math.round(index / (route.length - 1) * 100);
        moveVehicle(index);
        if (index >= route.length - 1) stop();
    }, 60);
};

const center = () => {
    if (map && route.length) map.fitBounds(L.latLngBounds(route.map((point) => [point.lat, point.lng])), { padding: [28, 28], maxZoom: 10 });
};

watch(() => props.shipment, () => nextTick(init), { deep: true });
onMounted(() => {
    nextTick(() => requestAnimationFrame(init));
    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(() => map?.invalidateSize());
        resizeObserver.observe(container.value);
    }
});
onUnmounted(() => {
    stop();
    resizeObserver?.disconnect();
    map?.remove();
    map = null;
    offlineLayer = null;
});
</script>

<template>
    <div class="flex w-full flex-col bg-[#101820] text-white">
        <div class="flex flex-wrap items-center gap-2 border-b border-white/10 p-2.5 text-xs">
            <span class="mr-auto min-w-0 truncate font-semibold">{{ visual.label }} ({{ mode }})</span>
            <button type="button" @click="tileFallbackUsed = false; setTiles(baseLayerName === 'Peta' ? 'Gelap' : 'Peta')" class="rounded-lg bg-[#354B60] px-2.5 py-2" aria-label="Ganti tampilan peta">{{ baseLayerName }}</button>
            <button type="button" @click="toggleSimulation" class="rounded-lg bg-emerald-600 px-2.5 py-2">{{ playing ? 'Jeda' : 'Putar' }}</button>
            <button type="button" @click="center" class="rounded-lg bg-[#354B60] px-2.5 py-2" aria-label="Pusatkan rute"><i class="bi bi-arrows-fullscreen"></i></button>
        </div>
        <div v-if="progress" class="h-1 bg-[#354B60]"><div class="h-full bg-[#F43F5E]" :style="{ width: `${progress}%` }"></div></div>
        <div class="relative h-[min(52svh,440px)] min-h-[300px] w-full">
            <div ref="container" class="h-full w-full"></div>
            <div v-if="tileFailed" class="absolute left-3 right-3 top-3 z-10 rounded-lg bg-[#101820]/95 p-2 text-center text-xs">Peta offline ditampilkan. Sambungkan internet untuk detail jalan dan citra.</div>
            <div v-if="mapError" role="alert" class="absolute inset-0 z-20 flex items-center justify-center bg-[#162432] p-5 text-center text-xs">{{ mapError }}</div>
        </div>
    </div>
</template>

<style scoped>
:deep(.mobile-cargo-icon) { background: none; border: 0; }
:deep(.leaflet-container) { background: #162432; }
</style>
