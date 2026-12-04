import { onBeforeUnmount, onMounted, shallowRef, watch } from 'vue';
import { refineLandRoute } from '@/Utils/publicShipmentRoute';

export function useLandingRoadRoute(getRoute) {
    const route = shallowRef(getRoute());
    let controller;

    async function refresh() {
        controller?.abort();
        const original = getRoute();
        route.value = original;
        if (original?.mode !== 'LAND') return;

        controller = new AbortController();
        const request = controller;
        const timeout = setTimeout(() => request.abort(), 5000);
        try {
            const refined = await refineLandRoute(original, request.signal);
            if (refined && !request.signal.aborted && original === getRoute()) route.value = refined;
        } finally {
            clearTimeout(timeout);
        }
    }

    function lockGeometry() {
        controller?.abort();
    }

    watch(getRoute, refresh);
    onMounted(refresh);
    onBeforeUnmount(() => controller?.abort());

    return { route, lockGeometry };
}
