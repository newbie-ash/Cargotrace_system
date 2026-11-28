<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { feature } from 'topojson-client';
import countries110m from 'world-atlas/countries-110m.json';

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
let layerGroup = null;

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const hasCoords = (loc) =>
    loc &&
    loc.latitude !== null &&
    loc.latitude !== undefined &&
    loc.longitude !== null &&
    loc.longitude !== undefined &&
    Number.isFinite(Number(loc.latitude)) &&
    Number.isFinite(Number(loc.longitude));

const createArcPoints = (start, end, offsetRatio = 0.08, segments = 16) => {
    const [lat1, lng1] = start;
    const [lat2, lng2] = end;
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
        pts.push([lat, lng]);
    }
    return pts;
};

const drawRouteCorridor = (codes, styleOptions, curveOffset = 0.07) => {
    const matched = codes
        .map((code) => props.locations.find((l) => l.code === code && hasCoords(l)))
        .filter(Boolean);

    if (matched.length < 2) return;

    const fullPath = [];
    for (let i = 0; i < matched.length - 1; i++) {
        const p1 = [parseFloat(matched[i].latitude), parseFloat(matched[i].longitude)];
        const p2 = [parseFloat(matched[i + 1].latitude), parseFloat(matched[i + 1].longitude)];
        const seg = createArcPoints(p1, p2, curveOffset);
        fullPath.push(...(i === 0 ? seg : seg.slice(1)));
    }

    if (styleOptions.glow) {
        L.polyline(fullPath, {
            color: styleOptions.glow,
            weight: 5,
            opacity: 0.35,
            smoothFactor: 1,
        }).addTo(layerGroup);
    }

    L.polyline(fullPath, {
        color: styleOptions.color,
        weight: styleOptions.weight || 2.2,
        opacity: styleOptions.opacity ?? 0.9,
        dashArray: styleOptions.dashArray || null,
        smoothFactor: 1,
    }).addTo(layerGroup);
};

const initWorldMap = () => {
    if (!worldMapRef.value) return;

    if (map) {
        map.remove();
        map = null;
    }

    map = L.map(worldMapRef.value, {
        center: [20, 25],
        zoom: 1.6,
        zoomSnap: 0.25,
        minZoom: 1,
        maxZoom: 12,
        zoomControl: false,
        scrollWheelZoom: false,
        worldCopyJump: true,
        attributionControl: false,
    });

    L.control.zoom({ position: 'topright' }).addTo(map);

    const unwrapRing = (ring) => {
        if (!ring.length) return ring;
        const result = [[ring[0][0], ring[0][1]]];
        for (let i = 1; i < ring.length; i++) {
            let [lng, lat] = ring[i];
            const prevLng = result[i - 1][0];
            while (lng - prevLng > 180) lng -= 360;
            while (lng - prevLng < -180) lng += 360;
            result.push([lng, lat]);
        }
        return result;
    };

    const rawCountries = feature(countries110m, countries110m.objects.countries);
    const cleanCountries = {
        ...rawCountries,
        features: rawCountries.features
            .filter((f) => String(f.id) !== '010')
            .map((f) => {
                if (f.geometry.type === 'Polygon') {
                    return {
                        ...f,
                        geometry: {
                            type: 'Polygon',
                            coordinates: f.geometry.coordinates.map(unwrapRing),
                        },
                    };
                }
                if (f.geometry.type === 'MultiPolygon') {
                    return {
                        ...f,
                        geometry: {
                            type: 'MultiPolygon',
                            coordinates: f.geometry.coordinates.map((poly) => poly.map(unwrapRing)),
                        },
                    };
                }
                return f;
            }),
    };

    L.geoJSON(cleanCountries, {
        style: () => ({
            fillColor: '#1A2633',
            fillOpacity: 0.85,
            color: '#354B60',
            weight: 1,
            opacity: 0.95,
        }),
    }).addTo(map);

    layerGroup = L.layerGroup().addTo(map);

    const validLocs = props.locations.filter(hasCoords);

    // Primary Intercontinental Routes
    drawRouteCorridor(
        ['IDJKT', 'SGSIN', 'AEDXB', 'NLRTM'],
        { color: '#F43F5E', glow: '#B8D0DE', weight: 2.5, dashArray: '6, 8' },
        0.08
    );

    drawRouteCorridor(
        ['KRPUS', 'CNSHA', 'SGSIN'],
        { color: '#B8D0DE', weight: 1.8, opacity: 0.75, dashArray: '4, 8' },
        -0.06
    );

    drawRouteCorridor(
        ['NLRTM', 'USNYC'],
        { color: '#F43F5E', glow: '#60A5FA', weight: 2.2, dashArray: '6, 8' },
        0.09
    );

    const bounds = [];
    validLocs.forEach((loc) => {
        const lat = parseFloat(loc.latitude);
        const lng = parseFloat(loc.longitude);

        bounds.push([lat, lng]);

        const isOrigin = loc.code === 'IDJKT' || loc.code === 'IDTPP';
        const isDest = loc.code === 'NLRTM' || loc.code === 'USNYC';

        const dotClass = isOrigin
            ? 'bg-[#F43F5E] ring-4 ring-[#F43F5E]/25'
            : isDest
              ? 'bg-[#F0F5F7] ring-4 ring-slate-400'
              : 'bg-[#354B60] ring-4 ring-[#354B60]/40';

        const icon = L.divIcon({
            html: `<div class="relative flex items-center justify-center w-6 h-6">
                <span class="w-3 h-3 rounded-full ${dotClass} border border-white shadow-xs"></span>
            </div>`,
            className: 'custom-leaflet-pin',
            iconSize: [24, 24],
            iconAnchor: [12, 12],
            popupAnchor: [0, -10],
        });

        const marker = L.marker([lat, lng], { icon });
        marker.bindPopup(`
            <div class="p-3 text-xs font-sans text-[#F0F5F7] min-w-[170px] bg-[#354B60] rounded-xl border border-[#B8D0DE]/20 shadow-xl">
                <div class="flex items-center justify-between pb-1.5 border-b border-[#B8D0DE]/20 mb-2">
                    <strong class="font-mono text-sm text-[#F43F5E] font-bold">${escapeHtml(loc.code)}</strong>
                    <span class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-[#101820] text-[#B8D0DE] font-semibold">${escapeHtml(loc.type)}</span>
                </div>
                <div class="font-bold text-xs text-[#F0F5F7] mb-0.5">${escapeHtml(loc.name)}</div>
                <div class="text-[11px] text-[#B8D0DE] mb-2">${escapeHtml(loc.city)}, ${escapeHtml(loc.country)}</div>
                <div class="text-[10px] font-mono text-[#B8D0DE]/60 flex justify-between">
                    <span>${parseFloat(lat).toFixed(2)}°, ${parseFloat(lng).toFixed(2)}°</span>
                    <span class="text-emerald-400 font-bold">Aktif</span>
                </div>
            </div>
        `);
        marker.addTo(layerGroup);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 4 });
    }
};

onMounted(() => {
    nextTick(() => {
        initWorldMap();
    });
});

watch(
    () => props.locations,
    () => {
        nextTick(() => {
            initWorldMap();
        });
    },
    { deep: true }
);

onUnmounted(() => {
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
        <section aria-label="Visibilitas Rute Lintas Benua" class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 border-t border-[#B8D0DE]/18">
            <!-- Section Header -->
            <div class="max-w-2xl mb-10 sm:mb-14">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#F0F5F7] leading-tight">
                    Lintasan Maritim &amp; Koridor Intermodal.
                </h2>
                <p class="text-sm sm:text-base text-[#F0F5F7]/80 mt-3 leading-relaxed">
                    Pantau pergerakan armada lintas samudera dan transfer darat yang menghubungkan pelabuhan strategis di Asia, Eropa, dan Amerika secara terverifikasi.
                </p>
            </div>

            <!-- 2-Column Split: 8 cols World Map + 4 cols Carrier Integrations -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-stretch">
                <!-- Left: Interactive World Map (col-span-8) -->
                <div class="lg:col-span-8 bg-[#354B60] border border-[#B8D0DE]/20 shadow-xl border border-[#B8D0DE]/20 rounded-2xl p-4 sm:p-6 shadow-xs relative overflow-hidden flex flex-col justify-between">
                    <!-- Map Card Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-[#B8D0DE]/20 mb-3 px-2">
                        <div class="flex items-center gap-2.5">
                            <i class="bi bi-geo-alt-fill text-[#F43F5E] text-base" aria-hidden="true"></i>
                            <span class="text-xs sm:text-sm font-bold text-[#F0F5F7] font-mono uppercase tracking-wide">
                                Peta Navigasi Interkontinental
                            </span>
                        </div>
                        <span class="text-[11px] font-mono font-bold text-emerald-600 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live Geospatial Feed
                        </span>
                    </div>

                    <!-- Leaflet Map Container -->
                    <div class="relative w-full rounded-2xl overflow-hidden bento-world-map border border-[#B8D0DE]/18 shadow-inner">
                        <div ref="worldMapRef" class="w-full h-[400px] sm:h-[480px]"></div>
                    </div>

                    <!-- Map Card Bottom Telemetry Legend -->
                    <div class="mt-4 pt-3 border-t border-[#B8D0DE]/18 flex flex-wrap items-center justify-between gap-3 text-xs px-2 font-mono">
                        <div class="flex items-center gap-4 text-[11px] text-[#F0F5F7]/70">
                            <span class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span>
                                Koridor Aktif (IDJKT &rarr; NLRTM)
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span>
                                Hub Transit
                            </span>
                        </div>
                        <span class="text-[11px] text-[#F0F5F7]/60">
                            {{ locations.length }} Pelabuhan Terpetakan
                        </span>
                    </div>
                </div>

                <!-- Right: Clean Minimal Carrier Integrations List (col-span-4) -->
                <div class="lg:col-span-4 bg-[#354B60] border border-[#B8D0DE]/20 shadow-xl border border-[#B8D0DE]/20 rounded-2xl p-5 sm:p-7 shadow-xs flex flex-col justify-between">
                    <div>
                        <!-- Header -->
                        <div class="flex items-center justify-between pb-3.5 border-b border-[#B8D0DE]/20 mb-4">
                            <div>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#F43F5E] block">
                                    MITRA EKSPEDISI GLOBAL
                                </span>
                                <h3 class="text-lg font-bold text-[#F0F5F7] mt-0.5">Integrasi Armada</h3>
                            </div>
                            <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] border border-[#B8D0DE]/18 text-[#F0F5F7]">
                                {{ carriers.length }} Carrier
                            </span>
                        </div>

                        <p class="text-xs font-normal text-[#F0F5F7]/75 leading-relaxed mb-4">
                            Koneksi EDI &amp; REST API terverifikasi dengan operator pelayaran dan logistik kontinental terkemuka.
                        </p>

                        <!-- Minimal Carrier List without Heavy Borders -->
                        <div class="divide-y divide-[#B8D0DE]/15">
                            <div
                                v-for="carrier in carriers.slice(0, 6)"
                                :key="carrier.id"
                                class="py-3 flex items-center justify-between gap-3 hover:bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7]/5 px-2 rounded-xl transition group"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-[#101820] text-[#B8D0DE] border border-[#B8D0DE]/18 border border-[#B8D0DE]/18 flex items-center justify-center font-mono font-extrabold text-xs text-[#F0F5F7] shrink-0 group-hover:border-[#B8D0DE]/25 transition-colors">
                                        {{ (carrier.code || 'CT').slice(0, 2) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-mono font-bold text-xs text-[#F0F5F7] truncate">
                                            {{ carrier.code }}
                                        </div>
                                        <div class="text-[11px] text-[#F0F5F7]/65 truncate">
                                            {{ carrier.name }}
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="text-[10px] font-mono font-semibold text-[#F0F5F7]/70 px-2 py-0.5 rounded bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] border border-[#B8D0DE]/18">
                                        {{ carrier.transport_mode }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Summary -->
                    <div class="mt-4 pt-3.5 border-t border-[#B8D0DE]/18 flex items-center justify-between text-xs text-[#F0F5F7]/70 font-mono">
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            API Telemetri Terhubung
                        </span>
                        <span class="text-[11px] font-bold text-[#F0F5F7]">100% Uptime</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- SECTION 4: 3-COLUMN EQUAL CAPABILITY STRIP               -->
        <!-- ======================================================== -->
        <section aria-label="Keunggulan Operasional" class="max-w-6xl mx-auto px-4 sm:px-6 py-14 sm:py-20 border-t border-[#B8D0DE]/18">
            <!-- Section Header -->
            <div class="max-w-2xl mb-10 sm:mb-14">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#F0F5F7] leading-tight">
                    Keunggulan Operasional &amp; Presisi SLA.
                </h2>
                <p class="text-sm sm:text-base text-[#F0F5F7]/80 mt-3 leading-relaxed">
                    Sistem otomatis deterministik untuk deteksi deviasi jalur, manajemen kendala logistik, dan transparansi kepatuhan waktu kirim.
                </p>
            </div>

            <!-- 3 Equal-Height Minimalist Solid Bone Cards (30% Secondary Surface) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
                <!-- CARD 1: Deteksi Keterlambatan ETA -->
                <article class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] text-[#F0F5F7] border border-[#B8D0DE]/20 rounded-2xl p-6 sm:p-7 shadow-xs flex flex-col justify-between hover:border-[#B8D0DE]/25 transition-all duration-300 hover:-translate-y-1">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] border border-[#B8D0DE]/18 flex items-center justify-center text-amber-600 mb-5 shadow-xs">
                            <i class="bi bi-hourglass-split text-xl" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#F0F5F7]">Deteksi Keterlambatan ETA</h3>
                        <p class="text-xs sm:text-sm font-semibold text-[#B8D0DE] mt-2.5 leading-relaxed">
                            Algoritma prediktif menganalisis cuaca maritim dan deviasi rute untuk mendeteksi potensi keterlambatan sebelum kapal merapat.
                        </p>
                    </div>

                    <div class="mt-8 pt-5 border-t border-[#B8D0DE]/18 flex items-center justify-between text-xs font-mono">
                        <span class="text-[#F0F5F7] font-bold">Deviasi Ambang</span>
                        <span class="font-extrabold text-amber-950 bg-amber-400/30 px-2.5 py-1 rounded-lg border border-amber-600/40">
                            &gt; 6 Jam (Auto Alert)
                        </span>
                    </div>
                </article>

                <!-- CARD 2: Penanganan Insiden Proaktif -->
                <article class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] text-[#F0F5F7] border border-[#B8D0DE]/20 rounded-2xl p-6 sm:p-7 shadow-xs flex flex-col justify-between hover:border-[#B8D0DE]/25 transition-all duration-300 hover:-translate-y-1">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] border border-[#B8D0DE]/18 flex items-center justify-center text-rose-600 mb-5 shadow-xs">
                            <i class="bi bi-shield-exclamation text-xl" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#F0F5F7]">Penanganan Insiden Proaktif</h3>
                        <p class="text-xs sm:text-sm font-semibold text-[#B8D0DE] mt-2.5 leading-relaxed">
                            Pencatatan insiden Customs Hold, Weather Alert, dan Port Congestion dengan siklus resolusi yang teraudit transparan.
                        </p>
                    </div>

                    <!-- Clean 3-Step Lifecycle Flow -->
                    <div class="mt-8 pt-5 border-t border-[#B8D0DE]/18 flex items-center justify-between text-[11px] font-mono font-bold text-[#F0F5F7]">
                        <span class="text-rose-900 bg-rose-200/90 px-2.5 py-1 rounded-md border border-rose-400">OPEN</span>
                        <i class="bi bi-arrow-right text-[#F0F5F7]/70" aria-hidden="true"></i>
                        <span class="text-amber-950 bg-amber-200/90 px-2.5 py-1 rounded-md border border-amber-400">INVESTIGATE</span>
                        <i class="bi bi-arrow-right text-[#F0F5F7]/70" aria-hidden="true"></i>
                        <span class="text-emerald-950 bg-emerald-200/90 px-2.5 py-1 rounded-md border border-emerald-400">RESOLVED</span>
                    </div>
                </article>

                <!-- CARD 3: Ketepatan Jadwal Armada (SLA Rate) -->
                <article class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] text-[#F0F5F7] border border-[#B8D0DE]/20 rounded-2xl p-6 sm:p-7 shadow-xs flex flex-col justify-between hover:border-[#B8D0DE]/25 transition-all duration-300 hover:-translate-y-1">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] border border-[#B8D0DE]/18 flex items-center justify-center text-[#F43F5E] mb-5 shadow-xs">
                            <i class="bi bi-shield-check text-xl" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#F0F5F7]">Ketepatan Jadwal Armada</h3>
                        <p class="text-xs sm:text-sm font-semibold text-[#B8D0DE] mt-2.5 leading-relaxed">
                            Persentase pengantaran kargo tepat waktu dihitung langsung dari histori database pengiriman aktual.
                        </p>
                    </div>

                    <!-- Minimalist Circular Metric Gauge -->
                    <div class="mt-6 flex items-center justify-between pt-4 border-t border-[#B8D0DE]/18">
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
                                <span class="text-[11px] font-mono text-emerald-950 font-extrabold">Memenuhi Standar</span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>

<style>
/* Leaflet Ocean styling matching 3D Globe (#001F18 ocean + #354B60 land) */
.bento-world-map .leaflet-container {
    background: #101820 !important;
}
.bento-world-map .leaflet-tile-pane {
    filter: grayscale(1) opacity(0.85);
}
.bento-world-map .leaflet-bar a {
    background-color: #354B60 !important;
    border-color: rgba(184, 208, 222, 0.2) !important;
    color: #F0F5F7 !important;
    width: 40px !important;
    height: 40px !important;
    line-height: 40px !important;
    font-size: 16px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}
.bento-world-map .leaflet-bar a:hover {
    background-color: #F0F5F7 !important;
    color: #FFFFFF !important;
}
.bento-world-map .leaflet-control-zoom {
    border: 1px solid rgba(184, 208, 222, 0.2) !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45) !important;
}
</style>
