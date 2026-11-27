<script setup>
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import CargoTransportBg from '@/Components/CargoTransportBg.vue';
</script>

<template>
    <div class="min-h-screen bg-white text-[#F0F5F7] flex flex-col justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden selection:bg-[#7394AC] selection:text-white">
        <!-- New Crisp Vector Transport Cargo Background (Facing Left, Mathematically Sharp) -->
        <CargoTransportBg />

        <DynamicIslandToast />

        <slot />
    </div>
</template>
