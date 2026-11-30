<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';

const props = defineProps({
    carriers: {
        type: Array,
        default: () => [],
    },
    locations: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({ on_time_rate: 88 }),
    },
});

// Dynamic SVG Circular Progress for On-Time SLA Rate
const gaugeCircumference = 2 * Math.PI * 40; // r = 40 -> ~251.32
const gaugeOffset = computed(() => {
    const rate = Math.max(0, Math.min(100, Number(props.stats.on_time_rate ?? 88)));
    return gaugeCircumference * (1 - rate / 100);
});

const worldMapRef = ref(null);
let map = null;
let markersList = [];
const mapMode = ref('satellite'); // 'satellite' (default) or 'dark'

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

// ==========================================
// MapLibre Raster Styles
// ==========================================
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

// Strategic Default Global Ports
const DEFAULT_GLOBAL_HUBS = [
    { code: 'IDJKT', name: 'Tanjung Priok', city: 'Jakarta', country: 'Indonesia', latitude: -6.10, longitude: 106.88, type: 'SEA', isOrigin: true },
    { code: 'SGSIN', name: 'Port of Singapore', city: 'Singapore', country: 'Singapore', latitude: 1.28, longitude: 103.85, type: 'SEA', isTransit: true },
    { code: 'AEDXB', name: 'Jebel Ali Port', city: 'Dubai', country: 'UAE', latitude: 25.01, longitude: 55.06, type: 'SEA', isTransit: true },
    { code: 'NLRTM', name: 'Port of Rotterdam', city: 'Rotterdam', country: 'Netherlands', latitude: 51.95, longitude: 4.13, type: 'SEA', isDest: true },
    { code: 'USNYC', name: 'Port of New York', city: 'New York', country: 'United States', latitude: 40.68, longitude: -74.04, type: 'SEA', isDest: true },
    { code: 'CNSHA', name: 'Port of Shanghai', city: 'Shanghai', country: 'China', latitude: 31.23, longitude: 121.47, type: 'SEA', isOrigin: true },
    { code: 'KRPUS', name: 'Busan Port', city: 'Busan', country: 'South Korea', latitude: 35.10, longitude: 129.04, type: 'SEA', isTransit: true },
    { code: 'USLAX', name: 'Port of Los Angeles', city: 'Los Angeles', country: 'United States', latitude: 33.74, longitude: -118.27, type: 'SEA', isDest: true },
];

// Quadratic arc generator for nautical curved corridors in [lng, lat]
const createArcLngLat = (start, end, offsetRatio = 0.08, segments = 24) => {
    const [lng1, lat1] = start;
    const [lng2, lat2] = end;
    const midLat = (lat1 + lat2) / 2;
    const midLng = (lng1 + lng2) / 2;
    const dLat = lat2 - lat1;
    const dLng = lng2 - lng1;
    const ctrlLat = midLat - dLng * offsetRatio;
    const ctrlLng = midLng + dLat * offsetRatio;

    const pts = [];
    for (let i = 0; i <= segments; i++) {
        const t = i / segments;
        const inv = 1 - t;
        const lat = inv * inv * lat1 + 2 * inv * t * ctrlLat + t * t * lat2;
        const lng = inv * inv * lng1 + 2 * inv * t * ctrlLng + t * t * lng2;
        pts.push([lng, lat]);
    }
    return pts;
};

// Global Shipping Corridor Definitions with Realistic Nautical Waypoints
const CORRIDORS = [
    // 1. Primary Europe-Asia Mega Corridor (Jakarta -> Singapore -> Dubai -> Suez -> Rotterdam)
    {
        id: 'corridor-asia-europe',
        name: 'Koridor Utama Eurasia (IDJKT → NLRTM)',
        color: '#F43F5E',
        glowColor: 'rgba(244, 63, 94, 0.45)',
        dashArray: '6, 6',
        width: 2.8,
        glowWidth: 7,
        waypoints: [
            ...createArcLngLat([106.88, -6.10], [103.85, 1.28], 0.04), // JKT -> SIN
            ...createArcLngLat([103.85, 1.28], [80.20, 5.90], 0.05),  // Malacca -> Sri Lanka
            ...createArcLngLat([80.20, 5.90], [55.06, 25.01], 0.08),  // Arabian Sea -> Dubai
            ...createArcLngLat([55.06, 25.01], [43.40, 12.60], -0.06), // Bab el-Mandeb
            ...createArcLngLat([43.40, 12.60], [32.55, 29.97], 0.02), // Red Sea -> Suez
            ...createArcLngLat([32.55, 29.97], [-5.60, 36.00], -0.04), // Med Sea -> Gibraltar
            ...createArcLngLat([-5.60, 36.00], [4.13, 51.95], 0.06),  // Bay of Biscay -> Rotterdam
        ],
    },
    // 2. Trans-Atlantic Corridor (Rotterdam -> New York)
    {
        id: 'corridor-trans-atlantic',
        name: 'Koridor Trans-Atlantik (NLRTM → USNYC)',
        color: '#38BDF8',
        glowColor: 'rgba(56, 189, 248, 0.4)',
        dashArray: '5, 5',
        width: 2.2,
        glowWidth: 6,
        waypoints: [
            ...createArcLngLat([4.13, 51.95], [-10.0, 50.0], 0.05),
            ...createArcLngLat([-10.0, 50.0], [-74.04, 40.68], 0.08),
        ],
    },
    // 3. East Asian Strategic Feeder (Busan -> Shanghai -> Singapore)
    {
        id: 'corridor-east-asia',
        name: 'Koridor Asia Timur (KRPUS → CNSHA → SGSIN)',
        color: '#A78BFA',
        glowColor: 'rgba(167, 139, 250, 0.35)',
        dashArray: '4, 6',
        width: 2.0,
        glowWidth: 5,
        waypoints: [
            ...createArcLngLat([129.04, 35.10], [121.47, 31.23], -0.05),
            ...createArcLngLat([121.47, 31.23], [114.15, 22.30], -0.04),
            ...createArcLngLat([114.15, 22.30], [103.85, 1.28], -0.06),
        ],
    },
];

const svgCorridorPaths = ref([]);

const updateSvgCorridors = () => {
    if (!map) {
        svgCorridorPaths.value = [];
        return;
    }

    svgCorridorPaths.value = CORRIDORS.map((corridor) => {
        const pathD = corridor.waypoints.map((pt, i) => {
            const screenPt = map.project(pt);
            return `${i === 0 ? 'M' : 'L'} ${screenPt.x.toFixed(1)} ${screenPt.y.toFixed(1)}`;
        }).join(' ');

        return {
            id: corridor.id,
            name: corridor.name,
            pathD,
            color: corridor.color,
            glowColor: corridor.glowColor,
            dashArray: corridor.dashArray,
            width: corridor.width,
            glowWidth: corridor.glowWidth,
        };
    });
};

const setMapMode = (mode) => {
    mapMode.value = mode;
    if (map) {
        map.setStyle(mode === 'satellite' ? SATELLITE_STYLE : DARK_STYLE);
        map.once('style.load', () => {
            updateSvgCorridors();
        });
    }
};

const initMapLibre = () => {
    if (!worldMapRef.value) return;

    if (map) {
        map.remove();
        map = null;
    }

    map = new maplibregl.Map({
        container: worldMapRef.value,
        style: mapMode.value === 'satellite' ? SATELLITE_STYLE : DARK_STYLE,
        center: [55, 24],
        zoom: 2.1,
        pitch: 28,
        bearing: 0,
        minZoom: 1.5,
        maxZoom: 10,
        attributionControl: false,
    });

    map.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right');

    map.on('load', () => {
        updateSvgCorridors();
    });

    map.on('move', updateSvgCorridors);
    map.on('zoom', updateSvgCorridors);
    map.on('resize', updateSvgCorridors);
    map.on('render', updateSvgCorridors);

    // Merge props.locations with fallback coordinates
    const locationMap = new Map();
    DEFAULT_GLOBAL_HUBS.forEach((hub) => locationMap.set(hub.code, hub));

    props.locations.forEach((loc) => {
        if (loc.latitude && loc.longitude) {
            const existing = locationMap.get(loc.code) || {};
            locationMap.set(loc.code, {
                ...existing,
                ...loc,
                latitude: Number(loc.latitude),
                longitude: Number(loc.longitude),
            });
        }
    });

    const activeHubs = Array.from(locationMap.values());

    // Clear previous markers
    markersList.forEach((m) => m.remove());
    markersList = [];

    activeHubs.forEach((hub) => {
        const lat = Number(hub.latitude);
        const lng = Number(hub.longitude);
        if (isNaN(lat) || isNaN(lng)) return;

        const isOrigin = hub.isOrigin || hub.code === 'IDJKT' || hub.code === 'CNSHA';
        const isDest = hub.isDest || hub.code === 'NLRTM' || hub.code === 'USNYC' || hub.code === 'USLAX';

        const dotBg = isOrigin
            ? 'bg-[#F43F5E] ring-4 ring-[#F43F5E]/30'
            : isDest
              ? 'bg-[#38BDF8] ring-4 ring-[#38BDF8]/30'
              : 'bg-[#B8D0DE] ring-4 ring-[#B8D0DE]/30';

        const el = document.createElement('div');
        el.className = 'cursor-pointer group';
        el.innerHTML = `
            <div class="relative flex items-center justify-center w-6 h-6">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full ${isOrigin ? 'bg-[#F43F5E]' : isDest ? 'bg-[#38BDF8]' : 'bg-[#B8D0DE]'} opacity-40"></span>
                <span class="relative w-3.5 h-3.5 rounded-full ${dotBg} border-2 border-white shadow-lg"></span>
            </div>
        `;

        const popup = new maplibregl.Popup({ offset: 12, closeButton: false }).setHTML(`
            <div class="p-3 text-xs font-sans text-[#F0F5F7] min-w-[180px] bg-[#101820]/90 backdrop-blur-[12px] rounded-xl border border-[#B8D0DE]/20 shadow-2xl">
                <div class="flex items-center justify-between pb-1.5 border-b border-[#B8D0DE]/20 mb-2">
                    <strong class="font-mono text-sm text-[#F43F5E] font-bold">${escapeHtml(hub.code)}</strong>
                    <span class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-[#354B60] text-[#B8D0DE] font-semibold">${escapeHtml(hub.type || 'SEA')}</span>
                </div>
                <div class="font-bold text-xs text-[#F0F5F7] mb-0.5">${escapeHtml(hub.name)}</div>
                <div class="text-[11px] text-[#B8D0DE] mb-2">${escapeHtml(hub.city || '')}, ${escapeHtml(hub.country || '')}</div>
                <div class="text-[10px] font-mono text-[#B8D0DE]/70 flex justify-between">
                    <span>${lat.toFixed(2)}°, ${lng.toFixed(2)}°</span>
                    <span class="text-emerald-400 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Aktif
                    </span>
                </div>
            </div>
        `);

        const marker = new maplibregl.Marker({ element: el })
            .setLngLat([lng, lat])
            .setPopup(popup)
            .addTo(map);

        markersList.push(marker);
    });
};

onMounted(() => {
    nextTick(() => {
        initMapLibre();
    });
});

watch(
    () => props.locations,
    () => {
        nextTick(() => {
            initMapLibre();
        });
    },
    { deep: true }
);

onUnmounted(() => {
    markersList.forEach((m) => m.remove());
    markersList = [];
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div id="bento" class="relative text-[#F0F5F7]">
        <!-- ======================================================== -->
        <!-- SECTION 3: GLOBAL ROUTE SPOTLIGHT (2-COLUMN SPLIT 8/4)    -->
        <!-- ======================================================== -->
        <section aria-label="Visibilitas Rute Lintas Benua" class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 border-t border-[#B8D0DE]/15">
            <!-- Section Header -->
            <div class="max-w-2xl mb-10 sm:mb-14">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#F0F5F7] leading-tight">
                    Lintasan Maritim &amp; Koridor Intermodal.
                </h2>
                <p class="text-sm sm:text-base text-[#B8D0DE] mt-3 leading-relaxed">
                    Pantau pergerakan armada lintas samudera dan transfer darat yang menghubungkan pelabuhan strategis di Asia, Eropa, dan Amerika secara terverifikasi.
                </p>
            </div>

            <!-- 2-Column Split: 8 cols World Map + 4 cols Carrier Integrations -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-stretch">
                <!-- Left: Interactive World Map (col-span-8) with Liquid Glass -->
                <div class="lg:col-span-8 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 sm:p-6 relative overflow-hidden flex flex-col justify-between">
                    <!-- Map Card Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#B8D0DE]/15 mb-3 px-1">
                        <div class="flex items-center gap-2.5">
                            <i class="bi bi-geo-alt-fill text-[#F43F5E] text-base" aria-hidden="true"></i>
                            <span class="text-xs sm:text-sm font-bold text-[#F0F5F7] font-mono uppercase tracking-wide">
                                Peta Navigasi Interkontinental
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <!-- Live Feed Indicator -->
                            <span class="text-[11px] font-mono font-bold text-emerald-400 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                Live Geospatial Feed
                            </span>
                            <!-- Basemap Mode Selector -->
                            <div class="flex items-center p-0.5 rounded-lg bg-[#101820]/80 border border-[#B8D0DE]/15 text-[11px] font-mono">
                                <button
                                    type="button"
                                    @click="setMapMode('satellite')"
                                    :class="[
                                        'px-2 py-0.5 rounded-md transition cursor-pointer',
                                        mapMode === 'satellite'
                                            ? 'bg-[#F43F5E] text-white font-bold'
                                            : 'text-[#B8D0DE] hover:text-white'
                                    ]"
                                >
                                    Satelit
                                </button>
                                <button
                                    type="button"
                                    @click="setMapMode('dark')"
                                    :class="[
                                        'px-2 py-0.5 rounded-md transition cursor-pointer',
                                        mapMode === 'dark'
                                            ? 'bg-[#F43F5E] text-white font-bold'
                                            : 'text-[#B8D0DE] hover:text-white'
                                    ]"
                                >
                                    Dark
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- MapLibre Map Container with Glowing SVG Routes Overlay -->
                    <div class="relative w-full rounded-2xl overflow-hidden bento-world-map border border-[#B8D0DE]/15 shadow-inner">
                        <div ref="worldMapRef" class="w-full h-[400px] sm:h-[480px]"></div>

                        <!-- Hardware-accelerated SVG glowing corridor overlay -->
                        <svg class="absolute inset-0 w-full h-full pointer-events-none z-10 overflow-visible">
                            <defs>
                                <filter id="glow-rose" x="-20%" y="-20%" width="140%" height="140%">
                                    <feGaussianBlur stdDeviation="3.5" result="coloredBlur"/>
                                    <feMerge>
                                        <feMergeNode in="coloredBlur"/>
                                        <feMergeNode in="SourceGraphic"/>
                                    </feMerge>
                                </filter>
                                <filter id="glow-cyan" x="-20%" y="-20%" width="140%" height="140%">
                                    <feGaussianBlur stdDeviation="3" result="coloredBlur"/>
                                    <feMerge>
                                        <feMergeNode in="coloredBlur"/>
                                        <feMergeNode in="SourceGraphic"/>
                                    </feMerge>
                                </filter>
                            </defs>
                            <g v-for="c in svgCorridorPaths" :key="c.id">
                                <!-- Ambient wide blur stroke -->
                                <path
                                    :d="c.pathD"
                                    fill="none"
                                    :stroke="c.glowColor"
                                    :stroke-width="c.glowWidth"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <!-- Core crisp dashed stroke with filter -->
                                <path
                                    :d="c.pathD"
                                    fill="none"
                                    :stroke="c.color"
                                    :stroke-width="c.width"
                                    :stroke-dasharray="c.dashArray"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :filter="c.color === '#F43F5E' ? 'url(#glow-rose)' : 'url(#glow-cyan)'"
                                    class="animate-pulse-subtle"
                                />
                            </g>
                        </svg>
                    </div>

                    <!-- Map Card Bottom Telemetry Legend -->
                    <div class="mt-4 pt-3 border-t border-[#B8D0DE]/15 flex flex-wrap items-center justify-between gap-3 text-xs px-2 font-mono">
                        <div class="flex items-center gap-4 text-[11px] text-[#B8D0DE]">
                            <span class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span>
                                Koridor Eurasia (IDJKT &rarr; NLRTM)
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#38BDF8]"></span>
                                Trans-Atlantik
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#A78BFA]"></span>
                                Asia Timur
                            </span>
                        </div>
                        <span class="text-[11px] text-[#B8D0DE]/70">
                            {{ locations.length || 8 }} Pelabuhan Terpetakan
                        </span>
                    </div>
                </div>

                <!-- Right: Clean Minimal Carrier Integrations List (col-span-4) with Liquid Glass -->
                <div class="lg:col-span-4 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 sm:p-7 flex flex-col justify-between">
                    <div>
                        <!-- Header -->
                        <div class="flex items-center justify-between pb-3.5 border-b border-[#B8D0DE]/15 mb-4">
                            <div>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#F43F5E] block">
                                    MITRA EKSPEDISI GLOBAL
                                </span>
                                <h3 class="text-lg font-bold text-[#F0F5F7] mt-0.5">Integrasi Armada</h3>
                            </div>
                            <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-[#101820]/80 border border-[#B8D0DE]/15 text-[#B8D0DE]">
                                {{ carriers.length }} Carrier
                            </span>
                        </div>

                        <p class="text-xs font-normal text-[#B8D0DE] leading-relaxed mb-4">
                            Koneksi EDI &amp; REST API terverifikasi dengan operator pelayaran dan logistik kontinental terkemuka.
                        </p>

                        <!-- Liquid Glass Carrier List -->
                        <div class="space-y-2">
                            <div
                                v-for="carrier in carriers.slice(0, 6)"
                                :key="carrier.id"
                                class="py-2.5 px-3 flex items-center justify-between gap-3 bg-[#101820]/40 hover:bg-[#354B60]/40 border border-[#B8D0DE]/10 hover:border-[#F43F5E]/50 rounded-xl transition group"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-[#101820] text-[#B8D0DE] border border-[#B8D0DE]/15 flex items-center justify-center font-mono font-extrabold text-xs text-[#F0F5F7] shrink-0 group-hover:border-[#F43F5E]/60 transition-colors">
                                        {{ (carrier.code || 'CT').slice(0, 2) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-mono font-bold text-xs text-[#F0F5F7] truncate">
                                            {{ carrier.code }}
                                        </div>
                                        <div class="text-[11px] text-[#B8D0DE] truncate">
                                            {{ carrier.name }}
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="text-[10px] font-mono font-semibold text-[#B8D0DE] px-2 py-0.5 rounded bg-[#101820]/60 border border-[#B8D0DE]/15">
                                        {{ carrier.transport_mode }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Summary -->
                    <div class="mt-4 pt-3.5 border-t border-[#B8D0DE]/15 flex items-center justify-between text-xs text-[#B8D0DE] font-mono">
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            API Telemetri Terhubung
                        </span>
                        <span class="text-[11px] font-bold text-emerald-400">100% Uptime</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- SECTION 4: 3-COLUMN EQUAL CAPABILITY STRIP               -->
        <!-- ======================================================== -->
        <section aria-label="Keunggulan Operasional" class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 border-t border-[#B8D0DE]/15">
            <!-- Section Header -->
            <div class="max-w-2xl mb-10 sm:mb-14">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#F0F5F7] leading-tight">
                    Keunggulan Operasional &amp; Presisi SLA.
                </h2>
                <p class="text-sm sm:text-base text-[#B8D0DE] mt-3 leading-relaxed">
                    Sistem otomatis deterministik untuk deteksi deviasi jalur, manajemen kendala logistik, dan transparansi kepatuhan waktu kirim.
                </p>
            </div>

            <!-- 3 Equal-Height Liquid Glass Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
                <!-- CARD 1: Deteksi Keterlambatan ETA -->
                <article class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-6 sm:p-7 flex flex-col justify-between hover:bg-[#354B60]/40 hover:border-[#F43F5E]/60 transition-all duration-300 hover:-translate-y-1">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#101820]/80 border border-[#B8D0DE]/15 flex items-center justify-center text-amber-400 mb-5 shadow-xs">
                            <i class="bi bi-hourglass-split text-xl" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#F0F5F7]">Deteksi Keterlambatan ETA</h3>
                        <p class="text-xs sm:text-sm font-normal text-[#B8D0DE] mt-2.5 leading-relaxed">
                            Algoritma prediktif menganalisis cuaca maritim dan deviasi rute untuk mendeteksi potensi keterlambatan sebelum kapal merapat.
                        </p>
                    </div>

                    <div class="mt-8 pt-5 border-t border-[#B8D0DE]/15 flex items-center justify-between text-xs font-mono">
                        <span class="text-[#B8D0DE] font-bold">Deviasi Ambang</span>
                        <span class="font-extrabold text-amber-300 bg-amber-500/20 px-2.5 py-1 rounded-lg border border-amber-400/30">
                            &gt; 6 Jam (Auto Alert)
                        </span>
                    </div>
                </article>

                <!-- CARD 2: Penanganan Insiden Proaktif -->
                <article class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-6 sm:p-7 flex flex-col justify-between hover:bg-[#354B60]/40 hover:border-[#F43F5E]/60 transition-all duration-300 hover:-translate-y-1">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#101820]/80 border border-[#B8D0DE]/15 flex items-center justify-center text-rose-400 mb-5 shadow-xs">
                            <i class="bi bi-shield-exclamation text-xl" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#F0F5F7]">Penanganan Insiden Proaktif</h3>
                        <p class="text-xs sm:text-sm font-normal text-[#B8D0DE] mt-2.5 leading-relaxed">
                            Pencatatan insiden Customs Hold, Weather Alert, dan Port Congestion dengan siklus resolusi yang teraudit transparan.
                        </p>
                    </div>

                    <!-- Clean 3-Step Lifecycle Flow -->
                    <div class="mt-8 pt-5 border-t border-[#B8D0DE]/15 flex items-center justify-between text-[11px] font-mono font-bold text-[#F0F5F7]">
                        <span class="text-rose-300 bg-rose-500/20 px-2.5 py-1 rounded-md border border-rose-400/30">OPEN</span>
                        <i class="bi bi-arrow-right text-[#B8D0DE]/60" aria-hidden="true"></i>
                        <span class="text-amber-300 bg-amber-500/20 px-2.5 py-1 rounded-md border border-amber-400/30">INVESTIGATE</span>
                        <i class="bi bi-arrow-right text-[#B8D0DE]/60" aria-hidden="true"></i>
                        <span class="text-emerald-300 bg-emerald-500/20 px-2.5 py-1 rounded-md border border-emerald-400/30">RESOLVED</span>
                    </div>
                </article>

                <!-- CARD 3: Ketepatan Jadwal Armada (SLA Rate) -->
                <article class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-6 sm:p-7 flex flex-col justify-between hover:bg-[#354B60]/40 hover:border-[#F43F5E]/60 transition-all duration-300 hover:-translate-y-1">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#101820]/80 border border-[#B8D0DE]/15 flex items-center justify-center text-[#F43F5E] mb-5 shadow-xs">
                            <i class="bi bi-shield-check text-xl" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#F0F5F7]">Ketepatan Jadwal Armada</h3>
                        <p class="text-xs sm:text-sm font-normal text-[#B8D0DE] mt-2.5 leading-relaxed">
                            Persentase pengantaran kargo tepat waktu dihitung langsung dari histori database pengiriman aktual.
                        </p>
                    </div>

                    <!-- Minimalist Circular Metric Gauge -->
                    <div class="mt-6 flex items-center justify-between pt-4 border-t border-[#B8D0DE]/15">
                        <div class="flex items-center gap-3.5">
                            <div class="relative w-16 h-16 flex items-center justify-center shrink-0">
                                <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
                                    <circle cx="50" cy="50" r="40" fill="none" stroke="#101820" stroke-width="8" />
                                    <circle
                                        cx="50"
                                        cy="50"
                                        r="40"
                                        fill="none"
                                        stroke="#F43F5E"
                                        stroke-width="8"
                                        stroke-linecap="round"
                                        :stroke-dasharray="gaugeCircumference"
                                        :stroke-dashoffset="gaugeOffset"
                                    />
                                </svg>
                                <span class="absolute font-mono text-xs font-extrabold text-[#F0F5F7]">
                                    {{ stats.on_time_rate }}%
                                </span>
                            </div>
                            <div>
                                <span class="text-xs font-extrabold text-[#F0F5F7] block">SLA On-Time</span>
                                <span class="text-[11px] font-mono text-emerald-400 font-extrabold">Memenuhi Standar</span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>

<style>
/* Bento Map styling for MapLibre */
.bento-world-map .maplibregl-canvas {
    outline: none;
}
.bento-world-map .maplibregl-ctrl-group {
    background-color: rgba(16, 24, 32, 0.85) !important;
    border: 1px solid rgba(184, 208, 222, 0.18) !important;
    backdrop-filter: blur(12px) !important;
    border-radius: 12px !important;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4) !important;
}
.bento-world-map .maplibregl-ctrl-group button {
    border-bottom: 1px solid rgba(184, 208, 222, 0.12) !important;
}
.bento-world-map .maplibregl-ctrl-icon {
    filter: invert(0.9) brightness(1.2);
}
.bento-world-map .maplibregl-popup-content {
    background: transparent !important;
    padding: 0 !important;
    box-shadow: none !important;
}
.bento-world-map .maplibregl-popup-tip {
    border-top-color: rgba(16, 24, 32, 0.9) !important;
}
@keyframes pulseSubtle {
    0%, 100% { opacity: 0.95; }
    50% { opacity: 0.75; }
}
.animate-pulse-subtle {
    animation: pulseSubtle 3s ease-in-out infinite;
}
</style>
