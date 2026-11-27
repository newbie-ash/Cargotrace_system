<script setup>
import { useId } from 'vue';

defineProps({
    sizeClass: {
        type: String,
        default: 'w-7 h-7',
    },
    showWordmark: {
        type: Boolean,
        default: true,
    },
    wordmarkClass: {
        type: String,
        default: 'text-lg font-extrabold tracking-tight text-[#F0F5F7]',
    },
    wordmarkText: {
        type: String,
        default: 'Delixie',
    },
});

const uid = useId();
const gradId = `delixie-wing-${uid}`;
</script>

<template>
    <span class="inline-flex items-center gap-2.5 select-none">
        <!-- The Aero-Maritime Monogram (Letter D + Air Wing + Cargo Jet + Sea Hull + Wake) -->
        <!-- Harmonized with Brand Palette: Deep Teal (#101820), Bone (#F0F5F7), Magenta (#7394AC) -->
        <svg
            :class="[sizeClass, 'shrink-0 drop-shadow-[0_2px_8px_rgba(115,148,172,0.25)] transition-transform duration-200 group-hover:scale-105']"
            viewBox="0 0 100 100"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <defs>
                <!-- Magenta Brand Accent Gradient for Upper Aero Wing -->
                <linearGradient :id="gradId" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#7394AC" />
                    <stop offset="100%" stop-color="#B8D0DE" />
                </linearGradient>
            </defs>

            <!-- Upper Aero D Arc (Magenta Cargo Wing Slice) -->
            <path
                d="M 18 16 H 48 C 70 16 83 28 84 44 L 58 44 L 34 32 V 56 L 18 62 V 16 Z"
                :fill="`url(#${gradId})`"
            />

            <!-- Airplane Silhouette Cutting Horizon (Bone Accent) -->
            <path
                d="M 48 44 L 88 37 L 78 46 L 56 49 Z"
                fill="#F0F5F7"
            />

            <!-- Lower Maritime Hull forming base of D (Warm Bone) -->
            <path
                d="M 18 68 L 34 62 V 68 H 52 C 66 68 74 62 79 54 L 84 54 C 81 74 66 84 46 84 H 18 V 68 Z"
                fill="#F0F5F7"
            />

            <!-- Sea Wake Accent Line (Magenta Flow Line) -->
            <path
                d="M 24 76 H 52 C 62 76 69 72 73 66"
                stroke="#7394AC"
                stroke-width="3.5"
                stroke-linecap="round"
            />
        </svg>

        <span v-if="showWordmark" :class="wordmarkClass">
            {{ wordmarkText }}
        </span>
    </span>
</template>
