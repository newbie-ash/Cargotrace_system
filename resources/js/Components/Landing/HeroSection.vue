<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import gsap from 'gsap';
import { ArrowDown, ArrowUpRight } from 'lucide-vue-next';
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
        gsap.fromTo(
            '.hero-headline em',
            { y: 18, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.6, delay: 0.14, ease: 'power3.out', clearProps: 'transform,opacity' }
        );
    }, heroRoot.value);
};

onMounted(runAccentFadeUp);
watch(() => [locale.value, props.ready], () => nextTick(runAccentFadeUp));
onUnmounted(() => accentCtx?.revert());

useWordScrollReveal(heroRoot, '.hero-headline', {
    scroll: false,
    duration: 0.6,
    stagger: 0.045,
    excludeSelector: 'em',
    watchSource: () => [locale.value, props.ready],
});
useStaggerEntrance(heroRoot, '.hero-copy > p, .hero-cta, .hero-visual, .hero-feature', {
    y: 14,
    duration: 0.6,
    stagger: 0.07,
});
</script>

<template>
    <section id="beranda" ref="heroRoot" class="delixie-hero" aria-labelledby="delixie-hero-title">
        <div class="hero-layout">
            <div class="hero-copy">
                <h1 id="delixie-hero-title" :key="locale" class="delixie-hero-title hero-headline">
                    {{ t('landing.hero_first') }} <em class="inline-block">{{ t('landing.hero_emphasis') }}</em> {{ t('landing.hero_last') }}
                </h1>
                <p>{{ t('landing.hero_copy') }}</p>
                <button type="button" class="landing-action landing-action-primary hero-cta" @click="emit('scrollToTrack')">
                    {{ t('hero.cta_track') }} <ArrowDown :size="17" aria-hidden="true" />
                </button>
            </div>

            <div
                class="hero-visual"
                @pointerenter="startHeroVideo"
                @pointerleave="stopHeroVideo"
                @pointercancel="stopHeroVideo"
            >
                <img
                    src="/images/delixie-hero/warehouse.webp"
                    :alt="isId ? 'Truk kargo di depan gudang distribusi Delixie' : 'A cargo truck outside the Delixie distribution warehouse'"
                    width="1599"
                    height="900"
                    fetchpriority="high"
                    decoding="async"
                />
                <video
                    ref="heroVideoRef"
                    src="/images/delixie-hero/warehouse-hover.mp4"
                    poster="/images/delixie-hero/warehouse.webp"
                    muted
                    loop
                    playsinline
                    preload="none"
                    aria-hidden="true"
                    class="hero-video"
                    :class="{ 'hero-video--active': videoActive }"
                ></video>
            </div>

            <a href="#transportasi" class="hero-feature">
                <img
                    src="/images/delixie-hero/coastal-road.webp"
                    alt=""
                    width="1599"
                    height="900"
                    decoding="async"
                />
                <span>
                    {{ t('landing.transport') }}
                    <ArrowUpRight :size="18" aria-hidden="true" />
                </span>
            </a>
        </div>
    </section>
</template>

<style scoped>
.delixie-hero {
    box-sizing: border-box;
    display: grid;
    align-content: center;
    min-block-size: 100vh;
    min-block-size: 100dvh;
    padding: calc(max(1rem, env(safe-area-inset-top)) + 3.85rem) 0 clamp(.9rem, 3.2svh, 2.25rem);
    color: var(--landing-ink);
    background: radial-gradient(ellipse at 100% 0%, #ece0d5, transparent 60%), var(--landing-paper);
}

.hero-layout {
    display: grid;
    grid-template-areas: "copy" "visual" "feature";
    row-gap: clamp(.85rem, 2.7svh, 1.6rem);
    column-gap: clamp(1.4rem, 3.6vw, 3.4rem);
    width: min(100% - clamp(2rem, 7vw, 7rem), 88rem);
    min-width: 0;
    margin-inline: auto;
}

.hero-copy { grid-area: copy; min-width: 0; align-self: center; }

.hero-headline {
    max-width: 19ch;
    font-size: clamp(1.95rem, min(4.6vw, 8svh), 4.85rem);
    line-height: 1.02;
    text-wrap: balance;
}

.hero-headline em { color: #9e0052; }

.hero-copy p {
    max-width: 46ch;
    margin-top: clamp(.6rem, 1.75svh, 1.15rem);
    color: var(--landing-muted);
    font-size: clamp(.95rem, min(1.25vw, 2.7svh), 1.0625rem);
    line-height: 1.5;
}

.hero-cta { margin-top: clamp(.75rem, 2svh, 1.2rem); }

.hero-visual {
    position: relative;
    grid-area: visual;
    align-self: center;
    min-width: 0;
    width: min(100%, calc(clamp(8rem, 33svh, 23rem) * 1.7767));
    overflow: hidden;
    aspect-ratio: 1599 / 900;
    border-radius: 1.4rem 1.4rem 1.4rem clamp(2rem, 5vw, 4.5rem);
    background: #342924;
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

.hero-visual img { object-fit: contain; }

.hero-feature {
    grid-area: feature;
    align-self: end;
    display: block;
    width: min(100%, 12.5rem);
    overflow: hidden;
    border: 1px solid var(--landing-border);
    border-radius: 1rem;
    background: var(--landing-panel);
}

.hero-feature img {
    height: clamp(3rem, 8.3svh, 5.25rem);
    object-position: center;
}

.hero-feature span {
    display: flex;
    min-height: 2.75rem;
    justify-content: space-between;
    align-items: center;
    gap: .5rem;
    padding: .6rem .85rem;
    font-size: .86rem;
    font-weight: 700;
}

.hero-feature:hover span { color: var(--landing-accent-hover); }

@media (min-width: 52rem) {
    .hero-layout {
        grid-template-areas:
            "copy visual"
            "feature visual";
        grid-template-columns: minmax(0, .94fr) minmax(0, 1.06fr);
        grid-template-rows: auto auto;
    }

    .hero-visual {
        justify-self: end;
        width: min(100%, calc(clamp(10rem, 64svh, 31rem) * 1.7767));
    }
}

@media (max-width: 51.999rem), (max-height: 39rem) {
    .hero-feature {
        display: grid;
        grid-template-columns: 4.25rem 1fr;
    }
    .hero-feature img { height: 100%; max-height: 3.25rem; }
}
</style>
