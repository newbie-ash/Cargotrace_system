<script setup>
import { computed, defineAsyncComponent, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import NavbarPill from '@/Components/Landing/NavbarPill.vue';
import HeroSection from '@/Components/Landing/HeroSection.vue';
import FloatingUtilityWidget from '@/Components/Landing/FloatingUtilityWidget.vue';
import FooterSection from '@/Components/Landing/FooterSection.vue';

const HubNetwork = defineAsyncComponent(() => import('@/Components/Landing/HubNetwork.vue'));
const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

defineProps({
    carriers: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const utilityRef = ref(null);

const scrollToUtility = (tab) => {
    utilityRef.value?.setActiveTab(tab);
    document.getElementById('utility-hub')?.scrollIntoView({ block: 'start' });
};
</script>

<template>
    <Head title="Delixie — Pelacakan Kargo" />

    <div class="min-h-screen bg-[#101820] text-[#F0F5F7]">
        <NavbarPill :auth-user="authUser" @scroll-to="scrollToUtility" />
        <main>
            <HeroSection @scroll-to-track="scrollToUtility('track')" />
            <FloatingUtilityWidget ref="utilityRef" :locations="locations" />
            <HubNetwork :carriers="carriers" :locations="locations" />
        </main>
        <FooterSection @scroll-to="scrollToUtility" />
        <DraggableAiCopilot />
    </div>
</template>
