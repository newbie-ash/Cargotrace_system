import { nextTick, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

export function useStaggerEntrance(rootRef, selector, opts = {}) {
    let ctx = null;

    onMounted(() => {
        if (!rootRef.value || prefersReducedMotion()) return;
        ctx = gsap.context(() => {
            const targets = gsap.utils.toArray(selector);
            if (!targets.length) return;
            gsap.from(targets, {
                y: opts.y ?? 12,
                opacity: 0,
                duration: opts.duration ?? 0.4,
                stagger: opts.stagger ?? 0.045,
                ease: opts.ease ?? 'power3.out',
                clearProps: 'transform,opacity',
            });
        }, rootRef.value);
    });

    onUnmounted(() => ctx?.revert());
}

/**
 * Automatically animates page sections inside AuthenticatedLayout <main>
 * across all Inertia routes without duplicating logic in every page file.
 */
export function usePageEntrance(mainRef, { splitColumns = false } = {}) {
    let ctx = null;
    let removeNavigationListener = null;
    let lastUrl = null;

    const runAnimation = () => {
        if (!mainRef.value || prefersReducedMotion()) return;
        ctx?.revert();
        ctx = gsap.context(() => {
            const columns = splitColumns ? Array.from(mainRef.value.firstElementChild?.children || []) : [];
            const targets = columns.length === 2 ? columns : mainRef.value;
            gsap.from(targets, {
                y: 6,
                opacity: 0,
                duration: 0.4,
                stagger: splitColumns ? 0.08 : 0,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
            });
        }, mainRef.value);
    };

    onMounted(() => {
        lastUrl = window.location.pathname + window.location.search;
        runAnimation();
        // Partial refreshes (including dashboard polling) should not replay a page entrance.
        removeNavigationListener = router.on('navigate', (event) => {
            const nextUrl = event.detail.page.url;
            if (nextUrl === lastUrl) return;
            lastUrl = nextUrl;
            nextTick(runAnimation);
        });
    });
    onUnmounted(() => {
        removeNavigationListener?.();
        ctx?.revert();
    });
}

export function useScrollReveal(rootRef, selector, opts = {}) {
    let ctx = null;

    onMounted(() => {
        if (!rootRef.value || prefersReducedMotion()) return;
        ctx = gsap.context(() => {
            gsap.utils.toArray(selector).forEach((el, idx) => {
                // Never hide sections/cards already inside or above current viewport
                if (el.getBoundingClientRect().top < window.innerHeight * 0.95) {
                    return;
                }
                gsap.from(el, {
                    y: opts.y ?? 16,
                    opacity: 0,
                    duration: opts.duration ?? 0.44,
                    delay: opts.staggerEach ? (idx % (opts.groupSize ?? 3)) * opts.staggerEach : 0,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: {
                        trigger: el,
                        start: opts.start ?? 'top 95%',
                        once: true,
                        onLeave: () => gsap.set(el, { opacity: 1, y: 0, clearProps: 'transform,opacity' }),
                    },
                });
            });
        }, rootRef.value);
    });

    onUnmounted(() => ctx?.revert());
}

export function useCountUp(rootRef, selector) {
    let ctx = null;

    onMounted(() => {
        if (!rootRef.value || prefersReducedMotion()) return;
        ctx = gsap.context(() => {
            gsap.utils.toArray(selector).forEach((el) => {
                const raw = (el.textContent || '').trim();
                const match = raw.match(/^([\d.]+)(.*)$/);
                if (!match) return;
                const target = parseFloat(match[1]);
                const suffix = match[2] || '';
                const decimals = match[1].includes('.') ? match[1].split('.')[1].length : 0;
                const state = { val: 0 };
                gsap.to(state, {
                    val: target,
                    duration: 0.65,
                    ease: 'power2.out',
                    onUpdate: () => {
                        el.textContent = `${state.val.toFixed(decimals)}${suffix}`;
                    },
                });
            });
        }, rootRef.value);
    });

    onUnmounted(() => ctx?.revert());
}
