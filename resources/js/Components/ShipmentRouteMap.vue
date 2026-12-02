<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { Link } from '@inertiajs/vue3';
import * as maplibregl from 'maplibre-gl';
import '@/Utils/maplibreWorker';
import 'maplibre-gl/dist/maplibre-gl.css';
import {
    calculateBearing,
    buildFullRouteWaypoints,
    buildDenseRoute,
    fetchOverlandRoadGeometry,
} from '@/Utils/routePathGenerator';
import { normalizeLng, unwrapLongitudeSequence } from '@/Utils/nauticalCorridors';
import { get3DVehicleMarkerHtml, getModeVisualMeta } from '@/Utils/vehicleMarkers3d';
import { feature } from 'topojson-client';
import landTopology from 'world-atlas/land-110m.json';

const props = defineProps({
    shipment: {
        type: Object,
        required: true,
    },
    height: {
        type: String,
        default: '450px',
    },
    liveMode: {
        type: Boolean,
        default: false,
    },
    compact: {
        type: Boolean,
        default: false,
    },
    mobile: {
        type: Boolean,
        default: false,
    },
});

const mapContainer = ref(null);
let map = null;
let markersList = [];

const svgRoutePath = ref('');

const updateSvgRoute = () => {
    if (!map || rawRouteCoordinates.length < 2) {
        svgRoutePath.value = '';
        return;
    }
    svgRoutePath.value = rawRouteCoordinates.map((c, i) => {
        const pt = map.project(c);
        return `${i === 0 ? 'M' : 'L'} ${pt.x.toFixed(1)} ${pt.y.toFixed(1)}`;
    }).join(' ');
};

const mapMode = ref(props.mobile ? 'dark' : 'satellite');
const mapFallback = ref(false);
const hasValidCoordinates = ref(true);
const activeWaypoint = ref(null);

// ==========================================
// Live Maritime Weather Telemetry (Open-Meteo)
// ==========================================
const liveWeatherMap = ref({});

const getWeatherEmoji = (weather) => {
    if (!weather) return '🌤️';
    const code = Number(weather.weathercode ?? 0);
    const cond = (weather.condition || '').toLowerCase();
    if (code === 0 || code === 1) return weather.is_day === 0 ? '🌙' : '☀️';
    if (code === 2 || code === 3 || cond.includes('cloud') || cond.includes('berawan')) return '⛅';
    if (code === 45 || code === 48 || cond.includes('fog') || cond.includes('kabut')) return '🌫️';
    if ([51, 53, 55, 61, 63, 65, 80, 81, 82].includes(code) || cond.includes('rain') || cond.includes('hujan')) return '🌧️';
    if ([71, 73, 75, 77, 85, 86].includes(code) || cond.includes('snow') || cond.includes('salju')) return '❄️';
    if ([95, 96, 99].includes(code) || cond.includes('thunder') || cond.includes('badai')) return '⛈️';
    return '🌤️';
};

const getSafetyBadge = (status) => {
    if (status === 'CAUTION') return { label: 'Waspada Badai', class: 'bg-rose-500/25 text-rose-300 border border-rose-500/40' };
    if (status === 'MODERATE') return { label: 'Gelombang Sedang', class: 'bg-amber-500/25 text-amber-300 border border-amber-500/40' };
    return { label: 'Kondisi Aman', class: 'bg-emerald-500/25 text-emerald-300 border border-emerald-500/40' };
};

const activeWeather = computed(() => {
    if (!activeWaypoint.value) return null;
    if (activeWaypoint.value.weather) return activeWaypoint.value.weather;
    const key = `${activeWaypoint.value.lat.toFixed(4)},${normalizeLng(activeWaypoint.value.lng).toFixed(4)}`;
    return liveWeatherMap.value[key] || null;
});

const updateMarkerBadgeHtml = (wp) => {
    if (!wp || !wp.weather) return;
    const key = `${wp.lat.toFixed(4)},${normalizeLng(wp.lng).toFixed(4)}`;
    const badgeEl = document.querySelector(`[data-weather-key="${key}"]`);
    if (badgeEl) {
        const emoji = getWeatherEmoji(wp.weather);
        const temp = wp.weather.temperature !== undefined ? `${wp.weather.temperature}°C` : '';
        const wind = wp.weather.windspeed || wp.weather.wind_speed;
        badgeEl.innerHTML = `
            <span>${emoji}</span>
            <span>${temp}</span>
            ${wind ? `<span class="text-sky-300 text-[8px] hidden sm:inline">&bull; ${wind}km/h</span>` : ''}
        `;
        badgeEl.classList.remove('opacity-0');
        badgeEl.classList.add('opacity-100');
    }
};

const fetchLiveWeatherForWaypoints = async (wps) => {
    for (const wp of wps) {
        if (!wp.lat || wp.lng === undefined || wp.lng === null) continue;
        const stdLng = normalizeLng(wp.lng);
        const key = `${wp.lat.toFixed(4)},${stdLng.toFixed(4)}`;
        if (liveWeatherMap.value[key]) {
            wp.weather = liveWeatherMap.value[key];
            updateMarkerBadgeHtml(wp);
            continue;
        }
        try {
            const res = await fetch(`/api/weather?latitude=${wp.lat}&longitude=${stdLng}`);
            if (res.ok) {
                const json = await res.json();
                if (json.status === 'success' && json.data) {
                    liveWeatherMap.value[key] = json.data;
                    wp.weather = json.data;
                    updateMarkerBadgeHtml(wp);
                }
            }
        } catch (e) {
            // Silently fallback without disrupting UI
        }
    }
};

// ==========================================
// MapLibre Raster Styles (No API key needed)
// ==========================================
const offlineLand = feature(landTopology, landTopology.objects.land);
const OFFLINE_SOURCES = {
    'offline-land': { type: 'geojson', data: offlineLand },
};
const OFFLINE_LAYERS = [
    { id: 'offline-ocean', type: 'background', paint: { 'background-color': '#142a39' } },
    { id: 'offline-land-fill', type: 'fill', source: 'offline-land', paint: { 'fill-color': '#34565b', 'fill-opacity': 1 } },
    { id: 'offline-coastline', type: 'line', source: 'offline-land', paint: { 'line-color': '#8ba8a9', 'line-width': 0.7, 'line-opacity': 0.7 } },
];
const OFFLINE_STYLE = { version: 8, sources: OFFLINE_SOURCES, layers: OFFLINE_LAYERS };
const SATELLITE_STYLE = {
    version: 8,
    sources: {
        ...OFFLINE_SOURCES,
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
        ...OFFLINE_LAYERS,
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
        ...OFFLINE_SOURCES,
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
        ...OFFLINE_LAYERS,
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

const FALLBACK_STYLE = {
    version: 8,
    sources: {
        ...OFFLINE_SOURCES,
        'osm-tiles': {
            type: 'raster',
            tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
            tileSize: 256,
            attribution: '&copy; OpenStreetMap contributors',
        },
    },
    layers: [...OFFLINE_LAYERS, { id: 'osm-layer', type: 'raster', source: 'osm-tiles' }],
};

// ==========================================
// Cargo Simulation State
// ==========================================
const isSimulating = ref(false);
const simProgress = ref(0); // 0 to 100%
const simSpeedLabel = ref('');
let simInterval = null;
let vehicleMarker = null;
let densePathCoordinates = []; // [{ lat, lng }]
let rawRouteCoordinates = []; // [[lng, lat], ...]
let simCurrentIndex = 0;

let roadAbortController = null;

const transportMode = computed(() => {
    return (props.shipment.carrier?.transport_mode || 'SEA').toUpperCase();
});

const modeVisual = computed(() => getModeVisualMeta(transportMode.value));

const getVehicleSvg = (mode, heading = 0) => get3DVehicleMarkerHtml(mode, heading);

const placeOrMoveVehicleMarker = (lng, lat, heading = 0) => {
    if (!map) return;
    if (!vehicleMarker) {
        const vehicleEl = document.createElement('div');
        vehicleEl.className = 'custom-vehicle-marker pointer-events-none';
        vehicleEl.innerHTML = `
            <div class="relative flex items-center justify-center w-12 h-12">
                <div class="relative w-11 h-11 rounded-full bg-[#101820]/85 border-2 flex items-center justify-center shadow-xl vehicle-icon-box" style="border-color: ${modeVisual.value.color}; box-shadow: 0 0 18px ${modeVisual.value.glow};">
                    ${getVehicleSvg(transportMode.value, heading)}
                </div>
            </div>
        `;
        vehicleMarker = new maplibregl.Marker({ element: vehicleEl, anchor: 'center' })
            .setLngLat([lng, lat])
            .addTo(map);
    } else {
        vehicleMarker.setLngLat([lng, lat]);
        const iconBox = vehicleMarker.getElement().querySelector('.vehicle-icon-box');
        if (iconBox) {
            iconBox.style.borderColor = modeVisual.value.color;
            iconBox.style.boxShadow = `0 0 18px ${modeVisual.value.glow}`;
            iconBox.innerHTML = getVehicleSvg(transportMode.value, heading);
        }
    }
};

// Render GeoJSON Route Layers on MapLibre
const renderRouteLayers = () => {
    if (!map) return;

    if (map.getSource('cargo-route-source')) {
        if (map.getLayer('route-glow')) map.removeLayer('route-glow');
        if (map.getLayer('route-main')) map.removeLayer('route-main');
        if (map.getLayer('route-dash')) map.removeLayer('route-dash');
        map.removeSource('cargo-route-source');
    }

    if (rawRouteCoordinates.length < 2) return;

    map.addSource('cargo-route-source', {
        type: 'geojson',
        data: {
            type: 'Feature',
            properties: {},
            geometry: {
                type: 'LineString',
                coordinates: rawRouteCoordinates,
            },
        },
    });

    map.addLayer({
        id: 'route-glow',
        type: 'line',
        source: 'cargo-route-source',
        layout: {
            'line-join': 'round',
            'line-cap': 'round',
        },
        paint: {
            'line-color': '#101820',
            'line-width': 8,
            'line-opacity': 0.7,
        },
    });

    map.addLayer({
        id: 'route-main',
        type: 'line',
        source: 'cargo-route-source',
        layout: {
            'line-join': 'round',
            'line-cap': 'round',
        },
        paint: {
            'line-color': modeVisual.value.color,
            'line-width': 3.5,
            'line-opacity': 0.95,
        },
    });

    map.addLayer({
        id: 'route-dash',
        type: 'line',
        source: 'cargo-route-source',
        layout: {
            'line-join': 'round',
            'line-cap': 'round',
        },
        paint: {
            'line-color': '#F0F5F7',
            'line-width': 1.5,
            'line-dasharray': modeVisual.value.dash || [1, 0],
            'line-opacity': modeVisual.value.dash ? 0.9 : 0.35,
        },
    });
};

const setMapMode = (mode) => {
    if (!map || mapMode.value === mode) return;
    mapMode.value = mode;
    mapFallback.value = false;

    map.setStyle(mode === 'satellite' ? SATELLITE_STYLE : (props.mobile ? OFFLINE_STYLE : DARK_STYLE));
    map.once('style.load', () => {
        renderRouteLayers();
    });
};

const initMap = () => {
    if (!mapContainer.value) return;

    if (roadAbortController) {
        roadAbortController.abort();
        roadAbortController = null;
    }
    if (map) {
        stopSimulation();
        markersList.forEach((m) => m.remove());
        markersList = [];
        map.remove();
        map = null;
    }
    mapFallback.value = false;

    const origin = props.shipment.origin_location;
    const destination = props.shipment.destination_location;
    const events = (props.shipment.tracking_events || []).slice().sort((a, b) => new Date(a.occurred_at) - new Date(b.occurred_at));

    const waypoints = [];

    if (origin && origin.latitude && origin.longitude) {
        waypoints.push({
            type: 'ORIGIN',
            code: origin.code,
            name: origin.name || 'Origin Port',
            city: origin.city,
            country: origin.country,
            lat: parseFloat(origin.latitude),
            lng: parseFloat(origin.longitude),
            time: props.shipment.expected_departure,
            status: 'ORIGIN',
            weather: null,
            description: 'Titik keberangkatan kargo',
        });
    }

    events.forEach((evt, idx) => {
        const lat = evt.latitude ? parseFloat(evt.latitude) : (evt.location?.latitude ? parseFloat(evt.location.latitude) : null);
        const lng = evt.longitude ? parseFloat(evt.longitude) : (evt.location?.longitude ? parseFloat(evt.location.longitude) : null);

        if (lat !== null && lng !== null && !isNaN(lat) && !isNaN(lng)) {
            waypoints.push({
                type: 'CHECKPOINT',
                code: evt.location?.code,
                sequence: idx + 1,
                name: evt.location?.name || `Checkpoint #${idx + 1}`,
                city: evt.location?.city,
                country: evt.location?.country,
                lat,
                lng,
                time: evt.occurred_at,
                status: evt.status,
                weather: evt.weather_snapshot,
                description: evt.description,
            });
        }
    });

    if (destination && destination.latitude && destination.longitude) {
        waypoints.push({
            type: 'DESTINATION',
            code: destination.code,
            name: destination.name || 'Destination Port',
            city: destination.city,
            country: destination.country,
            lat: parseFloat(destination.latitude),
            lng: parseFloat(destination.longitude),
            time: props.shipment.estimated_arrival || props.shipment.expected_arrival,
            status: 'DESTINATION',
            weather: null,
            description: 'Pelabuhan destinasi akhir',
        });
    }

    if (waypoints.length === 0) {
        hasValidCoordinates.value = false;
        activeWaypoint.value = null;
        return;
    }

    hasValidCoordinates.value = true;
    const alignedWaypoints = unwrapLongitudeSequence(waypoints);
    const fullRouteWaypoints = buildFullRouteWaypoints(alignedWaypoints, transportMode.value);
    densePathCoordinates = buildDenseRoute(fullRouteWaypoints);
    rawRouteCoordinates = fullRouteWaypoints.map((w) => [w.lng, w.lat]);

    // Determine active position index
    const status = props.shipment.current_status;
    let activeIdx = 0;
    if (status === 'DELIVERED') {
        activeIdx = alignedWaypoints.length - 1;
    } else if (events.length > 0) {
        activeIdx = alignedWaypoints.filter((w) => w.type !== 'DESTINATION').length - 1;
    } else {
        activeIdx = 0;
    }
    activeWaypoint.value = alignedWaypoints[activeIdx] || alignedWaypoints[0];

    const initView = computeUnwrappedView(
        rawRouteCoordinates,
        mapContainer.value.clientWidth || 640,
        mapContainer.value.clientHeight || 360
    );

    map = new maplibregl.Map({
        container: mapContainer.value,
        style: mapMode.value === 'satellite' ? SATELLITE_STYLE : (props.mobile ? OFFLINE_STYLE : DARK_STYLE),
        center: initView.center,
        zoom: initView.zoom,
        pitch: 15, // Subtle 3D perspective
        attributionControl: true,
    });

    // Esri tiles may be blocked or unavailable on mobile networks. Keep the route readable.
    map.on('error', (event) => {
        if (!map || mapFallback.value || !event.sourceId || !event.sourceId.startsWith('esri-')) return;
        mapFallback.value = true;
        if (props.mobile) mapMode.value = 'dark';
        map.setStyle(props.mobile ? OFFLINE_STYLE : FALLBACK_STYLE);
        map.once('style.load', renderRouteLayers);
    });

    window.__maplibre = map;

    // MapLibre Navigation Controls (Compass & Zoom)
    map.addControl(new maplibregl.NavigationControl({ showCompass: true, showZoom: true }), 'top-right');

    map.on('move', updateSvgRoute);
    map.on('zoom', updateSvgRoute);
    map.on('resize', updateSvgRoute);
    map.on('render', updateSvgRoute);

    map.once('style.load', () => {
        renderRouteLayers();
        updateSvgRoute();

        // Place initial 3D vehicle marker at active route position
        if (densePathCoordinates.length > 0) {
            const initIdx = status === 'DELIVERED'
                ? densePathCoordinates.length - 1
                : (events.length > 0 ? Math.floor(densePathCoordinates.length * 0.5) : 0);
            const currPt = densePathCoordinates[initIdx];
            const nextPt = densePathCoordinates[Math.min(initIdx + 1, densePathCoordinates.length - 1)];
            const initHeading = calculateBearing(currPt.lat, currPt.lng, nextPt.lat, nextPt.lng);
            placeOrMoveVehicleMarker(currPt.lng, currPt.lat, initHeading);
        }

        fitUnwrappedBounds(rawRouteCoordinates, 800);

        // For LAND mode, asynchronously fetch real road geometry via OSRM
        if (transportMode.value === 'LAND' && alignedWaypoints.length >= 2) {
            roadAbortController = new AbortController();
            fetchOverlandRoadGeometry(alignedWaypoints, roadAbortController.signal).then((roadPts) => {
                if (!roadPts || !map || isSimulating.value) return;
                const roadFull = unwrapLongitudeSequence([alignedWaypoints[0], ...roadPts, alignedWaypoints[alignedWaypoints.length - 1]]);
                densePathCoordinates = buildDenseRoute(roadFull);
                rawRouteCoordinates = roadFull.map((w) => [w.lng, w.lat]);
                renderRouteLayers();
                updateSvgRoute();
                if (densePathCoordinates.length > 1) {
                    const c = densePathCoordinates[0];
                    const n = densePathCoordinates[1];
                    placeOrMoveVehicleMarker(c.lng, c.lat, calculateBearing(c.lat, c.lng, n.lat, n.lng));
                }
            });
        }
    });

    // Create markers for each aligned waypoint (same world copy as unwrapped route)
    alignedWaypoints.forEach((wp, idx) => {
        const isCurrentActive = idx === activeIdx && status !== 'DELIVERED' && status !== 'CANCELLED';

        // Weather Badge Container
        const stdLng = normalizeLng(wp.lng);
        const weatherKey = `${wp.lat.toFixed(4)},${stdLng.toFixed(4)}`;
        const initialEmoji = getWeatherEmoji(wp.weather);
        const initialTemp = wp.weather ? `${wp.weather.temperature}°C` : '';
        const initialWind = wp.weather ? (wp.weather.windspeed || wp.weather.wind_speed) : null;

        const weatherBadgeHtml = `
            <div data-weather-key="${weatherKey}" class="weather-badge-container absolute -top-5 left-1/2 -translate-x-1/2 whitespace-nowrap px-1.5 py-0.5 rounded-full bg-[#101820]/95 backdrop-blur-[6px] border border-[#B8D0DE]/30 text-[#F0F5F7] text-[8px] font-mono font-bold shadow-md flex items-center gap-1 z-30 pointer-events-none transition-opacity duration-300 ${wp.weather ? 'opacity-100' : 'opacity-0'}">
                <span>${initialEmoji}</span>
                <span>${initialTemp}</span>
                ${initialWind ? `<span class="text-sky-300 text-[8px] hidden sm:inline">&bull; ${initialWind}km/h</span>` : ''}
            </div>
        `;

        let iconHtml = '';
        if (wp.type === 'ORIGIN') {
            iconHtml = `
                <div class="relative flex items-center justify-center w-8 h-8">
                    ${weatherBadgeHtml}
                    <div class="w-8 h-8 rounded-full bg-emerald-500/20 border-2 border-emerald-400 flex items-center justify-center text-emerald-300 font-extrabold shadow-[0_0_15px_#10B981]">
                        <svg class="w-4 h-4 fill-emerald-300" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                    </div>
                </div>
            `;
        } else if (wp.type === 'DESTINATION') {
            iconHtml = `
                <div class="relative flex items-center justify-center w-8 h-8">
                    ${weatherBadgeHtml}
                    <div class="w-8 h-8 rounded-full bg-rose-500/25 border-2 border-rose-500 flex items-center justify-center text-rose-300 font-extrabold shadow-[0_0_15px_#F43F5E]">
                        <svg class="w-4 h-4 fill-rose-300" viewBox="0 0 24 24"><path d="M14.4 6L14 4H5v17h2v-7h5.6l.4 2h7V6z"/></svg>
                    </div>
                </div>
            `;
        } else if (isCurrentActive) {
            iconHtml = `
                <div class="relative flex items-center justify-center w-9 h-9">
                    ${weatherBadgeHtml}
                    <span class="absolute inline-flex h-full w-full rounded-full bg-[#F43F5E] opacity-75 animate-ping"></span>
                    <div class="relative w-8 h-8 rounded-full bg-[#101820] border-2 border-[#F43F5E] flex items-center justify-center text-[#F43F5E] font-extrabold shadow-[0_0_18px_#F43F5E]">
                        <span class="text-[10px] font-mono">${wp.sequence || '•'}</span>
                    </div>
                </div>
            `;
        } else {
            iconHtml = `
                <div class="relative flex items-center justify-center w-7 h-7">
                    ${weatherBadgeHtml}
                    <div class="flex items-center justify-center w-7 h-7 rounded-full bg-[#101820] text-[#F0F5F7] font-black font-mono shadow-[0_0_12px_#101820] border-2 border-[#B8D0DE]/30">
                        <span class="text-[10px]">${wp.sequence || '•'}</span>
                    </div>
                </div>
            `;
        }

        let weatherHtml = '';
        if (wp.weather) {
            const safety = getSafetyBadge(wp.weather.safety_status);
            weatherHtml = `
                <div class="mt-2.5 p-2 bg-[#101820]/90 rounded-xl border border-white/15 text-[11px]">
                    <div class="font-bold text-[#B8D0DE] flex items-center justify-between">
                        <span class="flex items-center gap-1.5 text-white">
                            <span>${getWeatherEmoji(wp.weather)}</span>
                            <span>${wp.weather.condition || 'Kondisi Cuaca'}</span>
                            <span class="font-mono text-emerald-300 font-bold">&bull; ${wp.weather.temperature ?? 'N/A'}&deg;C</span>
                        </span>
                        <span class="text-[9px] px-1.5 py-0.2 rounded-full font-bold ${safety.class}">
                            ${safety.label}
                        </span>
                    </div>
                    <div class="text-[#B8D0DE]/80 text-[10px] mt-1 font-mono flex items-center justify-between">
                        <span>Angin: <span class="text-sky-300">${wp.weather.wind_speed || wp.weather.windspeed || 'N/A'} km/h</span></span>
                        <span>WMO: #${wp.weather.weathercode ?? 0}</span>
                    </div>
                </div>
            `;
        }

        const popupContent = `
            <div class="font-sans text-xs min-w-[210px] p-1.5 text-[#EAF6F4]">
                <div class="flex items-center justify-between gap-2 border-b border-white/15 pb-2 mb-2">
                    <span class="font-mono font-extrabold text-[10px] px-2 py-0.5 rounded ${
                        wp.type === 'ORIGIN' ? 'bg-emerald-500/25 text-[#B8D0DE] border border-emerald-400/40' :
                        wp.type === 'DESTINATION' ? 'bg-rose-500/25 text-rose-200 border border-rose-400/40' : 'bg-[#354B60] text-[#B8D0DE] border border-[#F43F5E]'
                    }">${isCurrentActive ? 'POSISI AKTIF' : wp.type}</span>
                    <span class="text-[10px] text-[#B8D0DE]/80 font-mono">${wp.lat.toFixed(4)}, ${normalizeLng(wp.lng).toFixed(4)}</span>
                </div>
                <div class="font-extrabold text-white text-sm tracking-tight">${wp.name}</div>
                <div class="text-[11px] text-[#B8D0DE]/80 mt-0.5">${wp.city ? wp.city + ', ' : ''}${wp.country || ''}</div>
                ${wp.description ? `<p class="mt-1.5 text-[#EAF6F4] font-light text-[11px] leading-relaxed">${wp.description}</p>` : ''}
                ${weatherHtml}
                <div class="mt-2.5 pt-1.5 border-t border-white/15 text-[10px] text-[#B8D0DE] font-mono">
                    ${wp.time ? new Date(wp.time).toLocaleString() : '-'}
                </div>
            </div>
        `;

        const markerEl = document.createElement('div');
        markerEl.className = 'custom-maplibre-pin cursor-pointer';
        markerEl.innerHTML = iconHtml;

        const popup = new maplibregl.Popup({
            offset: 20,
            closeButton: false,
            className: 'maplibre-dark-popup',
        }).setHTML(popupContent);

        const marker = new maplibregl.Marker({ element: markerEl, anchor: 'center' })
            .setLngLat([wp.lng, wp.lat])
            .setPopup(popup)
            .addTo(map);

        markersList.push(marker);
    });

    // Asynchronously fetch live Open-Meteo weather for waypoints without weather
    fetchLiveWeatherForWaypoints(alignedWaypoints);
};

// ==========================================
// Simulation Controls
// ==========================================
const startSimulation = () => {
    if (!map || densePathCoordinates.length < 2) return;

    if (isSimulating.value) {
        pauseSimulation();
        return;
    }

    if (simCurrentIndex >= densePathCoordinates.length - 1) {
        simCurrentIndex = 0;
        simProgress.value = 0;
    }

    isSimulating.value = true;

    if (simInterval) {
        clearInterval(simInterval);
        simInterval = null;
    }

    const startPoint = densePathCoordinates[simCurrentIndex] || densePathCoordinates[0];
    const secondPoint = densePathCoordinates[Math.min(simCurrentIndex + 1, densePathCoordinates.length - 1)] || startPoint;
    placeOrMoveVehicleMarker(startPoint.lng, startPoint.lat, calculateBearing(startPoint.lat, startPoint.lng, secondPoint.lat, secondPoint.lng));

    simSpeedLabel.value = modeVisual.value.speedLabel;

    simInterval = setInterval(() => {
        if (simCurrentIndex >= densePathCoordinates.length - 1) {
            simCurrentIndex = densePathCoordinates.length - 1;
            simProgress.value = 100;
            pauseSimulation();
            return;
        }

        simCurrentIndex += 1;
        simProgress.value = Math.round((simCurrentIndex / (densePathCoordinates.length - 1)) * 100);

        const current = densePathCoordinates[simCurrentIndex];
        const next = densePathCoordinates[Math.min(simCurrentIndex + 1, densePathCoordinates.length - 1)];
        const heading = calculateBearing(current.lat, current.lng, next.lat, next.lng);

        placeOrMoveVehicleMarker(current.lng, current.lat, heading);

        if (simCurrentIndex % 25 === 0) {
            map.panTo([current.lng, current.lat], { duration: 600 });
        }
    }, 60);
};

const pauseSimulation = () => {
    isSimulating.value = false;
    if (simInterval) {
        clearInterval(simInterval);
        simInterval = null;
    }
};

const resetSimulation = () => {
    pauseSimulation();
    simCurrentIndex = 0;
    simProgress.value = 0;
    if (vehicleMarker && densePathCoordinates.length > 0) {
        const startPoint = densePathCoordinates[0];
        vehicleMarker.setLngLat([startPoint.lng, startPoint.lat]);
        const iconBox = vehicleMarker.getElement().querySelector('.vehicle-icon-box');
        if (iconBox) {
            iconBox.innerHTML = getVehicleSvg(transportMode.value, 0);
        }
    }
};

const stopSimulation = () => {
    pauseSimulation();
    if (vehicleMarker) {
        vehicleMarker.remove();
        vehicleMarker = null;
    }
    simCurrentIndex = 0;
    simProgress.value = 0;
};

const computeUnwrappedView = (coords, width = 640, height = 360) => {
    if (!coords || coords.length === 0) return { center: [106.88, -6.1], zoom: 3 };
    if (coords.length === 1) return { center: coords[0], zoom: 6 };
    let minLng = Infinity;
    let maxLng = -Infinity;
    let minLat = Infinity;
    let maxLat = -Infinity;
    coords.forEach(([lng, lat]) => {
        if (lng < minLng) minLng = lng;
        if (lng > maxLng) maxLng = lng;
        if (lat < minLat) minLat = lat;
        if (lat > maxLat) maxLat = lat;
    });
    const spanLng = Math.max(1.5, maxLng - minLng);
    const spanLat = Math.max(1.5, maxLat - minLat);
    const zLng = Math.log2((360 * (width * 0.72)) / (512 * spanLng));
    const zLat = Math.log2((170 * (height * 0.72)) / (512 * spanLat));
    return {
        center: [(minLng + maxLng) / 2, (minLat + maxLat) / 2],
        zoom: Math.max(0.8, Math.min(10.5, Math.min(zLng, zLat))),
    };
};

const fitUnwrappedBounds = (coords, duration = 800) => {
    if (!map || !coords || coords.length === 0) return;
    const view = computeUnwrappedView(
        coords,
        map.getContainer()?.clientWidth || 640,
        map.getContainer()?.clientHeight || 360
    );
    if (duration <= 0) {
        map.jumpTo(view);
    } else {
        map.easeTo({ ...view, duration });
    }
};

const centerMap = () => {
    if (!map) return;
    if (rawRouteCoordinates && rawRouteCoordinates.length > 0) {
        fitUnwrappedBounds(rawRouteCoordinates, 800);
        return;
    }
    const origin = props.shipment.origin_location;
    const destination = props.shipment.destination_location;
    const pts = [];
    if (origin?.latitude && origin?.longitude) pts.push({ lat: parseFloat(origin.latitude), lng: parseFloat(origin.longitude) });
    if (destination?.latitude && destination?.longitude) pts.push({ lat: parseFloat(destination.latitude), lng: parseFloat(destination.longitude) });
    const unwrapped = unwrapLongitudeSequence(pts).map((p) => [p.lng, p.lat]);
    fitUnwrappedBounds(unwrapped, 800);
};

watch(
    () => props.shipment,
    () => {
        nextTick(() => initMap());
    },
    { deep: true }
);

watch(() => props.mobile, (mobile) => {
    mapMode.value = mobile ? 'dark' : 'satellite';
    nextTick(initMap);
});

let mapResizeObserver = null;

onMounted(() => {
    nextTick(() => {
        initMap();
        if (typeof ResizeObserver !== 'undefined' && mapContainer.value) {
            mapResizeObserver = new ResizeObserver(() => {
                if (map) {
                    map.resize();
                    updateSvgRoute();
                }
            });
            mapResizeObserver.observe(mapContainer.value);
        }
    });
});

onUnmounted(() => {
    if (mapResizeObserver) {
        mapResizeObserver.disconnect();
        mapResizeObserver = null;
    }
    if (roadAbortController) {
        roadAbortController.abort();
        roadAbortController = null;
    }
    stopSimulation();
    markersList.forEach((m) => m.remove());
    markersList = [];
    if (map) {
        map.remove();
        map = null;
    }
});

defineExpose({
    centerMap,
    startSimulation,
    pauseSimulation,
    resetSimulation,
    setMapMode,
    getMapInstance: () => map,
    getRouteCoordinates: () => rawRouteCoordinates,
});
</script>

<template>
    <div :class="['relative w-full rounded-2xl overflow-hidden border border-[#B8D0DE]/20 shadow-xl bg-[#101820]', height === '100%' ? 'h-full flex flex-col flex-1' : '']">
        <!-- Map Control Header Bar -->
        <div class="px-3 sm:px-4 py-2.5 bg-[#101820] border-b border-[#B8D0DE]/18 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: modeVisual.color }"></span>
                <span class="text-xs font-semibold text-white font-mono truncate">
                    {{ modeVisual.label }} ({{ transportMode }})
                </span>
                <span class="text-[11px] font-mono text-[#B8D0DE]/80 hidden sm:inline">
                    &middot; {{ shipment.shipment_number }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <!-- Map Layer Switcher: Satelit vs Gelap -->
                <div class="inline-flex rounded-xl p-0.5 bg-[#354B60] border border-[#B8D0DE]/20 text-[11px] font-mono font-bold">
                    <button
                        type="button"
                        @click="setMapMode('satellite')"
                        :class="[
                            'px-2.5 py-1 rounded-lg transition cursor-pointer flex items-center gap-1.5',
                            mapMode === 'satellite' ? 'bg-[#F43F5E] text-white shadow-xs' : 'text-[#B8D0DE] hover:text-white'
                        ]"
                        title="Mode Peta Citra Satelit Dunia (Esri World Imagery)"
                    >
                        <i class="bi bi-globe-americas"></i>
                        <span>Satelit</span>
                    </button>
                    <button
                        type="button"
                        @click="setMapMode('dark')"
                        :class="[
                            'px-2.5 py-1 rounded-lg transition cursor-pointer flex items-center gap-1.5',
                            mapMode === 'dark' ? 'bg-[#F43F5E] text-white shadow-xs' : 'text-[#B8D0DE] hover:text-white'
                        ]"
                        :title="mobile ? 'Peta vektor lokal' : 'Mode Peta Gelap Minimalis'"
                    >
                        <i class="bi bi-moon-stars-fill"></i>
                        <span>{{ mobile ? 'Peta' : 'Gelap' }}</span>
                    </button>
                </div>

                <!-- Simulation Trigger Button -->
                <button
                    type="button"
                    @click="isSimulating ? pauseSimulation() : startSimulation()"
                    :class="[
                        'min-h-9 px-3 py-1.5 text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm',
                        isSimulating ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-emerald-600 hover:bg-emerald-700 text-white'
                    ]"
                    :title="isSimulating ? 'Jeda Simulasi Pergerakan' : 'Mulai Simulasi Kargo Bergerak'"
                >
                    <i :class="isSimulating ? 'bi bi-pause-fill' : 'bi bi-play-fill'" class="text-sm"></i>
                    <span>{{ isSimulating ? 'Jeda' : (simProgress > 0 && simProgress < 100 ? 'Lanjutkan' : 'Putar Simulasi') }}</span>
                </button>

                <!-- Reset Simulation Button (Only visible if progress > 0) -->
                <button
                    v-if="simProgress > 0"
                    type="button"
                    @click="resetSimulation"
                    class="px-2 py-1.5 text-xs font-semibold bg-[#354B60] hover:bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-[#F0F5F7] inline-flex items-center gap-1 transition cursor-pointer"
                    title="Ulangi Simulasi dari Awal"
                >
                    <i class="bi bi-arrow-counterclockwise text-xs"></i>
                </button>

                <!-- Recenter Button -->
                <button
                    type="button"
                    @click="centerMap"
                    class="px-3 py-1.5 text-xs font-semibold bg-[#101820] hover:bg-[#354B60] border border-[#B8D0DE]/20 rounded-xl text-[#F0F5F7] inline-flex items-center gap-1.5 transition cursor-pointer shadow-sm"
                >
                    <i class="bi bi-arrows-fullscreen text-xs"></i>
                    <span class="hidden sm:inline">Pusatkan</span>
                </button>
            </div>
        </div>

        <!-- Simulation Progress & Live Telemetry Bar -->
        <div v-if="isSimulating || simProgress > 0" class="px-3 sm:px-4 py-2 bg-[#101820] border-b border-[#B8D0DE]/15 flex flex-wrap items-center gap-2 text-xs font-mono">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                <span class="text-emerald-400 font-bold uppercase truncate">Simulasi {{ transportMode }}:</span>
                <span class="text-[#F0F5F7] font-extrabold">{{ simProgress }}%</span>
                <span class="text-[#B8D0DE] hidden sm:inline">&bull; Kecepatan: {{ simSpeedLabel }}</span>
            </div>
            <div class="flex-1 min-w-16 sm:max-w-44 bg-[#354B60] h-1.5 rounded-full overflow-hidden">
                <div class="bg-[#F43F5E] h-full transition-all duration-75" :style="{ width: `${simProgress}%` }"></div>
            </div>
        </div>

        <!-- Map Container -->
        <div
            v-if="hasValidCoordinates"
            :class="['relative w-full maplibre-map-container', height === '100%' ? 'flex-1 min-h-[360px]' : '']"
            :style="height === '100%' ? undefined : { height }"
        >
            <div ref="mapContainer" class="absolute inset-0 w-full h-full z-10"></div>

            <div v-if="mapFallback" class="absolute top-2 left-2 z-20 max-w-[calc(100%-4rem)] rounded-lg bg-[#101820]/90 px-2 py-1 text-[10px] text-white pointer-events-none">
                {{ mobile ? 'Peta vektor lokal' : 'Peta dasar OpenStreetMap' }}
            </div>

            <!-- Dynamic Hardware-Accelerated SVG Nautical/Transit Line Overlay -->
            <svg v-if="svgRoutePath" class="absolute inset-0 w-full h-full pointer-events-none z-15">
                <defs>
                    <filter id="route-neon-glow" x="-20%" y="-20%" width="140%" height="140%">
                        <feGaussianBlur stdDeviation="3.5" result="blur" />
                        <feMerge>
                            <feMergeNode in="blur" />
                            <feMergeNode in="SourceGraphic" />
                        </feMerge>
                    </filter>
                </defs>
                <!-- Outer Dark Boundary Shadow -->
                <path :d="svgRoutePath" fill="none" stroke="#101820" stroke-width="8.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.85" />
                <!-- Mode-Colored Primary Transit Line -->
                <path :d="svgRoutePath" fill="none" :stroke="modeVisual.color" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" filter="url(#route-neon-glow)" />
                <!-- Inner Navigation Dash Track -->
                <path
                    :d="svgRoutePath"
                    fill="none"
                    stroke="#F0F5F7"
                    stroke-width="1.6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    :stroke-dasharray="transportMode === 'LAND' ? 'none' : '8 6'"
                    :class="transportMode === 'LAND' ? '' : 'route-flow-dash'"
                    :opacity="transportMode === 'LAND' ? 0.35 : 0.9"
                />
            </svg>

            <!-- Floating Telemetry HUD Overlay -->
            <div
                v-if="liveMode && shipment && activeWaypoint"
                class="absolute bottom-3 inset-x-3 sm:inset-x-5 z-20 pointer-events-auto bg-[#101820]/90 backdrop-blur-[12px] border border-[#B8D0DE]/25 rounded-2xl p-3 sm:p-3.5 text-white shadow-xl flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-[#354B60] border border-[#B8D0DE]/20 text-[#F43F5E] flex items-center justify-center shrink-0">
                        <i class="bi bi-geo-alt-fill text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] font-mono text-[#B8D0DE] uppercase tracking-wider font-bold flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                            <span>Posisi Terkini &bull; {{ activeWaypoint.type }}</span>
                        </div>
                        <div class="text-xs sm:text-sm font-extrabold truncate text-white">
                            {{ activeWaypoint.name }}
                        </div>
                        <div class="text-[11px] text-[#B8D0DE] truncate">
                            {{ activeWaypoint.city ? activeWaypoint.city + ', ' : '' }}{{ activeWaypoint.country || '' }}
                            <span v-if="shipment.destination_location" class="text-white/60">
                                &rarr; Menuju: {{ shipment.destination_location.name }} ({{ shipment.destination_location.code }})
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Live Maritime Weather Badge Chip -->
                    <div v-if="activeWeather" class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#354B60]/75 border border-[#B8D0DE]/20 shadow-xs">
                        <span class="text-base">{{ getWeatherEmoji(activeWeather) }}</span>
                        <div class="leading-tight">
                            <div class="text-[9px] font-mono text-[#B8D0DE] uppercase font-bold flex items-center gap-1.5">
                                <span>Cuaca Rute</span>
                                <span :class="getSafetyBadge(activeWeather.safety_status).class" class="px-1.5 py-0.2 rounded-full text-[8px] font-bold">
                                    {{ getSafetyBadge(activeWeather.safety_status).label }}
                                </span>
                            </div>
                            <div class="text-xs font-black text-white font-mono flex items-center gap-1.5">
                                <span>{{ activeWeather.temperature }}&deg;C</span>
                                <span class="text-[#B8D0DE]/40">&bull;</span>
                                <span class="text-sky-300">{{ activeWeather.windspeed || activeWeather.wind_speed }} km/h</span>
                                <span class="text-[#B8D0DE] font-sans text-[11px] font-medium hidden lg:inline">({{ activeWeather.condition }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-right font-mono hidden sm:block">
                        <div class="text-[10px] text-[#B8D0DE] uppercase tracking-wider font-semibold">Estimasi Tiba</div>
                        <div class="text-xs font-black text-emerald-400">
                            {{ shipment.estimated_arrival ? new Date(shipment.estimated_arrival).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Tepat Waktu' }}
                        </div>
                    </div>
                    <Link
                        v-if="!compact"
                        :href="`/shipments/${shipment.id}`"
                        class="px-3.5 py-1.5 rounded-xl bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap"
                    >
                        Lihat Detail &rarr;
                    </Link>
                </div>
            </div>
        </div>

        <!-- No Coordinates Fallback -->
        <div v-else class="flex flex-col items-center justify-center p-8 text-center bg-[#101820]" :style="{ height }">
            <div class="w-12 h-12 rounded-2xl bg-[#354B60] border border-[#B8D0DE]/20 text-[#B8D0DE] flex items-center justify-center mb-3">
                <i class="bi bi-geo-alt-slash text-2xl"></i>
            </div>
            <div class="text-sm font-bold text-white mb-1">Koordinat Geospasial Belum Tersedia</div>
            <p class="text-xs text-[#B8D0DE] max-w-sm">
                Pelabuhan asal atau tujuan pengiriman ini belum memiliki koordinat lintang/bujur terdaftar.
            </p>
        </div>
    </div>
</template>

<style>
/* MapLibre Canvas Styling */
.maplibre-map-container .maplibregl-map {
    background: #0b141d !important;
}

/* Custom Marker Pins */
.custom-maplibre-pin,
.custom-vehicle-marker {
    background: transparent !important;
    border: none !important;
}

/* MapLibre Dark Popups */
.maplibre-dark-popup .maplibregl-popup-content {
    background: #101820 !important;
    border: 1px solid rgba(184, 208, 222, 0.25) !important;
    border-radius: 18px !important;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6) !important;
    color: #F0F5F7 !important;
    padding: 10px 14px !important;
}

.maplibre-dark-popup .maplibregl-popup-tip {
    border-top-color: #101820 !important;
    border-bottom-color: #101820 !important;
}

/* Navigation Control Dark styling */
.maplibre-map-container .maplibregl-ctrl-group {
    background: #101820 !important;
    border: 1px solid rgba(184, 208, 222, 0.25) !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4) !important;
}

.maplibre-map-container .maplibregl-ctrl-group button {
    border-bottom: 1px solid rgba(184, 208, 222, 0.15) !important;
}

.maplibre-map-container .maplibregl-ctrl-group button:last-child {
    border-bottom: none !important;
}

.maplibre-map-container .maplibregl-ctrl-group button .maplibregl-ctrl-icon {
    filter: invert(1) brightness(1.8) !important;
}

.maplibre-map-container .maplibregl-ctrl-attrib {
    background: rgba(16, 24, 32, 0.8) !important;
    color: #B8D0DE !important;
    font-size: 10px !important;
    border-radius: 6px !important;
    margin: 4px !important;
}

.maplibre-map-container .maplibregl-ctrl-attrib a {
    color: #B8D0DE !important;
}

@keyframes routeFlowDash {
    to {
        stroke-dashoffset: -28;
    }
}

.route-flow-dash {
    animation: routeFlowDash 1.4s linear infinite;
}

@media (prefers-reduced-motion: reduce) {
    .route-flow-dash {
        animation: none;
    }
}
</style>
