<script setup>
import { computed, nextTick, onUnmounted, ref } from 'vue';
import { ArrowUpRight, ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { motion } from 'motion-v';
import { useI18n } from '@/Utils/i18n';

defineEmits(['track']);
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
const orbitIndex = ref(1);
const selected = computed(() => ((orbitIndex.value % modes.length) + modes.length) % modes.length);
const currentMode = computed(() => modes[selected.value]);
const detailsOpen = ref(false);
const detailDialog = ref(null);
const detailScroll = ref(null);
const closeButton = ref(null);
const cards = [];
const imagePending = ref(Object.fromEntries(modes.map(({ id }) => [id, true])));
const dragging = ref(false);
let gesture = null;
let suppressClick = false;
let previousPageOverflow;

function cardPosition(index) {
    const offset = (index - selected.value + modes.length) % modes.length;
    return ['center', 'right', 'left'][offset];
}

function selectMode(index) {
    const forward = (index - selected.value + modes.length) % modes.length;
    if (forward) step(forward > modes.length / 2 ? forward - modes.length : forward);
}

function step(amount) {
    orbitIndex.value += amount;
    if (detailScroll.value) detailScroll.value.scrollTop = 0;
}

function startSwipe(event) {
    if (gesture || !event.isPrimary || event.button !== 0) return;

    suppressClick = false;
    const distance = Math.max(44, Math.min(84, event.currentTarget.clientWidth * .15));
    gesture = { pointerId: event.pointerId, x: event.clientX, y: event.clientY, distance };
}

function trackSwipe(event) {
    if (gesture?.pointerId !== event.pointerId) return;

    const dx = event.clientX - gesture.x;
    const dy = event.clientY - gesture.y;
    if (!dragging.value) {
        if (Math.max(Math.abs(dx), Math.abs(dy)) < 10) return;
        suppressClick = true;
        if (Math.abs(dy) >= Math.abs(dx)) {
            gesture = null;
            return;
        }

        dragging.value = true;
        event.currentTarget.setPointerCapture(event.pointerId);
    }

    const steps = Math.trunc(dx / gesture.distance);
    if (steps === 0) return;

    gesture.x += steps * gesture.distance;
    step(-steps);
}

function resetSwipe(event) {
    if (gesture?.pointerId !== event.pointerId) return;

    gesture = null;
    dragging.value = false;
}

function leaveSwipeArea(event) {
    if (!dragging.value) resetSwipe(event);
}

function preventSwipeClick(event) {
    if (!suppressClick || event.detail === 0) return;

    suppressClick = false;
    event.preventDefault();
    event.stopPropagation();
}

const swipeHandlers = {
    pointerdown: startSwipe,
    pointermove: trackSwipe,
    pointerup: resetSwipe,
    pointercancel: resetSwipe,
    pointerleave: leaveSwipeArea,
    lostpointercapture: (event) => {
        if (event.target === event.currentTarget) resetSwipe(event);
    },
};

function moveCardMagnet(event) {
    if (event.pointerType !== 'mouse' || event.buttons || gesture) return;

    const slot = event.currentTarget;
    const { left, top, width, height } = slot.getBoundingClientRect();
    const x = Math.max(-1, Math.min(1, 2 * (event.clientX - left) / width - 1));
    const y = Math.max(-1, Math.min(1, 2 * (event.clientY - top) / height - 1));
    slot.style.setProperty('--magnet-x', x);
    slot.style.setProperty('--magnet-y', y);
}

function resetCardMagnet(event) {
    event.currentTarget.style.removeProperty('--magnet-x');
    event.currentTarget.style.removeProperty('--magnet-y');
}

async function activateCard(index) {
    if (selected.value !== index) {
        selectMode(index);
        return;
    }
    if (detailsOpen.value) return;

    detailsOpen.value = true;
    await nextTick();
    if (!detailsOpen.value || !detailDialog.value) return;

    detailDialog.value.showModal();
    previousPageOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    if (detailScroll.value) detailScroll.value.scrollTop = 0;
    closeButton.value?.focus({ preventScroll: true });
}

function restorePageScroll() {
    if (previousPageOverflow === undefined) return;
    document.documentElement.style.overflow = previousPageOverflow;
    previousPageOverflow = undefined;
}

async function hideDetails() {
    if (!detailsOpen.value) return;
    detailsOpen.value = false;
    if (gesture) resetSwipe(gesture);
    detailDialog.value?.close();
    restorePageScroll();
    await nextTick();
    cards[selected.value]?.focus({ preventScroll: true });
}

onUnmounted(restorePageScroll);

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
    >
        <div class="landing-frame transport-frame">
            <h2 id="transport-heading" :key="locale" class="delixie-section-title transport-heading">{{ t('landing.transport_title') }}</h2>
            <p class="transport-description">{{ t('landing.transport_description') }}</p>
            <motion.div
                class="transport-showcase"
                :initial="{ opacity: 0, y: 24, scale: 0.98 }"
                :whileInView="{ opacity: 1, y: 0, scale: 1 }"
                :inViewOptions="{ once: true, amount: 0.15 }"
                :transition="{ type: 'spring', stiffness: 240, damping: 24 }"
                @keydown="navigate"
            >
                <div
                    class="transport-carousel"
                    :class="{ 'transport-carousel--dragging': dragging }"
                    role="group"
                    :aria-label="t('landing.modes')"
                    v-on="swipeHandlers"
                    @click.capture="preventSwipeClick"
                >
                    <div
                        v-for="(mode, index) in modes"
                        :key="mode.id"
                        class="transport-slot"
                        :data-position="cardPosition(index)"
                        :style="{ '--orbit-angle': (index - orbitIndex) * (360 / modes.length) + 'deg' }"
                    >
                        <motion.div
                            class="h-full w-full"
                            :whileHover="dragging ? undefined : { y: -6, scale: 1.02 }"
                            :whilePress="{ scale: 0.985 }"
                            :transition="{ type: 'spring', stiffness: 340, damping: 26 }"
                        >
                        <button
                            :ref="element => cards[index] = element"
                            class="transport-card"
                            :data-mode="mode.id"
                            type="button"
                            :aria-label="[mode.label[locale], t('landing.' + mode.key), selected === index ? copy.open : ''].filter(Boolean).join(', ')"
                            :aria-current="selected === index ? 'true' : undefined"
                            :aria-expanded="selected === index ? detailsOpen : undefined"
                            aria-controls="transport-details"
                            @click="activateCard(index)"
                            @pointermove="moveCardMagnet"
                            @pointerleave="resetCardMagnet"
                            @pointerdown="resetCardMagnet"
                            @pointercancel="resetCardMagnet"
                        >
                            <span class="vehicle-art" :class="{ 'vehicle-pending': imagePending[mode.id] }">
                                <img
                                    :src="'/images/delixie-fleet/' + mode.id + '.png'"
                                    alt=""
                                    decoding="async"
                                    loading="lazy"
                                    draggable="false"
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
                        </motion.div>
                    </div>
                </div>

                <dialog
                    id="transport-details"
                    ref="detailDialog"
                    class="transport-details"
                    :data-detail="currentMode.id"
                    aria-labelledby="transport-detail-title"
                    @cancel.prevent="hideDetails()"
                >
                    <div
                        v-if="detailsOpen"
                        ref="detailScroll"
                        class="transport-detail-scroll"
                        :class="{ 'transport-detail-scroll--dragging': dragging }"
                        role="region"
                        aria-labelledby="transport-detail-title"
                        tabindex="0"
                        v-on="swipeHandlers"
                        @click.capture="preventSwipeClick"
                    >
                        <div class="transport-detail-slide">
                            <div :key="currentMode.id" class="transport-detail-page">
                                <div class="vehicle-art detail-art">
                                    <img
                                        :src="'/images/delixie-fleet/' + currentMode.id + '.png'"
                                        :alt="t('landing.vehicle_' + currentMode.id) + ' Delixie'"
                                        decoding="async"
                                        draggable="false"
                                    />
                                </div>
                                <div class="transport-detail-copy">
                                    <h2 id="transport-detail-title">{{ t('landing.' + currentMode.key) }}</h2>
                                    <p>{{ t('landing.fleet_' + currentMode.key) }}</p>
                                    <dl>
                                        <div v-for="(detail, index) in currentMode.details[locale]" :key="copy.labels[index]">
                                            <dt>{{ copy.labels[index] }}</dt>
                                            <dd>{{ detail }}</dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                    <footer v-if="detailsOpen" class="transport-detail-footer">
                        <div class="transport-detail-controls">
                            <button ref="closeButton" class="transport-close" type="button" autofocus @click="hideDetails()">
                                <X :size="16" aria-hidden="true" /> {{ copy.close }}
                            </button>
                            <div class="transport-pagination" role="group" :aria-label="t('landing.modes')">
                                <button type="button" :aria-label="copy.previous" @click="step(-1)">
                                    <ChevronLeft :size="15" aria-hidden="true" />
                                </button>
                                <button
                                    v-for="(mode, index) in modes"
                                    :key="mode.id"
                                    type="button"
                                    :aria-label="mode.label[locale]"
                                    :aria-current="selected === index ? 'page' : undefined"
                                    @click="selectMode(index)"
                                >
                                    <span aria-hidden="true"></span>
                                </button>
                                <button type="button" :aria-label="copy.next" @click="step(1)">
                                    <ChevronRight :size="15" aria-hidden="true" />
                                </button>
                                <span class="sr-only" aria-live="polite">{{ currentMode.label[locale] }}</span>
                            </div>
                        </div>
                    </footer>
                </dialog>
            </motion.div>
        </div>
    </section>
</template>

<style scoped>
.transport-section,
.transport-details {
    --atlas-tint: 9 18 32;
    --atlas-dim: .17;
    --atlas-fade: .18;
    /* The backdrop uses local World Atlas land geometry and illustrative links. */
    background:
        linear-gradient(180deg, rgb(9 17 30 / .72), transparent 32%, rgb(9 17 30 / .4)),
        linear-gradient(90deg, rgb(var(--atlas-tint) / var(--atlas-dim)), rgb(var(--atlas-tint) / var(--atlas-fade))),
        url('/images/transports/atlas-night.webp') center / cover no-repeat #101c2c;
    color: #f8f7f4;
}

.transport-section {
    padding-block: clamp(3.5rem, 8vw, 7rem);
    overflow-x: clip;
}

.transport-details[data-detail] { --atlas-dim: .46; --atlas-fade: .76; }
.transport-details[data-detail="truck"] { --atlas-tint: 33 18 36; }
.transport-details[data-detail="plane"] { --atlas-tint: 16 26 42; }
.transport-details[data-detail="ship"] { --atlas-tint: 13 32 36; }
.transport-frame { max-width: 59rem; }
.transport-heading { font-size: clamp(2rem, min(4.25vw, 7svh), 3.35rem); }
.transport-description {
    margin-top: .7rem;
    max-width: 58ch;
    color: #d6dce6;
    font-size: clamp(.92rem, 1.25vw, 1.02rem);
    line-height: 1.6;
}
.transport-showcase { margin-top: clamp(1rem, 2.8svh, 1.65rem); }

.transport-carousel {
    --orbit-radius: 36cqi;
    position: relative;
    block-size: clamp(13rem, min(40vw, 48svh), 20rem);
    container-type: inline-size;
    perspective: 1100px;
    transform-style: preserve-3d;
    touch-action: pan-y pinch-zoom;
    user-select: none;
}

.transport-slot {
    --angle: 0deg;
    --size: 1;
    position: absolute;
    left: 50%;
    top: 0;
    width: 43%;
    height: 100%;
    transform: translateX(-50%) scaleZ(.26) translateZ(calc(-1 * var(--orbit-radius)))
        rotateY(var(--orbit-angle)) translateZ(var(--orbit-radius)) rotateY(calc(-1 * var(--orbit-angle)))
        rotateY(var(--angle)) scale(var(--size));
    transition: transform .32s cubic-bezier(.22, 1, .36, 1);
}

.transport-card {
    --glass-tint: 158 87 129;
    --glass-solid: #272537;
    position: relative;
    display: flex;
    flex-direction: column;
    width: 100%;
    height: 100%;
    justify-content: space-between;
    align-items: stretch;
    padding: clamp(.65rem, 1.65vw, 1.15rem);
    border: 1px solid rgb(214 231 247 / .28);
    border-radius: clamp(.9rem, 2.4vw, 1.65rem);
    color: #fff;
    background: var(--glass-solid);
    box-shadow:
        inset 0 1px 0 rgb(255 255 255 / .29),
        inset 0 -1px 0 rgb(255 255 255 / .07),
        0 16px 34px rgb(2 7 18 / .29);
    text-align: left;
    opacity: .68;
    transition: opacity .24s ease, border-color .2s ease;
    cursor: grab;
}

.transport-carousel--dragging,
.transport-carousel--dragging .transport-card {
    cursor: grabbing;
}

.transport-card[data-mode="plane"] { --glass-tint: 113 166 210; --glass-solid: #23344a; }
.transport-card[data-mode="ship"] { --glass-tint: 90 169 173; --glass-solid: #1d363e; }
.transport-slot[data-position="center"] .transport-card {
    --glass-base: rgb(11 20 33 / .88);
    border-color: rgb(231 240 250 / .5);
    opacity: 1;
}

.transport-slot[data-position="center"] {
    z-index: 3;
}

.transport-slot[data-position="left"], .transport-slot[data-position="right"] {
    --size: .84;
    z-index: 2;
}

.transport-slot[data-position="left"]:hover, .transport-slot[data-position="right"]:hover {
    z-index: 4;
}

.transport-slot[data-position="left"] { --angle: 25deg; }
.transport-slot[data-position="right"] { --angle: -25deg; }
.transport-card:hover { border-color: rgb(231 240 250 / .68); }

@media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
    .transport-card { transition: transform .22s ease-out, opacity .24s ease, border-color .2s ease; }
    .transport-carousel:not(.transport-carousel--dragging) .transport-card {
        transform: translate(calc(var(--magnet-x, 0) * 10px), calc(var(--magnet-y, 0) * 8px));
    }
}

@supports (backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px)) {
    .transport-card {
        background:
            radial-gradient(ellipse at 14% 0%, rgb(255 255 255 / .16), transparent 59%),
            linear-gradient(145deg, rgb(var(--glass-tint) / .19), transparent 68%),
            linear-gradient(180deg, rgb(11 20 33 / .10), rgb(11 20 33 / .21) 58%, rgb(11 20 33 / .88))
            var(--glass-base, transparent);
        -webkit-backdrop-filter: blur(8px);
        backdrop-filter: blur(8px);
    }
}

@media (prefers-reduced-transparency: reduce) {
    .transport-card {
        background: var(--glass-solid);
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
}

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
.transport-card-caption { display: grid; align-content: end; gap: .28rem; text-shadow: 0 1px 5px #09111b; }
.transport-mode { color: #f9d1e7; font-size: .8rem; }
.transport-card-caption strong {
    font-family: Georgia, serif;
    font-size: clamp(1.1rem, 2.65vw, 1.95rem);
    line-height: 1.1;
    overflow-wrap: anywhere;
}
.transport-detail-link { display: inline-flex; align-items: center; gap: .3rem; margin-top: .3rem; font-size: .8rem; }
.transport-card:hover .transport-detail-link { text-decoration: underline; }

.transport-details {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100vh;
    height: 100dvh;
    max-width: none;
    max-height: none;
    margin: 0;
    padding: 0;
    border: 0;
    overflow: hidden;
}

.transport-details[open] {
    display: grid;
    grid-template-rows: minmax(0, 1fr) auto;
}

.transport-details::backdrop { background: #0b111c; }

.transport-detail-scroll {
    display: grid;
    align-content: start;
    align-content: safe center;
    overflow: auto;
    overscroll-behavior: contain;
    padding: max(clamp(1.25rem, 4svh, 2.75rem), env(safe-area-inset-top)) clamp(1rem, 5vw, 4rem) 1rem;
    touch-action: pan-y pinch-zoom;
}

.transport-detail-scroll:focus-visible {
    outline: 2px solid rgb(255 190 223 / .8);
    outline-offset: -4px;
}

.transport-detail-slide {
    width: min(100%, 66rem);
    margin-inline: auto;
}

.transport-detail-scroll--dragging {
    cursor: grabbing;
    user-select: none;
}

.transport-detail-page {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
    align-items: center;
    gap: clamp(1rem, 3vw, 2.4rem);
}

@keyframes detail-fade-in {
    from { opacity: .45; }
    to { opacity: 1; }
}

@keyframes detail-text-fade-up {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}

@media (prefers-reduced-motion: no-preference) {
    .detail-art { animation: detail-fade-in .24s ease-out both; }

    .transport-detail-copy > :is(h2, p),
    .transport-detail-copy dl > div {
        animation: detail-text-fade-up .3s cubic-bezier(.22, 1, .36, 1) both;
    }

    .transport-detail-copy > p { animation-delay: .035s; }
    .transport-detail-copy dl > div { animation-delay: .07s; }
    .transport-detail-copy dl > div:nth-child(2) { animation-delay: .105s; }
    .transport-detail-copy dl > div:nth-child(3) { animation-delay: .14s; }
}

.detail-art {
    aspect-ratio: 1.45;
    max-block-size: min(44svh, 29rem);
    cursor: grab;
}

.transport-detail-scroll--dragging .detail-art { cursor: grabbing; }

.transport-detail-copy h2 {
    font: 400 clamp(1.95rem, 4.2vw, 3.25rem)/1 Georgia, serif;
}

.transport-detail-copy p, .transport-detail-copy dd { margin-top: .45rem; color: #ede7ed; }
.transport-detail-copy dl { display: grid; gap: .65rem; margin-block: .9rem; }
.transport-detail-copy dt { font-weight: 700; }
.transport-detail-copy dd { font-size: .93rem; }

.transport-detail-footer {
    padding:
        .3rem max(clamp(.85rem, 2.5vw, 2.25rem), env(safe-area-inset-right))
        max(.5rem, env(safe-area-inset-bottom)) max(clamp(.85rem, 2.5vw, 2.25rem), env(safe-area-inset-left));
    border-top: 1px solid rgb(224 236 252 / .13);
    background: rgb(8 17 30 / .72);
}

.transport-detail-controls {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    gap: .5rem;
    align-items: center;
}

.transport-close,
.transport-pagination button {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    border-radius: .55rem;
    cursor: pointer;
}

.transport-close {
    justify-self: start;
    gap: .35rem;
    padding-inline: .3rem;
    font-size: .86rem;
}

.transport-pagination { display: flex; align-items: center; }
.transport-pagination button { width: 2rem; color: #b6c5da; }
.transport-pagination button:hover,
.transport-close:hover { color: #fff; background: rgb(220 235 255 / .09); }

.transport-pagination button span {
    display: block;
    width: .7rem;
    height: 3px;
    border-radius: 999px;
    background: #8e9db2;
    transition: width .2s ease, background-color .2s ease;
}

.transport-pagination button[aria-current="page"] span {
    width: 1.3rem;
    background: #fff;
}

@media (max-width: 48rem) {
    .transport-section { display: grid; align-content: center; }
    .transport-heading { text-align: center; }
    .transport-carousel {
        --orbit-radius: 29cqi;
        block-size: clamp(12rem, min(52vw, 43svh), 17rem);
    }
    .transport-slot { width: 54%; }
    .transport-slot[data-position="left"] .transport-card-caption,
    .transport-slot[data-position="right"] .transport-card-caption { visibility: hidden; }
    .transport-detail-page { grid-template-columns: minmax(0, 1fr); }
    .detail-art { max-block-size: min(31svh, 15rem); }
    .transport-detail-controls { grid-template-columns: minmax(0, 1fr) auto; }
}

@media (prefers-reduced-motion: reduce) {
    .transport-slot,
    .transport-card,
    .transport-pagination button span { transition: none; }
}
</style>
