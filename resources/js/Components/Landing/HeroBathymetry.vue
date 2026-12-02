<script setup>
// Decorative contours evoke an ocean chart; they do not represent measured depths.
const contours = Array.from({ length: 16 }, (_, index) => {
    const y = 120 + index * 51;
    const bend = index * 8;
    return `M 440 ${y} C 630 ${y - 95 + bend}, 720 ${y + 60}, 870 ${y - 20} S 1120 ${y - 85}, 1240 ${y + 18} S 1410 ${y + 40}, 1600 ${y - 28}`;
});
</script>

<template>
    <div aria-hidden="true" class="absolute inset-0 pointer-events-none overflow-hidden">
        <svg class="h-full w-full opacity-65" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none">
            <defs>
                <linearGradient id="bathymetry-fade" x1="0" x2="1">
                    <stop offset="0" stop-color="#38BDF8" stop-opacity="0" />
                    <stop offset="0.45" stop-color="#38BDF8" stop-opacity="0.12" />
                    <stop offset="1" stop-color="#B8D0DE" stop-opacity="0.26" />
                </linearGradient>
            </defs>
            <path v-for="(path, index) in contours" :key="index" :d="path" stroke="url(#bathymetry-fade)" stroke-width="1" />
            <path d="M 880 740 Q 1080 465 1420 195" stroke="#B8D0DE" stroke-opacity="0.12" stroke-dasharray="3 10" />
            <circle cx="880" cy="740" r="3" fill="#F43F5E" opacity="0.55" />
            <circle cx="1420" cy="195" r="3" fill="#F43F5E" opacity="0.55" />
        </svg>
    </div>
</template>
