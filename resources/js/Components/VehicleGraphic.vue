<script setup>
import { computed } from 'vue';

const props = defineProps({
    mode: {
        type: String,
        default: 'SEA',
    },
    className: {
        type: String,
        default: 'w-full h-auto',
    },
});

const normalizedMode = computed(() => {
    const m = (props.mode || '').toUpperCase();
    if (m.includes('AIR') || m.includes('PLANE')) return 'AIR';
    if (m.includes('LAND') || m.includes('TRUCK') || m.includes('ROAD')) return 'LAND';
    return 'SEA';
});

const vehicleAsset = computed(() => {
    switch (normalizedMode.value) {
        case 'AIR':
            return {
                src: '/images/delixie-fleet/plane.png',
                alt: 'Cargo Aircraft',
                shadowClass: 'via-workspace-ink/25',
            };
        case 'LAND':
            return {
                src: '/images/delixie-fleet/truck.png',
                alt: 'Cargo Truck',
                shadowClass: 'via-workspace-ink/30',
            };
        default:
            return {
                src: '/images/delixie-fleet/ship.png',
                alt: 'Container Vessel',
                shadowClass: 'via-workspace-ink/25',
            };
    }
});
</script>

<template>
    <div :class="['relative flex items-center justify-center select-none overflow-visible', className]">
        <div class="w-full h-full flex flex-col items-center justify-center py-1 px-2 group relative">
            <img
                :src="vehicleAsset.src"
                :alt="vehicleAsset.alt"
                class="w-full max-h-24 sm:max-h-28 object-contain drop-shadow-md transition-transform duration-300 group-hover:scale-[1.03]"
                loading="lazy"
                decoding="async"
            />
            <div
                class="w-4/5 h-1.5 bg-gradient-to-r from-transparent to-transparent rounded-full blur-[1px] -mt-1 pointer-events-none"
                :class="vehicleAsset.shadowClass"
            ></div>
        </div>
    </div>
</template>
