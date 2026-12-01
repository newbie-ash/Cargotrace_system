<script setup>
import { ref, computed, defineAsyncComponent } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import NavbarPill from '@/Components/Landing/NavbarPill.vue';
import HeroSection from '@/Components/Landing/HeroSection.vue';
import HeroFleetShowcase from '@/Components/Landing/HeroFleetShowcase.vue';
import MaritimeTicker from '@/Components/Landing/MaritimeTicker.vue';
import FloatingUtilityWidget from '@/Components/Landing/FloatingUtilityWidget.vue';
import AsymmetricBentoGrid from '@/Components/Landing/AsymmetricBentoGrid.vue';
import FooterSection from '@/Components/Landing/FooterSection.vue';
import TelemetryWaveBg from '@/Components/TelemetryWaveBg.vue';
import { useStaggerEntrance, useScrollReveal } from '@/Composables/useGsapMotion';

const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const pageRoot = ref(null);
useStaggerEntrance(pageRoot, '.gsap-hero', { y: 14, stagger: 0.06, duration: 0.48 });
useScrollReveal(pageRoot, '.gsap-section', { y: 18, duration: 0.5 });
useScrollReveal(pageRoot, '.gsap-bento-card', { y: 16, duration: 0.44, staggerEach: 0.08, groupSize: 3 });

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    carriers: {
        type: Array,
        default: () => [],
    },
    locations: {
        type: Array,
        default: () => [],
    },
    tariffs: {
        type: Array,
        default: () => [],
    },
    sampleShipments: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const utilityRef = ref(null);

const scrollToUtility = (tab = 'track') => {
    if (utilityRef.value) {
        utilityRef.value.setActiveTab(tab);
    }
    const el = document.getElementById('utility-hub');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

const handleFixieTrack = (code) => {
    scrollToUtility('track');
    setTimeout(() => {
        if (utilityRef.value) {
            utilityRef.value.triggerTrack(code);
        }
    }, 350);
};
</script>

<template>
    <Head title="Delixie - Global Shipment Visibility & Real-Time Logistics Platform" />

    <div ref="pageRoot" class="min-h-screen font-sans bg-[#101820] text-[#F0F5F7] selection:bg-[#F43F5E] selection:text-white overflow-x-hidden relative">
        <TelemetryWaveBg variant="landing" :fixed="true" />
        <!-- 1. Floating Pill Navbar -->
        <NavbarPill :auth-user="authUser" @scroll-to="scrollToUtility" />

        <!-- 2. Section 1: Hero Section + Subtle Cargo Silhouettes -->
        <HeroSection :locations="locations" @scroll-to-track="scrollToUtility('track')" />

        <!-- 2a. Multimodal Fleet Showcase (Sea / Air / Land) -->
        <div class="gsap-section">
            <HeroFleetShowcase
                :carriers="carriers"
                :locations="locations"
                @scroll-to-tariff="scrollToUtility('tariff')"
                @scroll-to-track="scrollToUtility('track')"
            />
        </div>

        <!-- 2b. Maritime Bottleneck Live Ticker Strip -->
        <div class="gsap-section">
            <MaritimeTicker />
        </div>

        <!-- 3. Section 2: Centered Tracking Command Bar & Key Stats Strip -->
        <div class="gsap-section">
            <FloatingUtilityWidget
                ref="utilityRef"
                :locations="locations"
                :sample-shipments="sampleShipments"
                :stats="stats"
            />
        </div>

        <!-- 4. Section 3: Global Route Spotlight & Section 4: 3-Column Equal Capability Strip -->
        <AsymmetricBentoGrid :carriers="carriers" :locations="locations" :stats="stats" />

        <!-- 5. Section 5: Minimalist Single-Row Footer -->
        <FooterSection :auth-user="authUser" />

        <!-- 6. Interactive Draggable AI Copilot Fixie (Google Gemini Powered) -->
        <DraggableAiCopilot :sample-shipments="sampleShipments" />
    </div>
</template>
