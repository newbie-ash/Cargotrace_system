<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue';
import gsap from 'gsap';
import { useI18n } from '@/Utils/i18n';
import { FLEET_MODE_ORDER, getFleetModeSpecs } from '@/Utils/fleetShowcaseData';

const { t, isId } = useI18n();

const props = defineProps({
    carriers: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
});

const emit = defineEmits(['scrollToTariff', 'scrollToTrack']);

const MODE_ORDER = FLEET_MODE_ORDER;
const activeModeId = ref('SEA');
const isPaused = ref(false);
const showcaseRef = ref(null);

let rotateTimer = null;
let animCtx = null;

const reducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

const modeSpecs = computed(() => getFleetModeSpecs(t, isId.value));

const activeFleet = computed(() => modeSpecs.value[activeModeId.value] || modeSpecs.value.SEA);

const activeCarrierCount = computed(() => {
    const m = activeModeId.value;
    const count = props.carriers.filter((c) => {
        const mode = (c.transport_mode || c.type || '').toUpperCase();
        return !mode || mode === m || mode === 'MULTIMODAL';
    }).length;
    return count || props.carriers.length || 3;
});

const selectMode = (modeId) => {
    if (activeModeId.value === modeId) return;
    activeModeId.value = modeId;
};

const runSwitchAnimation = () => {
    if (!showcaseRef.value || reducedMotion()) return;
    animCtx?.revert();
    animCtx = gsap.context(() => {
        gsap.fromTo(
            '.fleet-container-panel',
            { y: 6, opacity: 0.78 },
            { y: 0, opacity: 1, duration: 0.28, ease: 'power3.out', clearProps: 'transform,opacity' }
        );
        gsap.fromTo(
            '.fleet-detail-stagger',
            { y: 8, opacity: 0.3 },
            { y: 0, opacity: 1, duration: 0.28, stagger: 0.04, ease: 'power3.out', clearProps: 'transform,opacity' }
        );
    }, showcaseRef.value);
};

watch(activeModeId, () => nextTick(runSwitchAnimation));

onMounted(() => {
    if (reducedMotion()) return;
    rotateTimer = setInterval(() => {
        if (isPaused.value || document.hidden) return;
        const idx = MODE_ORDER.indexOf(activeModeId.value);
        activeModeId.value = MODE_ORDER[(idx + 1) % MODE_ORDER.length];
    }, 5500);
});

onUnmounted(() => {
    if (rotateTimer) clearInterval(rotateTimer);
    animCtx?.revert();
});
</script>

<template>
    <section
        id="fleet"
        ref="showcaseRef"
        aria-label="Multimodal Fleet Showcase Delixie"
        class="max-w-6xl mx-auto px-4 sm:px-8 lg:px-16 py-12 sm:py-16 relative z-10 text-[#F0F5F7]"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
        @focusin="isPaused = true"
        @focusout="isPaused = false"
    >
        <!-- Header & Mode Switcher -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-7">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-2 text-[11px] font-mono font-semibold tracking-wider text-[#F43F5E] mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E]"></span>
                    {{ t('fleet.eyebrow') }}
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold tracking-tight text-[#F0F5F7]">
                    {{ t('fleet.heading') }}
                </h2>
                <p class="text-xs sm:text-sm text-[#B8D0DE]/80 mt-2 leading-relaxed">
                    {{ t('fleet.sub') }}
                </p>
            </div>

            <!-- Interactive Mode Pills -->
            <div class="inline-flex items-center gap-1 p-1.5 rounded-2xl bg-[#101820]/75 backdrop-blur-xl border border-white/10 self-start lg:self-auto">
                <button
                    v-for="id in MODE_ORDER"
                    :key="id"
                    type="button"
                    @click="selectMode(id)"
                    :aria-pressed="activeModeId === id"
                    :class="[
                        'px-4 py-2 rounded-xl text-xs font-medium transition-colors inline-flex items-center gap-2 cursor-pointer',
                        activeModeId === id
                            ? 'bg-[#F43F5E] text-white shadow-sm'
                            : 'text-[#B8D0DE]/80 hover:text-[#F0F5F7] hover:bg-white/[0.05]'
                    ]"
                >
                    <i :class="['bi', modeSpecs[id].icon]"></i>
                    <span>{{ modeSpecs[id].tabLabel }}</span>
                </button>
            </div>
        </div>

        <!-- Unified Dark Studio Fleet Stage -->
        <div class="fleet-container-panel rounded-3xl bg-[#0B1218]/90 backdrop-blur-xl border border-white/10 overflow-hidden shadow-2xl grid grid-cols-1 lg:grid-cols-12">
            <!-- Left: Dark Atmospheric Visual Stage -->
            <div class="lg:col-span-7 relative min-h-[300px] sm:min-h-[380px] p-6 sm:p-8 flex flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0B1218] via-[#101820] to-[#0E1722]">
                <!-- Subtle Overhead + Rim Lighting -->
                <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 w-96 h-64 rounded-full bg-[#B8D0DE]/10 blur-3xl"></div>
                <div
                    class="pointer-events-none absolute bottom-4 left-1/2 -translate-x-1/2 w-80 h-32 rounded-full blur-3xl transition-colors duration-500"
                    :class="activeFleet.glowClass"
                ></div>

                <!-- Minimal Corridor Vector Backdrop -->
                <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-25" viewBox="0 0 600 320" fill="none" aria-hidden="true">
                    <path d="M 40 250 Q 300 120 560 220" stroke="#B8D0DE" stroke-width="1" stroke-dasharray="4 6" />
                    <circle cx="40" cy="250" r="3" fill="#B8D0DE" />
                    <circle cx="560" cy="220" r="3" fill="#F43F5E" />
                    <line x1="0" y1="278" x2="600" y2="278" stroke="rgba(184,208,222,0.18)" stroke-width="1" />
                </svg>

                <!-- Top Stage Telemetry Strip -->
                <div class="relative z-10 flex items-center justify-between gap-2 text-[11px] font-mono">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/[0.04] border border-white/10 text-[#B8D0DE]">
                        <span class="w-1.5 h-1.5 rounded-full animate-pulse" :class="activeFleet.accentDot"></span>
                        {{ activeFleet.badge }}
                    </span>
                    <span class="text-[#B8D0DE]/60 tabular-nums hidden sm:inline">
                        {{ activeFleet.telemetryTag }}
                    </span>
                </div>

                <!-- Centered Vehicle Showcase (Asset kept static without extra motion) -->
                <div class="relative z-10 flex-1 flex flex-col items-center justify-center py-6">
                    <img
                        :src="activeFleet.image"
                        :alt="activeFleet.alt"
                        class="w-full max-w-md max-h-48 sm:max-h-56 object-contain drop-shadow-[0_22px_34px_rgba(0,0,0,0.8)] brightness-[0.94] contrast-[1.04] select-none"
                    />
                    <div class="w-3/5 h-2 rounded-full bg-black/55 blur-md -mt-2 pointer-events-none"></div>
                </div>

                <!-- Bottom Active Corridor Strip -->
                <div class="relative z-10 flex items-center justify-between gap-3 pt-4 border-t border-white/10 text-xs">
                    <div class="flex items-center gap-2 font-mono">
                        <span class="text-[#B8D0DE]/65">{{ t('fleet.corridor_label') }}:</span>
                        <strong class="text-[#F0F5F7]">{{ activeFleet.corridor }}</strong>
                        <span class="hidden sm:inline text-[#B8D0DE]/60">({{ activeFleet.corridorCities }})</span>
                    </div>
                    <span class="text-[11px] font-mono text-emerald-300 inline-flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        {{ t('hero.on_time') }}
                    </span>
                </div>
            </div>

            <!-- Right: Telemetry Specs & Quick Actions -->
            <div class="lg:col-span-5 p-6 sm:p-8 flex flex-col justify-between border-t lg:border-t-0 lg:border-l border-white/10">
                <div class="space-y-5">
                    <div class="fleet-detail-stagger">
                        <span class="text-[11px] font-mono font-semibold" :class="activeFleet.accentText">
                            {{ activeFleet.rating }}
                        </span>
                        <h3 class="text-xl sm:text-2xl font-semibold text-[#F0F5F7] mt-1">
                            {{ activeFleet.title }}
                        </h3>
                        <p class="text-xs sm:text-sm text-[#B8D0DE]/80 mt-2 leading-relaxed">
                            {{ activeFleet.desc }}
                        </p>
                    </div>

                    <!-- Open 2x2 Spec Strip -->
                    <div class="fleet-detail-stagger grid grid-cols-2 gap-x-5 gap-y-4 pt-4 border-t border-white/10 text-xs font-mono">
                        <div>
                            <span class="text-[11px] font-sans text-[#B8D0DE]/60 block">{{ t('fleet.speed_label') }}</span>
                            <strong class="text-sm text-[#F0F5F7] tabular-nums mt-0.5 block">{{ activeFleet.speed }}</strong>
                        </div>
                        <div>
                            <span class="text-[11px] font-sans text-[#B8D0DE]/60 block">{{ t('fleet.capacity_label') }}</span>
                            <strong class="text-sm text-[#F0F5F7] tabular-nums mt-0.5 block">{{ activeFleet.capacity }}</strong>
                        </div>
                        <div>
                            <span class="text-[11px] font-sans text-[#B8D0DE]/60 block">{{ t('fleet.emission_label') }}</span>
                            <strong class="text-sm text-emerald-300 tabular-nums mt-0.5 block">{{ activeFleet.emission }}</strong>
                        </div>
                        <div>
                            <span class="text-[11px] font-sans text-[#B8D0DE]/60 block">{{ t('fleet.carriers_label') }}</span>
                            <strong class="text-sm text-[#F0F5F7] tabular-nums mt-0.5 block">
                                {{ activeCarrierCount }} {{ t('fleet.units_suffix') }}
                            </strong>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="pt-6 mt-6 border-t border-white/10 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        @click="emit('scrollToTariff')"
                        class="px-5 py-2.5 rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium transition-colors inline-flex items-center gap-2 cursor-pointer"
                    >
                        <i class="bi bi-calculator"></i>
                        <span>{{ t('fleet.cta_tariff') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollToTrack')"
                        class="px-5 py-2.5 rounded-full bg-white/[0.05] hover:bg-white/[0.09] border border-white/10 text-[#F0F5F7] text-xs font-medium transition-colors inline-flex items-center gap-2 cursor-pointer"
                    >
                        <i class="bi bi-search"></i>
                        <span>{{ t('fleet.cta_track') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
