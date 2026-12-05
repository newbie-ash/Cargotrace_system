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

const mapMode = ref(props.mobile ? 'light' : 'satellite');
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
    if (status === 'CAUTION') return { label: 'Waspada Badai', class: 'bg-workspace-greige text-workspace-ink border border-workspace-action/42' };
    if (status === 'MODERATE') return { label: 'Gelombang Sedang', class: 'bg-workspace-hover text-workspace-ink border border-workspace-taupe' };
    return { label: 'Kondisi Aman', class: 'bg-workspace-subtle text-workspace-ink border border-workspace-taupe' };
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
            ${wind ? `<span class="text-workspace-ink text-[8px] hidden sm:inline">&bull; ${wind}km/h</span>` : ''}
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
    { id: 'offline-ocean', type: 'background', paint: { 'background-color': '#eeebe3' } },
    { id: 'offline-land-fill', type: 'fill', source: 'offline-land', paint: { 'fill-color': '#cfc8be', 'fill-opacity': 1 } },
    { id: 'offline-coastline', type: 'line', source: 'offline-land', paint: { 'line-color': '#9e9589', 'line-width': 0.7, 'line-opacity': 0.7 } },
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
let simInterval = null;
let vehicleMarker = null;
let densePathCoordinates = []; // [{ lat, lng }]
let rawRouteCoordinates = []; // [[lng, lat], ...]
let simCurrentIndex = 0;

let roadAbortController = null;

const transportMode = computed(() => {
    return (props.shipment.carrier?.transport_mode || 'SEA').toUpperCase();
});

const routeColor = '#4a4640';
const routeShadow = 'rgb(74 70 64 / .26)';
const modeVisual = computed(() => getModeVisualMeta(transportMode.value));

const getVehicleSvg = (mode, heading = 0) => get3DVehicleMarkerHtml(mode, heading);

const placeOrMoveVehicleMarker = (lng, lat, heading = 0) => {
    if (!map) return;
    if (!vehicleMarker) {
        const vehicleEl = document.createElement('div');
        vehicleEl.className = 'custom-vehicle-marker pointer-events-none';
        vehicleEl.innerHTML = `
            <div class="relative flex items-center justify-center w-12 h-12">
                <div class="relative w-11 h-11 rounded-full bg-workspace-panel border-2 flex items-center justify-center shadow-xl vehicle-icon-box" style="border-color: ${routeColor}; box-shadow: 0 0 18px ${routeShadow};">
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
            iconBox.style.borderColor = routeColor;
            iconBox.style.boxShadow = `0 0 18px ${routeShadow}`;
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
            'line-color': '#eeebe3',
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
            'line-color': routeColor,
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
            'line-color': '#eeebe3',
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

    map.setStyle(mode === 'satellite' ? SATELLITE_STYLE : OFFLINE_STYLE);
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
        style: mapMode.value === 'satellite' ? SATELLITE_STYLE : OFFLINE_STYLE,
        center: initView.center,
        zoom: initView.zoom,
        pitch: 15, // Subtle 3D perspective
        attributionControl: true,
    });

    // Esri tiles may be blocked or unavailable on mobile networks. Keep the route readable.
    map.on('error', (event) => {
        if (!map || mapFallback.value || !event.sourceId || !event.sourceId.startsWith('esri-')) return;
        mapFallback.value = true;
        if (props.mobile) mapMode.value = 'light';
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

        placeCheckpointVehicle();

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
            <div data-weather-key="${weatherKey}" class="weather-badge-container absolute -top-5 left-1/2 -translate-x-1/2 whitespace-nowrap px-1.5 py-0.5 rounded-full bg-workspace-panel border border-workspace-line text-workspace-ink text-[8px] font-mono font-bold shadow-md flex items-center gap-1 z-30 pointer-events-none transition-opacity duration-300 ${wp.weather ? 'opacity-100' : 'opacity-0'}">
                <span>${initialEmoji}</span>
                <span>${initialTemp}</span>
                ${initialWind ? `<span class="text-workspace-ink text-[8px] hidden sm:inline">&bull; ${initialWind}km/h</span>` : ''}
            </div>
        `;

        let iconHtml = '';
        if (wp.type === 'ORIGIN') {
            iconHtml = `
                <div class="relative flex items-center justify-center w-8 h-8">
                    ${weatherBadgeHtml}
                    <div class="w-8 h-8 rounded-full bg-workspace-subtle border-2 border-workspace-taupe flex items-center justify-center text-workspace-ink font-extrabold shadow-sm">
                        <svg class="w-4 h-4 fill-workspace-ink" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                    </div>
                </div>
            `;
        } else if (wp.type === 'DESTINATION') {
            iconHtml = `
                <div class="relative flex items-center justify-center w-8 h-8">
                    ${weatherBadgeHtml}
                    <div class="w-8 h-8 rounded-full bg-workspace-greige border-2 border-workspace-action flex items-center justify-center text-workspace-ink font-extrabold shadow-sm">
                        <svg class="w-4 h-4 fill-workspace-ink" viewBox="0 0 24 24"><path d="M14.4 6L14 4H5v17h2v-7h5.6l.4 2h7V6z"/></svg>
                    </div>
                </div>
            `;
        } else if (isCurrentActive) {
            iconHtml = `
                <div class="relative flex items-center justify-center w-9 h-9">
                    ${weatherBadgeHtml}
                    <div class="relative w-8 h-8 rounded-full bg-workspace-panel border-2 border-workspace-action flex items-center justify-center text-workspace-ink font-extrabold shadow-sm">
                        <span class="text-[10px] font-mono">${wp.sequence || '•'}</span>
                    </div>
                </div>
            `;
        } else {
            iconHtml = `
                <div class="relative flex items-center justify-center w-7 h-7">
                    ${weatherBadgeHtml}
                    <div class="flex items-center justify-center w-7 h-7 rounded-full bg-workspace-panel text-workspace-ink font-black font-mono shadow-sm border-2 border-workspace-line">
                        <span class="text-[10px]">${wp.sequence || '•'}</span>
                    </div>
                </div>
            `;
        }

        let weatherHtml = '';
        if (wp.weather) {
            const safety = getSafetyBadge(wp.weather.safety_status);
            weatherHtml = `
                <div class="mt-2.5 p-2 bg-workspace-panel rounded-xl border border-workspace-line text-[11px]">
                    <div class="font-bold text-workspace-muted flex items-center justify-between">
                        <span class="flex items-center gap-1.5 text-workspace-ink">
                            <span>${getWeatherEmoji(wp.weather)}</span>
                            <span>${wp.weather.condition || 'Kondisi Cuaca'}</span>
                            <span class="font-mono text-workspace-ink font-bold">&bull; ${wp.weather.temperature ?? 'N/A'}&deg;C</span>
                        </span>
                        <span class="text-[9px] px-1.5 py-0.2 rounded-full font-bold ${safety.class}">
                            ${safety.label}
                        </span>
                    </div>
                    <div class="text-workspace-muted text-[10px] mt-1 font-mono flex items-center justify-between">
                        <span>Angin: <span class="text-workspace-ink">${wp.weather.wind_speed || wp.weather.windspeed || 'N/A'} km/h</span></span>
                        <span>WMO: #${wp.weather.weathercode ?? 0}</span>
                    </div>
                </div>
            `;
        }

        const waypointBadge = wp.type === 'ORIGIN'
            ? 'bg-workspace-subtle border-workspace-taupe'
            : wp.type === 'DESTINATION'
                ? 'bg-workspace-greige border-workspace-action/42'
                : 'bg-workspace-panel border-workspace-action';
        const popupContent = `
            <div class="font-sans text-xs min-w-[210px] p-1.5 text-workspace-ink">
                <div class="flex items-center justify-between gap-2 border-b border-workspace-line pb-2 mb-2">
                    <span class="font-mono font-extrabold text-[10px] px-2 py-0.5 rounded border ${waypointBadge}">${isCurrentActive ? 'POSISI AKTIF' : wp.type}</span>
                    <span class="text-[10px] text-workspace-muted font-mono">${wp.lat.toFixed(4)}, ${normalizeLng(wp.lng).toFixed(4)}</span>
                </div>
                <div class="font-extrabold text-workspace-ink text-sm tracking-tight">${wp.name}</div>
                <div class="text-[11px] text-workspace-muted mt-0.5">${wp.city ? wp.city + ', ' : ''}${wp.country || ''}</div>
                ${wp.description ? `<p class="mt-1.5 text-workspace-ink font-light text-[11px] leading-relaxed">${wp.description}</p>` : ''}
                ${weatherHtml}
                <div class="mt-2.5 pt-1.5 border-t border-workspace-line text-[10px] text-workspace-muted font-mono">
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
            className: 'workspace-map-popup',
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

const placeCheckpointVehicle = () => {
    const checkpoint = activeWaypoint.value;
    if (checkpoint) placeOrMoveVehicleMarker(checkpoint.lng, checkpoint.lat, 0);
};

const resetSimulation = () => {
    pauseSimulation();
    simCurrentIndex = 0;
    simProgress.value = 0;
    placeCheckpointVehicle();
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
    mapMode.value = mobile ? 'light' : 'satellite';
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
    <div :class="['relative w-full rounded-2xl overflow-hidden border border-workspace-line shadow-xl bg-workspace-panel', height === '100%' ? 'h-full flex flex-col flex-1' : '']">
        <!-- Map Control Header Bar -->
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-workspace-line bg-workspace-panel px-3 py-2.5 sm:px-4">
            <div class="flex max-w-full flex-wrap items-center gap-x-2 gap-y-1">
                <span class="size-2 shrink-0 rounded-full" :style="{ backgroundColor: routeColor }" aria-hidden="true"></span>
                <span class="text-xs font-semibold text-workspace-ink">
                    {{ modeVisual.label }} ({{ transportMode }})
                </span>
                <span class="whitespace-nowrap text-[11px] font-mono text-workspace-muted">
                    {{ shipment.shipment_number }}
                </span>
            </div>

            <div class="flex max-w-full flex-none flex-wrap items-center gap-1.5">
                <!-- Map layer switcher -->
                <div class="inline-flex rounded-xl border border-workspace-line bg-workspace-subtle p-0.5 text-xs font-semibold" role="group" aria-label="Lapisan peta">
                    <button
                        type="button"
                        @click="setMapMode('satellite')"
                        :aria-pressed="mapMode === 'satellite'"
                        :class="[
                            'flex min-h-9 items-center gap-1.5 whitespace-nowrap rounded-lg px-2 transition-colors cursor-pointer',
                            mapMode === 'satellite' ? 'bg-workspace-action text-workspace-paper shadow-xs' : 'text-workspace-muted hover:text-workspace-ink'
                        ]"
                        title="Mode Peta Citra Satelit Dunia (Esri World Imagery)"
                    >
                        <i class="bi bi-globe-americas"></i>
                        <span>Satelit</span>
                    </button>
                    <button
                        type="button"
                        @click="setMapMode('light')"
                        :aria-pressed="mapMode === 'light'"
                        :class="[
                            'flex min-h-9 items-center gap-1.5 whitespace-nowrap rounded-lg px-2 transition-colors cursor-pointer',
                            mapMode === 'light' ? 'bg-workspace-action text-workspace-paper shadow-xs' : 'text-workspace-muted hover:text-workspace-ink'
                        ]"
                        title="Peta vektor terang"
                    >
                        <i class="bi bi-map"></i>
                        <span>Peta terang</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Kontrol rute">
                    <button
                        type="button"
                        @click="isSimulating ? pauseSimulation() : startSimulation()"
                        class="inline-flex min-h-10 items-center gap-1.5 whitespace-nowrap rounded-xl bg-workspace-hover px-2.5 text-xs font-semibold text-workspace-ink transition-colors hover:bg-workspace-subtle cursor-pointer"
                        :title="isSimulating ? 'Jeda Simulasi Pergerakan' : 'Mulai Simulasi Kargo Bergerak'"
                    >
                        <i :class="isSimulating ? 'bi bi-pause-fill' : 'bi bi-play-fill'" class="text-sm"></i>
                        <span>{{ isSimulating ? 'Jeda' : (simProgress > 0 && simProgress < 100 ? 'Lanjutkan' : 'Putar rute') }}</span>
                    </button>

                    <button
                        v-if="simProgress > 0"
                        type="button"
                        @click="resetSimulation"
                        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border border-workspace-line bg-workspace-subtle text-workspace-ink transition-colors hover:bg-workspace-panel cursor-pointer"
                        aria-label="Akhiri pratinjau rute" title="Akhiri pratinjau rute"
                    >
                        <i class="bi bi-arrow-counterclockwise text-xs"></i>
                    </button>

                    <button
                        type="button"
                        @click="centerMap"
                        class="inline-flex min-h-10 items-center gap-1.5 whitespace-nowrap rounded-xl border border-workspace-line bg-workspace-panel px-2.5 text-xs font-semibold text-workspace-ink transition-colors hover:bg-workspace-subtle cursor-pointer"
                    >
                        <i class="bi bi-arrows-fullscreen text-xs"></i>
                        <span>Pusatkan</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Simulation Progress & Live Telemetry Bar -->
        <div v-if="isSimulating || simProgress > 0" class="px-3 sm:px-4 py-2 bg-workspace-panel border-b border-workspace-line flex flex-wrap items-center gap-2 text-xs font-mono">
            <div class="flex items-center gap-2 min-w-0">
                <span class="font-semibold">Pratinjau rute</span>
                <span class="text-workspace-ink font-extrabold">{{ simProgress }}%</span>
            </div>
            <div class="flex-1 min-w-16 sm:max-w-44 bg-workspace-subtle h-1.5 rounded-full overflow-hidden">
                <div class="bg-workspace-action h-full transition-all duration-75" :style="{ width: `${simProgress}%` }"></div>
            </div>
        </div>

        <!-- Map Container -->
        <div
            v-if="hasValidCoordinates"
            :class="['relative w-full maplibre-map-container', height === '100%' ? 'flex-1 min-h-[360px]' : '']"
            :style="height === '100%' ? undefined : { height }"
        >
            <div ref="mapContainer" class="absolute inset-0 w-full h-full z-10"></div>

            <div v-if="mapFallback" class="absolute top-2 left-2 z-20 max-w-[calc(100%-4rem)] rounded-lg bg-workspace-panel px-2 py-1 text-[10px] text-workspace-ink pointer-events-none">
                {{ mobile ? 'Peta vektor lokal' : 'Peta dasar OpenStreetMap' }}
            </div>

            <!-- Dynamic Hardware-Accelerated SVG Nautical/Transit Line Overlay -->
            <svg v-if="svgRoutePath" class="absolute inset-0 w-full h-full pointer-events-none z-15">
                <!-- Outer Dark Boundary Shadow -->
                <path :d="svgRoutePath" fill="none" stroke="#eeebe3" stroke-width="8.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.85" />
                <!-- Mode-Colored Primary Transit Line -->
                <path :d="svgRoutePath" fill="none" :stroke="routeColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                <!-- Inner Navigation Dash Track -->
                <path
                    :d="svgRoutePath"
                    fill="none"
                    stroke="#eeebe3"
                    stroke-width="1.6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    :stroke-dasharray="transportMode === 'LAND' ? 'none' : '8 6'"
                    :opacity="transportMode === 'LAND' ? 0.35 : 0.9"
                />
            </svg>

            <!-- Floating Telemetry HUD Overlay -->
            <div
                v-if="liveMode && shipment && activeWaypoint"
                class="absolute bottom-3 inset-x-3 sm:inset-x-5 z-20 pointer-events-auto bg-workspace-panel border border-workspace-line rounded-2xl p-3 sm:p-3.5 text-workspace-ink shadow-xl flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line text-workspace-ink flex items-center justify-center shrink-0">
                        <i class="bi bi-geo-alt-fill text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] font-mono text-workspace-muted uppercase tracking-wider font-bold flex items-center gap-1.5">
                            <span>{{ activeWaypoint.type === 'ORIGIN' ? 'Lokasi asal' : activeWaypoint.type === 'DESTINATION' ? 'Lokasi tujuan' : 'Checkpoint terakhir' }}</span>
                        </div>
                        <div class="text-xs sm:text-sm font-extrabold truncate text-workspace-ink">
                            {{ activeWaypoint.name }}
                        </div>
                        <div class="text-[11px] text-workspace-muted truncate">
                            {{ activeWaypoint.city ? activeWaypoint.city + ', ' : '' }}{{ activeWaypoint.country || '' }}
                            <span v-if="shipment.destination_location" class="text-workspace-ink">
                                &rarr; Menuju: {{ shipment.destination_location.name }} ({{ shipment.destination_location.code }})
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Live Maritime Weather Badge Chip -->
                    <div v-if="activeWeather" class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-workspace-subtle border border-workspace-line shadow-xs">
                        <span class="text-base">{{ getWeatherEmoji(activeWeather) }}</span>
                        <div class="leading-tight">
                            <div class="text-[9px] font-mono text-workspace-muted uppercase font-bold flex items-center gap-1.5">
                                <span>Cuaca Rute</span>
                                <span :class="getSafetyBadge(activeWeather.safety_status).class" class="px-1.5 py-0.2 rounded-full text-[8px] font-bold">
                                    {{ getSafetyBadge(activeWeather.safety_status).label }}
                                </span>
                            </div>
                            <div class="text-xs font-black text-workspace-ink font-mono flex items-center gap-1.5">
                                <span>{{ activeWeather.temperature }}&deg;C</span>
                                <span class="text-workspace-muted">&bull;</span>
                                <span class="text-workspace-ink">{{ activeWeather.windspeed || activeWeather.wind_speed }} km/h</span>
                                <span class="text-workspace-muted font-sans text-[11px] font-medium hidden lg:inline">({{ activeWeather.condition }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-right font-mono hidden sm:block">
                        <div class="text-[10px] text-workspace-muted uppercase tracking-wider font-semibold">Estimasi Tiba</div>
                        <div class="text-xs font-black text-workspace-ink">
                            {{ shipment.estimated_arrival ? new Date(shipment.estimated_arrival).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Tepat Waktu' }}
                        </div>
                    </div>
                    <Link
                        v-if="!compact"
                        :href="`/shipments/${shipment.id}`"
                        class="px-3.5 py-1.5 rounded-xl bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap"
                    >
                        Lihat Detail &rarr;
                    </Link>
                </div>
            </div>
        </div>

        <!-- No Coordinates Fallback -->
        <div v-else class="flex flex-col items-center justify-center p-8 text-center bg-workspace-panel" :style="{ height }">
            <div class="w-12 h-12 rounded-2xl bg-workspace-subtle border border-workspace-line text-workspace-muted flex items-center justify-center mb-3">
                <i class="bi bi-geo-alt-slash text-2xl"></i>
            </div>
            <div class="text-sm font-bold text-workspace-ink mb-1">Koordinat Geospasial Belum Tersedia</div>
            <p class="text-xs text-workspace-muted max-w-sm">
                Pelabuhan asal atau tujuan pengiriman ini belum memiliki koordinat lintang/bujur terdaftar.
            </p>
        </div>
    </div>
</template>

<style>
/* MapLibre Canvas Styling */
.maplibre-map-container .maplibregl-map {
    background: var(--color-workspace-paper) !important;
}

/* Custom Marker Pins */
.custom-maplibre-pin,
.custom-vehicle-marker {
    background: transparent !important;
    border: none !important;
}

/* MapLibre popups */
.workspace-map-popup .maplibregl-popup-content {
    background: var(--color-workspace-panel) !important;
    border: 1px solid var(--color-workspace-line) !important;
    border-radius: 18px !important;
    box-shadow: 0 16px 36px rgb(74 70 64 / .18) !important;
    color: var(--color-workspace-ink) !important;
    padding: 10px 14px !important;
}

.workspace-map-popup .maplibregl-popup-tip {
    border-top-color: var(--color-workspace-panel) !important;
    border-bottom-color: var(--color-workspace-panel) !important;
}

/* MapLibre controls */
.maplibre-map-container .maplibregl-ctrl-group {
    background: var(--color-workspace-panel) !important;
    border: 1px solid var(--color-workspace-line) !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    box-shadow: 0 8px 24px rgb(74 70 64 / .14) !important;
}

.maplibre-map-container .maplibregl-ctrl-group button {
    border-bottom: 1px solid var(--color-workspace-line) !important;
}

.maplibre-map-container .maplibregl-ctrl-group button:last-child {
    border-bottom: none !important;
}

.maplibre-map-container .custom-vehicle-marker svg { filter: grayscale(1) sepia(.2); }

.maplibre-map-container .maplibregl-ctrl-attrib {
    background: var(--color-workspace-panel) !important;
    color: var(--color-workspace-muted) !important;
    font-size: 10px !important;
    border-radius: 6px !important;
    margin: 4px !important;
}

.maplibre-map-container .maplibregl-ctrl-attrib a {
    color: var(--color-workspace-muted) !important;
}




</style>
