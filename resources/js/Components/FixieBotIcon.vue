<script setup>
defineProps({
    sizeClass: {
        type: String,
        default: 'w-7 h-7',
    },
    inverse: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <svg
        :class="[sizeClass, 'shrink-0']"
        viewBox="0 0 32 32"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
    >
        <!-- Antenna stem & glowing Magenta signal orb -->
        <path
            d="M16 7.5V4.5"
            :stroke="inverse ? '#ffffff' : '#4a4640'"
            stroke-width="2"
            stroke-linecap="round"
            class="transition-colors"
        />
        <circle cx="16" cy="3.5" r="2.2" :fill="inverse ? '#ffd6eb' : '#e6007a'" />

        <!-- Side communication pods -->
        <rect x="2.5" y="13.5" width="3" height="7" rx="1.5" :fill="inverse ? '#ffd6eb' : '#e6007a'" />
        <rect x="26.5" y="13.5" width="3" height="7" rx="1.5" :fill="inverse ? '#ffd6eb' : '#e6007a'" />

        <!-- Bot head shell -->
        <rect
            x="5.5"
            y="8"
            width="21"
            height="18"
            rx="7"
            :fill="inverse ? '#ffffff' : '#4a4640'"
        />

        <!-- Inner visor screen -->
        <rect
            x="8.5"
            y="11.5"
            width="15"
            height="10.5"
            rx="4"
            :fill="inverse ? '#2b1b26' : '#1c1c1e'"
        />

        <!-- Friendly expressive eyes -->
        <rect x="11.5" y="14.2" width="2.6" height="3.6" rx="1.3" fill="#ff5ca8" />
        <rect x="17.9" y="14.2" width="2.6" height="3.6" rx="1.3" fill="#ff5ca8" />

        <!-- Cheerful micro-smile -->
        <path
            d="M13.8 19.6C14.4 20.3 15.2 20.6 16 20.6C16.8 20.6 17.6 20.3 18.2 19.6"
            stroke="#eeebe3"
            stroke-width="1.4"
            stroke-linecap="round"
        />
    </svg>
</template>
