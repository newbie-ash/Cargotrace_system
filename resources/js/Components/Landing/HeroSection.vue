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
        class="relative min-h-[88vh] lg:min-h-[92vh] overflow-hidden bg-[#012B23] text-[#FAEFDB] pt-32 pb-20 sm:pb-24 px-6 sm:px-12 lg:px-16 flex flex-col justify-center"
    >
        <!-- Background Layer: 4K Cargo Silhouette with Liquid Glass Diffusion -->
        <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
            <!-- 1. 4K Transport Cargo Silhouette (Airplane, Ship, Truck & Cranes) -->
            <picture class="absolute inset-0 w-full h-full">
                <source srcset="/images/landing-silhouette-bg.webp" type="image/webp" />
                <img
                    src="/images/landing-silhouette-bg.jpg"
                    alt="Delixie Global Cargo Logistics Silhouette"
                    class="w-full h-full object-cover object-[72%_center] sm:object-right-bottom opacity-95 brightness-110 contrast-105 scale-[1.01]"
                />
            </picture>

            <!-- 2. LIQUID GLASS DIFFUSION & OPTICAL REFRACTION VEIL -->
            <!-- Soft micro-blur dissolves compression noise, rendering smooth liquid glass luminescence -->
            <div class="absolute inset-0 backdrop-blur-[1px] bg-[#012B23]/10"></div>

            <!-- 3. Multi-Stop Directional Liquid Glass Gradients -->
            <!-- Left-side deep gradient protects typography legibility (WCAG AAA) while right-side remains luminous -->
            <div class="absolute inset-0 bg-gradient-to-r from-[#012B23] via-[#012B23]/80 via-40% to-transparent"></div>
            <!-- Top & bottom vignette for seamless blending into navbar and Section 2 -->
            <div class="absolute inset-0 bg-gradient-to-b from-[#012B23]/80 via-transparent to-[#012B23]"></div>

            <!-- 4. Liquid Glass Specular Sheen & Ambient Glows -->
            <div class="absolute inset-0 bg-[linear-gradient(120deg,rgba(250,239,219,0.05)_0%,transparent_35%,rgba(190,35,136,0.06)_65%,transparent_100%)]"></div>
            <div class="absolute -top-32 -right-24 w-[720px] h-[720px] rounded-full bg-gradient-to-br from-[#02332A] via-[#0A3D32]/25 to-[#BE2388]/15 blur-[120px]"></div>
            <div class="absolute top-1/3 right-1/4 w-[480px] h-[480px] rounded-full bg-[#BE2388]/10 blur-[130px]"></div>

            <!-- 5. High-Precision Geospatial SVG Logistics Grid & Animated Route Arcs -->
            <svg
                class="absolute inset-0 w-full h-full opacity-35"
                xmlns="http://www.w3.org/2000/svg"
                preserveAspectRatio="xMidYMid slice"
                viewBox="0 0 1440 900"
            >
                <defs>
                    <pattern id="hero-geo-grid" width="80" height="80" patternUnits="userSpaceOnUse">
                        <path d="M 80 0 L 0 0 0 80" fill="none" stroke="rgba(250, 239, 219, 0.03)" stroke-width="1" />
                        <circle cx="80" cy="80" r="1" fill="rgba(250, 239, 219, 0.08)" />
                    </pattern>

                    <linearGradient id="route-asia-eu" x1="0%" y1="100%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#BE2388" stop-opacity="0.15" />
                        <stop offset="40%" stop-color="#D42B8A" stop-opacity="0.80" />
                        <stop offset="75%" stop-color="#FAEFDB" stop-opacity="0.70" />
                        <stop offset="100%" stop-color="#BE2388" stop-opacity="0.20" />
                    </linearGradient>

                    <linearGradient id="route-transpacific" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FAEFDB" stop-opacity="0.10" />
                        <stop offset="50%" stop-color="#BE2388" stop-opacity="0.65" />
                        <stop offset="100%" stop-color="#D42B8A" stop-opacity="0.18" />
                    </linearGradient>
                </defs>

                <rect width="1440" height="900" fill="url(#hero-geo-grid)" />

                <g fill="none">
                    <path
                        d="M 60 740 C 340 660, 520 460, 840 470 C 1120 480, 1260 300, 1420 220"
                        stroke="url(#route-asia-eu)"
                        stroke-width="2"
                        stroke-linecap="round"
                        class="hero-route-line-1"
                    />
                    <path
                        d="M 960 780 C 1040 610, 1180 500, 1420 480"
                        stroke="url(#route-transpacific)"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        class="hero-route-line-2"
                    />
                </g>
            </svg>
        </div>

        <!-- Main Content Grid: Headline on Left, 3D Globe on Right -->
        <div class="max-w-6xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-center relative z-10">
            <!-- Kolom Kiri: Editorial Typography & High-Impact CTA -->
            <div class="lg:col-span-7 flex flex-col justify-center space-y-7">
                <!-- Status Kicker Pill -->
                <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-[#001F18]/85 border border-[#FAEFDB]/18 text-xs font-mono font-bold text-[#FAEFDB] w-fit shadow-xs backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-[#BE2388] animate-pulse"></span>
                    <span>VISIBILITAS LOGISTIK GLOBAL</span>
                </div>

                <!-- Massive Editorial Headline -->
                <h1 class="text-4xl sm:text-6xl lg:text-[66px] font-extrabold tracking-tight leading-[1.08] text-[#FAEFDB] drop-shadow-md">
                    End-to-End
                    <span class="block text-transparent bg-clip-text bg-gradient-to-r from-[#FAEFDB] via-[#F0D5E7] to-[#BE2388]">
                        Global Shipment Visibility.
                    </span>
                </h1>

                <!-- Sub-Headline -->
                <p class="text-base sm:text-lg text-[#FAEFDB]/85 font-normal leading-relaxed max-w-xl">
                    Pantau pergerakan kontainer interkontinental secara terverifikasi dengan validasi rute geospasial maritim, kalkulasi tarif transparan, dan peringatan keterlambatan real-time.
                </p>

                <!-- Action Button Group -->
                <div class="pt-2 flex flex-wrap items-center gap-4">
                    <button
                        type="button"
                        @click="$emit('scrollToTrack')"
                        class="px-8 py-4 rounded-full bg-gradient-to-r from-[#BE2388] via-[#C82A8F] to-[#D42B8A] hover:brightness-110 text-white font-extrabold text-sm sm:text-base transition-all duration-300 shadow-[0_12px_32px_rgba(190,35,136,0.40)] hover:-translate-y-0.5 flex items-center gap-2.5 group cursor-pointer"
                    >
                        <span>Lacak Kargo Sekarang</span>
                        <i class="bi bi-arrow-right text-xs transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Kolom Kanan: Interactive 3D Globe & Minimalist Telemetry Overlay -->
            <div class="lg:col-span-5 relative flex items-center justify-center min-h-[380px] sm:min-h-[420px]">
                <div class="relative w-full max-w-md">
                    <!-- 3D Globe -->
                    <div class="relative flex items-center justify-center opacity-95 hover:opacity-100 transition-opacity">
                        <HeroGlobe3D :locations="locations" />
                    </div>

                    <!-- Floating Frosted Glass Telemetry Card -->
                    <div class="relative z-20 mt-4 sm:mt-0 sm:absolute -bottom-2 right-0 sm:right-2 backdrop-blur-2xl bg-[#012B23]/85 border border-[#FAEFDB]/20 rounded-2xl p-4 sm:p-5 shadow-[0_18px_40px_rgba(0,0,0,0.50)] max-w-xs mx-auto transition-transform duration-300 hover:-translate-y-1">
                        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-[#FAEFDB]/15">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_#34D399]"></span>
                                <span class="text-xs font-mono font-bold text-[#FAEFDB] uppercase tracking-wider">Navigasi Aktif</span>
                            </div>
                            <span class="text-[10px] font-mono font-bold px-2.5 py-0.5 rounded-full bg-gradient-to-r from-[#BE2388] to-[#D42B8A] text-white shadow-xs">
                                21.4 KTS
                            </span>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="text-[10px] text-[#FAEFDB]/65 font-mono font-semibold block">KORIDOR MARITIM</span>
                                <strong class="font-mono text-[#FAEFDB] text-xs">IDJKT &rarr; NLRTM</strong>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-[#FAEFDB]/65 font-mono font-semibold block">STATUS</span>
                                <span class="text-xs font-mono font-bold text-emerald-400">On Schedule</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
@keyframes heroRouteFlow {
    from {
        stroke-dashoffset: 160;
    }
    to {
        stroke-dashoffset: 0;
    }
}
.hero-route-line-1 {
    stroke-dasharray: 12 8;
    animation: heroRouteFlow 14s linear infinite;
}
.hero-route-line-2 {
    stroke-dasharray: 8 6;
    animation: heroRouteFlow 10s linear infinite reverse;
}
</style>
