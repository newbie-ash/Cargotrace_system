<script setup>
import { ArrowUpRight } from 'lucide-vue-next';
import { motion } from 'motion-v';
import { useI18n } from '@/Utils/i18n';
import { landingCardMotion } from '@/Utils/motionPresets';

const emit = defineEmits(['openUtility']);
const { locale, t } = useI18n();

const services = [
    {
        tool: 'track',
        action: 'hero.cta_track',
        title: { id: 'Pelacakan Pengiriman', en: 'Shipment Tracking' },
        description: {
            id: 'Masukkan nomor resi atau referensi untuk melihat status kiriman, riwayat perpindahan, dan perkiraan tiba.',
            en: 'Enter a tracking or reference number to see shipment status, recent checkpoints, and the estimated arrival.',
        },
    },
    {
        tool: 'tariff',
        action: 'nav.tariff_calculator',
        title: { id: 'Estimasi Tarif dan Waktu Tiba', en: 'Rate and Transit Estimates' },
        description: {
            id: 'Pilih hub asal dan tujuan, moda transportasi, serta berat kargo untuk menghitung perkiraan biaya dan lama perjalanan.',
            en: 'Choose the origin and destination hubs, transport mode, and cargo weight to estimate shipping costs and transit time.',
        },
    },
    {
        tool: 'hubs',
        action: 'nav.hub_network',
        title: { id: 'Jaringan Hub Logistik', en: 'Logistics Hub Network' },
        description: {
            id: 'Temukan pelabuhan dan hub pengiriman Delixie berdasarkan nama, kota, atau kode. Jelajahi lokasinya di peta interaktif.',
            en: 'Find Delixie ports and shipping hubs by name, city, or code, and explore their locations on the interactive map.',
        },
    },
];

function moveCardMagnet(event) {
    if (event.pointerType !== 'mouse' || event.buttons) return;

    const item = event.currentTarget;
    const { left, top, width, height } = item.getBoundingClientRect();
    const x = Math.max(-1, Math.min(1, 2 * (event.clientX - left) / width - 1));
    const y = Math.max(-1, Math.min(1, 2 * (event.clientY - top) / height - 1));

    item.style.setProperty('--magnet-x', x);
    item.style.setProperty('--magnet-y', y);
}

function resetCardMagnet(event) {
    event.currentTarget.style.removeProperty('--magnet-x');
    event.currentTarget.style.removeProperty('--magnet-y');
}
</script>

<template>
    <section id="layanan" class="delixie-services scroll-mt-28" aria-labelledby="services-heading">
        <div class="landing-frame">
            <h2 id="services-heading" :key="locale" class="delixie-section-title">{{ t('landing.services_title') }}</h2>
            <ul class="service-list">
                <motion.li
                    v-for="(service, index) in services"
                    :key="service.tool"
                    class="service-item"
                    v-bind="landingCardMotion(index)"
                    @pointermove="moveCardMagnet"
                    @pointerleave="resetCardMagnet"
                    @pointercancel="resetCardMagnet"
                >
                    <div class="service-card">
                        <button
                            type="button"
                            class="service-photo"
                            :data-tool="service.tool"
                            :aria-label="t(service.action)"
                            @click="emit('openUtility', service.tool)"
                        >
                            <span class="service-image-frame" aria-hidden="true">
                                <img
                                    src="/images/delixie-hero/services.webp"
                                    alt=""
                                    width="1536"
                                    height="1024"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </span>
                            <span class="service-cue" aria-hidden="true"><ArrowUpRight :size="19" /></span>
                            <span class="service-popover" aria-hidden="true">{{ t(service.action) }}</span>
                        </button>
                        <div class="service-copy">
                            <h3>{{ service.title[locale] }}</h3>
                            <p>{{ service.description[locale] }}</p>
                        </div>
                    </div>
                </motion.li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.delixie-services {
    padding-block: clamp(3.5rem, 7vw, 6rem);
    border-top: 1px solid var(--landing-border);
}

.service-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr));
    gap: clamp(1.25rem, 3vw, 2.25rem);
    margin-top: clamp(1.6rem, 4vw, 3rem);
}

.service-item {
    position: relative;
    min-width: 0;
}

.service-card {
    display: grid;
    align-content: start;
    grid-template-rows: auto 1fr;
}

.service-photo {
    position: relative;
    overflow: hidden;
    width: 100%;
    aspect-ratio: 8 / 5;
    border-radius: 1.25rem;
    background: var(--landing-ink);
    cursor: pointer;
}

.service-image-frame {
    position: absolute;
    inset: 0;
    overflow: hidden;
}

.service-photo img {
    position: absolute;
    inset: var(--photo-y, 50%) auto auto var(--photo-x, 0%);
    width: 300%;
    max-width: none;
    height: auto;
    transform: translateY(calc(-1 * var(--photo-y, 50%)));
}

.service-photo[data-tool="tariff"] { --photo-x: -100%; --photo-y: 42%; }
.service-photo[data-tool="hubs"] { --photo-x: -200%; --photo-y: 53%; }

.service-cue, .service-popover {
    position: absolute;
    display: inline-flex;
    align-items: center;
    color: #fff;
    pointer-events: none;
}

.service-cue {
    top: .75rem;
    right: .75rem;
    justify-content: center;
    width: 2.45rem;
    height: 2.45rem;
    border: 1px solid #ffffff55;
    border-radius: 50%;
    background: #16131dd9;
}

.service-popover {
    bottom: .9rem;
    left: .9rem;
    max-width: calc(100% - 1.8rem);
    padding: .55rem .8rem;
    border: 1px solid #ffffff50;
    border-radius: .7rem;
    background: #24172cf2;
    opacity: 0;
    font-size: .875rem;
    font-weight: 650;
}

.service-photo:is(:hover, :focus-visible) .service-popover { opacity: 1; }

@media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
    .service-item::before {
        content: "";
        position: absolute;
        inset: -8px;
    }

    .service-card {
        position: relative;
        transform: translate(calc(var(--magnet-x, 0) * 10px), calc(var(--magnet-y, 0) * 8px));
        transition: transform .22s ease-out;
    }

    .service-popover {
        transform: translateY(6px);
        transition: transform .22s ease-out, opacity .18s ease;
    }

    .service-photo:is(:hover, :focus-visible) .service-popover {
        transform: translateY(0);
    }
}

.service-copy {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    padding-top: 1rem;
}

.service-copy h3 {
    font: 400 clamp(1.55rem, 2.6vw, 2.25rem)/1.12 Georgia, serif;
    letter-spacing: -.03em;
}

.service-copy p {
    margin: .65rem 0 .75rem;
    color: var(--landing-muted);
    line-height: 1.65;
}

</style>
