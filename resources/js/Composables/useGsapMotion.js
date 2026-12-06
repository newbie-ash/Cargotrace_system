import { nextTick, onMounted, onUnmounted, watch } from 'vue';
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
                const repeat = opts.once === false;
                if (!repeat && el.getBoundingClientRect().top < window.innerHeight * 0.95) {
                    return;
                }
                gsap.fromTo(
                    el,
                    { y: opts.y ?? 16, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: opts.duration ?? 0.6,
                        delay: opts.staggerEach ? (idx % (opts.groupSize ?? 3)) * opts.staggerEach : 0,
                        ease: 'power3.out',
                        clearProps: repeat ? undefined : 'transform,opacity',
                        scrollTrigger: {
                            trigger: el,
                            start: opts.start ?? 'top 92%',
                            end: opts.end ?? 'bottom 8%',
                            ...(repeat
                                ? { toggleActions: 'play reset play reset' }
                                : {
                                      once: true,
                                      onLeave: () => gsap.set(el, { opacity: 1, y: 0, clearProps: 'transform,opacity' }),
                                  }),
                        },
                    }
                );
            });
        }, rootRef.value);
    });

    onUnmounted(() => ctx?.revert());
}

export function useCountUp(rootRef, selector, opts = {}) {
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
                const tweenConfig = {
                    val: target,
                    duration: opts.duration ?? 0.6,
                    ease: 'power2.out',
                    onUpdate: () => {
                        el.textContent = `${state.val.toFixed(decimals)}${suffix}`;
                    },
                };
                if (opts.scrollTrigger) {
                    const repeat = opts.once === false;
                    tweenConfig.scrollTrigger = {
                        trigger: el,
                        start: opts.start ?? 'top 92%',
                        end: opts.end ?? 'bottom 8%',
                        ...(repeat ? { toggleActions: 'play reset play reset' } : { once: true }),
                    };
                }
                gsap.fromTo(state, { val: 0 }, tweenConfig);
            });
        }, rootRef.value);
    });

    onUnmounted(() => ctx?.revert());
}

function splitElementIntoWords(el, excludeSelector = null) {
    if (el.dataset.gsapWordsSplit === '1') {
        return Array.from(el.querySelectorAll('.gsap-word-inner'));
    }

    const wordInners = [];
    const text = (el.textContent || '').trim();
    if (text && !el.getAttribute('aria-label')) {
        el.setAttribute('aria-label', text);
    }

    const wrapTextNode = (textNode) => {
        const value = textNode.nodeValue || '';
        if (!value.trim()) return textNode;

        const frag = document.createDocumentFragment();
        const parts = value.split(/(\s+)/);

        parts.forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) {
                frag.appendChild(document.createTextNode(part));
                return;
            }
            const mask = document.createElement('span');
            mask.className = 'inline-block overflow-hidden align-bottom pb-[0.06em] -mb-[0.06em]';
            mask.setAttribute('aria-hidden', 'true');

            const inner = document.createElement('span');
            inner.className = 'gsap-word-inner inline-block will-change-transform';
            inner.textContent = part;

            mask.appendChild(inner);
            frag.appendChild(mask);
            wordInners.push(inner);
        });

        return frag;
    };

    const walk = (node) => {
        Array.from(node.childNodes).forEach((child) => {
            if (child.nodeType === Node.TEXT_NODE) {
                const replacement = wrapTextNode(child);
                if (replacement !== child) {
                    node.replaceChild(replacement, child);
                }
            } else if (child.nodeType === Node.ELEMENT_NODE) {
                if (excludeSelector && child.matches?.(excludeSelector)) {
                    return;
                }
                walk(child);
            }
        });
    };

    walk(el);
    el.dataset.gsapWordsSplit = '1';
    return wordInners;
}

export function useWordScrollReveal(rootRef, selector, opts = {}) {
    let ctx = null;

    const setup = () => {
        if (!rootRef.value || prefersReducedMotion()) return;
        ctx?.revert();
        ctx = gsap.context(() => {
            gsap.utils.toArray(selector).forEach((el) => {
                const words = splitElementIntoWords(el, opts.excludeSelector ?? null);
                if (!words.length) return;

                const repeat = opts.scroll !== false && opts.once === false;
                const inViewport = el.getBoundingClientRect().top < window.innerHeight * 0.92;
                const toVars = {
                    yPercent: 0,
                    opacity: 1,
                    duration: opts.duration ?? 0.6,
                    stagger: opts.stagger ?? 0.045,
                    ease: opts.ease ?? 'power3.out',
                    ...(repeat ? {} : { clearProps: 'transform,opacity,willChange' }),
                };

                if (opts.scroll !== false && (repeat || !inViewport)) {
                    toVars.scrollTrigger = {
                        trigger: el,
                        start: opts.start ?? 'top 90%',
                        end: opts.end ?? 'bottom 10%',
                        ...(repeat
                            ? { toggleActions: 'play reset play reset' }
                            : {
                                  once: true,
                                  onLeave: () => gsap.set(words, { yPercent: 0, opacity: 1, clearProps: 'transform,opacity,willChange' }),
                              }),
                    };
                }

                gsap.fromTo(words, { yPercent: opts.yPercent ?? 105, opacity: 0 }, toVars);
            });
        }, rootRef.value);
    };

    onMounted(setup);
    if (opts.watchSource) {
        watch(opts.watchSource, () => nextTick(setup));
    }
    onUnmounted(() => ctx?.revert());
}

export function useParallax(rootRef, selector, opts = {}) {
    let ctx = null;

    onMounted(() => {
        if (!rootRef.value || prefersReducedMotion()) return;
        ctx = gsap.context(() => {
            gsap.utils.toArray(selector).forEach((el) => {
                const trigger = opts.triggerParent ? (el.parentElement || el) : el;
                const scrub = opts.scrub ?? 0.6;

                if (opts.mode === 'background') {
                    gsap.fromTo(
                        el,
                        { backgroundPosition: opts.from ?? '50% 34%' },
                        {
                            backgroundPosition: opts.to ?? '50% 66%',
                            ease: 'none',
                            scrollTrigger: {
                                trigger,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub,
                            },
                        }
                    );
                    return;
                }

                const range = opts.yPercent ?? 7;
                const scale = opts.scale ?? 1.14;
                gsap.fromTo(
                    el,
                    { yPercent: -range, scale },
                    {
                        yPercent: range,
                        scale,
                        ease: 'none',
                        clearProps: 'willChange',
                        scrollTrigger: {
                            trigger,
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub,
                        },
                    }
                );
            });
        }, rootRef.value);
    });

    onUnmounted(() => ctx?.revert());
}
