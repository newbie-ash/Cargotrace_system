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
    accent: {
        type: Boolean,
        default: false,
    },
    silhouette: {
        type: Boolean,
        default: false,
    },
});

const uid = useId();
const gradId = `delixie-wing-${uid}`;
</script>

<template>
    <span class="inline-flex items-center gap-2.5 select-none">
        <!-- The Aero-Maritime Monogram (Letter D + Air Wing + Cargo Jet + Sea Hull + Wake) -->
        <!-- Harmonized with Warm Paper Editorial Palette: Ink (#4a4640), Paper (#eeebe3), Greige (#cfc8be), Taupe (#9e9589) -->
        <svg
            :class="[
                sizeClass,
                'shrink-0',
                silhouette
                    ? ''
                    : 'drop-shadow-[0_2px_6px_rgba(74,70,64,0.22)] transition-transform duration-200 group-hover:scale-105',
            ]"
            viewBox="0 0 100 100"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <defs>
                <!-- Warm Greige-Taupe or Brand Magenta Gradient for Upper Aero Wing -->
                <linearGradient v-if="!silhouette" :id="gradId" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" :stop-color="accent ? '#e6007a' : '#cfc8be'" />
                    <stop offset="100%" :stop-color="accent ? '#ff4da6' : '#9e9589'" />
                </linearGradient>
            </defs>

            <!-- Upper Aero D Arc -->
            <path
                d="M 18 16 H 48 C 70 16 83 28 84 44 L 58 44 L 34 32 V 56 L 18 62 V 16 Z"
                :fill="silhouette ? 'currentColor' : `url(#${gradId})`"
            />

            <!-- Airplane Silhouette Cutting Horizon -->
            <path
                d="M 48 44 L 88 37 L 78 46 L 56 49 Z"
                :fill="silhouette ? 'currentColor' : '#eeebe3'"
            />

            <!-- Lower Maritime Hull forming base of D -->
            <path
                d="M 18 68 L 34 62 V 68 H 52 C 66 68 74 62 79 54 L 84 54 C 81 74 66 84 46 84 H 18 V 68 Z"
                :fill="silhouette ? 'currentColor' : '#eeebe3'"
            />

            <!-- Sea Wake Accent Line -->
            <path
                d="M 24 76 H 52 C 62 76 69 72 73 66"
                :stroke="silhouette ? 'currentColor' : (accent ? '#e6007a' : '#cfc8be')"
                :stroke-opacity="silhouette ? '0.75' : '1'"
                stroke-width="3.5"
                stroke-linecap="round"
            />
        </svg>

        <span v-if="showWordmark" :class="wordmarkClass">
            {{ wordmarkText }}
        </span>
    </span>
</template>
