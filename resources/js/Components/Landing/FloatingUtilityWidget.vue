<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useI18n } from '@/Utils/i18n';

const { t } = useI18n();

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
    sampleShipments: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_shipments: 8,
            active_carriers: 7,
            total_locations: 8,
        }),
    },
});

const activeTab = ref('track'); // 'track' | 'tariff' | 'hubs'

// Animated Stat Counters
const displayShipments = ref(0);
const displayCarriers = ref(0);
const displayLocations = ref(0);

const animateCounter = (targetRef, endValue, duration = 800) => {
    const start = 0;
    const startTime = performance.now();
    const step = (now) => {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        targetRef.value = Math.round(start + (endValue - start) * eased);
        if (progress < 1) {
            requestAnimationFrame(step);
        }
    };
    requestAnimationFrame(step);
};

onMounted(() => {
    animateCounter(displayShipments, props.stats?.total_shipments ?? 8, 800);
    animateCounter(displayCarriers, props.stats?.active_carriers ?? 7, 800);
    animateCounter(displayLocations, props.stats?.total_locations ?? 8, 800);

    if (typeof window !== 'undefined') {
        const params = new URLSearchParams(window.location.search);
        const trackParam = params.get('track') || params.get('number');
        if (trackParam) {
            activeTab.value = 'track';
            runPublicTrack(trackParam);
        }
    }
});

// Tab 1: Public Tracking
const trackingInput = ref(props.sampleShipments[0] || '');
const trackingLoading = ref(false);
const trackingError = ref('');
const trackingResult = ref(null);

const isPublicPolling = ref(true);
const publicSyncing = ref(false);
const lastPublicSyncAt = ref(new Date());
const publicTimeAgo = ref('baru saja');
let publicPollTimer = null;
let publicTimeAgoTimer = null;

const updatePublicTimeAgo = () => {
    if (!lastPublicSyncAt.value) return;
    const diffSec = Math.floor((new Date() - lastPublicSyncAt.value) / 1000);
    if (diffSec < 10) {
        publicTimeAgo.value = 'baru saja';
    } else if (diffSec < 60) {
        publicTimeAgo.value = `${diffSec} dtk lalu`;
    } else {
        const mins = Math.floor(diffSec / 60);
        publicTimeAgo.value = `${mins} mnt lalu`;
    }
};

const syncPublicTracking = async (silent = false) => {
    const code = trackingResult.value?.shipment_number || trackingResult.value?.tracking_number || trackingInput.value.trim();
    if (!code) return;

    if (!silent) publicSyncing.value = true;

    try {
        const res = await fetch(`/track-public?tracking_number=${encodeURIComponent(code)}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (res.ok && data.found) {
            trackingResult.value = data.shipment;
            lastPublicSyncAt.value = new Date();
            updatePublicTimeAgo();
        }
    } catch {
        // Keep existing snapshot on network hiccup
    } finally {
        if (!silent) publicSyncing.value = false;
    }
};

const startPublicPolling = () => {
    stopPublicPolling();
    publicPollTimer = setInterval(() => {
        if (isPublicPolling.value && trackingResult.value && typeof document !== 'undefined' && !document.hidden) {
            syncPublicTracking(true);
        }
    }, 30000);
};

const stopPublicPolling = () => {
    if (publicPollTimer) {
        clearInterval(publicPollTimer);
        publicPollTimer = null;
    }
};

const togglePublicPolling = () => {
    isPublicPolling.value = !isPublicPolling.value;
    if (isPublicPolling.value) {
        startPublicPolling();
    } else {
        stopPublicPolling();
    }
};

const runPublicTrack = async (customCode = null) => {
    const code = (customCode ?? trackingInput.value).trim();
    if (!code) {
        trackingError.value = 'Silakan masukkan nomor resi atau PO referensi.';
        return;
    }

    if (customCode) {
        trackingInput.value = customCode;
    }

    trackingLoading.value = true;
    trackingError.value = '';
    trackingResult.value = null;

    try {
        const res = await fetch(`/track-public?tracking_number=${encodeURIComponent(code)}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();

        if (!res.ok || !data.found) {
            trackingError.value = data.message || 'Nomor resi tidak ditemukan dalam sistem Delixie.';
            stopPublicPolling();
        } else {
            trackingResult.value = data.shipment;
            lastPublicSyncAt.value = new Date();
            updatePublicTimeAgo();
            startPublicPolling();
        }
    } catch {
        trackingError.value = 'Gagal menghubungi server pelacakan. Silakan coba lagi.';
        stopPublicPolling();
    } finally {
        trackingLoading.value = false;
    }
};

onMounted(() => {
    publicTimeAgoTimer = setInterval(updatePublicTimeAgo, 5000);
});

onUnmounted(() => {
    stopPublicPolling();
    if (publicTimeAgoTimer) {
        clearInterval(publicTimeAgoTimer);
        publicTimeAgoTimer = null;
    }
});

const lifecycleSteps = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
const isStepReached = (stepName, currentStatus) => {
    if (currentStatus === 'CANCELLED') return false;
    const currentIndex = lifecycleSteps.indexOf(currentStatus);
    const stepIndex = lifecycleSteps.indexOf(stepName);
    return stepIndex !== -1 && currentIndex >= stepIndex;
};

// Tab 2: Tariff & ETA Estimator
const calcOriginId = ref(props.locations[0]?.id || '');
const calcDestId = ref(props.locations[1]?.id || '');
const calcMode = ref('SEA');
const calcWeight = ref(250);
const calcLoading = ref(false);
const calcError = ref('');
const calcResult = ref(null);

const runTariffEstimate = async () => {
    if (!calcOriginId.value || !calcDestId.value) {
        calcError.value = 'Pilih lokasi asal dan tujuan terlebih dahulu.';
        return;
    }
    if (calcOriginId.value === calcDestId.value) {
        calcError.value = 'Lokasi asal dan tujuan tidak boleh sama.';
        return;
    }

    calcLoading.value = true;
    calcError.value = '';
    calcResult.value = null;

    try {
        const params = new URLSearchParams({
            origin_id: calcOriginId.value,
            destination_id: calcDestId.value,
            transport_mode: calcMode.value,
            weight_kg: calcWeight.value,
        });

        const res = await fetch(`/estimate-tariff?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        const payload = await res.json();

        if (!res.ok || !payload.success) {
            calcError.value = payload.message || 'Gagal menghitung estimasi tarif pengiriman.';
        } else {
            calcResult.value = payload.data;
        }
    } catch {
        calcError.value = 'Terjadi gangguan saat menghitung estimasi biaya.';
    } finally {
        calcLoading.value = false;
    }
};

// GLEC Carbon Computation with Fallback
const calcCarbon = computed(() => {
    if (!calcResult.value) return null;
    if (calcResult.value.carbon) {
        return calcResult.value.carbon;
    }
    const mode = calcMode.value || 'SEA';
    const factor = mode === 'AIR' ? 0.500 : (mode === 'LAND' ? 0.095 : 0.015);
    const dist = calcResult.value.distance_km || 1000;
    const weightTonnes = (calcResult.value.effective_weight_kg || calcWeight.value || 250) / 1000;
    const emissions = Math.round(dist * weightTonnes * factor * 10) / 10;
    return {
        emissions_kg: emissions,
        factor_g_tkm: Math.round(factor * 1000),
        eco_rating: mode === 'AIR' ? 'High-Speed Express' : (mode === 'LAND' ? 'Standard Intermodal' : 'Efisiensi Maritim Tinggi'),
        trees_equivalent: Math.max(1, Math.round(emissions / 21)),
        comparison_note: mode === 'AIR'
            ? 'Emisi kargo udara ~33x lipat lebih tinggi dari armada kapal laut.'
            : (mode === 'LAND' ? 'Emisi jalan raya ~6x lipat lebih tinggi dari armada kapal laut.' : 'Moda paling ramah lingkungan: hemat hingga 97% emisi karbon.'),
    };
});

// Tab 3: Hub Search
const hubQuery = ref('');
const filteredHubs = computed(() => {
    const q = hubQuery.value.trim().toLowerCase();
    if (!q) return props.locations;
    return props.locations.filter(l =>
        l.code.toLowerCase().includes(q) ||
        l.name.toLowerCase().includes(q) ||
        l.city.toLowerCase().includes(q) ||
        l.country.toLowerCase().includes(q)
    );
});

const formatIdr = (num) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(num || 0);
};

defineExpose({
    setActiveTab: (tabName) => {
        activeTab.value = tabName;
    },
    triggerTrack: (code) => {
        activeTab.value = 'track';
        runPublicTrack(code);
    },
});
</script>

<template>
    <!-- SECTION 2: STRUCTURED TRACKING COMMAND BAR & KEY STATS -->
    <section id="utility-hub" aria-label="Tracking Command Bar" class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <!-- Main Tabbed Command Bar -->
        <div class="rounded-2xl bg-[#101820]/65 backdrop-blur-[12px] text-[#F0F5F7] p-6 sm:p-10 shadow-lg border border-[#B8D0DE]/15 relative overflow-hidden">
            <!-- 3-Tab Selector Bar -->
            <div class="flex flex-wrap gap-2 p-1.5 bg-[#101820]/80 backdrop-blur-[12px] rounded-2xl mb-8 border border-[#B8D0DE]/15 relative z-10">
                <button
                    type="button"
                    @click="activeTab = 'track'"
                    :class="[
                        'flex-1 min-w-[120px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all inline-flex items-center justify-center gap-2 cursor-pointer',
                        activeTab === 'track'
                            ? 'bg-[#F43F5E] text-[#F0F5F7] shadow-sm'
                            : 'text-[#B8D0DE] hover:text-[#F0F5F7] hover:bg-[#354B60]/40'
                    ]"
                >
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>{{ t('utility.tab_track') }}</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'tariff'"
                    :class="[
                        'flex-1 min-w-[120px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all inline-flex items-center justify-center gap-2 cursor-pointer',
                        activeTab === 'tariff'
                            ? 'bg-[#F43F5E] text-[#F0F5F7] shadow-sm'
                            : 'text-[#B8D0DE] hover:text-[#F0F5F7] hover:bg-[#354B60]/40'
                    ]"
                >
                    <i class="bi bi-calculator" aria-hidden="true"></i>
                    <span>{{ t('utility.tab_tariff') }}</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'hubs'"
                    :class="[
                        'flex-1 min-w-[120px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-semibold transition-all inline-flex items-center justify-center gap-2 cursor-pointer',
                        activeTab === 'hubs'
                            ? 'bg-[#F43F5E] text-[#F0F5F7] shadow-sm'
                            : 'text-[#B8D0DE] hover:text-[#F0F5F7] hover:bg-[#354B60]/40'
                    ]"
                >
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    <span>{{ t('utility.tab_hubs') }} ({{ locations.length }})</span>
                </button>
            </div>

            <!-- TAB 1: CEK RESI INSTAN -->
            <div v-if="activeTab === 'track'" class="space-y-5 relative z-10">
                <div>
                    <label for="tracking-main-input" class="block text-xs font-semibold text-[#F0F5F7] mb-2">
                        {{ t('utility.label_tracking_input') }}
                    </label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <i class="bi bi-upc-scan absolute left-4 top-3.5 text-[#B8D0DE]/70" aria-hidden="true"></i>
                            <input
                                id="tracking-main-input"
                                v-model="trackingInput"
                                type="text"
                                :placeholder="t('utility.placeholder_tracking')"
                                class="w-full h-12 pl-11 pr-4 bg-[#101820] border border-[#B8D0DE]/22 text-[#F0F5F7] rounded-2xl text-sm font-medium text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent font-mono shadow-xs"
                                @keyup.enter="runPublicTrack()"
                            />
                        </div>
                        <button
                            type="button"
                            @click="runPublicTrack()"
                            :disabled="trackingLoading"
                            class="h-12 px-8 rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] font-semibold text-sm transition-all duration-200 shadow-xs flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer shrink-0"
                        >
                            <span v-if="trackingLoading" class="inline-block w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                            <span v-else class="flex items-center gap-2">
                                <i class="bi bi-search text-xs" aria-hidden="true"></i>
                                <span>{{ t('utility.btn_track') }}</span>
                            </span>
                        </button>
                    </div>

                    <!-- Sample Quick Pills -->
                    <div v-if="sampleShipments.length" class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-[#B8D0DE] text-[11px] font-mono font-medium">{{ t('utility.sample_label') }}</span>
                        <button
                            v-for="code in sampleShipments"
                            :key="code"
                            type="button"
                            @click="runPublicTrack(code)"
                            class="px-3 py-1 rounded-full bg-[#101820] border border-[#B8D0DE]/20 hover:bg-slate-200 text-[#F0F5F7] text-[11px] font-mono transition cursor-pointer font-medium"
                        >
                            {{ code }}
                        </button>
                    </div>

                    <!-- Error Alert -->
                    <div v-if="trackingError" class="mt-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2.5">
                        <i class="bi bi-exclamation-triangle-fill text-rose-600 text-base" aria-hidden="true"></i>
                        <span>{{ trackingError }}</span>
                    </div>
                </div>

                <!-- Tracking Result Drawer -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="trackingResult" class="mt-6 pt-6 border-t border-[#B8D0DE]/15 space-y-4">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 p-4 rounded-2xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-sm">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-[10px] uppercase font-mono tracking-wider text-[#B8D0DE] font-semibold block">HASIL PELACAKAN RESI</span>
                                    <button
                                        type="button"
                                        @click="togglePublicPolling"
                                        :class="[
                                            'px-2 py-0.5 rounded text-[9px] font-mono font-bold inline-flex items-center gap-1 transition cursor-pointer',
                                            isPublicPolling ? 'bg-[#F43F5E] text-[#F0F5F7]' : 'bg-slate-200 text-[#B8D0DE]'
                                        ]"
                                        :title="isPublicPolling ? 'Klik untuk jeda auto-sync' : 'Klik untuk aktifkan auto-sync'"
                                    >
                                        <span v-if="isPublicPolling" class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                        <span v-else class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>{{ isPublicPolling ? 'LIVE SYNC (30s)' : 'SYNC PAUSED' }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="manualRefreshPublic"
                                        :disabled="publicSyncing"
                                        class="p-1 rounded hover:bg-slate-200 text-[#B8D0DE] transition cursor-pointer disabled:opacity-50 inline-flex items-center gap-1"
                                        title="Sinkronisasi sekarang"
                                    >
                                        <i :class="['bi bi-arrow-clockwise text-xs', publicSyncing ? 'animate-spin text-[#F43F5E]' : 'text-[#B8D0DE]']"></i>
                                    </button>
                                </div>
                                <div class="text-base font-extrabold font-mono text-[#F0F5F7]">
                                    {{ trackingResult.tracking_number }}
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-mono font-semibold bg-[#F43F5E] text-[#F0F5F7]">
                                {{ trackingResult.status?.replace('_', ' ') }}
                            </span>
                        </div>

                        <!-- Progress Step Minimalist -->
                        <div class="p-4 rounded-2xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 text-[#F0F5F7]/80 shadow-xs">
                            <div class="flex items-center justify-between text-xs text-[#B8D0DE] mb-2 font-mono">
                                <span>Timeline Progres</span>
                                <span class="font-bold text-[#F0F5F7]">{{ trackingProgressPercent }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-[#101820] overflow-hidden mb-4">
                                <div
                                    class="h-full bg-[#F43F5E] rounded-full transition-all duration-500"
                                    :style="{ width: `${trackingProgressPercent}%` }"
                                ></div>
                            </div>

                            <div class="grid grid-cols-4 gap-2 text-center">
                                <div
                                    v-for="step in ['Draft', 'Booked', 'In Transit', 'Delivered']"
                                    :key="step"
                                    class="flex flex-col items-center gap-1 font-mono"
                                >
                                    <div
                                        :class="[
                                            'w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold transition-all',
                                            isStepReached(step, trackingResult.status)
                                                ? 'bg-[#F43F5E] text-[#F0F5F7]'
                                                : 'bg-[#354B60] text-[#B8D0DE]/40 border border-[#B8D0DE]/20'
                                        ]"
                                    >
                                        <i v-if="isStepReached(step, trackingResult.status)" class="bi bi-check-lg" aria-hidden="true"></i>
                                        <span v-else class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    </div>
                                    <span
                                        :class="[
                                            'text-[10px] hidden sm:block',
                                            isStepReached(step, trackingResult.status) ? 'text-[#F0F5F7] font-semibold' : 'text-[#B8D0DE]/70'
                                        ]"
                                    >
                                        {{ step }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- TAB 2: CEK TARIF & ETA -->
            <div v-if="activeTab === 'tariff'" class="space-y-5 relative z-10">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label for="origin-select" class="block font-semibold text-[#F0F5F7] mb-1.5">Pelabuhan / Hub Asal</label>
                        <select id="origin-select" v-model="calcOriginId" class="w-full h-11 px-3.5 bg-[#101820] border border-[#B8D0DE]/22 text-[#F0F5F7] rounded-xl text-[#F0F5F7] font-medium focus:outline-none focus:ring-2 focus:ring-[#F43F5E] shadow-xs">
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} - {{ loc.city }}, {{ loc.country }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="dest-select" class="block font-semibold text-[#F0F5F7] mb-1.5">Pelabuhan / Hub Tujuan</label>
                        <select id="dest-select" v-model="calcDestId" class="w-full h-11 px-3.5 bg-[#101820] border border-[#B8D0DE]/22 text-[#F0F5F7] rounded-xl text-[#F0F5F7] font-medium focus:outline-none focus:ring-2 focus:ring-[#F43F5E] shadow-xs">
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} - {{ loc.city }}, {{ loc.country }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="mode-select" class="block font-semibold text-[#F0F5F7] mb-1.5">Moda Transportasi</label>
                        <select id="mode-select" v-model="calcMode" class="w-full h-11 px-3.5 bg-[#101820] border border-[#B8D0DE]/22 text-[#F0F5F7] rounded-xl text-[#F0F5F7] font-medium focus:outline-none focus:ring-2 focus:ring-[#F43F5E] shadow-xs">
                            <option value="SEA">Laut (Sea Freight Container)</option>
                            <option value="AIR">Udara (Air Freight Cargo)</option>
                            <option value="LAND">Darat (Intermodal Road / Rail)</option>
                        </select>
                    </div>

                    <div>
                        <label for="weight-input" class="block font-semibold text-[#F0F5F7] mb-1.5">Estimasi Bobot Kargo (kg)</label>
                        <input
                            id="weight-input"
                            v-model.number="calcWeight"
                            type="number"
                            min="1"
                            class="w-full h-11 px-3.5 bg-[#101820] border border-[#B8D0DE]/22 text-[#F0F5F7] rounded-xl text-[#F0F5F7] font-medium focus:outline-none focus:ring-2 focus:ring-[#F43F5E] shadow-xs"
                            placeholder="Contoh: 250"
                        />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        @click="runTariffEstimate()"
                        :disabled="calcLoading"
                        class="h-11 px-6 rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] font-semibold text-xs transition-all shadow-xs flex items-center gap-2 disabled:opacity-60 cursor-pointer"
                    >
                        <span v-if="calcLoading" class="inline-block w-3.5 h-3.5 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                        <span v-else>Hitung Estimasi Biaya &amp; ETA</span>
                    </button>
                </div>

                <!-- Tariff Error -->
                <div v-if="calcError" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <span>{{ calcError }}</span>
                </div>

                <!-- Tariff Result -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="calcResult" class="p-5 rounded-2xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 text-[#F0F5F7] space-y-3 text-xs shadow-sm">
                        <div class="flex items-center justify-between pb-3 border-b border-[#B8D0DE]/15">
                            <div>
                                <span class="text-[10px] text-[#B8D0DE] font-mono font-semibold block">KORIDOR RUTE</span>
                                <div class="font-bold text-[#F0F5F7]">
                                    {{ calcResult.origin.code }} ({{ calcResult.origin.city }}) &rarr; {{ calcResult.destination.code }} ({{ calcResult.destination.city }})
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[#101820]/80 border border-[#B8D0DE]/15 text-[#F0F5F7] font-mono font-semibold text-xs">
                                ~{{ calcResult.distance_km }} km
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4 py-1">
                            <div class="p-4 rounded-xl bg-[#101820]/60 backdrop-blur-[12px] border border-[#B8D0DE]/15 flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] text-[#B8D0DE] block font-mono font-semibold">ESTIMASI BIAYA</span>
                                    <div class="text-lg font-extrabold font-mono text-[#F0F5F7] mt-0.5">
                                        {{ formatIdr(calcResult.total_cost_idr) }}
                                    </div>
                                    <span class="text-[11px] font-mono text-[#B8D0DE]">
                                        &asymp; ${{ Number(calcResult.total_cost_usd).toFixed(2) }} USD
                                    </span>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-[#B8D0DE]/15 text-[10px] text-[#B8D0DE] flex items-center gap-1">
                                    <i class="bi bi-shield-check text-emerald-400 shrink-0" aria-hidden="true"></i>
                                    <span class="truncate">Tarif dasar terverifikasi</span>
                                </div>
                            </div>

                            <div class="p-4 rounded-xl bg-[#101820]/60 backdrop-blur-[12px] border border-[#B8D0DE]/15 flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] text-[#B8D0DE] block font-mono font-semibold">ESTIMASI TRANSIT</span>
                                    <div class="text-lg font-extrabold font-mono text-[#F0F5F7] mt-0.5">
                                        {{ calcResult.transit_days }} Hari
                                    </div>
                                    <span class="text-[11px] font-mono text-[#B8D0DE]">
                                        Moda: {{ calcResult.transport_mode }}
                                    </span>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-[#B8D0DE]/15 text-[10px] text-[#B8D0DE] flex items-center gap-1">
                                    <i class="bi bi-speedometer2 text-blue-400 shrink-0" aria-hidden="true"></i>
                                    <span class="truncate">Termasuk buffer pelabuhan</span>
                                </div>
                            </div>

                            <div class="p-4 rounded-xl bg-[#101820]/60 backdrop-blur-[12px] border border-[#B8D0DE]/15 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] text-[#B8D0DE] font-mono font-semibold">JEJAK KARBON (GLEC)</span>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-[#101820] text-emerald-400 border border-[#B8D0DE]/15">
                                            {{ calcCarbon?.tier }}
                                        </span>
                                    </div>
                                    <div class="text-lg font-extrabold font-mono text-[#F0F5F7] mt-0.5 flex items-baseline gap-1.5">
                                        <span>{{ calcCarbon?.emissions_kg }}</span>
                                        <span class="text-xs font-semibold text-[#B8D0DE]">kg CO&#8322;e</span>
                                    </div>
                                    <span class="text-[11px] font-mono text-[#B8D0DE] flex items-center gap-1 mt-0.5">
                                        <i class="bi bi-tree-fill text-emerald-400" aria-hidden="true"></i>
                                        <span>&asymp; {{ calcCarbon?.trees_equivalent }} pohon/thn offset</span>
                                    </span>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-[#B8D0DE]/15 text-[10px] text-[#B8D0DE] flex items-center gap-1">
                                    <i class="bi bi-info-circle text-[#B8D0DE] shrink-0" aria-hidden="true"></i>
                                    <span class="truncate" :title="calcCarbon?.comparison_note">{{ calcCarbon?.comparison_note }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- TAB 3: JARINGAN HUB -->
            <div v-if="activeTab === 'hubs'" class="space-y-4 relative z-10">
                <div class="relative">
                    <i class="bi bi-search absolute left-3.5 top-3.5 text-[#B8D0DE]/70 text-xs" aria-hidden="true"></i>
                    <input
                        v-model="hubQuery"
                        type="text"
                        placeholder="Cari kode pelabuhan, nama kota, atau negara..."
                        class="w-full h-11 pl-10 pr-4 bg-[#101820] border border-[#B8D0DE]/22 text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] shadow-xs"
                    />
                </div>

                <div class="max-h-64 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-3 pr-1">
                    <div
                        v-for="hub in filteredHubs"
                        :key="hub.id"
                        class="p-3.5 rounded-xl bg-[#101820]/60 hover:bg-[#354B60]/40 backdrop-blur-[12px] border border-[#B8D0DE]/15 hover:border-[#F43F5E]/50 transition flex items-start justify-between gap-2 shadow-xs"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-xs text-[#F0F5F7]">{{ hub.code }}</span>
                                <span class="text-[9px] px-1.5 py-0.5 rounded bg-[#101820] border border-[#B8D0DE]/15 text-[#B8D0DE] font-semibold font-mono">{{ hub.type }}</span>
                            </div>
                            <div class="font-semibold text-xs text-[#F0F5F7] truncate mt-0.5">{{ hub.name }}</div>
                            <div class="text-[11px] font-normal text-[#B8D0DE]">{{ hub.city }}, {{ hub.country }}</div>
                        </div>
                        <div class="text-right font-mono text-[10px] text-[#B8D0DE] shrink-0">
                            {{ parseFloat(hub.latitude).toFixed(2) }},<br>{{ parseFloat(hub.longitude).toFixed(2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3 KEY STATS: HORIZONTALLY IN A SINGLE MINIMAL ROW DIRECTLY BENEATH IT (BRICKWISE / BLOOMFI STYLE) -->
        <div class="mt-12 p-6 sm:p-8 rounded-2xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg grid grid-cols-1 sm:grid-cols-3 gap-6 text-center">
            <div class="sm:border-r border-[#B8D0DE]/15 sm:pr-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#F0F5F7] tracking-tight font-mono">
                    {{ displayShipments }}<span class="text-[#F43F5E]">+</span>
                </div>
                <div class="text-xs font-medium text-[#B8D0DE] mt-1.5 uppercase tracking-wider">
                    {{ t('utility.active_shipments') }}
                </div>
            </div>
            <div class="sm:border-r border-[#B8D0DE]/15 sm:pr-4">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#F0F5F7] tracking-tight font-mono">
                    {{ displayCarriers }}
                </div>
                <div class="text-xs font-medium text-[#B8D0DE] mt-1.5 uppercase tracking-wider">
                    {{ t('utility.fleet_partners') }}
                </div>
            </div>
            <div>
                <div class="text-3xl sm:text-4xl font-extrabold text-[#F0F5F7] tracking-tight font-mono">
                    {{ displayLocations }}
                </div>
                <div class="text-xs font-medium text-[#B8D0DE] mt-1.5 uppercase tracking-wider">
                    {{ t('utility.ports_hubs') }}
                </div>
            </div>
        </div>
    </section>
</template>
