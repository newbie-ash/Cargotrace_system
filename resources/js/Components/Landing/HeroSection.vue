<script setup>
import { defineAsyncComponent } from 'vue';

const HeroGlobe3D = defineAsyncComponent(() =>
    import('@/Components/Landing/HeroGlobe3D.vue')
);

defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
});

defineEmits(['scrollToTrack']);
</script>

<template>
    <section
        aria-label="Hero Section Delixie"
        class="relative min-h-[85vh] lg:min-h-[90vh] overflow-hidden bg-[#101820] text-[#F0F5F7] pt-28 sm:pt-36 pb-16 sm:pb-24 px-4 sm:px-8 lg:px-16 flex flex-col justify-center"
    >
        <!-- Subtle Background Glow -->
        <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[400px] rounded-full bg-gradient-to-b from-[#7394AC]/10 to-transparent blur-[100px]"></div>
            <div class="absolute top-1/3 right-10 w-[450px] h-[450px] rounded-full bg-[#354B60]/20 blur-[120px]"></div>

            <!-- Crisp Hairline Grid -->
            <svg class="absolute inset-0 w-full h-full opacity-40" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="hero-dot-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                        <circle cx="20" cy="20" r="0.75" fill="rgba(184, 208, 222, 0.12)" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#hero-dot-grid)" />
            </svg>
        </div>

        <!-- Main Content Grid -->
        <div class="max-w-6xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center relative z-10">
            <!-- Left Column: Typography & CTAs (Apple / Brickwise style) -->
            <div class="lg:col-span-7 flex flex-col justify-center space-y-6">
                <!-- Top Badge Pill -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#354B60] border border-[#B8D0DE]/20 shadow-sm w-fit">
                    <span class="w-2 h-2 rounded-full bg-[#7394AC] animate-pulse"></span>
                    <span class="text-xs font-semibold text-[#F0F5F7] tracking-tight">CargoTrace 2.0 &bull; Global Shipment Visibility</span>
                </div>

                <!-- Headline -->
                <h1 class="text-4xl sm:text-5xl lg:text-[62px] font-semibold tracking-tight leading-[1.08] text-[#F0F5F7]">
                    Global Logistics.
                    <span class="block font-semibold text-[#B8D0DE]">
                        Tracked in Real-Time.
                    </span>
                </h1>

                <!-- Sub-Headline -->
                <p class="text-base sm:text-lg text-[#B8D0DE] font-normal leading-relaxed max-w-xl">
                    Pantau pergerakan armada laut, udara, dan darat dengan akurasi telemetri geospasial tinggi, perhitungan estimasi tiba cerdas, dan e-Bill of Lading digital.
                </p>

                <!-- Action Button Group -->
                <div class="pt-2 flex flex-wrap items-center gap-4">
                    <button
                        type="button"
                        @click="$emit('scrollToTrack')"
                        class="px-8 py-3.5 rounded-full bg-[#7394AC] hover:bg-[#5C7D95] text-[#F0F5F7] font-medium text-sm transition-all duration-200 shadow-sm hover:scale-[1.02] active:scale-95 flex items-center justify-center gap-2.5 cursor-pointer"
                    >
                        <span>Lacak Pengiriman Sekarang</span>
                        <i class="bi bi-arrow-right text-xs" aria-hidden="true"></i>
                    </button>

                    <a
                        href="#bento"
                        class="px-6 py-3.5 rounded-full bg-white hover:bg-[#101820]/40 border border-[#B8D0DE]/20/90 text-[#F0F5F7] font-medium text-sm transition-all duration-200 shadow-2xs hover:border-[#B8D0DE]/35 flex items-center gap-2"
                    >
                        <span>Pelajari Fitur</span>
                    </a>
                </div>
            </div>

            <!-- Right Column: Interactive 3D Globe with Minimal Telemetry Card -->
            <div class="lg:col-span-5 relative flex flex-col items-center justify-center min-h-[340px] sm:min-h-[420px]">
                <div class="relative w-full max-w-md">
                    <!-- 3D Globe Canvas -->
                    <div class="relative flex items-center justify-center">
                        <HeroGlobe3D :locations="locations" />
                    </div>

                    <!-- Clean Floating Telemetry Badge (Brickwise style) -->
                    <div class="relative z-20 mt-3 sm:mt-0 sm:absolute -bottom-2 right-2 bg-white border border-[#B8D0DE]/20/90 rounded-2xl p-4 shadow-md w-full max-w-xs mx-auto text-[#F0F5F7]">
                        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-[#B8D0DE]/15">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span class="text-xs font-semibold text-[#F0F5F7]">Rute Pelayaran Aktif</span>
                            </div>
                            <span class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                21.4 KTS
                            </span>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="text-[10px] text-[#B8D0DE] font-medium block">KORIDOR UTAMA</span>
                                <strong class="font-mono text-[#F0F5F7] text-xs">IDJKT &rarr; NLRTM</strong>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-[#B8D0DE] font-medium block">ESTIMASI TIBA</span>
                                <span class="text-xs font-medium text-emerald-700">Tepat Waktu</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
