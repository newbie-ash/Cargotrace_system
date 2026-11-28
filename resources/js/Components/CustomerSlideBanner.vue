<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const activeSlide = ref(0);
const isPaused = ref(false);
let slideTimer = null;

const slides = [
    {
        id: 1,
        title: 'Shipping Industry & Multimodal Transport',
        image: '/images/banners/banner_1_multimodal.png',
        alt: 'Shipping Industry Presentation - Multimodal Logistics',
        targetAction: 'scroll_shipments',
    },
    {
        id: 2,
        title: 'Our Fleet — Welcome to the Future!',
        image: '/images/banners/banner_2_fleet.png',
        alt: 'Our Fleet - Smart Container Vessels & Satellite AIS',
        targetAction: 'scroll_map',
    },
    {
        id: 3,
        title: 'Automated Global Hubs & Berth Telemetry',
        image: '/images/banners/banner_3_terminal.png',
        alt: 'Automated Global Hubs - Smart Port Terminals',
        targetAction: 'scroll_map',
    },
    {
        id: 4,
        title: 'Eco-Efficient Green Shipping & Decarbonization',
        image: '/images/banners/banner_4_eco.png',
        alt: 'Eco-Efficient Green Shipping - Decarbonization',
        targetHref: '/calculator',
    },
];

const nextSlide = () => {
    activeSlide.value = (activeSlide.value + 1) % slides.length;
};

const prevSlide = () => {
    activeSlide.value = (activeSlide.value - 1 + slides.length) % slides.length;
};

const goToSlide = (idx) => {
    activeSlide.value = idx;
};

const startTimer = () => {
    stopTimer();
    slideTimer = setInterval(() => {
        if (!isPaused.value) {
            nextSlide();
        }
    }, 5500);
};

const stopTimer = () => {
    if (slideTimer) {
        clearInterval(slideTimer);
        slideTimer = null;
    }
};

const handleBannerClick = () => {
    const current = slides[activeSlide.value];
    if (current.targetHref) {
        window.location.href = current.targetHref;
    } else if (current.targetAction === 'scroll_map') {
        const mapEl = document.querySelector('.leaflet-container');
        if (mapEl) {
            mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    } else if (current.targetAction === 'scroll_shipments') {
        const gridEl = document.querySelector('#shipment-card-grid');
        if (gridEl) {
            gridEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
};

onMounted(() => {
    startTimer();
});

onUnmounted(() => {
    stopTimer();
});
</script>

<template>
    <div
        role="region"
        aria-roledescription="carousel"
        aria-label="Delixie Maritime Presentation Banners"
        class="relative w-full rounded-2xl overflow-hidden border border-[#B8D0DE]/20 shadow-xs bg-[#101820] group select-none transition-all duration-300"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
    >
        <!-- Slide Stage Area (Full-Width Responsive 3:1 Ultrawide Frame) -->
        <div
            class="relative w-full aspect-[16/7] sm:aspect-[21/8] md:aspect-[3/1] max-h-[380px] flex items-center justify-center overflow-hidden cursor-pointer"
            @click="handleBannerClick"
            :title="slides[activeSlide].title"
        >
            <transition-group name="slide-fade">
                <div
                    v-for="(slide, idx) in slides"
                    v-show="activeSlide === idx"
                    :key="slide.id"
                    class="absolute inset-0 w-full h-full"
                >
                    <!-- Full-Width Presentation Slide Canvas (Edge-to-Edge Cover) -->
                    <img
                        :src="slide.image"
                        :alt="slide.alt"
                        class="w-full h-full object-cover object-center select-none block"
                        :loading="idx === 0 ? 'eager' : 'lazy'"
                        decoding="async"
                    />
                </div>
            </transition-group>

            <!-- Floating Navigation Chevrons (Left / Right) -->
            <button
                type="button"
                @click.stop="prevSlide"
                class="absolute left-2.5 sm:left-4 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-[#101820]/60 hover:bg-[#101820]/90 text-white/80 hover:text-white border border-white/20 backdrop-blur-md flex items-center justify-center transition opacity-80 group-hover:opacity-100 shadow-md cursor-pointer hover:scale-105"
                title="Slide Sebelumnya"
                aria-label="Slide Sebelumnya"
            >
                <i class="bi bi-chevron-left text-xs sm:text-sm"></i>
            </button>

            <button
                type="button"
                @click.stop="nextSlide"
                class="absolute right-2.5 sm:right-4 top-1/2 -translate-y-1/2 z-20 w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-[#101820]/60 hover:bg-[#101820]/90 text-white/80 hover:text-white border border-white/20 backdrop-blur-md flex items-center justify-center transition opacity-80 group-hover:opacity-100 shadow-md cursor-pointer hover:scale-105"
                title="Slide Berikutnya"
                aria-label="Slide Berikutnya"
            >
                <i class="bi bi-chevron-right text-xs sm:text-sm"></i>
            </button>

            <!-- Bottom Slide Indicators (Dots & Expanding Bar) -->
            <div
                class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#101820]/75 backdrop-blur-md border border-white/15 shadow-xs"
                @click.stop
            >
                <button
                    v-for="(slide, idx) in slides"
                    :key="slide.id"
                    type="button"
                    @click="goToSlide(idx)"
                    :class="[
                        'h-1.5 rounded-full transition-all duration-300 cursor-pointer',
                        activeSlide === idx
                            ? 'w-6 bg-[#F43F5E] shadow-xs'
                            : 'w-2 bg-white/40 hover:bg-white/70'
                    ]"
                    :title="`Slide ${idx + 1}: ${slide.title}`"
                    :aria-label="`Menuju Slide ${idx + 1}`"
                ></button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.slide-fade-enter-active,
.slide-fade-leave-active {
    transition: opacity 0.4s ease, transform 0.4s ease;
}

.slide-fade-enter-from {
    opacity: 0;
    transform: scale(0.99);
}

.slide-fade-leave-to {
    opacity: 0;
    transform: scale(1.01);
}
</style>