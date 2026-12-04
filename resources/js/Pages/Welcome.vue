<script setup>
import { computed, defineAsyncComponent, nextTick, onMounted, onUnmounted, ref, shallowRef, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import NavbarPill from '@/Components/Landing/NavbarPill.vue';
import HeroSection from '@/Components/Landing/HeroSection.vue';
import HubDirectory from '@/Components/Landing/HubDirectory.vue';
import FloatingUtilityWidget from '@/Components/Landing/FloatingUtilityWidget.vue';
import FooterSection from '@/Components/Landing/FooterSection.vue';
import LandingServices from '@/Components/Landing/LandingServices.vue';
import LandingTransport from '@/Components/Landing/LandingTransport.vue';
import { shipmentRoute } from '@/Utils/publicShipmentRoute';
import { useI18n } from '@/Utils/i18n';
import '../../css/delixie-landing.css';

const HubNetwork = defineAsyncComponent(() => import('@/Components/Landing/HubNetwork.vue'));
const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const props = defineProps({
    locations: { type: Array, default: () => [] },
});

const { t } = useI18n();
const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const accountHref = computed(() => authUser.value ? '/dashboard' : '/login');
const utilityRef = ref(null);
const trackingSection = ref(null);
const networkSection = ref(null);
const hubMapSlot = ref(null);
const hubMapReady = ref(false);
const activeTool = ref('track');
let hubMapObserver;
const shipment = ref(null);
const countries = computed(() => new Set(props.locations.map(({ country }) => country).filter(Boolean)).size);
const routeInput = computed(() => {
    if (!shipment.value) return '';
    const { shipment_number, origin, destination, carrier } = shipment.value;
    return JSON.stringify([shipment_number, origin?.code, origin?.longitude, origin?.latitude,
        destination?.code, destination?.longitude, destination?.latitude, carrier?.transport_mode]);
});
const route = shallowRef(null);
watch(routeInput, () => {
    route.value = shipmentRoute(shipment.value);
});

const scrollToUtility = async (tab) => {
    const opensHubDirectory = tab === 'hubs';
    if (!opensHubDirectory) utilityRef.value?.setActiveTab(tab);

    await nextTick();
    const target = { track: 'tracking-main-input', tariff: 'origin-select', hubs: 'hub-search' }[tab];
    document.getElementById(target)?.focus({ preventScroll: true });
    const section = opensHubDirectory ? networkSection.value : trackingSection.value;
    section?.scrollIntoView({ block: 'start' });
};

onMounted(() => {
    const { hash, search } = window.location;
    const params = new URLSearchParams(search);
    const section = hash
        ? document.getElementById(hash.slice(1))
        : (params.get('track') || params.get('number')) && trackingSection.value;
    if (section?.classList.contains('landing-section')) section.scrollIntoView({ block: 'start' });

    if (!('IntersectionObserver' in window)) {
        hubMapReady.value = true;
        return;
    }

    hubMapObserver = new window.IntersectionObserver((entries, observer) => {
        if (entries.some(({ isIntersecting }) => isIntersecting)) {
            hubMapReady.value = true;
            observer.disconnect();
        }
    }, { rootMargin: '240px' });
    hubMapObserver.observe(hubMapSlot.value);
});

onUnmounted(() => hubMapObserver?.disconnect());
</script>

<template>
    <Head title="Delixie - Pelacakan Kargo" />

    <div class="delixie-landing min-h-screen">
        <NavbarPill :account-href="accountHref" @scroll-to="scrollToUtility" />
        <main class="landing-contents">
            <HeroSection @scroll-to-track="scrollToUtility('track')" />
            <section id="tentang" class="about-section landing-section" aria-labelledby="delixie-intro-title">
                <div class="about-backdrop" aria-hidden="true">
                    <img src="/images/delixie-hero/sunset-port.webp" alt="" width="1599" height="900" loading="lazy" decoding="async" />
                </div>
                <div class="landing-frame about-intro">
                    <h2 id="delixie-intro-title" class="delixie-section-title">{{ t('landing.about_title') }}</h2>
                    <p class="about-description">{{ t('landing.about_description') }}</p>
                </div>
            </section>
            <LandingServices class="landing-section" @open-utility="scrollToUtility" />
            <LandingTransport class="landing-section" @track="scrollToUtility('track')" />
            <section id="bento" ref="networkSection" class="network-section landing-section" aria-labelledby="network-heading">
                <div class="landing-frame network-layout">
                    <div class="min-w-0">
                        <h2 id="network-heading" class="delixie-section-title">{{ t('nav.hub_network') }}</h2>
                        <p class="network-description">{{ t('landing.network_description') }}</p>
                        <HubDirectory :locations="locations" />
                        <dl class="network-stats">
                            <div v-if="locations.length"><dt>{{ t('landing.hubs_registered') }}</dt><dd>{{ locations.length }}</dd></div>
                            <div v-if="countries"><dt>{{ t('landing.countries') }}</dt><dd>{{ countries }}</dd></div>
                            <div><dt>{{ t('landing.modes') }}</dt><dd>3</dd></div>
                        </dl>
                    </div>
                    <div ref="hubMapSlot" class="map-slot">
                        <HubNetwork v-if="hubMapReady" :locations="locations" />
                    </div>
                </div>
            </section>
            <section id="lacak" ref="trackingSection" class="tracking-section landing-section" aria-labelledby="tracking-heading">
                <div class="landing-frame">
                    <h2 id="tracking-heading" class="delixie-section-title">
                        {{ t(activeTool === 'tariff' ? 'nav.tariff_calculator' : 'hero.cta_track') }}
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
                            <p v-if="activeTool === 'track' && shipment && !route" class="tracking-caption" role="status">
                                {{ t('landing.route_missing') }}
                            </p>
                        </div>
                        <div v-if="route && activeTool === 'track'" class="min-w-0">
                            <div class="map-slot">
                                <HubNetwork :locations="locations" :route="route" />
                            </div>
                            <p class="tracking-caption" role="status">{{ t('landing.route_caption') }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </main>
        <FooterSection @scroll-to="scrollToUtility" />
        <DraggableAiCopilot />
    </div>
</template>

<style scoped>
.landing-contents > .landing-section {
    --pill-clearance: calc(max(1rem, env(safe-area-inset-top)) + 3.125rem);
    box-sizing: border-box;
    min-block-size: 100vh;
    min-block-size: 100dvh;
    padding-block: calc(var(--pill-clearance) + clamp(1rem, 2.25vw, 2rem)) clamp(2rem, 5vw, 4rem);
    scroll-margin-block-start: 0;
}

.landing-section > .network-layout {
    align-items: start;
}

.about-section {
    position: relative;
    isolation: isolate;
    background: #19171d;
    color: #fff;
}

.about-backdrop {
    position: absolute;
    z-index: -1;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
}

.about-backdrop img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 62% center;
}

.about-backdrop::after {
    position: absolute;
    inset: 0;
    content: "";
    background:
        linear-gradient(90deg, rgb(18 16 22 / .86), rgb(18 16 22 / .56) 51%, rgb(18 16 22 / .13) 100%),
        linear-gradient(0deg, rgb(18 16 22 / .34), transparent 55%);
}

.about-intro h2 { max-width: 16ch; text-wrap: balance; }
.about-intro .about-description { color: #f4eef2; }

@media (max-width: 48rem) {
    .about-backdrop::after {
        background: linear-gradient(180deg, rgb(18 16 22 / .82), rgb(18 16 22 / .65) 50%, rgb(18 16 22 / .26));
    }
}

.tracking-section {
    background: #f0eeed;
}

.tracking-layout {
    display: grid;
    align-items: start;
    gap: clamp(1rem, 3vw, 2.5rem);
    margin-top: 1.4rem;
}

.tracking-layout :deep(.tracking-wrap) { margin-top: 0; }
.tracking-caption { margin-top: .65rem; color: var(--landing-muted); font-size: .875rem; }

.map-slot {
    min-width: 0;
    aspect-ratio: 1.3;
    border-radius: 1.7rem;
    background: #080d19;
}

@media (min-width: 56rem) {
    .tracking-layout--with-map {
        grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
    }
}

@media (max-width: 28rem) {
    .map-slot { aspect-ratio: .99; }
}
</style>
