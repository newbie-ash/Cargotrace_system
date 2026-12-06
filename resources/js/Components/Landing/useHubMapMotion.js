import { ref, watch } from 'vue';
import { Marker } from 'maplibre-gl';
import { routePositionSampler } from '@/Utils/publicShipmentRoute';
import { calculateBearing } from '@/Utils/routePathGenerator';
import { get3DVehicleMarkerHtml } from '@/Utils/vehicleMarkers3d';

const dashFrames = [
    [0, 3, 2, 0], [0.5, 3, 1.5, 0], [1, 3, 1, 0], [1.5, 3, 0.5, 0],
    [2, 3, 0, 0], [2, 2.5, 0, 0.5], [2, 2, 0, 1], [2, 1.5, 0, 1.5],
    [2, 1, 0, 2], [2, 0.5, 0, 2.5],
];
const demoDuration = 14000;

export function useHubMapMotion({ getMap, isFlat, demoRoute, mode, autoRotate, animateOverview }) {
    const playing = ref(false);
    const progress = ref(0);
    let frame;
    let lastFrameTime;
    let lastDash = -1;
    let timePlayed = 0;
    let observer;
    let vehicle;
    let samplePosition;
    let motionPreference;
    let inputListeners;
    const heldPointers = new Set();

    function pause() {
        playing.value = false;
    }

    function reset() {
        pause();
        timePlayed = 0;
        progress.value = 0;
        vehicle?.remove();
        vehicle = undefined;
    }

    function paintDash(map, index) {
        if (index === lastDash || !map.getLayer('corridor-line')) return;
        map.setPaintProperty('corridor-line', 'line-dasharray', dashFrames[index]);
        lastDash = index;
    }

    function tick(now) {
        frame = requestAnimationFrame(tick);
        const delta = lastFrameTime === undefined ? 0 : now - lastFrameTime;
        if (delta > 0 && delta < 32) return;
        lastFrameTime = now;

        const map = getMap();
        if (!map || document.documentElement.classList.contains('lenis-scrolling')) return;
        if (delta > 0 && autoRotate() && !motionPreference.matches && !isFlat.value && !heldPointers.size && !map.isMoving()) {
            const { lng, lat } = map.getCenter();
            map.setCenter([(lng + Math.min(delta, 80) * 0.004 + 540) % 360 - 180, lat]);
        }

        if (animateOverview && !demoRoute.value && !motionPreference.matches) {
            paintDash(map, Math.floor(now / 92) % dashFrames.length);
        }
        if (!playing.value) return;

        const previous = vehicle.getLngLat();
        timePlayed = Math.min(demoDuration, timePlayed + Math.min(delta, 80));
        const point = samplePosition(timePlayed / demoDuration);
        if (delta > 0) {
            const heading = calculateBearing(previous.lat, previous.lng, point[1], point[0]);
            vehicle.getElement().firstElementChild.style.transform = `rotate(${Math.round(heading)}deg)`;
        }
        vehicle.setLngLat(point);
        map.setCenter(point);
        progress.value = Math.round(100 * timePlayed / demoDuration);
        if (timePlayed === demoDuration) pause();
    }

    function stopFrames() {
        cancelAnimationFrame(frame);
        frame = undefined;
        lastFrameTime = undefined;
    }

    function connect(container) {
        motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
        inputListeners = new AbortController();
        const options = { passive: true, capture: true, signal: inputListeners.signal };
        const releasePointer = event => heldPointers.delete(event.pointerId);
        container.addEventListener('pointerdown', event => heldPointers.add(event.pointerId), options);
        window.addEventListener('pointerup', releasePointer, options);
        window.addEventListener('pointercancel', releasePointer, options);
        window.addEventListener('blur', () => heldPointers.clear(), options);
        if (!('IntersectionObserver' in window)) {
            frame = requestAnimationFrame(tick);
            return;
        }

        observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting && frame === undefined) frame = requestAnimationFrame(tick);
            if (!entry.isIntersecting) stopFrames();
        });
        observer.observe(container);
    }

    function toggle() {
        const map = getMap();
        if (!map || !demoRoute.value || !isFlat.value) return;
        if (playing.value) {
            pause();
            return;
        }
        if (timePlayed === demoDuration) reset();

        samplePosition = routePositionSampler(demoRoute.value.coordinates);
        const point = samplePosition(timePlayed / demoDuration);
        if (!vehicle) {
            const icon = document.createElement('div');
            icon.className = 'hub-demo-vehicle';
            icon.setAttribute('aria-hidden', 'true');
            icon.innerHTML = get3DVehicleMarkerHtml(mode.value);
            vehicle = new Marker({ element: icon }).setLngLat(point).addTo(map);
        }
        map.setCenter(point);
        playing.value = true;
    }

    watch(demoRoute, reset);
    watch(isFlat, flat => { if (!flat) pause(); });

    function disconnect() {
        inputListeners?.abort();
        heldPointers.clear();
        observer?.disconnect();
        stopFrames();
        reset();
    }

    return { playing, progress, pause, reset, toggle, connect, disconnect };
}
