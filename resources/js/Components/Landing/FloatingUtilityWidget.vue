<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { useI18n } from '@/Utils/i18n';

const { t } = useI18n();
const emit = defineEmits(['trackingChange', 'tabChange']);

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('track');
watch(activeTab, (tab) => emit('tabChange', tab));

onMounted(() => {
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
const trackingInput = ref('');
const trackingLoading = ref(false);
const trackingError = ref('');
const trackingResult = ref(null);
watch(trackingResult, (result) => emit('trackingChange', result));

const isPublicPolling = ref(true);
const publicSyncing = ref(false);
const lastPublicSyncAt = ref(null);
const publicTimeAgo = ref('baru saja');
let publicPollTimer = null;
let publicTimeAgoTimer = null;
let latestPublicRequest = 0;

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
    const code = trackingResult.value?.shipment_number || trackingInput.value.trim();
    if (!code || trackingLoading.value) return;

    const requestId = latestPublicRequest;
    if (!silent) publicSyncing.value = true;

    try {
        const res = await fetch(`/track-public?tracking_number=${encodeURIComponent(code)}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (requestId !== latestPublicRequest) return;
        if (res.ok && data.found) {
            if (trackingResult.value?.shipment_number !== code) return;
            trackingResult.value = data.shipment;
            if (!silent) trackingError.value = '';
            lastPublicSyncAt.value = new Date();
            updatePublicTimeAgo();
        } else if (!silent) {
            trackingError.value = data.message || 'Gagal memperbarui status pengiriman.';
        }
    } catch {
        if (!silent && requestId === latestPublicRequest) {
            trackingError.value = 'Gagal menghubungi server. Data terakhir tetap ditampilkan.';
        }
    } finally {
        if (!silent && requestId === latestPublicRequest) publicSyncing.value = false;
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

const manualRefreshPublic = () => syncPublicTracking();

const runPublicTrack = async (customCode = null) => {
    const code = (customCode ?? trackingInput.value).trim();
    if (!code) {
        ++latestPublicRequest;
        stopPublicPolling();
        trackingLoading.value = false;
        publicSyncing.value = false;
        trackingResult.value = null;
        trackingError.value = 'Silakan masukkan nomor resi atau PO referensi.';
        return;
    }

    if (customCode) {
        trackingInput.value = customCode;
    }

    const requestId = ++latestPublicRequest;
    stopPublicPolling();
    trackingLoading.value = true;
    publicSyncing.value = false;
    trackingError.value = '';
    trackingResult.value = null;

    try {
        const res = await fetch(`/track-public?tracking_number=${encodeURIComponent(code)}`, {
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (requestId !== latestPublicRequest) return;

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
        if (requestId !== latestPublicRequest) return;
        trackingError.value = 'Gagal menghubungi server pelacakan. Silakan coba lagi.';
        stopPublicPolling();
    } finally {
        if (requestId === latestPublicRequest) trackingLoading.value = false;
    }
};

onMounted(() => {
    publicTimeAgoTimer = setInterval(updatePublicTimeAgo, 5000);
});

onUnmounted(() => {
    ++latestPublicRequest;
    stopPublicPolling();
    if (publicTimeAgoTimer) {
        clearInterval(publicTimeAgoTimer);
        publicTimeAgoTimer = null;
    }
});

const formatPublicDate = (value) => {
    if (!value) return 'Belum tersedia';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum tersedia';
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
};

// Tab 2: Tariff & ETA Estimator
const calcOriginId = ref('');
const calcDestId = ref('');
const calcMode = ref('SEA');
const calcWeight = ref('');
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

    if (!Number.isFinite(Number(calcWeight.value)) || Number(calcWeight.value) < 1) {
        calcError.value = 'Masukkan berat minimal 1 kg.';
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

const calcCarbon = computed(() => calcResult.value?.carbon);

const formatIdr = (num) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(num || 0);
};

const tools = [
    { id: 'track', label: 'hero.cta_track', icon: 'bi-box-seam' },
    { id: 'tariff', label: 'nav.tariff_calculator', icon: 'bi-calculator' },
];

defineExpose({
    setActiveTab: (tabName) => {
        activeTab.value = tabName;
    },
});
</script>

<template>
    <section id="utility-hub" aria-labelledby="landing-tools-title" class="tracking-wrap scroll-mt-28">
        <div class="rounded-[1.5rem] border border-[var(--landing-border)] bg-[var(--landing-panel)] p-5 sm:p-6">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-[var(--landing-border)] pb-5">
                <h2 id="landing-tools-title" class="mr-2 text-xl font-semibold tracking-tight lg:text-2xl">
                    {{ t('landing.shipment_tools') }}
                </h2>
                <div role="group" :aria-label="t('landing.shipment_tools')" class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="tool in tools"
                        :key="tool.id"
                        type="button"
                        :aria-pressed="activeTab === tool.id"
                        :class="activeTab === tool.id ? 'bg-[var(--landing-ink)] text-[var(--landing-paper)]' : 'text-[var(--landing-muted)] hover:bg-[var(--landing-paper)] hover:text-[var(--landing-ink)]'"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full px-3.5 text-sm font-medium"
                        @click="activeTab = tool.id"
                    >
                        <i :class="['bi', tool.icon]" aria-hidden="true"></i>
                        {{ t(tool.label) }}
                    </button>
                </div>
            </div>

            <!-- TAB 1: CEK RESI INSTAN -->
            <div v-if="activeTab === 'track'" class="space-y-5 relative z-10">
                <div>
                    <label for="tracking-main-input" class="block text-xs font-semibold text-[var(--landing-ink)] mb-2">
                        {{ t('utility.label_tracking_input') }}
                    </label>
                    <div class="landing-track-inputs flex flex-col gap-3">
                        <div class="relative flex-1">
                            <i class="bi bi-upc-scan absolute left-4 top-3.5 text-[var(--landing-muted)]" aria-hidden="true"></i>
                            <input
                                id="tracking-main-input"
                                v-model="trackingInput"
                                type="text"
                                :placeholder="t('utility.placeholder_tracking')"
                                maxlength="50"
                                class="w-full h-12 pl-11 pr-4 bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)] rounded-xl text-base font-medium placeholder-[var(--landing-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--landing-accent)] focus:border-transparent font-mono shadow-xs"
                                @keyup.enter="runPublicTrack()"
                            />
                        </div>
                        <button
                            type="button"
                            @click="runPublicTrack()"
                            :disabled="trackingLoading"
                            class="landing-action landing-action-primary min-h-12 shrink-0 px-6 disabled:opacity-60"
                        >
                            <span v-if="trackingLoading" class="inline-block w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                            <span v-else class="flex items-center gap-2">
                                <i class="bi bi-search text-xs" aria-hidden="true"></i>
                                <span>{{ t('utility.btn_track') }}</span>
                            </span>
                        </button>
                    </div>

                    <!-- Error Alert -->
                    <div v-if="trackingError" role="alert" class="mt-4 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-400/30 text-rose-800 dark:text-rose-200 text-xs flex items-center gap-2.5">
                        <i class="bi bi-exclamation-triangle-fill text-rose-600 dark:text-rose-300 text-base" aria-hidden="true"></i>
                        <span>{{ trackingError }}</span>
                    </div>
                </div>

                <!-- Tracking Result Drawer -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="trackingResult" class="mt-6 pt-6 border-t border-[var(--landing-border)] space-y-4">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-[10px] uppercase font-mono tracking-wider text-[var(--landing-muted)] font-semibold block">HASIL PELACAKAN RESI</span>
                                    <button
                                        type="button"
                                        @click="togglePublicPolling"
                                        :class="[
                                            'min-h-11 px-2 rounded text-xs font-semibold inline-flex items-center gap-1 transition cursor-pointer',
                                            isPublicPolling ? 'bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)]' : 'border border-[var(--landing-border)] text-[var(--landing-muted)]'
                                        ]"
                                        :title="isPublicPolling ? 'Klik untuk jeda auto-sync' : 'Klik untuk aktifkan auto-sync'"
                                    >

                                        <span>{{ isPublicPolling ? 'AUTO REFRESH (30 dtk)' : 'REFRESH DIJEDA' }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="manualRefreshPublic"
                                        :disabled="publicSyncing"
                                        aria-label="Perbarui pelacakan"
                                        class="min-h-11 min-w-11 justify-center rounded hover:bg-[var(--landing-paper)] text-[var(--landing-muted)] transition cursor-pointer disabled:opacity-50 inline-flex items-center gap-1"
                                        title="Sinkronisasi sekarang"
                                    >
                                        <i :class="['bi bi-arrow-clockwise text-xs', publicSyncing ? 'animate-spin text-[var(--landing-accent-hover)]' : 'text-[var(--landing-muted)]']"></i>
                                    </button>
                                </div>
                                <div class="text-base font-extrabold font-mono text-[var(--landing-ink)]">
                                    {{ trackingResult.shipment_number }}
                                </div>
                                <div class="mt-1 text-[11px] text-[var(--landing-muted)]">Diperbarui {{ publicTimeAgo }}</div>
                            </div>
                            <span class="rounded-full bg-[var(--landing-paper)] border border-[var(--landing-border)] px-3 py-1.5 text-xs font-semibold text-[var(--landing-ink)]">
                                {{ trackingResult.current_status?.replaceAll('_', ' ') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-xl bg-[var(--landing-paper)] px-5 py-4 text-sm">
                            <div>
                                <span class="block text-[10px] uppercase tracking-wide text-[var(--landing-muted)]">Asal</span>
                                <strong class="text-[var(--landing-ink)]">{{ trackingResult.origin?.city || trackingResult.origin?.name || 'Belum tersedia' }}</strong>
                                <span class="block text-xs text-[var(--landing-muted)]">{{ trackingResult.origin?.code }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase tracking-wide text-[var(--landing-muted)]">Tujuan</span>
                                <strong class="text-[var(--landing-ink)]">{{ trackingResult.destination?.city || trackingResult.destination?.name || 'Belum tersedia' }}</strong>
                                <span class="block text-xs text-[var(--landing-muted)]">{{ trackingResult.destination?.code }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase tracking-wide text-[var(--landing-muted)]">Perkiraan tiba</span>
                                <strong class="text-[var(--landing-ink)]">{{ formatPublicDate(trackingResult.estimated_arrival) }}</strong>
                                <span v-if="trackingResult.is_delayed" class="block text-xs font-medium text-amber-800">Terlambat sekitar {{ trackingResult.delay_duration_hours }} jam</span>
                            </div>
                        </div>

                        <div v-if="trackingResult.recent_events?.length" class="border-t border-[var(--landing-border)] pt-4">
                            <h3 class="text-sm font-semibold text-[var(--landing-ink)] mb-3">Pembaruan terbaru</h3>
                            <ol class="space-y-3">
                                <li v-for="event in trackingResult.recent_events" :key="event.id" class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1 sm:gap-3 text-xs">
                                    <div>
                                        <strong class="text-[var(--landing-ink)]">{{ event.status?.replaceAll('_', ' ') }}</strong>
                                        <span class="block text-[var(--landing-muted)]">{{ event.location?.city || event.location?.name || 'Lokasi belum tersedia' }}</span>
                                    </div>
                                    <time class="shrink-0 text-[var(--landing-muted)]" :datetime="event.occurred_at">{{ formatPublicDate(event.occurred_at) }}</time>
                                </li>
                            </ol>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- TAB 2: CEK TARIF & ETA -->
            <div v-if="activeTab === 'tariff'" class="space-y-5 relative z-10">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label for="origin-select" class="block font-semibold text-[var(--landing-ink)] mb-1.5">Pelabuhan / Hub Asal</label>
                        <select id="origin-select" v-model="calcOriginId" class="w-full h-11 px-3.5 bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)] rounded-xl font-medium focus:outline-none focus:ring-2 focus:ring-[var(--landing-accent)] shadow-xs">
                            <option value="" disabled>Pilih lokasi</option>
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} - {{ loc.city }}, {{ loc.country }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="dest-select" class="block font-semibold text-[var(--landing-ink)] mb-1.5">Pelabuhan / Hub Tujuan</label>
                        <select id="dest-select" v-model="calcDestId" class="w-full h-11 px-3.5 bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)] rounded-xl font-medium focus:outline-none focus:ring-2 focus:ring-[var(--landing-accent)] shadow-xs">
                            <option value="" disabled>Pilih lokasi</option>
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} - {{ loc.city }}, {{ loc.country }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="mode-select" class="block font-semibold text-[var(--landing-ink)] mb-1.5">Moda Transportasi</label>
                        <select id="mode-select" v-model="calcMode" class="w-full h-11 px-3.5 bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)] rounded-xl font-medium focus:outline-none focus:ring-2 focus:ring-[var(--landing-accent)] shadow-xs">
                            <option value="SEA">Laut (Sea Freight Container)</option>
                            <option value="AIR">Udara (Air Freight Cargo)</option>
                            <option value="LAND">Darat (Intermodal Road / Rail)</option>
                        </select>
                    </div>

                    <div>
                        <label for="weight-input" class="block font-semibold text-[var(--landing-ink)] mb-1.5">Estimasi Bobot Kargo (kg)</label>
                        <input
                            id="weight-input"
                            v-model.number="calcWeight"
                            type="number"
                            min="1"
                            class="w-full h-11 px-3.5 bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)] rounded-xl font-medium focus:outline-none focus:ring-2 focus:ring-[var(--landing-accent)] shadow-xs"
                            placeholder="Berat dalam kg"
                        />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        @click="runTariffEstimate()"
                        :disabled="calcLoading"
                        class="h-11 px-6 rounded-full bg-[var(--landing-accent)] hover:bg-[var(--landing-accent-hover)] text-white font-semibold text-xs transition-all shadow-xs flex items-center gap-2 disabled:opacity-60 cursor-pointer"
                    >
                        <span v-if="calcLoading" class="inline-block w-3.5 h-3.5 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                        <span v-else>Hitung Estimasi Biaya &amp; ETA</span>
                    </button>
                </div>

                <!-- Tariff Error -->
                <div v-if="calcError" class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-400/30 text-rose-800 dark:text-rose-200 text-xs flex items-center gap-2">
                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                    <span>{{ calcError }}</span>
                </div>

                <!-- Tariff Result -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="calcResult" class="p-5 rounded-2xl bg-[var(--landing-panel)] border border-[var(--landing-border)] text-[var(--landing-ink)] space-y-3 text-xs shadow-sm">
                        <div class="flex items-center justify-between pb-3 border-b border-[var(--landing-border)]">
                            <div>
                                <span class="text-[10px] text-[var(--landing-muted)] font-mono font-semibold block">KORIDOR RUTE</span>
                                <div class="font-bold text-[var(--landing-ink)]">
                                    {{ calcResult.origin.code }} ({{ calcResult.origin.city }}) &rarr; {{ calcResult.destination.code }} ({{ calcResult.destination.city }})
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[var(--landing-paper)] border border-[var(--landing-border)] text-[var(--landing-ink)] font-mono font-semibold text-xs">
                                ~{{ calcResult.distance_km }} km
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4 py-1">
                            <div class="p-4 rounded-xl bg-[var(--landing-paper)] border border-[var(--landing-border)] flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] text-[var(--landing-muted)] block font-mono font-semibold">ESTIMASI BIAYA</span>
                                    <div class="text-lg font-extrabold font-mono text-[var(--landing-ink)] mt-0.5">
                                        {{ formatIdr(calcResult.total_cost_idr) }}
                                    </div>
                                    <span class="text-[11px] font-mono text-[var(--landing-muted)]">
                                        &asymp; ${{ Number(calcResult.total_cost_usd).toFixed(2) }} USD
                                    </span>
                                </div>
                            </div>

                            <div class="p-4 rounded-xl bg-[var(--landing-paper)] border border-[var(--landing-border)] flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] text-[var(--landing-muted)] block font-mono font-semibold">ESTIMASI TRANSIT</span>
                                    <div class="text-lg font-extrabold font-mono text-[var(--landing-ink)] mt-0.5">
                                        {{ calcResult.estimated_transit_days }} Hari
                                    </div>
                                    <span class="text-[11px] font-mono text-[var(--landing-muted)]">
                                        Moda: {{ calcResult.transport_mode }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="calcCarbon" class="rounded-xl border border-white/15 p-4">
                                <p class="text-[var(--landing-muted)]">Estimasi emisi</p>
                                <p class="mt-1 text-lg font-bold">{{ calcCarbon.emissions_kg }} kg CO&#8322;e</p>
                                <p class="text-[var(--landing-muted)]">{{ calcCarbon.factor_g_tkm }} g CO&#8322;e/tkm</p>
                            </div>
                        </div>

                        <div v-if="calcResult.exchange_rate || calcResult.benchmark_source" class="pt-3 border-t border-[var(--landing-border)] flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--landing-muted)]">
                            <span v-if="calcResult.exchange_rate" class="font-mono tabular-nums">
                                1 USD = Rp {{ Number(calcResult.exchange_rate.rate).toLocaleString('id-ID') }} &bull; {{ calcResult.exchange_rate.source }}
                                ({{ calcResult.exchange_rate.is_live ? 'Live' : 'Fallback' }})
                            </span>
                            <span v-if="calcResult.benchmark_source">
                                Acuan: <strong class="font-semibold text-[var(--landing-ink)]">{{ calcResult.benchmark_source }}</strong>
                            </span>
                        </div>
                    </div>
                </Transition>
            </div>

        </div>

    </section>
</template>
