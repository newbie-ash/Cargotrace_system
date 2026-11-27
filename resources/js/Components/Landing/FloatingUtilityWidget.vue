<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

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
    <!-- SECTION 2: CENTERED TRACKING COMMAND BAR & KEY STATS STRIP -->
    <section id="utility-hub" aria-label="Tracking Command Bar" class="relative z-30 max-w-6xl mx-auto px-6 py-20 sm:py-24">
        <!-- Main Tabbed Warm Bone Command Bar (30% Secondary Surface) -->
        <div class="rounded-[32px] bg-white/95 text-[#012B23] p-6 sm:p-10 shadow-[0_24px_60px_rgba(1,43,35,0.08)] border border-[#012B23]/12 relative overflow-hidden transition-all duration-300">
            <!-- Subtle Accent Glow inside card -->
            <div class="absolute -top-24 -right-24 w-80 h-80 rounded-full bg-[#BE2388]/10 blur-3xl pointer-events-none"></div>

            <!-- 3-Tab Selector Bar -->
            <div class="flex flex-wrap gap-2 p-1.5 bg-[#012B23]/8 rounded-2xl mb-8 border border-[#012B23]/10 relative z-10">
                <button
                    type="button"
                    @click="activeTab = 'track'"
                    :class="[
                        'flex-1 min-w-[120px] py-3 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center justify-center gap-2 cursor-pointer',
                        activeTab === 'track'
                            ? 'bg-gradient-to-r from-[#BE2388] to-[#D42B8A] text-white shadow-md shadow-[#BE2388]/30'
                            : 'text-[#012B23] hover:text-black hover:bg-black/5'
                    ]"
                >
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Cek Resi Instan</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'tariff'"
                    :class="[
                        'flex-1 min-w-[120px] py-3 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center justify-center gap-2 cursor-pointer',
                        activeTab === 'tariff'
                            ? 'bg-gradient-to-r from-[#BE2388] to-[#D42B8A] text-white shadow-md shadow-[#BE2388]/30'
                            : 'text-[#012B23] hover:text-black hover:bg-black/5'
                    ]"
                >
                    <i class="bi bi-calculator" aria-hidden="true"></i>
                    <span>Cek Tarif &amp; ETA</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'hubs'"
                    :class="[
                        'flex-1 min-w-[120px] py-3 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center justify-center gap-2 cursor-pointer',
                        activeTab === 'hubs'
                            ? 'bg-gradient-to-r from-[#BE2388] to-[#D42B8A] text-white shadow-md shadow-[#BE2388]/30'
                            : 'text-[#012B23] hover:text-black hover:bg-black/5'
                    ]"
                >
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    <span>Jaringan Hub ({{ locations.length }})</span>
                </button>
            </div>

            <!-- TAB 1: CEK RESI INSTAN -->
            <div v-if="activeTab === 'track'" class="space-y-5 relative z-10">
                <div>
                    <label for="tracking-main-input" class="block text-xs font-bold text-[#012B23] mb-2">
                        Nomor Resi / Referensi Pengiriman (Pencarian Publik Tanpa Login)
                    </label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <i class="bi bi-upc-scan absolute left-4 top-3.5 text-[#012B23]/70" aria-hidden="true"></i>
                            <input
                                id="tracking-main-input"
                                v-model="trackingInput"
                                type="text"
                                placeholder="Contoh: TRK-2026-0001 atau PO-2026-SEA-001"
                                class="w-full h-12 pl-11 pr-4 bg-white border border-[#012B23]/25 rounded-2xl text-sm font-semibold text-[#012B23] placeholder-[#012B23]/55 focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent font-mono shadow-xs"
                                @keyup.enter="runPublicTrack()"
                            />
                        </div>
                        <button
                            type="button"
                            @click="runPublicTrack()"
                            :disabled="trackingLoading"
                            class="h-12 px-8 rounded-2xl bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white font-bold text-sm transition-all duration-300 shadow-md shadow-[#BE2388]/30 hover:-translate-y-0.5 flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer shrink-0"
                        >
                            <span v-if="trackingLoading" class="inline-block w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                            <span v-else class="flex items-center gap-2">
                                <i class="bi bi-search text-xs" aria-hidden="true"></i>
                                <span>Lacak Pengiriman</span>
                            </span>
                        </button>
                    </div>

                    <!-- Sample Quick Pills -->
                    <div v-if="sampleShipments.length" class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-[#012B23] text-[11px] font-mono font-bold">Resi Sampel:</span>
                        <button
                            v-for="code in sampleShipments"
                            :key="code"
                            type="button"
                            @click="runPublicTrack(code)"
                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-[#012B23] text-[#012B23] hover:text-[#FAEFDB] border border-[#012B23]/30 text-[11px] font-mono transition cursor-pointer shadow-2xs font-bold"
                        >
                            {{ code }}
                        </button>
                    </div>

                    <!-- Error Alert -->
                    <div v-if="trackingError" class="mt-4 p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs flex items-center gap-2.5">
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
                    <div v-if="trackingResult" class="mt-6 pt-6 border-t border-[#012B23]/15 space-y-4">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 p-4 rounded-2xl bg-white border border-[#012B23]/15 shadow-xs">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-[10px] uppercase font-mono tracking-wider text-[#012B23] font-bold block">HASIL PELACAKAN RESI</span>
                                    <button
                                        type="button"
                                        @click="togglePublicPolling"
                                        :class="[
                                            'px-2 py-0.5 rounded text-[9px] font-mono font-bold inline-flex items-center gap-1 transition cursor-pointer',
                                            isPublicPolling ? 'bg-[#012B23] text-[#A7E4DB]' : 'bg-slate-200 text-slate-600'
                                        ]"
                                        :title="isPublicPolling ? 'Klik untuk jeda auto-sync' : 'Klik untuk aktifkan auto-sync'"
                                    >
                                        <span v-if="isPublicPolling" class="w-1.5 h-1.5 rounded-full bg-[#67C7C6] animate-pulse"></span>
                                        <span v-else class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>{{ isPublicPolling ? 'LIVE SYNC (30s)' : 'SYNC PAUSED' }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="syncPublicTracking(false)"
                                        :disabled="publicSyncing"
                                        class="p-1 rounded hover:bg-slate-100 text-[#012B23] transition cursor-pointer disabled:opacity-50 inline-flex items-center gap-1"
                                        title="Perbarui telemetri sekarang"
                                    >
                                        <i :class="['bi bi-arrow-clockwise text-xs', publicSyncing ? 'animate-spin text-[#BE2388]' : 'text-[#012B23]']"></i>
                                        <span class="text-[9px] font-mono text-slate-500 hidden sm:inline">{{ publicSyncing ? 'Sync...' : publicTimeAgo }}</span>
                                    </button>
                                </div>
                                <div class="text-base font-extrabold font-mono text-[#012B23]">
                                    {{ trackingResult.shipment_number || trackingResult.tracking_number }}
                                </div>
                                <div class="text-xs text-[#0A3D32] font-semibold mt-0.5">
                                    {{ trackingResult.origin?.city }} &rarr; {{ trackingResult.destination?.city }}
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-mono font-bold bg-[#BE2388] text-white">
                                {{ trackingResult.current_status || trackingResult.status }}
                            </span>
                        </div>

                        <!-- Progress Step Flow -->
                        <div class="p-4 rounded-2xl bg-white border border-[#012B23]/15 shadow-xs">
                            <div class="flex items-center justify-between text-xs font-mono font-bold">
                                <div
                                    v-for="step in lifecycleSteps"
                                    :key="step"
                                    class="flex flex-col items-center gap-1.5 flex-1 text-center"
                                >
                                    <div
                                        :class="[
                                            'w-7 h-7 rounded-full flex items-center justify-center text-xs transition-colors',
                                            isStepReached(step, trackingResult.status)
                                                 ? 'bg-[#BE2388] text-white ring-4 ring-[#BE2388]/20'
                                                : 'bg-[#FAEFDB] text-[#012B23]/40 border border-[#012B23]/20'
                                        ]"
                                    >
                                        <i v-if="isStepReached(step, trackingResult.status)" class="bi bi-check-lg" aria-hidden="true"></i>
                                        <span v-else class="w-1.5 h-1.5 rounded-full bg-[#012B23]/30"></span>
                                    </div>
                                    <span
                                        :class="[
                                            'text-[10px] hidden sm:block',
                                            isStepReached(step, trackingResult.status) ? 'text-[#012B23] font-bold' : 'text-[#012B23]/40'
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
                        <label for="origin-select" class="block font-bold text-[#012B23] mb-1.5">Pelabuhan / Hub Asal</label>
                        <select id="origin-select" v-model="calcOriginId" class="w-full h-11 px-3.5 bg-white border border-[#012B23]/15 rounded-xl text-[#012B23] font-medium focus:outline-none focus:ring-2 focus:ring-[#BE2388] shadow-xs">
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} - {{ loc.city }}, {{ loc.country }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="dest-select" class="block font-bold text-[#012B23] mb-1.5">Pelabuhan / Hub Tujuan</label>
                        <select id="dest-select" v-model="calcDestId" class="w-full h-11 px-3.5 bg-white border border-[#012B23]/15 rounded-xl text-[#012B23] font-medium focus:outline-none focus:ring-2 focus:ring-[#BE2388] shadow-xs">
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} - {{ loc.city }}, {{ loc.country }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="mode-select" class="block font-bold text-[#012B23] mb-1.5">Moda Transportasi</label>
                        <select id="mode-select" v-model="calcMode" class="w-full h-11 px-3.5 bg-white border border-[#012B23]/15 rounded-xl text-[#012B23] font-medium focus:outline-none focus:ring-2 focus:ring-[#BE2388] shadow-xs">
                            <option value="SEA">Laut (Sea Freight Container)</option>
                            <option value="AIR">Udara (Air Freight Cargo)</option>
                            <option value="LAND">Darat (Intermodal Road / Rail)</option>
                        </select>
                    </div>

                    <div>
                        <label for="weight-input" class="block font-bold text-[#012B23] mb-1.5">Estimasi Bobot Kargo (kg)</label>
                        <input
                            id="weight-input"
                            v-model.number="calcWeight"
                            type="number"
                            min="1"
                            class="w-full h-11 px-3.5 bg-white border border-[#012B23]/15 rounded-xl text-[#012B23] font-medium focus:outline-none focus:ring-2 focus:ring-[#BE2388] shadow-xs"
                            placeholder="Contoh: 250"
                        />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        @click="runTariffEstimate()"
                        :disabled="calcLoading"
                        class="h-11 px-6 rounded-xl bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white font-bold text-xs transition-all shadow-md shadow-[#BE2388]/30 flex items-center gap-2 disabled:opacity-60 cursor-pointer"
                    >
                        <span v-if="calcLoading" class="inline-block w-3.5 h-3.5 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                        <span v-else>Hitung Estimasi Biaya &amp; ETA</span>
                    </button>
                </div>

                <!-- Tariff Error -->
                <div v-if="calcError" class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs flex items-center gap-2">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <span>{{ calcError }}</span>
                </div>

                <!-- Tariff Result -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="calcResult" class="p-5 rounded-2xl bg-white border border-[#012B23]/15 space-y-3 text-xs shadow-xs">
                        <div class="flex items-center justify-between pb-3 border-b border-[#012B23]/10">
                            <div>
                                <span class="text-[10px] text-[#012B23]/60 font-mono font-semibold block">KORIDOR RUTE</span>
                                <div class="font-bold text-[#012B23]">
                                    {{ calcResult.origin.code }} ({{ calcResult.origin.city }}) &rarr; {{ calcResult.destination.code }} ({{ calcResult.destination.city }})
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-[#BE2388] text-white font-mono font-bold">
                                ~{{ calcResult.distance_km }} km
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4 py-1">
                            <div class="p-4 rounded-xl bg-[#FAEFDB] border border-[#012B23]/15 flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] text-[#012B23]/70 block font-mono font-semibold">ESTIMASI BIAYA</span>
                                    <div class="text-lg font-extrabold font-mono text-[#012B23] mt-0.5">
                                        {{ formatIdr(calcResult.total_cost_idr) }}
                                    </div>
                                    <span class="text-[11px] font-mono text-[#012B23]/70">
                                        &asymp; ${{ Number(calcResult.total_cost_usd).toFixed(2) }} USD
                                    </span>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-[#012B23]/10 text-[10px] text-[#012B23]/70 flex items-center gap-1">
                                    <i class="bi bi-shield-check text-[#BE2388] shrink-0" aria-hidden="true"></i>
                                    <span>Termasuk handling &amp; base fee</span>
                                </div>
                            </div>

                            <div class="p-4 rounded-xl bg-[#FAEFDB] border border-[#012B23]/15 flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] text-[#012B23]/70 block font-mono font-semibold">ESTIMASI TRANSIT</span>
                                    <div class="text-lg font-extrabold font-mono text-emerald-800 mt-0.5">
                                        {{ calcResult.estimated_transit_days }} Hari
                                    </div>
                                    <span class="text-[11px] font-mono text-[#012B23]/70">
                                        &asymp; {{ calcResult.estimated_transit_hours }} Jam (Bobot {{ calcResult.effective_weight_kg }} kg)
                                    </span>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-[#012B23]/10 text-[10px] text-[#012B23]/70 flex items-center gap-1">
                                    <i class="bi bi-speedometer2 text-[#BE2388] shrink-0" aria-hidden="true"></i>
                                    <span>Kecepatan rute standar</span>
                                </div>
                            </div>

                            <div class="p-4 rounded-xl bg-[#FAEFDB] border border-[#012B23]/15 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-1 mb-0.5">
                                        <span class="text-[10px] text-[#012B23]/70 font-mono font-semibold">JEJAK KARBON (GLEC)</span>
                                        <span class="inline-flex items-center gap-1 text-[9px] px-1.5 py-0.5 rounded-full font-mono font-bold bg-emerald-500/20 text-emerald-900 border border-emerald-600/30">
                                            <i class="bi bi-patch-check-fill text-emerald-600 text-[10px]" aria-hidden="true"></i> {{ calcCarbon?.factor_g_tkm }}g/tkm
                                        </span>
                                    </div>
                                    <div class="text-lg font-extrabold font-mono text-[#012B23] mt-0.5 flex items-baseline gap-1.5">
                                        <span>{{ calcCarbon?.emissions_kg }}</span>
                                        <span class="text-xs font-semibold text-[#012B23]/70">kg CO₂e</span>
                                    </div>
                                    <span class="text-[11px] font-mono text-[#012B23]/80 flex items-center gap-1 mt-0.5">
                                        <i class="bi bi-tree-fill text-emerald-700" aria-hidden="true"></i>
                                        <span>&asymp; {{ calcCarbon?.trees_equivalent }} pohon/thn offset</span>
                                    </span>
                                </div>
                                <div class="mt-2.5 pt-2 border-t border-[#012B23]/10 text-[10px] text-[#012B23]/70 flex items-center gap-1">
                                    <i class="bi bi-info-circle text-[#BE2388] shrink-0" aria-hidden="true"></i>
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
                    <i class="bi bi-search absolute left-3.5 top-3.5 text-[#012B23]/50 text-xs" aria-hidden="true"></i>
                    <input
                        v-model="hubQuery"
                        type="text"
                        placeholder="Cari kode pelabuhan, nama kota, atau negara..."
                        class="w-full h-11 pl-10 pr-4 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] placeholder-[#012B23]/40 focus:outline-none focus:ring-2 focus:ring-[#BE2388] shadow-xs"
                    />
                </div>

                <div class="max-h-64 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-3 pr-1">
                    <div
                        v-for="hub in filteredHubs"
                        :key="hub.id"
                        class="p-3.5 rounded-xl bg-white hover:bg-white/80 border border-[#012B23]/15 transition flex items-start justify-between gap-2 shadow-xs"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-extrabold text-xs text-[#BE2388]">{{ hub.code }}</span>
                                <span class="text-[9px] px-1.5 py-0.5 rounded bg-[#012B23] text-[#FAEFDB] border border-[#012B23]/20 font-bold font-mono">{{ hub.type }}</span>
                            </div>
                            <div class="font-bold text-xs text-[#012B23] truncate mt-0.5">{{ hub.name }}</div>
                            <div class="text-[11px] font-normal text-[#012B23]/70">{{ hub.city }}, {{ hub.country }}</div>
                        </div>
                        <div class="text-right font-mono text-[10px] text-[#012B23]/60 shrink-0">
                            {{ parseFloat(hub.latitude).toFixed(2) }},<br>{{ parseFloat(hub.longitude).toFixed(2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3 KEY STATS: HORIZONTALLY IN A SINGLE MINIMAL ROW DIRECTLY BENEATH IT -->
        <div class="mt-8 pt-8 border-t border-[#FAEFDB]/15 grid grid-cols-1 sm:grid-cols-3 gap-6 text-center">
            <div class="sm:border-r border-[#FAEFDB]/15 sm:pr-4">
                <div class="text-3xl sm:text-4xl font-extrabold font-mono text-[#FAEFDB] tracking-tight">
                    {{ displayShipments }}<span class="text-[#BE2388]">+</span>
                </div>
                <div class="text-xs font-semibold text-[#FAEFDB]/70 mt-1.5 font-mono uppercase tracking-wider">
                    Pengiriman Aktif
                </div>
            </div>
            <div class="sm:border-r border-[#FAEFDB]/15 sm:pr-4">
                <div class="text-3xl sm:text-4xl font-extrabold font-mono text-[#FAEFDB] tracking-tight">
                    {{ displayCarriers }}
                </div>
                <div class="text-xs font-semibold text-[#FAEFDB]/70 mt-1.5 font-mono uppercase tracking-wider">
                    Mitra Ekspedisi
                </div>
            </div>
            <div>
                <div class="text-3xl sm:text-4xl font-extrabold font-mono text-[#FAEFDB] tracking-tight">
                    {{ displayLocations }}
                </div>
                <div class="text-xs font-semibold text-[#FAEFDB]/70 mt-1.5 font-mono uppercase tracking-wider">
                    Pelabuhan &amp; Hub
                </div>
            </div>
        </div>
    </section>
</template>
