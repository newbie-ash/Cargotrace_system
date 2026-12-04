<script setup>
import { computed, nextTick, ref } from 'vue';
import { ArrowLeft, ArrowRight, ArrowUpRight, X } from 'lucide-vue-next';
import { useI18n } from '@/Utils/i18n';

const emit = defineEmits(['track']);
const { locale, t } = useI18n();

const modes = [
    {
        id: 'plane', key: 'air', label: { id: 'Udara', en: 'Air' },
        details: {
            id: [
                'Dokumen, komponen mendesak, dan barang dengan tenggat ketat.',
                'Siapkan ukuran dan berat aktual, lalu cek pembatasan baterai atau cairan.',
                'Transit relatif cepat. Kapasitas mengikuti jadwal dan ruang kargo. Biaya peka terhadap berat volumetrik.',
            ],
            en: [
                'Documents, urgent components, and time-sensitive cargo.',
                'Prepare actual dimensions and weight, and check battery or liquid restrictions.',
                'Relatively fast transit. Capacity depends on the flight and cargo space. Rates are sensitive to volumetric weight.',
            ],
        },
    },
    {
        id: 'truck', key: 'land', label: { id: 'Darat', en: 'Road' },
        details: {
            id: [
                'Palet, karton, dan distribusi antargudang atau antarkota.',
                'Pastikan alamat, jam penerimaan, dan akses bongkar muat untuk truk.',
                'Transit mengikuti jarak dan kondisi jalan. Kapasitas mengikuti jenis truk. Biaya dipengaruhi jarak dan muatan.',
            ],
            en: [
                'Pallets, cartons, and warehouse-to-warehouse or intercity deliveries.',
                'Confirm the address, receiving hours, and truck loading access.',
                'Transit depends on distance and road conditions. Capacity depends on the truck. Rates vary by distance and load.',
            ],
        },
    },
    {
        id: 'ship', key: 'sea', label: { id: 'Laut', en: 'Ocean' },
        details: {
            id: [
                'Kontainer, muatan besar, dan kiriman tanpa tenggat ketat.',
                'Siapkan daftar kemasan dan dokumen kargo, lalu cek jadwal penutupan terminal.',
                'Transit mengikuti jadwal kapal dan pelabuhan. Kapasitas besar. Biaya dipengaruhi jenis kontainer dan biaya pelabuhan.',
            ],
            en: [
                'Containers, large loads, and cargo with flexible delivery dates.',
                'Prepare a packing list and cargo documents, and confirm the terminal cutoff.',
                'Transit follows sailing and port schedules. Capacity is high. Rates depend on container type and port charges.',
            ],
        },
    },
];

const copy = computed(() => locale.value === 'id'
    ? { open: 'Lihat detail', close: 'Tutup detail', previous: 'Moda sebelumnya', next: 'Moda berikutnya',
        labels: ['Muatan yang cocok', 'Sebelum kirim', 'Kecepatan, kapasitas, dan biaya'] }
    : { open: 'View details', close: 'Close details', previous: 'Previous mode', next: 'Next mode',
        labels: ['Suitable cargo', 'Before shipping', 'Speed, capacity, and cost'] });
const selected = ref(1);
const currentMode = computed(() => modes[selected.value]);
const detailsOpen = ref(false);
const closeButton = ref(null);
const cards = [];
const imagePending = ref(Object.fromEntries(modes.map(({ id }) => [id, true])));

function cardPosition(index) {
    const offset = (index - selected.value + modes.length) % modes.length;
    return ['center', 'right', 'left'][offset];
}

function step(amount) {
    selected.value = (selected.value + amount + modes.length) % modes.length;
}

async function activateCard(index) {
    if (selected.value !== index) {
        selected.value = index;
        return;
    }
    detailsOpen.value = true;
    await nextTick();
    closeButton.value?.focus({ preventScroll: true });
}

async function hideDetails() {
    detailsOpen.value = false;
    await nextTick();
    cards[selected.value]?.focus({ preventScroll: true });
}

function navigate(event) {
    const change = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
    if (!change) return;
    event.preventDefault();
    step(change);
    if (!detailsOpen.value) cards[selected.value]?.focus({ preventScroll: true });
}
</script>

<template>
    <section
        id="transportasi"
        class="transport-section scroll-mt-28"
        aria-labelledby="transport-heading"
        :data-detail="detailsOpen ? currentMode.id : null"
    >
        <div class="landing-frame">
            <h2 id="transport-heading" class="delixie-section-title">{{ t('landing.transport') }}</h2>
            <div class="transport-showcase" @keydown="navigate" @keydown.esc="detailsOpen && hideDetails()">
                <div v-show="!detailsOpen" class="transport-carousel" role="group" :aria-label="t('landing.modes')">
                    <button
                        v-for="(mode, index) in modes"
                        :key="mode.id"
                        :ref="element => cards[index] = element"
                        class="transport-card"
                        :data-position="cardPosition(index)"
                        :data-mode="mode.id"
                        type="button"
                        :aria-label="[mode.label[locale], t('landing.' + mode.key), selected === index ? copy.open : ''].filter(Boolean).join(', ')"
                        :aria-current="selected === index ? 'true' : undefined"
                        :aria-expanded="selected === index ? detailsOpen : undefined"
                        aria-controls="transport-details"
                        @click="activateCard(index)"
                    >
                        <span class="vehicle-art" :class="{ 'vehicle-pending': imagePending[mode.id] }">
                            <img
                                :src="'/images/delixie-fleet/' + mode.id + '.png'"
                                alt=""
                                decoding="async"
                                loading="lazy"
                                @load="imagePending[mode.id] = false"
                                @error="imagePending[mode.id] = false"
                            />
                        </span>
                        <span class="transport-card-caption">
                            <span class="transport-mode">{{ mode.label[locale] }}</span>
                            <strong>{{ t('landing.' + mode.key) }}</strong>
                            <span v-if="selected === index" class="transport-detail-link">
                                {{ copy.open }} <ArrowUpRight :size="15" aria-hidden="true" />
                            </span>
                        </span>
                    </button>
                </div>

                <div id="transport-details" v-show="detailsOpen" class="transport-details" role="region" aria-labelledby="transport-detail-title">
                    <template v-if="detailsOpen">
                        <div class="vehicle-art detail-art">
                            <img
                                :src="'/images/delixie-fleet/' + currentMode.id + '.png'"
                                :alt="t('landing.vehicle_' + currentMode.id) + ' Delixie'"
                                decoding="async"
                            />
                        </div>
                        <div class="transport-detail-copy">
                            <button ref="closeButton" class="transport-close" type="button" @click="hideDetails">
                                <X :size="17" aria-hidden="true" /> {{ copy.close }}
                            </button>
                            <h3 id="transport-detail-title">{{ t('landing.' + currentMode.key) }}</h3>
                            <p>{{ t('landing.fleet_' + currentMode.key) }}</p>
                            <dl>
                                <div v-for="(detail, index) in currentMode.details[locale]" :key="copy.labels[index]">
                                    <dt>{{ copy.labels[index] }}</dt>
                                    <dd>{{ detail }}</dd>
                                </div>
                            </dl>
                            <button type="button" class="landing-action fleet-link" @click="emit('track')">
                                {{ t('hero.cta_track') }} <ArrowUpRight :size="16" aria-hidden="true" />
                            </button>
                        </div>
                    </template>
                </div>

                <div class="transport-navigation">
                    <button type="button" :aria-label="copy.previous" @click="step(-1)">
                        <ArrowLeft :size="21" aria-hidden="true" />
                    </button>
                    <span aria-live="polite">{{ currentMode.label[locale] }}</span>
                    <button type="button" :aria-label="copy.next" @click="step(1)">
                        <ArrowRight :size="21" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.transport-section {
    padding-block: clamp(3.5rem, 8vw, 7rem);
    background: #f0eeed;
    transition: background-color .3s, color .3s;
}

.transport-section[data-detail] { color: #fff; }
.transport-section[data-detail="truck"] { background: #221b28; }
.transport-section[data-detail="plane"] { background: #192739; }
.transport-section[data-detail="ship"] { background: #172c32; }
.transport-showcase { margin-top: clamp(1.8rem, 4vw, 3.5rem); }

.transport-carousel {
    position: relative;
    min-height: clamp(18rem, 43vw, 31rem);
    perspective: 1100px;
    isolation: isolate;
}

.transport-card {
    --offset: -50%;
    --angle: 0deg;
    --size: 1;
    position: absolute;
    left: 50%;
    top: 0;
    display: flex;
    flex-direction: column;
    width: 50%;
    height: 100%;
    justify-content: space-between;
    align-items: stretch;
    padding: clamp(.8rem, 2.1vw, 1.6rem);
    border: 1px solid #ffffff26;
    border-radius: clamp(1.15rem, 3vw, 2.25rem);
    color: #fff;
    background: radial-gradient(ellipse at 48% 32%, #5a475e, transparent 72%), #211d2b;
    box-shadow: 0 16px 34px #17121d35;
    text-align: left;
    transform: translateX(var(--offset)) rotateY(var(--angle)) scale(var(--size));
    transition: transform .38s ease, opacity .25s;
    cursor: pointer;
}

.transport-card[data-mode="plane"] { background: radial-gradient(ellipse at 48% 30%, #576f8f, transparent 72%), #202735; }
.transport-card[data-mode="ship"] { background: radial-gradient(ellipse at 48% 30%, #476e73, transparent 72%), #1c2a30; }
.transport-card[data-position="center"] { z-index: 2; }

.transport-card[data-position="left"], .transport-card[data-position="right"] {
    --size: .84;
    opacity: .91;
}

.transport-card[data-position="left"] { --offset: -110%; --angle: 28deg; }
.transport-card[data-position="right"] { --offset: 10%; --angle: -28deg; }
.transport-card:focus-visible { z-index: 3; }

.vehicle-art {
    position: relative;
    display: grid;
    min-height: 0;
    min-width: 0;
    flex: 1;
    place-items: center;
}

.vehicle-art img {
    width: 100%;
    height: 100%;
    min-height: 0;
    object-fit: contain;
    filter: drop-shadow(0 16px 14px #09071375);
}

.vehicle-pending::before {
    position: absolute;
    content: "";
    inset: 22% 14%;
    border-radius: 1.5rem;
    background: #ffffff16;
}

.vehicle-pending img { opacity: 0; }
.transport-card-caption { display: grid; align-content: end; gap: .28rem; }
.transport-mode { color: #f9d1e7; font-size: .86rem; }
.transport-card-caption strong { font-family: Georgia, serif; font-size: clamp(1.25rem, 3vw, 2.65rem); line-height: 1.05; }
.transport-detail-link { display: inline-flex; align-items: center; gap: .35rem; width: max-content; margin-top: .55rem; font-size: .86rem; }
.transport-card:hover .transport-detail-link { text-decoration: underline; }

.transport-details {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
    align-items: center;
    gap: clamp(1.5rem, 4vw, 4rem);
}

.detail-art { aspect-ratio: 1.45; }

.transport-detail-copy h3 {
    margin-top: .7rem;
    font: 400 clamp(2.25rem, 4.9vw, 4.5rem)/1 Georgia, serif;
}

.transport-detail-copy p, .transport-detail-copy dd { margin-top: .45rem; color: #ede7ed; }
.transport-detail-copy dl { display: grid; gap: .8rem; margin-block: 1.15rem; }
.transport-detail-copy dt { font-weight: 700; }
.transport-detail-copy dd { font-size: .93rem; }

.transport-navigation {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: .8rem;
    margin-top: 1.35rem;
    font-size: .9rem;
}

.transport-navigation span { min-width: 4rem; text-align: center; }
.transport-navigation button, .transport-close {
    display: inline-flex;
    min-height: 44px;
    min-width: 44px;
    align-items: center;
    justify-content: center;
    gap: .35rem;
    border: 1px solid currentColor;
    border-radius: 999px;
    cursor: pointer;
}

.transport-navigation button:hover, .transport-close:hover { background: #a08c9d30; }
.transport-close { padding-inline: .85rem; font-size: .86rem; }

@media (max-width: 48rem) {
    .transport-carousel { min-height: clamp(15rem, 62vw, 25rem); }
    .transport-card { width: 57%; }
    .transport-card[data-position="left"] { --offset: -94%; }
    .transport-card[data-position="right"] { --offset: -6%; }
    .transport-card[data-position="left"] .transport-card-caption,
    .transport-card[data-position="right"] .transport-card-caption { visibility: hidden; }
    .transport-details { grid-template-columns: minmax(0, 1fr); }
}

@media (prefers-reduced-motion: reduce) {
    .transport-section, .transport-card { transition: none; }
}
</style>
