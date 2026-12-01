<script setup>
import { defineAsyncComponent } from 'vue';
import { useI18n } from '@/Utils/i18n';

const { t } = useI18n();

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
        class="relative min-h-[85vh] lg:min-h-[90vh] overflow-hidden bg-transparent text-[#F0F5F7] pt-28 sm:pt-36 pb-16 sm:pb-24 px-4 sm:px-8 lg:px-16 flex flex-col justify-center"
    >
        <!-- Main Content Grid -->
        <div class="max-w-6xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center relative z-10">
            <!-- Left Column: Typography & CTAs (Apple / Brickwise style) -->
            <div class="lg:col-span-7 flex flex-col justify-center space-y-6">
                <!-- Top Badge Pill -->
                <div class="gsap-hero inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-sm w-fit">
                    <span class="w-2 h-2 rounded-full bg-[#F43F5E] animate-pulse"></span>
                    <span class="text-xs font-semibold text-[#F0F5F7] tracking-tight">{{ t('hero.badge') }}</span>
                </div>

                <!-- Headline -->
                <h1 class="gsap-hero text-4xl sm:text-5xl lg:text-[62px] font-semibold tracking-tight leading-[1.08] text-[#F0F5F7]">
                    {{ t('hero.title_prefix') }}
                    <span class="block font-semibold text-[#B8D0DE]">
                        {{ t('hero.title_highlight') }}
                    </span>
                </h1>

                <!-- Sub-Headline -->
                <p class="gsap-hero text-base sm:text-lg text-[#B8D0DE] font-normal leading-relaxed max-w-xl">
                    {{ t('hero.subtitle') }}
                </p>

                <!-- Action Button Group -->
                <div class="gsap-hero pt-2 flex flex-wrap items-center gap-4">
                    <button
                        type="button"
                        @click="$emit('scrollToTrack')"
                        class="px-8 py-3.5 rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] font-medium text-sm transition-all duration-200 shadow-sm hover:scale-[1.02] active:scale-95 flex items-center justify-center gap-2.5 cursor-pointer"
                    >
                        <span>{{ t('hero.cta_track') }}</span>
                        <i class="bi bi-arrow-right text-xs" aria-hidden="true"></i>
                    </button>

                    <a
                        href="#bento"
                        class="px-6 py-3.5 rounded-full bg-[#101820]/65 hover:bg-[#354B60]/40 backdrop-blur-[12px] border border-[#B8D0DE]/15 text-[#F0F5F7] font-medium text-sm transition-all duration-200 shadow-2xs hover:border-[#F43F5E]/60 flex items-center gap-2"
                    >
                        <span>{{ t('hero.cta_features') }}</span>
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

                    <!-- Clean Floating Telemetry Badge with Liquid Glass -->
                    <div class="relative z-20 mt-3 sm:mt-0 sm:absolute -bottom-2 right-2 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 rounded-2xl p-4 shadow-lg w-full max-w-xs mx-auto text-[#F0F5F7]">
                        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-[#B8D0DE]/15">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <span class="text-xs font-semibold text-[#F0F5F7]">{{ t('hero.active_route') }}</span>
                            </div>
                            <span class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                21.4 KTS
                            </span>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="text-[10px] text-[#B8D0DE] font-medium block">{{ t('hero.main_corridor') }}</span>
                                <strong class="font-mono text-[#F0F5F7] text-xs">IDJKT &rarr; NLRTM</strong>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-[#B8D0DE] font-medium block">{{ t('hero.eta_status') }}</span>
                                <span class="text-xs font-medium text-emerald-400">{{ t('hero.on_time') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
