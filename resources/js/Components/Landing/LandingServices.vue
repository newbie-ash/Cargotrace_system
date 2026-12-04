<script setup>
import { ArrowUpRight } from 'lucide-vue-next';
import { useI18n } from '@/Utils/i18n';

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
</script>

<template>
    <section id="layanan" class="delixie-services scroll-mt-28" aria-labelledby="services-heading">
        <div class="landing-frame">
            <h2 id="services-heading" class="delixie-section-title">{{ t('landing.services') }}</h2>
            <ul class="service-list">
                <li v-for="service in services" :key="service.tool" class="service-item">
                    <div class="service-photo" :data-tool="service.tool" aria-hidden="true">
                        <img
                            src="/images/delixie-hero/services.webp"
                            alt=""
                            width="1536"
                            height="1024"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                    <div class="service-copy">
                        <h3>{{ service.title[locale] }}</h3>
                        <p>{{ service.description[locale] }}</p>
                        <button type="button" class="service-action" @click="emit('openUtility', service.tool)">
                            {{ t(service.action) }}
                            <ArrowUpRight :size="17" aria-hidden="true" />
                        </button>
                    </div>
                </li>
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
    display: grid;
    align-content: start;
    grid-template-rows: auto 1fr;
    min-width: 0;
}

.service-photo {
    position: relative;
    overflow: hidden;
    aspect-ratio: 8 / 5;
    border-radius: 1.25rem;
    background: var(--landing-ink);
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

.service-action {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    gap: .45rem;
    margin-top: auto;
    color: var(--landing-accent-hover);
    font-weight: 700;
    text-align: left;
    cursor: pointer;
}

.service-action:hover { text-decoration: underline; }
</style>
