<script setup>
import { ref } from 'vue';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import TelemetryWaveBg from '@/Components/TelemetryWaveBg.vue';
import { useStaggerEntrance } from '@/Composables/useGsapMotion';

const guestSlotRef = ref(null);
useStaggerEntrance(guestSlotRef, '.grid > div', { y: 14, stagger: 0.08, duration: 0.45 });
</script>

<template>
    <div class="min-h-screen bg-[#101820] text-[#F0F5F7] flex flex-col justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden selection:bg-[#F43F5E] selection:text-white">
        <TelemetryWaveBg variant="auth" :fixed="true" />

        <DynamicIslandToast />

        <div ref="guestSlotRef" class="relative z-10 w-full">
            <slot />
        </div>
    </div>
</template>
