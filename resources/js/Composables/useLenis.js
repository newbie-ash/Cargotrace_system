import Lenis from 'lenis';
import 'lenis/dist/lenis.css';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { router } from '@inertiajs/vue3';

gsap.registerPlugin(ScrollTrigger);

let lenisInstance = null;
let tickerCallback = null;
let initialized = false;

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/**
 * Initialize a single app-wide Lenis instance synced with GSAP ScrollTrigger.
 * Skips smooth interpolation when OS reduced-motion is active and ignores
 * nested map canvases, dialogs, and overflowing directory containers.
 */
export function initLenis() {
    if (typeof window === 'undefined' || initialized || prefersReducedMotion()) {
        return lenisInstance;
    }

    initialized = true;
    lenisInstance = new Lenis({
        lerp: 0.1,
        smoothWheel: true,
        anchors: true,
        allowNestedScroll: true,
        stopInertiaOnNavigate: true,
        virtualScroll: ({ event }) => !(event.ctrlKey || event.metaKey),
        prevent: (node) =>
            Boolean(
                node.closest?.('[data-lenis-prevent], dialog') ||
                    document.querySelector('dialog[open], .delixie-splash')
            ),
    });

    lenisInstance.on('scroll', ScrollTrigger.update);

    tickerCallback = (time) => {
        lenisInstance?.raf(time * 1000);
    };
    gsap.ticker.add(tickerCallback);
    gsap.ticker.lagSmoothing(0);

    router.on('finish', () => {
        window.requestAnimationFrame(() => {
            lenisInstance?.resize();
            ScrollTrigger.refresh();
        });
    });

    return lenisInstance;
}

export function getLenis() {
    return lenisInstance;
}

/**
 * Smoothly scroll to a DOM element, selector, or vertical offset via Lenis,
 * falling back to native scroll behavior when reduced-motion is enabled.
 */
export function scrollToTarget(target, options = {}) {
    if (typeof window === 'undefined') return;

    if (lenisInstance && !prefersReducedMotion()) {
        lenisInstance.scrollTo(target, {
            offset: options.offset ?? 0,
            immediate: options.immediate ?? false,
        });
        return;
    }

    if (typeof target === 'number') {
        window.scrollTo({ top: target, behavior: 'auto' });
        return;
    }

    const element = typeof target === 'string' ? document.querySelector(target) : target;
    element?.scrollIntoView({ block: 'start', behavior: 'auto' });
}

export function destroyLenis() {
    if (tickerCallback) {
        gsap.ticker.remove(tickerCallback);
        tickerCallback = null;
    }
    lenisInstance?.destroy();
    lenisInstance = null;
    initialized = false;
}
