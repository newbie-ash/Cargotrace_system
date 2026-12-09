import { onMounted, onUnmounted } from 'vue';
import { SakuraRain } from 'sakura-rain';

/**
 * Mounts and cleans up a click-through SakuraRain canvas for the active page.
 */
export function useSakuraRain(options = {}) {
    let instance = null;

    onMounted(() => {
        instance = new SakuraRain({
            count: 45,
            speed: 0.9,
            zIndex: 60,
            ...options,
        });
    });

    onUnmounted(() => {
        instance?.destroy();
        instance = null;
    });
}
