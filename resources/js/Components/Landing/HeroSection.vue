<script setup>
import { ArrowDown, ArrowUpRight } from 'lucide-vue-next';
import { useI18n } from '@/Utils/i18n';

const emit = defineEmits(['scrollToTrack']);
const { isId, t } = useI18n();
</script>

<template>
    <section id="beranda" class="delixie-hero" aria-labelledby="delixie-hero-title">
        <div class="hero-layout">
            <div class="hero-copy">
                <h1 id="delixie-hero-title" class="delixie-hero-title hero-headline">
                    {{ t('landing.hero_first') }} <em>{{ t('landing.hero_emphasis') }}</em> {{ t('landing.hero_last') }}
                </h1>
                <p>{{ t('landing.hero_copy') }}</p>
                <button type="button" class="landing-action landing-action-primary hero-cta" @click="emit('scrollToTrack')">
                    {{ t('hero.cta_track') }} <ArrowDown :size="17" aria-hidden="true" />
                </button>
            </div>

            <div class="hero-visual">
                <img
                    src="/images/delixie-hero/warehouse.webp"
                    :alt="isId ? 'Truk kargo di depan gudang distribusi Delixie' : 'A cargo truck outside the Delixie distribution warehouse'"
                    width="1599"
                    height="900"
                    fetchpriority="high"
                    decoding="async"
                />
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
    padding: calc(max(1rem, env(safe-area-inset-top)) + 4.65rem) 0 clamp(2rem, 5vw, 4.5rem);
    color: var(--landing-ink);
    background: radial-gradient(ellipse at 100% 0%, #ece0d5, transparent 60%), var(--landing-paper);
}

.hero-layout {
    display: grid;
    grid-template-areas: "copy" "visual" "feature";
    gap: clamp(1.4rem, 3.2vw, 3.7rem);
    width: min(100% - clamp(2rem, 8vw, 8rem), 94rem);
    min-width: 0;
    margin-inline: auto;
}

.hero-copy { grid-area: copy; min-width: 0; align-self: center; }

.hero-headline {
    max-width: 11.5em;
    font-size: clamp(2.3rem, 6vw, 6.35rem);
    line-height: .99;
    text-wrap: balance;
}

.hero-headline em { color: #9e0052; }

.hero-copy p {
    max-width: 38ch;
    margin-top: clamp(.9rem, 2vw, 1.65rem);
    color: var(--landing-muted);
    font-size: clamp(1rem, 1.3vw, 1.125rem);
    line-height: 1.6;
}

.hero-cta { margin-top: clamp(1rem, 2.1vw, 1.7rem); }

.hero-visual {
    grid-area: visual;
    position: relative;
    min-width: 0;
    overflow: hidden;
    aspect-ratio: 16 / 10;
    border-radius: clamp(1.4rem, 4vw, 3rem) clamp(1.4rem, 4vw, 3rem) clamp(1.4rem, 4vw, 3rem) clamp(2.2rem, 9vw, 7.5rem);
    background: #342924;
}

.hero-visual img, .hero-feature img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.hero-visual img { object-position: 49% 58%; }

.hero-feature {
    grid-area: feature;
    align-self: end;
    display: block;
    width: min(100%, 14.25rem);
    overflow: hidden;
    border: 1px solid var(--landing-border);
    border-radius: 1rem;
    background: var(--landing-panel);
}

.hero-feature img {
    height: clamp(4.75rem, 7.2vw, 7.5rem);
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
        grid-template-rows: 1fr auto;
    }

    .hero-visual {
        aspect-ratio: auto;
        min-block-size: 31rem;
        min-block-size: clamp(29rem, 70dvh, 45rem);
    }

    .hero-visual img { position: absolute; inset: 0; }
}

@media (max-width: 30rem) {
    .hero-copy p { max-width: 32ch; }
    .hero-visual { aspect-ratio: 3 / 2; }
    .hero-feature {
        display: grid;
        grid-template-columns: 4.25rem 1fr;
    }
    .hero-feature img { height: 100%; max-height: 3.25rem; }
}
</style>
