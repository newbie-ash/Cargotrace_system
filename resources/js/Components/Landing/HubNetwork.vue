<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Map, Marker, NavigationControl, Popup, LngLatBounds } from 'maplibre-gl';
import '@/Utils/maplibreWorker';
import 'maplibre-gl/dist/maplibre-gl.css';
import { useI18n } from '@/Utils/i18n';

const { t } = useI18n();
const props = defineProps({
    carriers: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
});

const mapContainer = ref(null);
const mapMode = ref('satellite');
const mapUnavailable = ref(false);
let map;
let markers = [];

const mappedHubs = computed(() => props.locations.flatMap((hub) => {
    if (hub.longitude == null || hub.latitude == null || hub.longitude === '' || hub.latitude === '') return [];
    const lng = Number(hub.longitude);
    const lat = Number(hub.latitude);
    return Number.isFinite(lng) && Number.isFinite(lat) && Math.abs(lng) <= 180 && Math.abs(lat) <= 90
        ? [{ hub, coordinates: [lng, lat] }]
        : [];
}));

const SATELLITE_STYLE = {
    version: 8,
    sources: {
        'esri-imagery': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            attribution: 'Tiles &copy; Esri &mdash; World Imagery',
        },
        'esri-labels': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
        },
    },
    layers: [
        {
            id: 'esri-imagery-layer',
            type: 'raster',
            source: 'esri-imagery',
            minzoom: 0,
            maxzoom: 19,
        },
        {
            id: 'esri-labels-layer',
            type: 'raster',
            source: 'esri-labels',
            minzoom: 0,
            maxzoom: 19,
        },
    ],
};

const DARK_STYLE = {
    version: 8,
    sources: {
        'esri-dark': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            attribution: 'Tiles &copy; Esri &mdash; Dark Canvas',
        },
        'esri-dark-labels': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
        },
    },
    layers: [
        {
            id: 'esri-dark-layer',
            type: 'raster',
            source: 'esri-dark',
            minzoom: 0,
            maxzoom: 16,
        },
        {
            id: 'esri-dark-labels-layer',
            type: 'raster',
            source: 'esri-dark-labels',
            minzoom: 0,
            maxzoom: 16,
        },
    ],
};

const renderHubs = () => {
    if (!map) return;
    markers.forEach((marker) => marker.remove());

    const bounds = new LngLatBounds();
    markers = mappedHubs.value.map(({ hub, coordinates }) => {
        bounds.extend(coordinates);
        const popup = new Popup({ offset: 20 }).setText([hub.name, hub.city, hub.country].filter(Boolean).join(' · '));
        return new Marker({ color: '#B8D0DE', scale: 0.8 })
            .setLngLat(coordinates)
            .setPopup(popup)
            .addTo(map);
    });

    if (!bounds.isEmpty()) map.fitBounds(bounds, { padding: 40, maxZoom: 5, duration: 0 });
};

onMounted(() => {
    try {
        map = new Map({
            container: mapContainer.value,
            style: SATELLITE_STYLE,
            center: [0, 15],
            zoom: 1,
            scrollZoom: false,
            cooperativeGestures: true,
        });
        map.addControl(new NavigationControl({ showCompass: false }), 'top-right');
        renderHubs();
    } catch {
        mapUnavailable.value = true;
    }
});

watch(mappedHubs, renderHubs);
watch(mapMode, (mode) => map?.setStyle(mode === 'satellite' ? SATELLITE_STYLE : DARK_STYLE));
onUnmounted(() => {
    markers.forEach((marker) => marker.remove());
    map?.remove();
});
</script>

<template>
    <section id="bento" class="mx-auto max-w-6xl scroll-mt-4 px-4 py-9 sm:px-6 sm:py-12">
        <h2 class="text-2xl font-bold">{{ t('nav.hub_network') }}</h2>
        <div class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div class="min-w-0">
                <div v-if="!mapUnavailable" class="mb-2 flex flex-wrap gap-2" role="group" :aria-label="t('bento.map_title')">
                    <button
                        v-for="mode in ['satellite', 'dark']"
                        :key="mode"
                        type="button"
                        :aria-pressed="mapMode === mode"
                        :class="mapMode === mode ? 'border-white/50 bg-white/10 font-semibold' : 'border-white/15 hover:bg-white/5'"
                        class="min-h-11 rounded-lg border px-3 text-sm cursor-pointer"
                        @click="mapMode = mode"
                    >
                        {{ t('bento.' + mode) }}
                    </button>
                </div>
                <div v-show="!mapUnavailable" ref="mapContainer" class="hub-map h-[clamp(16rem,50svh,28rem)] w-full overflow-hidden rounded-xl border border-white/15" :aria-label="t('bento.map_title')"></div>
                <p v-if="mapUnavailable" class="text-sm text-[#B8D0DE]">{{ t('bento.map_unavailable') }}</p>
                <p v-else-if="!mappedHubs.length" class="mt-2 text-sm text-[#B8D0DE]">{{ t('bento.no_hubs') }}</p>
            </div>
            <div class="min-w-0">
                <h3 class="font-semibold">{{ t('nav.carriers') }}</h3>
                <p v-if="!carriers.length" class="mt-2 text-sm text-[#B8D0DE]">{{ t('bento.no_carriers') }}</p>
                <ul v-else class="mt-2 divide-y divide-white/10 border-y border-white/10">
                    <li v-for="carrier in carriers" :key="carrier.id" class="flex items-start justify-between gap-3 py-2.5 text-sm">
                        <span class="min-w-0 wrap-break-word">{{ carrier.name }}</span>
                        <span class="shrink-0 text-xs text-[#B8D0DE]">{{ carrier.transport_mode }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>

<style scoped>
.hub-map :deep(.maplibregl-popup-content) {
    color: #101820;
}

.hub-map :deep(.maplibregl-cooperative-gesture-screen) {
    color: #f0f5f7;
}

.hub-map :deep(.maplibregl-ctrl-group button) {
    width: 44px;
    height: 44px;
}
</style>
