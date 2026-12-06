<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import gsap from 'gsap';
import { ArrowDown, ArrowUpRight } from 'lucide-vue-next';
import { motion } from 'motion-v';
import { useStaggerEntrance, useWordScrollReveal } from '@/Composables/useGsapMotion';
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    ready: {
        type: Boolean,
        default: true,
    },
});
const emit = defineEmits(['scrollToTrack']);
const { isId, locale, t } = useI18n();
const heroRoot = ref(null);
const heroVideoRef = ref(null);
const videoActive = ref(false);
let accentCtx = null;

function startHeroVideo(event) {
    if (event.pointerType !== 'mouse') return;
    if (typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    videoActive.value = true;
    const video = heroVideoRef.value;
    if (!video) return;
    video.play()?.catch(() => {
        videoActive.value = false;
    });
}

function stopHeroVideo() {
    videoActive.value = false;
    const video = heroVideoRef.value;
    if (!video) return;
    video.pause();
    video.currentTime = 0;
}

const runAccentFadeUp = () => {
    if (!heroRoot.value || typeof window === 'undefined' || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    accentCtx?.revert();
    accentCtx = gsap.context(() => {
        if (!props.ready) {
            gsap.set('.hero-headline em', { y: 20, opacity: 0, filter: 'blur(12px)' });
            return;
        }
        gsap.fromTo(
            '.hero-headline em',
            { y: 20, opacity: 0, filter: 'blur(12px)' },
            { y: 0, opacity: 1, filter: 'blur(0px)', duration: 1.0, delay: 0.18, ease: 'power3.out', clearProps: 'transform,opacity,filter' }
        );
    }, heroRoot.value);
};

onMounted(runAccentFadeUp);
watch(() => [locale.value, props.ready], () => nextTick(runAccentFadeUp));
onUnmounted(() => accentCtx?.revert());

useWordScrollReveal(heroRoot, '.hero-headline', {
    scroll: false,
    ready: () => props.ready,
    duration: 1.0,
    stagger: 0.065,
    excludeSelector: 'em',
    watchSource: () => [locale.value, props.ready],
});
useStaggerEntrance(heroRoot, '.hero-copy > p, .hero-cta, .hero-visual', {
    ready: () => props.ready,
    watchSource: () => props.ready,
    y: 16,
    duration: 0.9,
    stagger: 0.09,
});
</script>

<template>
    <section id="beranda" ref="heroRoot" class="delixie-hero" aria-labelledby="delixie-hero-title">
        <svg width="0" height="0" class="pointer-events-none absolute" aria-hidden="true">
            <defs>
                <clipPath id="delixie-hero-cutout" clipPathUnits="objectBoundingBox">
                    <path d="M 0.215,0 H 0.94 Q 1,0 1,0.08 V 0.72 Q 1,0.80 0.94,0.80 H 0.69 Q 0.63,0.80 0.63,0.88 V 0.92 Q 0.63,1 0.57,1 H 0.06 Q 0,1 0,0.92 V 0.45 Q 0,0.37 0.06,0.37 H 0.095 Q 0.155,0.37 0.155,0.29 V 0.08 Q 0.155,0 0.215,0 Z" />
                </clipPath>
            </defs>
        </svg>

        <div class="hero-layout">
            <div class="hero-copy">
                <h1 id="delixie-hero-title" :key="locale" class="delixie-hero-title hero-headline">
                    {{ t('landing.hero_first') }} <em class="inline-block">{{ t('landing.hero_emphasis') }}</em> {{ t('landing.hero_last') }}
                </h1>
                <p>{{ t('landing.hero_copy') }}</p>
                <button type="button" class="landing-action landing-action-primary hero-cta" @click="emit('scrollToTrack')">
                    <span>{{ t('hero.cta_track') }}</span>
                    <span class="hero-cta-badge" aria-hidden="true">
                        <ArrowDown :size="15" />
                    </span>
                </button>
            </div>

            <div class="hero-stage">
                <div
                    class="hero-visual"
                    @pointerenter="startHeroVideo"
                    @pointerleave="stopHeroVideo"
                    @pointercancel="stopHeroVideo"
                >
                    <img
                        src="/images/delixie-hero/warehouse.webp?v=2"
                        :alt="isId ? 'Truk kargo di depan gudang distribusi Delixie' : 'A cargo truck outside the Delixie distribution warehouse'"
                        width="1599"
                        height="900"
                        fetchpriority="high"
                        decoding="async"
                    />
                    <video
                        ref="heroVideoRef"
                        src="/images/delixie-hero/warehouse-hover.mp4?v=2"
                        poster="/images/delixie-hero/warehouse.webp?v=2"
                        muted
                        loop
                        playsinline
                        preload="none"
                        aria-hidden="true"
                        class="hero-video"
                        :class="{ 'hero-video--active': videoActive }"
                    ></video>
                </div>

                <motion.a
                    href="#transportasi"
                    class="hero-feature"
                    :initial="{ opacity: 0, y: 18, scale: 0.96 }"
                    :animate="props.ready ? { opacity: 1, y: 0, scale: 1 } : { opacity: 0, y: 18, scale: 0.96 }"
                    :whileHover="{ y: -4, scale: 1.02 }"
                    :whilePress="{ scale: 0.985 }"
                    :transition="{ type: 'spring', stiffness: 310, damping: 24, delay: props.ready ? 0.24 : 0 }"
                >
                    <img
                        src="/images/delixie-hero/coastal-road.webp"
                        alt=""
                        width="1599"
                        height="900"
                        decoding="async"
                    />
                    <span class="hero-feature-copy">
                        <strong>{{ t('landing.transport') }}</strong>
                        <small>Sea &bull; Air &bull; Land</small>
                    </span>
                    <span class="hero-feature-arrow" aria-hidden="true">
                        <ArrowUpRight :size="15" />
                    </span>
                </motion.a>
            </div>
        </div>
    </section>
</template>

<style scoped>
.delixie-hero {
    position: relative;
    box-sizing: border-box;
    display: grid;
    align-content: center;
    min-block-size: 100vh;
    min-block-size: 100dvh;
    padding: calc(max(1rem, env(safe-area-inset-top)) + 4.25rem) 0 clamp(1.5rem, 4svh, 3rem);
    color: var(--landing-ink);
    background: radial-gradient(ellipse at 100% 0%, var(--landing-hero-glow, #ece0d5), transparent 60%), var(--landing-paper);
}

.hero-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: clamp(1.25rem, 3svh, 2rem);
    width: min(100% - clamp(2rem, 7vw, 6.5rem), 86rem);
    min-width: 0;
    margin-inline: auto;
    align-items: center;
}

.hero-copy {
    position: relative;
    z-index: 20;
    min-width: 0;
}

.hero-headline {
    max-width: 14.5ch;
    font-size: clamp(2.1rem, min(4.6vw, 7.8svh), 4.55rem);
    line-height: 1.02;
    text-wrap: balance;
}

.hero-headline em { color: var(--landing-emphasis, #9e0052); }

.hero-copy p {
    max-width: 34ch;
    margin-top: clamp(.75rem, 1.9svh, 1.25rem);
    color: var(--landing-muted);
    font-size: clamp(.95rem, min(1.2vw, 2.5svh), 1.05rem);
    line-height: 1.55;
}

.hero-cta {
    margin-top: clamp(1rem, 2.4svh, 1.5rem);
    padding: .45rem .5rem .45rem 1.25rem;
    gap: .75rem;
}

.hero-cta-badge {
    display: grid;
    place-items: center;
    width: 1.85rem;
    height: 1.85rem;
    border-radius: 999px;
    background: var(--landing-cta-badge-bg, #fff);
    color: var(--landing-cta-badge-fg, var(--landing-accent));
    transition: transform .2s ease;
}

.hero-cta:hover .hero-cta-badge {
    transform: translateY(1px);
}

.hero-stage {
    position: relative;
    z-index: 10;
    min-width: 0;
    display: grid;
    gap: .85rem;
}

.hero-visual {
    position: relative;
    min-width: 0;
    width: 100%;
    overflow: hidden;
    aspect-ratio: 1599 / 900;
    border-radius: 1.5rem;
    background: #342924;
    box-shadow: 0 24px 48px rgb(28 28 30 / .12);
}

.hero-video {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0;
    pointer-events: none;
    transition: opacity .35s ease;
}

.hero-video--active {
    opacity: 1;
}

.hero-visual img, .hero-feature img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.hero-feature {
    display: grid;
    grid-template-columns: 4.5rem minmax(0, 1fr) auto;
    align-items: center;
    gap: .75rem;
    padding: .5rem .75rem .5rem .5rem;
    border: 1px solid var(--landing-border);
    border-radius: 1.1rem;
    background: var(--landing-panel);
    box-shadow: 0 10px 26px rgb(28 28 30 / .08);
    text-decoration: none;
    color: var(--landing-ink);
    transition: border-color .2s ease, transform .2s ease;
}

.hero-feature:hover {
    border-color: var(--landing-accent);
}

.hero-feature img {
    height: 3.1rem;
    border-radius: .75rem;
}

.hero-feature-copy {
    min-width: 0;
    display: grid;
    gap: .1rem;
}

.hero-feature-copy strong {
    font-size: .85rem;
    font-weight: 700;
    line-height: 1.15;
}

.hero-feature-copy small {
    font-size: .7rem;
    color: var(--landing-muted);
}

.hero-feature-arrow {
    display: grid;
    place-items: center;
    width: 1.85rem;
    height: 1.85rem;
    border-radius: 999px;
    background: var(--landing-paper);
    color: var(--landing-ink);
    transition: background-color .2s ease, color .2s ease;
}

.hero-feature:hover .hero-feature-arrow {
    background: var(--landing-accent);
    color: var(--landing-on-accent, #fff);
}

@media (min-width: 64rem) {
    .hero-layout {
        container-type: inline-size;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 0;
        align-items: center;
    }

    .hero-copy {
        grid-column: 1 / 6;
        grid-row: 1;
        align-self: start;
        padding-top: 1cqi;
    }

    .hero-headline {
        max-width: 14.5ch;
        font-size: 4.4cqi;
    }

    .hero-copy p {
        max-width: 24ch;
        margin-top: 1.3cqi;
        font-size: max(.92rem, 1.15cqi);
    }

    .hero-cta {
        margin-top: 1.65cqi;
    }

    .hero-stage {
        grid-column: 4 / 13;
        grid-row: 1;
        display: block;
    }

    .hero-visual {
        border-radius: 0;
        box-shadow: none;
        clip-path: url(#delixie-hero-cutout);
    }

    .hero-feature {
        position: absolute;
        right: 0;
        bottom: 0;
        width: 35%;
        min-height: 18%;
        border-radius: 1.15rem;
    }
}
</style>
