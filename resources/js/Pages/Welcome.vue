<script setup>
import { computed, defineAsyncComponent, nextTick, onMounted, onUnmounted, ref, shallowRef, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { motion } from 'motion-v';
import NavbarPill from '@/Components/Landing/NavbarPill.vue';
import LandingSplash from '@/Components/Landing/LandingSplash.vue';
import HeroSection from '@/Components/Landing/HeroSection.vue';
import HubCargoDirectory from '@/Components/Landing/HubCargoDirectory.vue';
import FloatingUtilityWidget from '@/Components/Landing/FloatingUtilityWidget.vue';
import FooterSection from '@/Components/Landing/FooterSection.vue';
import LandingServices from '@/Components/Landing/LandingServices.vue';
import LandingTransport from '@/Components/Landing/LandingTransport.vue';
import { hubSimulationRoutes, shipmentRoute } from '@/Utils/publicShipmentRoute';
import { scrollToTarget } from '@/Composables/useLenis';
import { useCountUp, useScrollReveal, useWordScrollReveal } from '@/Composables/useGsapMotion';
import { landingCardMotion } from '@/Utils/motionPresets';
import { useI18n } from '@/Utils/i18n';
import '../../css/delixie-landing.css';

const HubNetwork = defineAsyncComponent(() => import('@/Components/Landing/HubNetwork.vue'));
const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const props = defineProps({
    locations: { type: Array, default: () => [] },
    shipments: { type: Array, default: () => [] },
});

const { isId, locale, t } = useI18n();
const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const accountHref = computed(() => authUser.value ? '/dashboard' : '/login');
const landingRoot = ref(null);
const splashRef = ref(null);
const heroRevealed = ref(false);

function replaySplash() {
    heroRevealed.value = false;
    splashRef.value?.replay();
}
const utilityRef = ref(null);
const trackingSection = ref(null);
const networkSection = ref(null);
const hubMapSlot = ref(null);
const hubMapReady = ref(false);
const hubSelection = shallowRef(null);
const hubView = ref('ports');
const exampleMode = ref(null);
const selectedCargoNumber = ref(null);
const examples = computed(() => hubSimulationRoutes(props.locations));
const selectedPublicCargo = computed(() => props.shipments.find((s) => s.shipment_number === selectedCargoNumber.value) ?? null);
const exampleRoute = computed(() => {
    if (hubView.value !== 'cargo') return null;
    if (selectedPublicCargo.value) {
        const cargo = selectedPublicCargo.value;
        return shipmentRoute({
            shipment_number: cargo.shipment_number,
            current_status: cargo.current_status,
            origin: cargo.origin,
            destination: cargo.destination,
            carrier: { transport_mode: cargo.mode },
            recent_events: [],
        }, props.locations);
    }
    return examples.value[exampleMode.value] ?? null;
});
const activeTool = ref('track');
const shipment = ref(null);
const showTrackingPreview = computed(() => activeTool.value === 'track' && !shipment.value);
const trackingPreviewItems = computed(() => isId.value ? [
    { icon: 'bi-box-seam', title: 'Status terkini', detail: 'Lihat checkpoint terakhir yang tercatat.' },
    { icon: 'bi-clock', title: 'Perkiraan tiba', detail: 'Lihat estimasi waktu tiba jika tersedia.' },
    { icon: 'bi-geo-alt', title: 'Riwayat perjalanan', detail: 'Telusuri checkpoint dan putar simulasi rute.' },
] : [
    { icon: 'bi-box-seam', title: 'Latest status', detail: 'See the last recorded checkpoint.' },
    { icon: 'bi-clock', title: 'Estimated arrival', detail: 'See the estimated arrival time when available.' },
    { icon: 'bi-geo-alt', title: 'Shipment history', detail: 'Explore checkpoints and play the route simulation.' },
]);
let hubMapObserver;
let warmupHandle = null;
let cancelWarmup = null;
const countries = computed(() => new Set(props.locations.map(({ country }) => country).filter(Boolean)).size);
const routeInput = computed(() => {
    if (!shipment.value) return '';
    const { shipment_number, origin, destination, carrier, current_status, recent_events } = shipment.value;
    return JSON.stringify([shipment_number, origin, destination, carrier?.transport_mode, current_status, recent_events]);
});
const route = shallowRef(null);
watch([routeInput, () => props.locations], () => {
    route.value = shipmentRoute(shipment.value, props.locations);
});
const routeCaption = computed(() => {
    const features = route.value?.line.features ?? [];
    if (!features.some(feature => feature.properties.recorded)) return 'landing.route_estimated';
    return features.some(feature => !feature.properties.recorded) ? 'landing.route_caption' : 'landing.route_recorded';
});

function selectHub(hub) {
    hubSelection.value = hub ? { hub } : null;
    if (!hub) return;
    hubView.value = 'ports';
    revealHubMap();
}

function selectExample(selection) {
    if (props.shipments.length && props.shipments.some((s) => s.shipment_number === selection)) {
        selectedCargoNumber.value = selection;
        exampleMode.value = null;
    } else {
        selectedCargoNumber.value = null;
        exampleMode.value = selection;
    }
    hubSelection.value = null;
    revealHubMap();
}

function openTrackingExample() {
    hubView.value = 'cargo';
    if (props.shipments.length) {
        const seaShipment = props.shipments.find((s) => s.mode === 'SEA') ?? props.shipments[0];
        selectedCargoNumber.value = seaShipment.shipment_number;
        exampleMode.value = null;
    } else {
        selectedCargoNumber.value = null;
        exampleMode.value = examples.value.SEA ? 'SEA' : Object.keys(examples.value)[0];
    }
    hubSelection.value = null;
    hubMapReady.value = true;
}

function revealHubMap() {
    hubMapReady.value = true;
    if (window.matchMedia('(max-width: 55.999rem)').matches) {
        hubMapSlot.value?.scrollIntoView({
            block: 'nearest',
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
        });
    }
}

const scrollToUtility = async (tab) => {
    const opensHubDirectory = tab === 'hubs';
    if (opensHubDirectory) hubView.value = 'ports';
    else utilityRef.value?.setActiveTab(tab);

    await nextTick();
    const target = { track: 'tracking-main-input', tariff: 'origin-select', hubs: 'hub-search' }[tab];
    document.getElementById(target)?.focus({ preventScroll: true });
    const section = opensHubDirectory ? networkSection.value : trackingSection.value;
    if (section) scrollToTarget(section);
};

onMounted(() => {
    const { hash, search } = window.location;
    const params = new URLSearchParams(search);
    const section = hash
        ? document.getElementById(hash.slice(1))
        : (params.get('track') || params.get('number')) && trackingSection.value;
    if (section?.classList.contains('landing-section')) section.scrollIntoView({ block: 'start' });

    const warmupHubMap = () => {
        hubMapReady.value = true;
        hubMapObserver?.disconnect();
    };

    if ('requestIdleCallback' in window) {
        warmupHandle = window.requestIdleCallback(warmupHubMap, { timeout: 1400 });
        cancelWarmup = () => window.cancelIdleCallback(warmupHandle);
    } else {
        warmupHandle = window.setTimeout(warmupHubMap, 900);
        cancelWarmup = () => window.clearTimeout(warmupHandle);
    }

    if (!('IntersectionObserver' in window)) {
        hubMapReady.value = true;
        return;
    }

    hubMapObserver = new window.IntersectionObserver((entries, observer) => {
        if (entries.some(({ isIntersecting }) => isIntersecting)) {
            hubMapReady.value = true;
            observer.disconnect();
        }
    }, { rootMargin: '800px' });
    hubMapObserver.observe(hubMapSlot.value);
});

onUnmounted(() => {
    cancelWarmup?.();
    hubMapObserver?.disconnect();
});

useWordScrollReveal(landingRoot, '.delixie-section-title', {
    duration: 0.6,
    stagger: 0.05,
    start: 'top 90%',
    once: true,
    watchSource: () => [locale.value, activeTool.value],
});

useScrollReveal(landingRoot, '.about-description, .transport-description, .network-description, .tracking-caption', {
    y: 16,
    duration: 0.6,
    start: 'top 92%',
    once: true,
});

useCountUp(landingRoot, '.network-stats dd', {
    scrollTrigger: true,
    start: 'top 92%',
    duration: 0.6,
    once: true,
});
</script>

<template>
    <Head title="Delixie - Pelacakan Kargo" />

    <LandingSplash ref="splashRef" @revealed="heroRevealed = true" />

    <div ref="landingRoot" class="delixie-landing min-h-screen">
        <NavbarPill :account-href="accountHref" @scroll-to="scrollToUtility" @replay-splash="replaySplash" />
        <main class="landing-contents">
            <HeroSection :ready="heroRevealed" @scroll-to-track="scrollToUtility('track')" />
            <section id="tentang" class="about-section landing-section" aria-labelledby="delixie-intro-title">
                <div class="about-backdrop" aria-hidden="true">
                    <img src="/images/delixie-hero/sunset-port.webp" alt="" width="1599" height="900" loading="lazy" decoding="async" />
                </div>
                <div class="landing-frame about-intro">
                    <h2 id="delixie-intro-title" :key="locale" class="delixie-section-title">{{ t('landing.about_title') }}</h2>
                    <p class="about-description">{{ t('landing.about_description') }}</p>
                </div>
            </section>
            <LandingServices class="landing-section" @open-utility="scrollToUtility" />
            <LandingTransport class="landing-section" @track="scrollToUtility('track')" />
            <section id="bento" ref="networkSection" class="network-section landing-section" aria-labelledby="network-heading">
                <div class="landing-frame hub-overview">
                    <div class="hub-intro min-w-0">
                        <h2 id="network-heading" :key="locale" class="delixie-section-title">{{ t('landing.network_title') }}</h2>
                        <p class="network-description">{{ t('landing.network_description') }}</p>
                        <dl class="network-stats">
                            <div v-if="locations.length"><dt>{{ t('landing.hubs_registered') }}</dt><dd>{{ locations.length }}</dd></div>
                            <div v-if="countries"><dt>{{ t('landing.countries') }}</dt><dd>{{ countries }}</dd></div>
                            <div><dt>{{ t('landing.modes') }}</dt><dd>3</dd></div>
                        </dl>
                    </div>
                    <div ref="hubMapSlot" class="map-slot hub-map-slot">
                        <HubNetwork v-if="hubMapReady" :locations="locations" :route="exampleRoute"
                            :hub-selection="hubSelection" :auto-rotate="hubView === 'ports'" show-corridors @select-hub="selectHub" />
                    </div>
                    <HubCargoDirectory
                        v-model="hubView" class="hub-directory" :locations="locations" :shipments="shipments" :examples="examples"
                        :selected-code="hubSelection?.hub.code" :selected-mode="exampleMode" :selected-cargo-number="selectedCargoNumber"
                        @select-hub="selectHub" @select-cargo="selectExample"
                    />
                </div>
            </section>
            <section id="lacak" ref="trackingSection" class="tracking-section landing-section" aria-labelledby="tracking-heading">
                <div class="landing-frame tracking-shell" :class="{ 'tracking-shell--preview': showTrackingPreview }">
                    <div class="min-w-0">
                        <h2 id="tracking-heading" :key="`${locale}-${activeTool}`" class="delixie-section-title">
                            {{ t(activeTool === 'tariff' ? 'landing.tariff_title' : 'landing.tracking_title') }}
                        </h2>
                        <p class="about-description">{{ t(activeTool === 'tariff' ? 'landing.tariff_description' : 'landing.tracking_description') }}</p>
                        <div class="tracking-layout" :class="{ 'tracking-layout--with-map': route && activeTool === 'track' }">
                            <div class="min-w-0">
                                <FloatingUtilityWidget
                                    ref="utilityRef"
                                    :locations="locations"
                                    @tracking-change="shipment = $event"
                                    @tab-change="activeTool = $event"
                                />
                                <p v-if="showTrackingPreview" class="tracking-caption">
                                    {{ isId ? 'Cari nomor resi di bukti pengiriman, atau minta nomor referensi dari pengirim. Pelacakan tersedia tanpa login.' : 'Find the tracking number on your shipping receipt, or ask the sender for a reference. You can track without signing in.' }}
                                </p>
                                <p v-if="activeTool === 'track' && shipment && !route" class="tracking-caption" role="status">
                                    {{ t('landing.route_missing') }}
                                </p>
                            </div>
                            <div v-if="route && activeTool === 'track'" class="min-w-0">
                                <div class="map-slot">
                                    <HubNetwork :locations="locations" :route="route" />
                                </div>
                                <p class="tracking-caption">{{ t(routeCaption) }}</p>
                            </div>
                        </div>
                    </div>

                    <motion.aside
                        v-if="showTrackingPreview"
                        class="tracking-preview"
                        aria-labelledby="tracking-preview-title"
                        v-bind="landingCardMotion(0, { y: 24, scale: 0.98, hoverY: -4, hoverScale: 1.01 })"
                    >
                        <h3 id="tracking-preview-title">{{ isId ? 'Informasi yang tersedia' : 'What you can see' }}</h3>
                        <ul class="tracking-preview-list">
                            <li v-for="item in trackingPreviewItems" :key="item.icon">
                                <span class="tracking-preview-icon"><i :class="['bi', item.icon]" aria-hidden="true"></i></span>
                                <div>
                                    <p class="font-semibold">{{ item.title }}</p>
                                    <p class="tracking-preview-detail">{{ item.detail }}</p>
                                </div>
                            </li>
                        </ul>
                        <a v-if="Object.keys(examples).length" href="#bento" class="tracking-preview-link hover:underline" @click="openTrackingExample">
                            {{ isId ? 'Coba simulasi kargo' : 'Try a cargo simulation' }}
                            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </motion.aside>
                </div>
            </section>
        </main>
        <FooterSection @scroll-to="scrollToUtility" />
        <DraggableAiCopilot v-if="heroRevealed" />
    </div>
</template>

<style scoped src="./Welcome.css"></style>
<style scoped>
.landing-contents > .tracking-section {
    min-block-size: auto;
    padding-block: calc(var(--pill-clearance) + clamp(.75rem, 2vh, 1.5rem)) clamp(1.75rem, 4vh, 3rem);
}

.tracking-shell {
    display: grid;
    width: min(100%, 72rem);
    gap: clamp(1rem, 3vw, 2.25rem);
}
.tracking-shell .delixie-section-title { font-size: clamp(2.25rem, 4.25vw, 3.6rem); }
.tracking-shell .about-description { margin-top: .75rem; font-size: 1rem; line-height: 1.55; }
.tracking-shell .tracking-layout { margin-top: 1rem; }
.tracking-shell :deep(.landing-track-inputs > div) { min-inline-size: 0; }
.tracking-shell :deep(.landing-track-inputs > button) { padding-inline: 1rem; white-space: normal; }
.tracking-preview {
    align-self: end;
    display: grid;
    gap: .9rem;
    border: 1px solid #35313f;
    border-radius: 1.5rem;
    padding: clamp(1rem, 2vw, 1.5rem);
    background: radial-gradient(ellipse at top right, #302438 0%, #1c202b 65%);
    color: #f8f7f4;
}

.tracking-preview h3 {
    font-family: Georgia, "Times New Roman", serif;
    font-size: clamp(1.35rem, 2vw, 1.8rem);
    line-height: 1.15;
}

.tracking-preview-list { display: grid; gap: .65rem; }

.tracking-preview-list li {
    display: grid;
    grid-template-columns: 2rem minmax(0, 1fr);
    gap: .6rem;
    align-items: start;
}

.tracking-preview-icon {
    display: grid;
    aspect-ratio: 1;
    place-items: center;
    border: 1px solid #ed8ab24d;
    border-radius: .7rem;
    background: #ed8ab219;
    color: #ffc1dc;
}

.tracking-preview-detail {
    margin-top: .15rem;
    color: #cbc8d5;
    font-size: .875rem;
    line-height: 1.55;
}

.tracking-preview-link {
    display: flex;
    min-height: 2.75rem;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    border-top: 1px solid #ffffff26;
    color: #ffc1dc;
    font-size: .875rem;
    font-weight: 650;
}

@media (min-width: 56rem) {
    .tracking-shell--preview {
        grid-template-columns: minmax(0, 1.65fr) minmax(16rem, 1fr);
        align-items: start;
    }
}
</style>
