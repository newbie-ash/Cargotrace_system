<script setup>
import { ref } from 'vue';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import TelemetryWaveBg from '@/Components/TelemetryWaveBg.vue';
import { usePageEntrance } from '@/Composables/useGsapMotion';

const guestSlotRef = ref(null);
usePageEntrance(guestSlotRef, { splitColumns: true });
</script>

<template>
    <div class="min-h-screen bg-[#101820] text-[#F0F5F7] flex flex-col justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8 relative selection:bg-[#F43F5E] selection:text-white">
        <TelemetryWaveBg variant="landing" :fixed="true" />

        <DynamicIslandToast />

        <div ref="guestSlotRef" class="relative z-10 w-full">
            <slot />
        </div>
    </div>
</template>
