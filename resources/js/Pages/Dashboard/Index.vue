<script setup>
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, watch, defineAsyncComponent } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import VehicleGraphic from '@/Components/VehicleGraphic.vue';
import CustomerSlideBanner from '@/Components/CustomerSlideBanner.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

const DashboardCharts = defineAsyncComponent(() => import('@/Components/DashboardCharts.vue'));
const ShipmentRouteMap = defineAsyncComponent(() => import('@/Components/ShipmentRouteMap.vue'));
const BillOfLadingModal = defineAsyncComponent(() => import('@/Components/BillOfLadingModal.vue'));
const QuickCheckpointModal = defineAsyncComponent(() => import('@/Components/QuickCheckpointModal.vue'));
const ResolveExceptionModal = defineAsyncComponent(() => import('@/Components/ResolveExceptionModal.vue'));

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');
const isOperator = computed(() => user.value.role === 'operator');
const isCustomer = computed(() => user.value.role === 'customer');

// Customer Interactive Real-Time Tracking State
const customerShipments = computed(() => props.stats.recent_shipments || []);
const selectedShipmentId = ref(null);
const shipmentSearch = ref('');
const statusFilterTab = ref('ALL'); // ALL, IN_TRANSIT, DELIVERED, DELAYED
const showBolModal = ref(false);
const copiedLink = ref(false);
const copiedShipmentNumber = ref(null);

const copyPublicTrackingLink = (shipmentNumber) => {
    if (!shipmentNumber) return;
    const url = `${window.location.origin}/?track=${encodeURIComponent(shipmentNumber)}`;

    if (typeof navigator !== 'undefined' && navigator.share && /mobile|android|iphone/i.test(navigator.userAgent)) {
        navigator.share({
            title: `Lacak Pengiriman ${shipmentNumber} - CargoTrace`,
            text: `Pantau posisi real-time kargo ${shipmentNumber} via CargoTrace:`,
            url: url,
        }).catch(() => {
            copyToClipboard(url, shipmentNumber);
        });
    } else {
        copyToClipboard(url, shipmentNumber);
    }
};

const copyToClipboard = (url, shipmentNumber) => {
    const markCopied = () => {
        copiedLink.value = true;
        copiedShipmentNumber.value = shipmentNumber;
        setTimeout(() => {
            copiedLink.value = false;
            copiedShipmentNumber.value = null;
        }, 2500);
    };

    if (typeof navigator !== 'undefined' && navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(markCopied).catch(() => {
            legacyCopy(url);
            markCopied();
        });
    } else {
        legacyCopy(url);
        markCopied();
    }
};

const legacyCopy = (text) => {
    if (typeof document === 'undefined') return;
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.position = 'fixed';
    textArea.style.left = '-9999px';
    document.body.appendChild(textArea);
    textArea.select();
    try {
        document.execCommand('copy');
    } catch {
        // ignore
    }
    document.body.removeChild(textArea);
};

const carrierModeIcon = (mode) => {
    switch ((mode || '').toUpperCase()) {
        case 'AIR': return 'bi-airplane-fill';
        case 'LAND': return 'bi-truck-front-fill';
        default: return 'bi-water';
    }
};

// Mission Control & Quick Action State (Operator & Admin)
const showQuickCheckpointModal = ref(false);
const quickCheckpointTargetShipment = ref(null);
const showResolveModal = ref(false);
const activeExceptionToResolve = ref(null);

const openQuickCheckpoint = (shipment = null) => {
    quickCheckpointTargetShipment.value = shipment;
    showQuickCheckpointModal.value = true;
};

const openResolveModal = (exc) => {
    activeExceptionToResolve.value = exc;
    showResolveModal.value = true;
};

const selectedCarbon = computed(() => {
    return estimateCarbonFootprint(selectedShipment.value);
});

const latestWeather = computed(() => {
    if (!selectedShipment.value) return null;
    const events = selectedShipment.value.tracking_events || [];
    for (let i = events.length - 1; i >= 0; i--) {
        if (events[i].weather_snapshot) {
            return events[i].weather_snapshot;
        }
    }
    return null;
});

watch(
    () => customerShipments.value,
    (list) => {
        if (!selectedShipmentId.value && list.length > 0) {
            selectedShipmentId.value = list[0].id;
        } else if (selectedShipmentId.value && !list.some((s) => s.id === selectedShipmentId.value)) {
            selectedShipmentId.value = list[0]?.id || null;
        }
    },
    { immediate: true }
);

const selectedShipment = computed(() => {
    return (
        customerShipments.value.find((s) => s.id === selectedShipmentId.value) ||
        customerShipments.value[0] ||
        null
    );
});

const filteredCustomerShipments = computed(() => {
    let list = customerShipments.value;
    if (shipmentSearch.value.trim()) {
        const q = shipmentSearch.value.trim().toLowerCase();
        list = list.filter(
            (s) =>
                (s.shipment_number || '').toLowerCase().includes(q) ||
                (s.cargo_type || '').toLowerCase().includes(q) ||
                (s.carrier?.name || '').toLowerCase().includes(q) ||
                (s.origin_location?.name || '').toLowerCase().includes(q) ||
                (s.destination_location?.name || '').toLowerCase().includes(q)
        );
    }
    if (statusFilterTab.value === 'IN_TRANSIT') {
        list = list.filter((s) => s.current_status === 'IN_TRANSIT');
    } else if (statusFilterTab.value === 'DELIVERED') {
        list = list.filter((s) => s.current_status === 'DELIVERED');
    } else if (statusFilterTab.value === 'DELAYED') {
        list = list.filter((s) => s.is_delayed);
    }
    return list;
});

// Real-Time Polling & Live Telemetry Sync
const isAutoSync = ref(true);
const isSyncing = ref(false);
const lastSyncedAt = ref(new Date());
let pollTimer = null;

const syncLive = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;
    router.reload({
        only: ['stats'],
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            isSyncing.value = false;
            lastSyncedAt.value = new Date();
        },
    });
};

const toggleAutoSync = () => {
    isAutoSync.value = !isAutoSync.value;
    if (isAutoSync.value) {
        startPolling();
    } else {
        stopPolling();
    }
};

const startPolling = () => {
    stopPolling();
    pollTimer = setInterval(() => {
        if (isAutoSync.value && typeof document !== 'undefined' && !document.hidden) {
            syncLive();
        }
    }, 30000);
};

const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

onMounted(() => {
    startPolling();
});

onUnmounted(() => {
    stopPolling();
});

const statusBadgeClass = (st) => {
    switch (st) {
        case 'CREATED':
            return 'bg-slate-500/15 text-[#F0F5F7] border-[#B8D0DE]/25';
        case 'BOOKED':
        case 'PICKED_UP':
            return 'bg-[#101820] text-[#F0F5F7] border-[#F43F5E]';
        case 'IN_TRANSIT':
            return 'bg-amber-500/15 text-amber-300 border-amber-600/30';
        case 'DELIVERED':
            return 'bg-emerald-500/15 text-emerald-300 border-emerald-600/30';
        case 'CANCELLED':
            return 'bg-rose-500/15 text-rose-300 border-rose-600/30';
        default:
            return 'bg-slate-500/15 text-[#F0F5F7] border-[#B8D0DE]/25';
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="isCustomer ? 'Customer Cargo Tracking' : 'Operational Dashboard'" />

        <!-- CUSTOMER VIEW (Warm Bone 30% Surface with Deep Teal 60% and Vivid Magenta 10%) -->
        <div v-if="isCustomer" class="space-y-4">
            <!-- Maritime Operational Slide Banner -->
            <CustomerSlideBanner />

            <!-- Header Banner (Welcome & Sync Controls in Warm Bone - Clean Minimalist) -->
            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 shadow-xs text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-[#F0F5F7]">
                            Pelacakan Kargo
                        </h1>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#101820] text-[#F0F5F7] text-[10px] font-mono font-bold tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>LIVE TELEMETRY</span>
                        </span>
                    </div>
                    <p class="text-xs text-[#B8D0DE] font-medium">
                        Selamat datang, <strong class="text-[#F0F5F7]">{{ user.name }}</strong>. Pantau pergerakan armada dan estimasi tiba kargo secara langsung.
                    </p>
                </div>

                <!-- Sync Controls -->
                <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] text-[10px] font-mono font-bold shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Auto-Sync 30s</span>
                    </span>
                    <button
                        type="button"
                        @click="syncLive"
                        :disabled="isSyncing"
                        class="px-3.5 py-1.5 text-xs font-semibold bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] rounded-full transition shadow-xs inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                        title="Perbarui data pelacakan kargo"
                        aria-label="Perbarui data pelacakan kargo"
                    >
                        <i :class="['bi bi-arrow-clockwise', isSyncing ? 'animate-spin' : '']"></i>
                        <span>{{ isSyncing ? 'Sinkron...' : 'Perbarui' }}</span>
                    </button>
                </div>
            </div>

            <!-- 4 Clean Customer KPI Cards in Warm Bone (30% Surface) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Card 1: Total Kargo -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition">
                    <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-1.5">
                        <span>Total Kargo</span>
                        <div class="w-7 h-7 rounded-xl bg-[#354B60] text-[#F0F5F7] border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-[#F0F5F7] font-mono">{{ stats.total_shipments }}</div>
                    <div class="text-[10px] text-[#B8D0DE] mt-0.5 font-medium">Kontainer terdaftar akun</div>
                </div>

                <!-- Card 2: Dalam Perjalanan (In Transit) -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition">
                    <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-1.5">
                        <span>Dalam Pelayaran</span>
                        <div class="w-7 h-7 rounded-xl bg-[#101820] text-amber-400 border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-water"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-amber-400 font-mono">{{ stats.in_transit }}</div>
                    <div class="text-[10px] text-[#B8D0DE] mt-0.5 font-medium">Sedang menuju destinasi</div>
                </div>

                <!-- Card 3: Tiba di Tujuan (Delivered) -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition">
                    <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-1.5">
                        <span>Tuntas Terkirim</span>
                        <div class="w-7 h-7 rounded-xl bg-[#101820] text-emerald-400 border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-emerald-400 font-mono">{{ stats.delivered }}</div>
                    <div class="text-[10px] text-[#B8D0DE] mt-0.5 font-medium">Tiba di pelabuhan tujuan</div>
                </div>

                <!-- Card 4: Terlambat / Delay -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition">
                    <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-1.5">
                        <span>Keterlambatan</span>
                        <div class="w-7 h-7 rounded-xl bg-[#101820] text-rose-400 border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-clock-history"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-rose-400 font-mono">{{ stats.delayed }}</div>
                    <div class="text-[10px] text-[#B8D0DE] mt-0.5 font-medium">Delay rate: <strong class="text-rose-400 font-mono">{{ stats.delay_rate }}%</strong></div>
                </div>
            </div>

            <!-- Interactive Split Real-Time Tracking Zone in Warm Bone & Deep Teal -->
            <div class="flex flex-col lg:flex-row gap-5 items-start">
                <!-- Left Column: Shipment Selector & Route Checkpoints Timeline -->
                <div class="w-full lg:w-80 xl:w-96 shrink-0 flex flex-col gap-4">
                    <!-- Shipment Selector Card in Warm Bone (30% Surface) -->
                    <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs w-full text-[#F0F5F7]">
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#B8D0DE]/18">
                            <div>
                                <h2 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider">Kargo Aktif</h2>
                                <p class="text-[11px] text-[#B8D0DE]">Pilih kargo untuk melihat peta rute</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#101820] text-[#F0F5F7] font-mono text-[10px] font-bold">
                                {{ filteredCustomerShipments.length }} Kargo
                            </span>
                        </div>

                        <!-- Search & Quick Filters -->
                        <div class="space-y-2 mb-3">
                            <div class="relative">
                                <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs pointer-events-none"></i>
                                <input
                                    v-model="shipmentSearch"
                                    type="text"
                                    placeholder="Cari resi / jenis kargo..."
                                    class="w-full h-8 pl-8 pr-3 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-1 focus:ring-[#F43F5E] focus:border-[#F43F5E]"
                                />
                            </div>

                            <div class="flex items-center gap-1.5 text-[10px] font-semibold">
                                <button
                                    type="button"
                                    @click="statusFilterTab = 'ALL'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg transition cursor-pointer',
                                        statusFilterTab === 'ALL' ? 'bg-[#101820] text-[#F0F5F7] shadow-2xs font-bold' : 'bg-[#354B60] text-[#B8D0DE] border border-[#B8D0DE]/18 hover:bg-[#101820]'
                                    ]"
                                >
                                    Semua
                                </button>
                                <button
                                    type="button"
                                    @click="statusFilterTab = 'IN_TRANSIT'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg transition cursor-pointer',
                                        statusFilterTab === 'IN_TRANSIT' ? 'bg-[#101820] text-[#F0F5F7] shadow-2xs font-bold' : 'bg-[#354B60] text-[#B8D0DE] border border-[#B8D0DE]/18 hover:bg-[#101820]'
                                    ]"
                                >
                                    Berjalan
                                </button>
                                <button
                                    type="button"
                                    @click="statusFilterTab = 'DELAYED'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg transition cursor-pointer',
                                        statusFilterTab === 'DELAYED' ? 'bg-rose-800 text-white shadow-2xs font-bold' : 'bg-[#354B60] text-[#B8D0DE] border border-[#B8D0DE]/18 hover:bg-[#101820]'
                                    ]"
                                >
                                    Terlambat
                                </button>
                            </div>
                        </div>

                        <!-- Shipments Scrollable List -->
                        <div v-if="filteredCustomerShipments.length" class="max-h-80 overflow-y-auto space-y-2 pr-1.5 delixie-scrollbar">
                            <div
                                v-for="s in filteredCustomerShipments"
                                :key="s.id"
                                @click="selectedShipmentId = s.id"
                                :class="[
                                    'w-full text-left p-3 rounded-xl border transition cursor-pointer relative group block',
                                    selectedShipmentId === s.id
                                        ? 'bg-[#101820]/75 border-2 border-[#F43F5E] backdrop-blur-[12px] shadow-xs ring-1 ring-[#F43F5E]/30'
                                        : 'bg-[#101820]/65 hover:bg-[#354B60]/40 hover:border-[#F43F5E]/60 border-[#B8D0DE]/15 backdrop-blur-[12px] shadow-2xs'
                                ]"
                            >
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono font-bold text-xs text-[#F0F5F7]">
                                            {{ s.shipment_number }}
                                        </span>
                                        <button
                                            type="button"
                                            @click.stop="copyPublicTrackingLink(s.shipment_number)"
                                            class="w-6 h-6 rounded flex items-center justify-center text-[#B8D0DE] hover:text-[#F43F5E] hover:bg-[#101820] transition"
                                            :title="`Salin link lacak publik ${s.shipment_number}`"
                                        >
                                            <i :class="['bi', copiedLink && copiedShipmentNumber === s.shipment_number ? 'bi-check2 text-emerald-600 font-bold' : 'bi-share text-[11px]']"></i>
                                        </button>
                                    </div>
                                    <span :class="['px-2 py-0.5 rounded border text-[9px] font-mono font-bold', statusBadgeClass(s.current_status)]">
                                        {{ s.current_status }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-[#B8D0DE] truncate font-medium">
                                    {{ s.cargo_type || 'General Cargo' }} &bull; {{ s.carrier?.name || 'Carrier' }}
                                </div>
                                <div class="flex items-center justify-between mt-2 pt-2 border-t border-[#B8D0DE]/18 text-[10px] text-[#B8D0DE]/80 font-mono">
                                    <span>{{ s.origin_location?.code }} &rarr; {{ s.destination_location?.code }}</span>
                                    <span v-if="s.is_delayed" class="text-rose-700 font-bold">
                                        +{{ s.delay_duration_hours }}j Delay
                                    </span>
                                    <span v-else class="text-emerald-800 font-semibold">
                                        On-Time
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="py-6 text-center text-xs text-[#B8D0DE]/70 font-medium">
                            Tidak ada pengiriman sesuai filter.
                        </div>
                    </div>

                    <!-- Route Checkpoints Timeline Card in Warm Bone -->
                    <div v-if="selectedShipment" class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs w-full text-[#F0F5F7]">
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#B8D0DE]/18">
                            <h2 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider flex items-center gap-1.5">
                                <i class="bi bi-signpost-split text-[#F0F5F7]"></i>
                                <span>Timeline Checkpoint</span>
                            </h2>
                            <span class="text-[10px] font-mono text-[#B8D0DE] font-semibold">
                                {{ (selectedShipment.tracking_events || []).length }} Checkpoint
                            </span>
                        </div>

                        <!-- Vertical Checkpoint List -->
                        <div class="relative pl-4 space-y-4 before:absolute before:left-1.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#101820]/20">
                            <!-- Origin Node -->
                            <div class="relative">
                                <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-emerald-600 ring-4 ring-[#354B60]"></span>
                                <div class="text-[10px] font-mono uppercase font-bold text-emerald-800">Asal (Origin)</div>
                                <div class="text-xs font-bold text-[#F0F5F7]">{{ selectedShipment.origin_location?.name }}</div>
                                <div class="text-[10px] text-[#B8D0DE] font-mono">
                                    {{ selectedShipment.expected_departure ? new Date(selectedShipment.expected_departure).toLocaleDateString([], { day: 'numeric', month: 'short' }) : '-' }}
                                </div>
                            </div>

                            <!-- Recorded Events -->
                            <div
                                v-for="(evt, idx) in (selectedShipment.tracking_events || []).slice().sort((a,b) => new Date(a.occurred_at) - new Date(b.occurred_at))"
                                :key="evt.id || idx"
                                class="relative"
                            >
                                <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-[#F43F5E] ring-4 ring-[#354B60]"></span>
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] font-mono font-bold text-[#B8D0DE] uppercase">
                                        {{ evt.location?.name || `Checkpoint #${idx + 1}` }}
                                    </span>
                                    <span class="text-[9px] font-mono text-[#B8D0DE]/70 font-semibold">
                                        {{ new Date(evt.occurred_at).toLocaleDateString([], { day: 'numeric', month: 'short' }) }}
                                    </span>
                                </div>
                                <div class="text-xs text-[#F0F5F7] font-semibold">{{ evt.status }}</div>
                                <div v-if="evt.weather_snapshot" class="mt-1 text-[10px] text-amber-400 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] px-2 py-0.5 rounded-md inline-flex items-center gap-1 font-mono shadow-2xs">
                                    <i class="bi bi-cloud-sun text-amber-600"></i>
                                    <span>{{ evt.weather_snapshot.condition }} &bull; {{ evt.weather_snapshot.temperature }}°C</span>
                                </div>
                            </div>

                            <!-- Destination Node -->
                            <div class="relative">
                                <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-rose-600 ring-4 ring-[#354B60]"></span>
                                <div class="text-[10px] font-mono uppercase font-bold text-rose-800">Tujuan (Destination)</div>
                                <div class="text-xs font-bold text-[#F0F5F7]">{{ selectedShipment.destination_location?.name }}</div>
                                <div class="text-[10px] text-[#B8D0DE] font-mono font-semibold">
                                    ETA: {{ (selectedShipment.estimated_arrival || selectedShipment.expected_arrival) ? new Date(selectedShipment.estimated_arrival || selectedShipment.expected_arrival).toLocaleDateString([], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Cargo Spec Overview & Real-Time Track Monitoring Map -->
                <div class="flex-1 min-w-0 w-full flex flex-col gap-4">
                    <!-- Tracking Header & Live Telemetry Cockpit (Clean High Density) -->
                    <div v-if="selectedShipment" class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 sm:p-5 shadow-xs text-[#F0F5F7]">
                        <!-- Top Header & Action Buttons -->
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 mb-3 border-b border-[#B8D0DE]/18">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-xs font-mono font-bold text-[#B8D0DE] uppercase">Resi Pengiriman</span>
                                    <span :class="['px-2 py-0.5 rounded border text-[10px] font-mono font-bold', statusBadgeClass(selectedShipment.current_status)]">
                                        {{ selectedShipment.current_status }}
                                    </span>
                                    <span v-if="selectedShipment.is_delayed" class="px-2 py-0.5 rounded bg-rose-500/15 border border-rose-300 text-rose-400 text-[10px] font-mono font-bold">
                                        TERLAMBAT (+{{ selectedShipment.delay_duration_hours }}j)
                                    </span>
                                    <span v-else class="px-2 py-0.5 rounded bg-emerald-500/15 border border-emerald-300 text-emerald-400 text-[10px] font-mono font-bold">
                                        SESUAI JADWAL
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#101820] text-[#F0F5F7] text-[10px] font-mono font-bold uppercase">
                                        {{ selectedShipment.carrier?.transport_mode || 'SEA' }} FREIGHT
                                    </span>
                                </div>
                                <h3 class="text-xl sm:text-2xl font-black text-[#F0F5F7] font-mono tracking-tight">
                                    {{ selectedShipment.shipment_number }}
                                </h3>
                            </div>

                            <!-- Quick Action Buttons -->
                            <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
                                <button
                                    type="button"
                                    @click="copyPublicTrackingLink(selectedShipment.shipment_number)"
                                    :class="[
                                        'px-3 py-1.5 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer shadow-2xs',
                                        copiedLink && copiedShipmentNumber === selectedShipment.shipment_number
                                            ? 'bg-emerald-500/20 border-emerald-500 text-emerald-400 font-bold'
                                            : 'bg-[#101820] hover:bg-[#354B60] border-[#B8D0DE]/18 text-[#F0F5F7]'
                                    ]"
                                    :title="`Bagikan link pelacakan publik untuk ${selectedShipment.shipment_number}`"
                                >
                                    <i :class="['bi text-xs', copiedLink && copiedShipmentNumber === selectedShipment.shipment_number ? 'bi-check2 text-emerald-400 font-bold' : 'bi-share text-[#F43F5E]']"></i>
                                    <span>{{ copiedLink && copiedShipmentNumber === selectedShipment.shipment_number ? 'Tersalin!' : 'Bagi Link' }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="showBolModal = true"
                                    class="px-3 py-1.5 rounded-xl border border-[#B8D0DE]/18 bg-[#101820] hover:bg-[#354B60]/90 text-xs font-semibold text-[#F0F5F7] inline-flex items-center gap-1.5 transition cursor-pointer shadow-2xs"
                                    title="Cetak atau unduh dokumen Bill of Lading resmi"
                                >
                                    <i class="bi bi-file-earmark-text text-[#F43F5E]"></i>
                                    <span>e-B/L</span>
                                </button>

                                <Link
                                    :href="`/shipments/${selectedShipment.id}`"
                                    class="px-3.5 py-1.5 rounded-xl bg-[#101820] hover:bg-[#101820] text-[#F0F5F7] text-xs font-semibold inline-flex items-center gap-1.5 transition shadow-xs cursor-pointer"
                                >
                                    <span>Detail Kargo</span>
                                    <i class="bi bi-arrow-right text-xs"></i>
                                </Link>
                            </div>
                        </div>

                        <!-- Compact Specs Strip (Armada, Payload, Carbon, Weather) -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 p-3 rounded-xl bg-[#101820] border border-[#B8D0DE]/18 text-xs mb-3">
                            <div>
                                <span class="text-[10px] font-mono uppercase text-[#B8D0DE] font-bold block">Armada Carrier</span>
                                <div class="font-extrabold text-[#F0F5F7] truncate mt-0.5">{{ selectedShipment.carrier?.name || 'Carrier' }}</div>
                                <div class="text-[10px] text-[#B8D0DE]/70 font-mono">{{ selectedShipment.carrier?.code }} &bull; {{ selectedShipment.carrier?.transport_mode }}</div>
                            </div>
                            <div>
                                <span class="text-[10px] font-mono uppercase text-[#B8D0DE] font-bold block">Muatan Kargo</span>
                                <div class="font-extrabold text-[#F0F5F7] truncate mt-0.5">{{ selectedShipment.cargo_type || 'General Cargo' }}</div>
                                <div class="text-[10px] text-[#B8D0DE]/70 font-mono">{{ selectedShipment.total_weight_kg || selectedShipment.weight_kg ? `${selectedShipment.total_weight_kg || selectedShipment.weight_kg} kg` : 'Dry Container' }}</div>
                            </div>
                            <div>
                                <span class="text-[10px] font-mono uppercase text-emerald-800 font-bold block">Jejak Karbon</span>
                                <div class="font-extrabold text-emerald-950 font-mono mt-0.5">{{ selectedCarbon.emissionsKg }} kg CO₂e</div>
                                <div class="text-[10px] text-emerald-800 font-medium">{{ selectedCarbon.ecoRating }} &bull; GLEC</div>
                            </div>
                            <div>
                                <span class="text-[10px] font-mono uppercase text-[#B8D0DE] font-bold block">Cuaca Rute</span>
                                <div class="font-extrabold text-[#F0F5F7] truncate mt-0.5">{{ latestWeather ? `${latestWeather.condition} • ${latestWeather.temperature}°C` : 'Cuaca Baik • 28°C' }}</div>
                                <div class="text-[10px] text-[#B8D0DE]/70 font-mono">Angin {{ latestWeather?.wind_speed ?? 18 }} km/h</div>
                            </div>
                        </div>

                        <!-- Route Progression Bar (Haulboard Stepper Style) -->
                        <div>
                            <div class="flex items-center justify-between text-xs font-mono mb-1.5">
                                <div class="text-left">
                                    <span class="text-[10px] text-[#B8D0DE]/70 uppercase font-bold block">Keberangkatan</span>
                                    <strong class="text-[#F0F5F7] font-bold text-sm">{{ selectedShipment.origin_location?.code }}</strong>
                                    <span class="text-[10px] text-[#B8D0DE] block truncate max-w-[130px]">{{ selectedShipment.origin_location?.city }}</span>
                                </div>

                                <div class="flex-1 px-4 text-center">
                                    <div class="relative flex items-center justify-center">
                                        <div class="w-full h-1.5 bg-[#101820]/15 rounded-full overflow-hidden">
                                            <div
                                                class="h-full bg-gradient-to-r from-[#101820] via-[#F43F5E] to-emerald-500 rounded-full transition-all duration-500"
                                                :style="{ width: selectedShipment.current_status === 'DELIVERED' ? '100%' : (selectedShipment.current_status === 'IN_TRANSIT' ? '60%' : '20%') }"
                                            ></div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold text-[#B8D0DE] mt-1 inline-block">
                                        {{ selectedShipment.current_status === 'DELIVERED' ? 'Muatan Tiba di Pelabuhan Akhir' : 'Dalam Perjalanan Menuju Destinasi' }}
                                    </span>
                                </div>

                                <div class="text-right">
                                    <span class="text-[10px] text-[#B8D0DE]/70 uppercase font-bold block">Kedatangan (ETA)</span>
                                    <strong class="text-emerald-800 font-bold text-sm">{{ selectedShipment.destination_location?.code }}</strong>
                                    <span class="text-[10px] text-[#B8D0DE] block truncate max-w-[130px]">{{ selectedShipment.destination_location?.city }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Real-Time Track Monitoring Map -->
                    <div v-if="selectedShipment" class="w-full rounded-2xl overflow-hidden border border-[#B8D0DE]/18 shadow-2xs">
                        <ShipmentRouteMap
                            :shipment="selectedShipment"
                            height="460px"
                            :live-mode="true"
                        />
                    </div>
                    <div v-else class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-12 text-center text-[#B8D0DE] shadow-xs">
                        <i class="bi bi-box-seam text-3xl mb-2 block text-[#F0F5F7]"></i>
                        <p class="font-bold text-[#F0F5F7]">Belum Ada Pengiriman Terdaftar</p>
                        <p class="text-xs text-[#B8D0DE] mt-1">Akun Anda belum memiliki data pengiriman yang aktif.</p>
                    </div>
                </div>
            </div>
        </div>


        <!-- ADMIN & OPERATOR VIEW (Existing Operational Dashboard) -->
        <div v-else>
            <!-- Header Banner in Warm Bone (30% Secondary Surface - Minimalist Solid) -->
            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 mb-4 shadow-sm text-[#F0F5F7]">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-[#F0F5F7]">Operational Dashboard</h1>
                            <span class="px-2 py-0.5 text-[10px] font-mono font-bold rounded-md bg-[#101820] text-[#F0F5F7] uppercase tracking-wider">
                                {{ user.role }}
                            </span>
                        </div>
                        <p class="text-xs text-[#B8D0DE] font-medium">
                            Monitoring visibilitas armada &amp; pergerakan kargo real-time.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                        <!-- Live Telemetry Status & Manual Sync Button -->
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#101820] text-[#F0F5F7] text-[10px] font-mono font-bold shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>LIVE AUTO-SYNC</span>
                        </span>
                        <button
                            type="button"
                            @click="syncLive"
                            :disabled="isSyncing"
                            class="px-3 py-1.5 text-xs font-semibold bg-[#101820]/70 hover:bg-[#354B60]/50/40 border border-[#B8D0DE]/18 text-[#F0F5F7] rounded-full transition shadow-2xs inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                            title="Perbarui data sekarang"
                            aria-label="Perbarui data"
                        >
                            <i :class="['bi bi-arrow-clockwise', isSyncing ? 'animate-spin' : '']"></i>
                            <span>{{ isSyncing ? 'Sinkron...' : 'Perbarui' }}</span>
                        </button>

                        <div v-if="isAdmin || isOperator">
                            <Link href="/shipments/create" class="px-4 py-1.5 bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
                                <i class="bi bi-plus-lg text-xs"></i>
                                <span>Buat Shipment</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 Primary Operational Metric Cards (High Density Minimalist) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-3">
                <!-- 1. Total Shipments -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] sm:text-[11px] font-mono font-bold uppercase tracking-wider text-[#F0F5F7]">Total Kargo</span>
                        <div class="w-7 h-7 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] flex items-center justify-center shadow-2xs text-xs">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-[#F0F5F7] font-mono">{{ stats.total_shipments }}</div>
                    <div class="text-[10px] text-[#B8D0DE] font-medium mt-0.5">Kargo terdaftar sistem</div>
                </div>

                <!-- 2. In Transit -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] sm:text-[11px] font-mono font-bold uppercase tracking-wider text-amber-400">Dalam Pelayaran</span>
                        <div class="w-7 h-7 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-400 flex items-center justify-center shadow-2xs text-xs">
                            <i class="bi bi-water"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-amber-400 font-mono">{{ stats.in_transit }}</div>
                    <div class="text-[10px] text-[#B8D0DE] font-medium mt-0.5">Sedang menuju destinasi</div>
                </div>

                <!-- 3. Delivered -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] sm:text-[11px] font-mono font-bold uppercase tracking-wider text-emerald-400">Tuntas Terkirim</span>
                        <div class="w-7 h-7 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center shadow-2xs text-xs">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-emerald-400 font-mono">{{ stats.delivered }}</div>
                    <div class="text-[10px] text-[#B8D0DE] font-medium mt-0.5">Tiba di pelabuhan akhir</div>
                </div>

                <!-- 4. Exceptions & Delayed Combined -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 shadow-xs text-[#F0F5F7] hover:border-[#F43F5E] transition flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] sm:text-[11px] font-mono font-bold uppercase tracking-wider text-rose-400">Kendala &amp; Delay</span>
                        <div class="w-7 h-7 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shadow-2xs text-xs">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-rose-400 font-mono">{{ (stats.delayed || 0) + (stats.open_exceptions || 0) }}</div>
                    <div class="text-[10px] text-[#B8D0DE] font-medium mt-0.5">
                        {{ stats.delayed || 0 }} delay &bull; {{ stats.open_exceptions || 0 }} kendala aktif
                    </div>
                </div>
            </div>

            <!-- Compact Secondary Metadata Strip -->
            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-xl px-4 py-2.5 shadow-2xs mb-5 flex flex-wrap items-center justify-between gap-3 text-xs text-[#F0F5F7]">
                <div class="flex items-center gap-4 sm:gap-6 flex-wrap">
                    <div class="flex items-center gap-1.5">
                        <i class="bi bi-truck text-[#F43F5E] text-xs"></i>
                        <span class="text-[11px] font-mono text-[#B8D0DE]">Armada Aktif:</span>
                        <strong class="font-mono font-bold text-xs">{{ stats.active_carriers }}</strong>
                    </div>
                    <div class="h-3 w-px bg-[#101820]/15 hidden sm:block"></div>
                    <div class="flex items-center gap-1.5">
                        <i class="bi bi-geo-alt text-[#F43F5E] text-xs"></i>
                        <span class="text-[11px] font-mono text-[#B8D0DE]">Global Hubs:</span>
                        <strong class="font-mono font-bold text-xs">{{ stats.total_locations }}</strong>
                    </div>
                    <div class="h-3 w-px bg-[#101820]/15 hidden sm:block"></div>
                    <div class="flex items-center gap-1.5">
                        <i class="bi bi-people text-[#F43F5E] text-xs"></i>
                        <span class="text-[11px] font-mono text-[#B8D0DE]">Sistem Akun:</span>
                        <strong class="font-mono font-bold text-xs">{{ stats.total_users }}</strong>
                    </div>
                </div>
                <div class="flex items-center gap-2 font-mono text-[11px] text-[#B8D0DE]">
                    <span>Ketepatan Waktu:</span>
                    <strong class="font-bold text-emerald-800">{{ stats.on_time_rate ?? (100 - (stats.delay_rate || 0)) }}% On-Time</strong>
                </div>
            </div>

            <!-- Mission Control & Action Queue (Operator & Admin Priority Console) -->
            <div v-if="!isCustomer" class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 shadow-xs mb-5 text-[#F0F5F7]">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18 gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F43F5E] flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-lightning-charge-fill text-[#F43F5E]"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider">Kendala Operasional</h2>
                                <span
                                    class="px-2 py-0.5 text-[9px] font-mono font-bold rounded-full"
                                    :class="(stats.pending_exceptions?.length || 0) > 0 ? 'bg-rose-600 text-white animate-pulse' : 'bg-emerald-700 text-white'"
                                >
                                    {{ (stats.pending_exceptions?.length || 0) > 0 ? `${stats.pending_exceptions.length} BUTUH TINDAKAN` : 'STATUS NORMAL' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-[#B8D0DE]">Antrean kendala jalur, bea cukai, atau cuaca yang butuh intervensi.</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="openQuickCheckpoint(null)"
                        class="min-h-[38px] px-3.5 py-1.5 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] text-xs font-bold rounded-xl border border-[#B8D0DE]/18 transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer self-start sm:self-auto"
                    >
                        <i class="bi bi-plus-circle text-[#F43F5E]"></i>
                        <span>Catat Checkpoint</span>
                    </button>
                </div>

                <!-- Active Incident Cards List -->
                <div v-if="stats.pending_exceptions?.length" class="space-y-3">
                    <div
                        v-for="exc in stats.pending_exceptions"
                        :key="exc.id"
                        class="p-4 rounded-2xl bg-[#101820] border border-rose-500/30 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 hover:border-rose-400 transition"
                    >
                        <div class="space-y-1.5 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-400 border border-rose-500/30 font-mono font-bold text-[10px] inline-flex items-center gap-1">
                                    <i class="bi bi-shield-exclamation"></i>
                                    <span>{{ exc.exception_type }}</span>
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-400 border border-amber-500/30 font-mono font-bold text-[10px]">
                                    {{ exc.severity }} SEVERITY
                                </span>
                                <span class="font-mono text-[11px] text-[#B8D0DE] font-semibold">
                                    Terdeteksi: {{ new Date(exc.detected_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap">
                                <Link :href="`/shipments/${exc.shipment_id}`" class="text-sm font-bold text-[#F0F5F7] hover:text-[#F43F5E] font-mono">
                                    {{ exc.shipment?.shipment_number }}
                                </Link>
                                <span class="text-xs text-[#B8D0DE] font-semibold">
                                    &bull; {{ exc.shipment?.cargo_type || 'Cargo' }} ({{ exc.shipment?.carrier?.name || 'Armada' }})
                                </span>
                                <span class="text-[11px] font-mono text-[#F0F5F7]/70 font-bold">
                                    [{{ exc.shipment?.origin_location?.code }} &rarr; {{ exc.shipment?.destination_location?.code }}]
                                </span>
                            </div>

                            <p class="text-xs text-[#F0F5F7] font-medium leading-relaxed bg-rose-50/70 p-2.5 rounded-xl border border-rose-200/50">
                                {{ exc.description }}
                            </p>
                        </div>

                        <!-- Quick Action Buttons -->
                        <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                            <button
                                type="button"
                                @click="openResolveModal(exc)"
                                class="min-h-[44px] px-4 py-2 bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5 shadow-md shadow-sm cursor-pointer"
                            >
                                <i class="bi bi-check2-circle"></i>
                                <span>Selesaikan Insiden</span>
                            </button>

                            <button
                                type="button"
                                @click="openQuickCheckpoint(exc.shipment)"
                                class="min-h-[44px] px-3.5 py-2 bg-[#101820] hover:bg-[#101820] text-[#F0F5F7] text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer"
                            >
                                <i class="bi bi-geo-alt"></i>
                                <span>+ Pos Lapangan</span>
                            </button>

                            <Link
                                :href="`/shipments/${exc.shipment_id}`"
                                class="min-h-[44px] px-3 py-2 bg-[#354B60] text-[#F0F5F7] hover:bg-[#101820] border border-[#B8D0DE]/18 text-xs font-bold rounded-xl transition inline-flex items-center justify-center cursor-pointer"
                                title="Lihat detail kargo penuh"
                            >
                                <i class="bi bi-chevron-right"></i>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Empty State (Zero Critical Exceptions) -->
                <div v-else class="py-5 px-4 rounded-xl bg-[#101820] border border-emerald-500/30 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-base shrink-0">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-[#F0F5F7]">Seluruh Kargo Beroperasi Normal</div>
                            <div class="text-[11px] text-[#B8D0DE]">Nihil deviasi rute atau kendala bea cukai yang memerlukan tindakan operator.</div>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="openQuickCheckpoint(null)"
                        class="px-3.5 py-1.5 text-xs font-bold text-[#F0F5F7] bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl hover:bg-[#101820]/40 transition shrink-0 cursor-pointer shadow-2xs"
                    >
                        + Checkpoint Rutin
                    </button>
                </div>
            </div>

            <!-- Interactive Visual Charts (Chart.js) -->
            <DashboardCharts
                :status-distribution="stats.status_distribution"
                :carrier-distribution="stats.carrier_distribution"
            />

            <!-- Carrier Reliability Scorecard (Admin & Operator Visibility) -->
            <div v-if="!isCustomer && stats.carrier_scorecard?.length" class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 shadow-xs mb-5 text-[#F0F5F7]">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18 gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F43F5E] flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-award-fill text-[#F43F5E]"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider">Evaluasi Mitra Armada</h2>
                                <span class="px-2 py-0.5 text-[9px] font-mono font-bold rounded-full bg-[#101820] text-[#F0F5F7]">SLA MATRIX</span>
                            </div>
                            <p class="text-[11px] text-[#B8D0DE]">Tingkat kepatuhan jadwal dan performa ketepatan waktu armada.</p>
                        </div>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] shadow-2xs self-start sm:self-auto">
                        {{ stats.carrier_scorecard.length }} Mitra Armada
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <caption class="sr-only">Matriks Keandalan Pengiriman per Ekspedisi (Carrier Reliability Scorecard)</caption>
                        <thead>
                            <tr class="border-b border-[#B8D0DE]/18 text-[#F0F5F7] uppercase font-mono text-[10px] font-bold">
                                <th scope="col" class="py-2.5 px-3">Ekspedisi / Armada</th>
                                <th scope="col" class="py-2.5 px-3">Moda Transport</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Total Kargo</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Dalam Pelayaran</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Tuntas</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Keterlambatan</th>
                                <th scope="col" class="py-2.5 px-3">On-Time SLA Rate</th>
                                <th scope="col" class="py-2.5 px-3 text-right">Predikat Mutu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#B8D0DE]/15">
                            <tr v-for="c in stats.carrier_scorecard" :key="c.id" class="hover:bg-[#101820]/50 transition">
                                <td class="py-3 px-3">
                                    <div class="font-bold text-[#F0F5F7] flex items-center gap-1.5">
                                        <span>{{ c.name }}</span>
                                        <span class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7]">{{ c.code }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 font-mono text-[11px] text-[#B8D0DE] font-semibold">
                                    <span class="inline-flex items-center gap-1">
                                        <i :class="['bi', carrierModeIcon(c.transport_mode)]"></i>
                                        <span>{{ c.transport_mode || 'SEA' }}</span>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-bold text-[#F0F5F7]">
                                    {{ c.total_shipments }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-600/25 font-mono font-bold text-[10px]">
                                        {{ c.in_transit }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 border border-emerald-600/25 font-mono font-bold text-[10px]">
                                        {{ c.delivered }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span v-if="c.delayed > 0" class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-300 border border-rose-600/25 font-mono font-bold text-[10px]">
                                        {{ c.delayed }} Delayed
                                    </span>
                                    <span v-else class="text-emerald-400 font-semibold font-mono text-[10px]">
                                        0 (Nihil)
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-24 sm:w-28 bg-[#101820] rounded-full h-2.5 overflow-hidden border border-[#B8D0DE]/18 shadow-2xs">
                                            <div
                                                class="h-full rounded-full transition-all duration-500"
                                                :class="c.on_time_rate >= 90 ? 'bg-emerald-600' : c.on_time_rate >= 75 ? 'bg-teal-600' : 'bg-[#F43F5E]'"
                                                :style="{ width: `${c.on_time_rate}%` }"
                                            ></div>
                                        </div>
                                        <span class="font-mono font-extrabold text-[11px] text-[#F0F5F7]">{{ c.on_time_rate }}%</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <span :class="['px-2.5 py-0.5 rounded-full border text-[10px] font-mono font-bold tracking-tight inline-block', c.tier.badge]">
                                        {{ c.tier.label }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Shipments Overview Table in Warm Bone Card -->
            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 shadow-xs mb-5 text-[#F0F5F7]">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div>
                            <h2 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider">Pengiriman Terkini</h2>
                            <p class="text-[11px] text-[#B8D0DE]">Pembaruan status kargo terbaru dalam sistem.</p>
                        </div>
                    </div>
                    <Link href="/shipments" class="min-h-[32px] px-3 py-1 text-xs font-bold text-[#F43F5E] hover:underline inline-flex items-center gap-1 transition">
                        <span>Lihat Semua</span>
                        <i class="bi bi-arrow-right"></i>
                    </Link>
                </div>

                <div v-if="stats.recent_shipments?.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[#B8D0DE]/18 text-[#F0F5F7] uppercase font-mono text-[10px] font-bold">
                                <th class="py-2.5 px-3">No. Shipment</th>
                                <th class="py-2.5 px-3">Carrier</th>
                                <th class="py-2.5 px-3">Rute</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Kondisi ETA</th>
                                <th class="py-2.5 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#B8D0DE]/15">
                            <tr v-for="s in stats.recent_shipments" :key="s.id" class="hover:bg-[#101820]/50 transition">
                                <td class="py-2.5 px-3 font-mono font-bold text-[#F0F5F7]">
                                    <Link :href="`/shipments/${s.id}`" class="hover:text-[#F43F5E] text-[#F0F5F7]">
                                        {{ s.shipment_number }}
                                    </Link>
                                </td>
                                <td class="py-2.5 px-3 text-[#F0F5F7] font-semibold">
                                    {{ s.carrier?.name || '-' }}
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-[#B8D0DE] font-semibold">
                                    {{ s.origin_location?.code }} &rarr; {{ s.destination_location?.code }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span :class="['px-2 py-0.5 rounded-md border text-[10px] font-mono font-bold', statusBadgeClass(s.current_status)]">
                                        {{ s.current_status }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span v-if="s.is_delayed" class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300 border border-rose-600/30 text-[10px] font-bold inline-flex items-center gap-1">
                                        <i class="bi bi-clock-history"></i>
                                        <span>DELAY (+{{ s.delay_duration_hours }}j)</span>
                                    </span>
                                    <span v-else class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 border border-emerald-600/30 text-[10px] font-bold inline-flex items-center gap-1">
                                        <i class="bi bi-check-circle"></i>
                                        <span>ON-TIME</span>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <Link :href="`/shipments/${s.id}`" class="px-2.5 py-1 text-xs border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] rounded-lg transition inline-flex items-center gap-1 font-bold shadow-2xs">
                                        <span>Detail</span>
                                        <i class="bi bi-chevron-right text-[10px]"></i>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="py-8 text-center text-xs text-[#B8D0DE]">
                    Belum ada data pengiriman terdaftar.
                </div>
            </div>

            <!-- Recent Audit Trail Feed (For Admin & Operator) in Warm Bone Card -->
            <div v-if="!isCustomer && stats.recent_audits?.length" class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 shadow-xs mb-5 text-[#F0F5F7]">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#059669] flex items-center justify-center text-xs shadow-2xs">
                            <i class="bi bi-shield-check text-[#059669]"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider">Audit Trail Operasional</h2>
                                <span class="px-2 py-0.5 text-[9px] font-mono font-bold rounded-full bg-[#101820] text-[#F0F5F7]">AUDIT LOG</span>
                            </div>
                            <p class="text-[11px] text-[#B8D0DE]">Catatan mutasi data terverifikasi dan transisi status kargo.</p>
                        </div>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] shadow-2xs">
                        {{ stats.recent_audits.length }} Log Terkini
                    </span>
                </div>

                <div class="divide-y divide-[#B8D0DE]/15 text-xs">
                    <div v-for="log in stats.recent_audits" :key="log.id" class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-[#101820]/40 px-2 rounded-xl transition">
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-[#F0F5F7] font-bold text-[11px] px-2 py-0.5 rounded bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7]">
                                {{ new Date(log.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
                            </span>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-[#F0F5F7]">{{ log.user?.name || 'System Auto-Engine' }}</span>
                                <span class="text-[10px] font-mono px-1.5 py-0.2 rounded bg-[#354B60] text-[#B8D0DE] border border-[#B8D0DE]/18 font-bold uppercase">
                                    {{ log.user?.role || 'SYSTEM' }}
                                </span>
                                <span class="text-[#F0F5F7]/30">&bull;</span>
                                <span :class="[
                                    'font-mono text-[10px] px-2 py-0.5 rounded font-bold border',
                                    log.action?.includes('CREATE') ? 'bg-emerald-500/15 text-emerald-400 border-emerald-300' :
                                    log.action?.includes('TRANSITION') ? 'bg-[#101820] text-[#F0F5F7] border-[#B8D0DE]/20' :
                                    'bg-[#354B60] text-[#F0F5F7] border-[#B8D0DE]/18'
                                ]">
                                    {{ log.action }}
                                </span>
                            </div>
                        </div>
                        <div class="font-mono text-[11px] text-[#B8D0DE] font-semibold flex items-center gap-1.5 self-end sm:self-auto">
                            <span>{{ log.auditable_type?.split('\\').pop() }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] font-bold text-[#F0F5F7]">#{{ log.auditable_id }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Electronic Bill of Lading (e-B/L) Modal -->
        <BillOfLadingModal
            :show="showBolModal"
            :shipment="selectedShipment"
            @close="showBolModal = false"
        />

        <!-- Quick Checkpoint Logger Modal (Operator & Admin) -->
        <QuickCheckpointModal
            :show="showQuickCheckpointModal"
            :shipment="quickCheckpointTargetShipment"
            :shipments-list="stats.recent_shipments || []"
            :locations-catalog="stats.locations_catalog || []"
            @close="showQuickCheckpointModal = false"
        />

        <!-- Resolve Exception Modal (Operator & Admin) -->
        <ResolveExceptionModal
            :show="showResolveModal"
            :exception="activeExceptionToResolve"
            @close="showResolveModal = false"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.delixie-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.delixie-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.delixie-scrollbar::-webkit-scrollbar-thumb {
    background-color: rgba(1, 43, 35, 0.2);
    border-radius: 9999px;
}
.delixie-scrollbar::-webkit-scrollbar-thumb:hover {
    background-color: rgba(190, 35, 136, 0.6);
}
</style>
