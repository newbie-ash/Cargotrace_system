<script setup>
import { ref, computed, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import VehicleGraphic from '@/Components/VehicleGraphic.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

const ShipmentRouteMap = defineAsyncComponent(() => import('@/Components/ShipmentRouteMap.vue'));
const BillOfLadingModal = defineAsyncComponent(() => import('@/Components/BillOfLadingModal.vue'));

const props = defineProps({
    shipment: {
        type: Object,
        required: true,
    },
    locations: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');
const isOperator = computed(() => user.value.role === 'operator');
const isCustomer = computed(() => user.value.role === 'customer');

const showCheckpointModal = ref(false);
const showTransitionModal = ref(false);
const showBolModal = ref(false);
const copiedLink = ref(false);
const isSimulating = ref(false);

const simulateCheckpoint = () => {
    if (isSimulating.value) return;
    isSimulating.value = true;
    router.post(`/shipments/${props.shipment.id}/simulate-checkpoint`, {}, {
        preserveScroll: true,
        onFinish: () => {
            isSimulating.value = false;
        },
    });
};

const routeMapRef = ref(null);
const activeEventId = ref(null);

// Live Telemetry Polling & Auto-Refresh
const isAutoSync = ref(true);
const isSyncing = ref(false);
const lastSyncedAt = ref(new Date());
const lastSyncedText = ref('baru saja');
let pollTimer = null;
let timeAgoTimer = null;

const updateTimeAgo = () => {
    if (!lastSyncedAt.value) return;
    const diffSec = Math.floor((new Date() - lastSyncedAt.value) / 1000);
    if (diffSec < 10) {
        lastSyncedText.value = 'baru saja';
    } else if (diffSec < 60) {
        lastSyncedText.value = `${diffSec} dtk lalu`;
    } else {
        const mins = Math.floor(diffSec / 60);
        lastSyncedText.value = `${mins} mnt lalu`;
    }
};

const syncLive = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;
    router.reload({
        only: ['shipment'],
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            isSyncing.value = false;
            lastSyncedAt.value = new Date();
            updateTimeAgo();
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

const handleVisibilityChange = () => {
    if (!document.hidden && isAutoSync.value) {
        syncLive();
    }
};

const startPolling = () => {
    stopPolling();
    pollTimer = setInterval(() => {
        if (isAutoSync.value && typeof document !== 'undefined' && !document.hidden) {
            syncLive();
        }
    }, 20000);
};

const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

onMounted(() => {
    startPolling();
    timeAgoTimer = setInterval(updateTimeAgo, 5000);
    if (typeof document !== 'undefined') {
        document.addEventListener('visibilitychange', handleVisibilityChange);
    }
});

onUnmounted(() => {
    stopPolling();
    if (timeAgoTimer) {
        clearInterval(timeAgoTimer);
        timeAgoTimer = null;
    }
    if (typeof document !== 'undefined') {
        document.removeEventListener('visibilitychange', handleVisibilityChange);
    }
});

const sortedEvents = computed(() => {
    return (props.shipment.tracking_events || [])
        .slice()
        .sort((a, b) => new Date(a.occurred_at) - new Date(b.occurred_at));
});

const getDeltaHours = (idx) => {
    if (idx === 0) return null;
    const prev = sortedEvents.value[idx - 1];
    const curr = sortedEvents.value[idx];
    if (!prev || !curr) return null;
    const diffMs = new Date(curr.occurred_at) - new Date(prev.occurred_at);
    const hours = Math.round((diffMs / (1000 * 60 * 60)) * 10) / 10;
    return hours > 0 ? `+${hours}j delta` : null;
};

const onSelectCheckpoint = (event) => {
    activeEventId.value = event.id;
    const lat = event.latitude ? parseFloat(event.latitude) : (event.location?.latitude ? parseFloat(event.location.latitude) : null);
    const lng = event.longitude ? parseFloat(event.longitude) : (event.location?.longitude ? parseFloat(event.location.longitude) : null);
    if (lat !== null && lng !== null && routeMapRef.value) {
        routeMapRef.value.focusCoordinate(lat, lng, 8);
    }
};

const carbon = computed(() => {
    return estimateCarbonFootprint(props.shipment);
});

const copyPublicTrackingLink = () => {
    const url = `${window.location.origin}/?track=${encodeURIComponent(props.shipment.shipment_number)}`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            copiedLink.value = true;
            setTimeout(() => {
                copiedLink.value = false;
            }, 2500);
        });
    }
};

const checkpointForm = useForm({
    location_id: '',
    status: props.shipment.current_status,
    event_type: 'NORMAL',
    latitude: '',
    longitude: '',
    occurred_at: new Date().toISOString().slice(0, 16),
    description: '',
});

const onLocationSelect = () => {
    const loc = props.locations.find((l) => l.id === Number(checkpointForm.location_id));
    if (loc) {
        checkpointForm.latitude = loc.latitude;
        checkpointForm.longitude = loc.longitude;
    }
};

const submitCheckpoint = () => {
    checkpointForm.post(`/shipments/${props.shipment.id}/tracking`, {
        onSuccess: () => {
            showCheckpointModal.value = false;
            checkpointForm.reset('description', 'latitude', 'longitude');
        },
    });
};

const transitionForm = useForm({
    status: '',
    reason: '',
});

const submitTransition = () => {
    transitionForm.post(`/shipments/${props.shipment.id}/transition`, {
        onSuccess: () => {
            showTransitionModal.value = false;
            transitionForm.reset();
        },
    });
};

const statusBadgeClass = (st) => {
    switch (st) {
        case 'CREATED': return 'bg-slate-500/15 text-[#F0F5F7] border-[#B8D0DE]/25';
        case 'BOOKED':
        case 'PICKED_UP': return 'bg-teal-500/15 text-teal-300 border-teal-500/30';
        case 'IN_TRANSIT': return 'bg-amber-500/15 text-amber-300 border-amber-500/30';
        case 'DELIVERED': return 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
        case 'CANCELLED': return 'bg-rose-500/15 text-rose-300 border-rose-500/30';
        default: return 'bg-slate-500/15 text-[#F0F5F7] border-[#B8D0DE]/25';
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Shipment ${shipment.shipment_number}`" />

        <!-- Top Header Card (Clean Minimalist Solid Warm Bone 30%) -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-5 mb-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-[#F0F5F7]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <h1 class="text-xl sm:text-2xl font-black font-mono tracking-tight text-[#F0F5F7]">
                        {{ shipment.shipment_number }}
                    </h1>
                    <span :class="['px-2.5 py-0.5 rounded border font-mono font-bold text-xs', statusBadgeClass(shipment.current_status)]">
                        {{ shipment.current_status }}
                    </span>
                    <span v-if="shipment.is_delayed" class="px-2.5 py-0.5 rounded bg-rose-500/15 border border-rose-500/30 text-rose-400 text-xs font-mono font-bold inline-flex items-center gap-1">
                        <i class="bi bi-clock-history"></i>
                        <span>DELAY (+{{ shipment.delay_duration_hours }}j)</span>
                    </span>
                    <span v-else class="px-2.5 py-0.5 rounded bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-xs font-mono font-bold inline-flex items-center gap-1">
                        <i class="bi bi-check-circle"></i>
                        <span>ON-TIME</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#101820] text-[#F0F5F7] text-xs font-mono font-bold uppercase">
                        {{ shipment.carrier?.transport_mode || 'SEA' }} FREIGHT
                    </span>

                    <!-- Live Telemetry Auto-Sync Widget -->
                    <div class="inline-flex items-center gap-1.5 py-0.5 px-2 rounded-lg bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] shadow-2xs">
                        <button
                            type="button"
                            @click="toggleAutoSync"
                            :class="[
                                'inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-mono font-bold transition cursor-pointer',
                                isAutoSync ? 'bg-[#101820] text-[#F0F5F7]' : 'bg-slate-100 text-[#B8D0DE]'
                            ]"
                            :title="isAutoSync ? 'Klik untuk menjeda auto-sync' : 'Klik untuk mengaktifkan auto-sync'"
                        >
                            <span v-if="isAutoSync" class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span v-else class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            <span>{{ isAutoSync ? 'LIVE SYNC (20s)' : 'SYNC PAUSED' }}</span>
                        </button>
                        <button
                            type="button"
                            @click="syncLive"
                            :disabled="isSyncing"
                            class="px-1.5 py-0.5 hover:bg-[#101820] rounded text-[11px] text-[#B8D0DE] hover:text-[#F0F5F7] inline-flex items-center gap-1 transition cursor-pointer disabled:opacity-50"
                            title="Perbarui telemetri sekarang"
                        >
                            <i :class="['bi bi-arrow-clockwise text-xs', isSyncing ? 'animate-spin text-[#F43F5E]' : '']"></i>
                            <span class="text-[10px] font-mono text-[#B8D0DE]/70 hidden sm:inline">{{ isSyncing ? 'Sinkron...' : lastSyncedText }}</span>
                        </button>
                    </div>
                </div>
                <p class="text-xs text-[#B8D0DE]">
                    Didaftarkan: {{ new Date(shipment.created_at).toLocaleDateString() }} &bull; Customer: <strong class="text-[#F0F5F7]">{{ shipment.customer?.name || 'Customer' }}</strong> ({{ shipment.customer?.company_name || 'Client Corp' }})
                </p>
            </div>

            <!-- Action Controls -->
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <Link
                    href="/shipments"
                    class="px-3.5 py-1.5 border border-[#B8D0DE]/18 hover:bg-[#101820] hover:text-[#F0F5F7] bg-[#101820] text-xs font-semibold rounded-xl text-[#F0F5F7] transition inline-flex items-center gap-1.5 shadow-2xs"
                >
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>

                <!-- Copy Shareable Tracking Link -->
                <button
                    type="button"
                    @click="copyPublicTrackingLink"
                    class="px-3.5 py-1.5 rounded-xl border border-[#B8D0DE]/18 hover:bg-[#354B60] hover:text-[#F0F5F7] bg-[#101820] text-xs font-semibold text-[#F0F5F7] inline-flex items-center gap-1.5 transition cursor-pointer shadow-2xs"
                    title="Salin tautan pelacakan publik untuk consignee"
                >
                    <i :class="['bi text-xs', copiedLink ? 'bi-check2 text-emerald-700 font-bold' : 'bi-share text-[#F43F5E]']"></i>
                    <span>{{ copiedLink ? 'Link Tersalin!' : 'Bagi Link Lacak' }}</span>
                </button>

                <!-- Print / View e-Bill of Lading -->
                <button
                    type="button"
                    @click="showBolModal = true"
                    class="px-3.5 py-1.5 rounded-xl border border-[#B8D0DE]/18 hover:bg-[#354B60] hover:text-[#F0F5F7] bg-[#101820] text-xs font-semibold text-[#F0F5F7] inline-flex items-center gap-1.5 transition cursor-pointer shadow-2xs"
                    title="Cetak atau unduh dokumen Bill of Lading resmi"
                >
                    <i class="bi bi-file-earmark-text text-[#F43F5E]"></i>
                    <span>e-Bill of Lading</span>
                </button>

                <!-- Operator / Admin Buttons -->
                <template v-if="isAdmin || isOperator">
                    <button
                        type="button"
                        @click="simulateCheckpoint"
                        :disabled="isSimulating || shipment.current_status === 'DELIVERED' || shipment.current_status === 'CANCELLED'"
                        class="px-3.5 py-1.5 bg-[#101820] hover:bg-[#101820] text-[#F0F5F7] text-xs font-semibold rounded-xl transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer disabled:opacity-50"
                        title="Simulasikan pergerakan kapal & telemetri checkpoint berikutnya secara otomatis (Demo Mode)"
                    >
                        <i :class="['bi', isSimulating ? 'bi-arrow-clockwise animate-spin text-[#F43F5E]' : 'bi-lightning-charge-fill text-amber-300']"></i>
                        <span>{{ isSimulating ? 'Simulasi...' : '⚡ Simulasi Checkpoint' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="showCheckpointModal = true"
                        class="px-4 py-1.5 bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] text-xs font-semibold rounded-xl transition inline-flex items-center gap-1.5 shadow-xs cursor-pointer"
                    >
                        <i class="bi bi-geo-alt-fill"></i>
                        <span>Catat Checkpoint</span>
                    </button>
                    <button
                        type="button"
                        @click="showTransitionModal = true"
                        class="px-3.5 py-1.5 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] border border-[#B8D0DE]/18 text-xs font-semibold rounded-xl text-[#F0F5F7] transition inline-flex items-center gap-1.5 cursor-pointer shadow-2xs"
                    >
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Ubah Status</span>
                    </button>
                    <Link
                        :href="`/shipments/${shipment.id}/edit`"
                        class="p-2 border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] rounded-xl text-xs transition shadow-2xs"
                        title="Edit Metadata"
                        aria-label="Edit Metadata"
                    >
                        <i class="bi bi-pencil"></i>
                    </Link>
                </template>
            </div>
        </div>

        <!-- Hero Vehicle & Cockpit Overview Card (Solid Warm Bone) -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-5 mb-5 shadow-xs overflow-hidden text-[#F0F5F7]">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-center bg-[#101820] p-4 rounded-xl border border-[#B8D0DE]/18">
                <!-- Left Telemetry Column -->
                <div class="space-y-3">
                    <div class="bg-[#354B60] p-3 rounded-xl border border-[#B8D0DE]/18 shadow-2xs">
                        <span class="text-[10px] font-mono uppercase text-[#B8D0DE] font-bold block">Armada Pengangkut</span>
                        <div class="font-extrabold text-[#F0F5F7] text-sm truncate mt-0.5">{{ shipment.carrier?.name || 'Carrier' }}</div>
                        <div class="text-[10px] text-[#B8D0DE]/70 font-mono">{{ shipment.carrier?.code }} &bull; {{ shipment.carrier?.transport_mode }}</div>
                    </div>

                    <div class="bg-[#354B60] p-3 rounded-xl border border-[#B8D0DE]/18 shadow-2xs">
                        <span class="text-[10px] font-mono uppercase text-[#B8D0DE] font-bold block">Muatan &amp; Klasifikasi</span>
                        <div class="font-extrabold text-[#F0F5F7] text-sm truncate mt-0.5">{{ shipment.cargo_type || 'General Cargo' }}</div>
                        <div class="text-[10px] text-[#B8D0DE]/70 font-mono">
                            {{ Number(shipment.total_weight_kg).toFixed(1) }} kg &bull; {{ Number(shipment.total_volume_cbm).toFixed(2) }} CBM
                        </div>
                    </div>
                </div>

                <!-- Center: Vehicle Graphic (3D Render) -->
                <div class="lg:col-span-2 flex flex-col items-center justify-center p-3 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg relative">
                    <VehicleGraphic
                        :mode="shipment.carrier?.transport_mode"
                        class-name="w-full max-w-md h-40 sm:h-48"
                    />
                    <div class="mt-1 text-center">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#101820] text-[#F0F5F7] text-[10px] font-mono font-bold tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E] animate-pulse"></span>
                            <span>ARMADA AKTIF &bull; {{ shipment.carrier?.transport_mode === 'AIR' ? 'CARGO FREIGHTER' : (shipment.carrier?.transport_mode === 'LAND' ? 'SEMI-TRAILER TRUCK' : 'CONTAINER VESSEL') }}</span>
                        </span>
                    </div>
                </div>

                <!-- Right Telemetry Column (Carbon & Reference) -->
                <div class="space-y-3">
                    <!-- Carbon Footprint -->
                    <div class="bg-[#354B60] p-3 rounded-xl border border-[#B8D0DE]/18 shadow-2xs">
                        <div class="flex items-center justify-between mb-0.5">
                            <span class="text-[10px] font-mono uppercase text-emerald-400 font-bold">Jejak Karbon (CO₂)</span>
                            <i class="bi bi-tree text-emerald-400 text-xs"></i>
                        </div>
                        <div class="font-black text-emerald-400 text-sm font-mono">
                            {{ carbon.emissionsKg }} kg CO₂e
                        </div>
                        <div class="text-[10px] text-emerald-300 font-medium">
                            {{ carbon.ecoRating }} &bull; GLEC Standard
                        </div>
                    </div>

                    <!-- Reference PO & Last Coordinate -->
                    <div class="bg-[#354B60] p-3 rounded-xl border border-[#B8D0DE]/18 shadow-2xs">
                        <span class="text-[10px] font-mono uppercase text-[#B8D0DE] font-bold block">No. Referensi PO / Dokumen</span>
                        <div class="font-bold text-[#F0F5F7] text-xs font-mono truncate mt-0.5">
                            {{ shipment.reference_number || 'TIDAK TERTERA' }}
                        </div>
                        <div class="text-[10px] text-[#B8D0DE]/70 font-mono mt-0.5">
                            Koordinat: {{ shipment.current_lat && shipment.current_lng ? `${Number(shipment.current_lat).toFixed(4)}, ${Number(shipment.current_lng).toFixed(4)}` : 'Origin Port' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Route Progression Stepper Bar -->
            <div class="mt-4 pt-4 border-t border-[#B8D0DE]/18">
                <div class="flex items-center justify-between text-xs font-mono">
                    <div class="text-left">
                        <span class="text-[10px] text-[#B8D0DE]/70 uppercase font-bold block">Pelabuhan Muat (Origin)</span>
                        <strong class="text-[#F0F5F7] font-bold text-sm">{{ shipment.origin_location?.code }}</strong>
                        <span class="text-[11px] text-[#B8D0DE] block truncate max-w-[160px]">{{ shipment.origin_location?.name }}</span>
                        <span class="text-[10px] text-[#B8D0DE]/70">
                            ETD: {{ new Date(shipment.expected_departure).toLocaleDateString() }}
                        </span>
                    </div>

                    <div class="flex-1 px-4 text-center">
                        <div class="relative flex items-center justify-center">
                            <div class="w-full h-2 bg-[#101820]/15 rounded-full overflow-hidden">
                                <div
                                    class="h-full bg-gradient-to-r from-[#101820] via-[#F43F5E] to-emerald-500 rounded-full transition-all duration-500"
                                    :style="{ width: shipment.current_status === 'DELIVERED' ? '100%' : (shipment.current_status === 'IN_TRANSIT' ? '60%' : '20%') }"
                                ></div>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold text-[#B8D0DE] mt-1 inline-block">
                            {{ shipment.current_status === 'DELIVERED' ? 'Tuntas Terkirim ke Tujuan Akhir' : 'Dalam Perjalanan Menuju Destinasi' }}
                        </span>
                    </div>

                    <div class="text-right">
                        <span class="text-[10px] text-[#B8D0DE]/70 uppercase font-bold block">Pelabuhan Bongkar (Dest)</span>
                        <strong class="text-emerald-400 font-bold text-sm">{{ shipment.destination_location?.code }}</strong>
                        <span class="text-[11px] text-[#B8D0DE] block truncate max-w-[160px]">{{ shipment.destination_location?.name }}</span>
                        <span class="text-[10px] text-[#B8D0DE]/70 font-semibold">
                            ETA: {{ new Date(shipment.actual_arrival || shipment.estimated_arrival || shipment.expected_arrival).toLocaleDateString() }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Left: Geospatial Map, Timeline & Manifest Line Items -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Interactive Map with Live Radar Beacon -->
                <div class="rounded-2xl overflow-hidden border border-[#B8D0DE]/18 shadow-2xs">
                    <ShipmentRouteMap ref="routeMapRef" :shipment="shipment" height="420px" :live-mode="true" />
                </div>

                <!-- Chronological Tracking Timeline -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-6 shadow-xs text-[#F0F5F7]">
                    <div class="flex items-center justify-between pb-3 mb-6 border-b border-[#B8D0DE]/18">
                        <div>
                            <h2 class="text-sm font-bold text-[#F0F5F7] uppercase tracking-wider">
                                Riwayat Perjalanan (Tracking Timeline)
                            </h2>
                            <p class="text-xs text-[#B8D0DE]">Catatan checkpoint kronologis dan kondisi cuaca telemetri maritim. Klik checkpoint untuk fokus peta.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-[#101820] text-[#F0F5F7] font-mono font-bold text-xs">
                            {{ sortedEvents.length }} Checkpoints
                        </span>
                    </div>

                    <div v-if="sortedEvents.length" class="relative pl-6 space-y-5 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#101820]/20">
                        <div
                            v-for="(event, idx) in sortedEvents"
                            :key="event.id"
                            @click="onSelectCheckpoint(event)"
                            class="relative group cursor-pointer transition"
                        >
                            <!-- Bullet Marker -->
                            <div
                                class="absolute -left-6 top-3 w-4 h-4 rounded-full border-2 border-[#B8D0DE]/20 flex items-center justify-center text-[8px] shadow-xs transition-transform duration-200 group-hover:scale-125"
                                :class="[
                                    event.event_type === 'EXCEPTION' ? 'bg-rose-600 text-white' :
                                    event.status === 'DELIVERED' ? 'bg-emerald-600 text-white' :
                                    (idx === sortedEvents.length - 1 ? 'bg-[#F43F5E] text-[#F0F5F7]' : 'bg-[#101820] text-[#F0F5F7]')
                                ]"
                            >
                                <span v-if="idx === sortedEvents.length - 1 && event.status !== 'DELIVERED'" class="absolute -inset-1 rounded-full bg-[#F43F5E]/40 animate-ping pointer-events-none"></span>
                                <i :class="event.event_type === 'EXCEPTION' ? 'bi bi-exclamation' : (event.status === 'DELIVERED' ? 'bi bi-check' : 'bi bi-dot')"></i>
                            </div>

                            <div
                                :class="[
                                    'border rounded-xl p-4 transition-all duration-200',
                                    activeEventId === event.id
                                        ? 'bg-[#101820]/75 border-2 border-[#F43F5E] backdrop-blur-[12px] shadow-xs ring-1 ring-[#F43F5E]/30'
                                        : 'bg-[#101820]/65 hover:bg-[#354B60]/40 hover:border-[#F43F5E]/60 border-[#B8D0DE]/15 backdrop-blur-[12px] shadow-2xs'
                                ]"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2">
                                        <span :class="['px-2 py-0.5 rounded text-[10px] font-mono font-bold border', statusBadgeClass(event.status)]">
                                            {{ event.status }}
                                        </span>
                                        <span class="text-xs font-bold text-[#F0F5F7]">
                                            {{ event.location ? `${event.location.name} (${event.location.code})` : 'Lepas Pantai / High Seas In-Transit' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 text-[11px] font-mono">
                                        <span v-if="getDeltaHours(idx)" class="px-1.5 py-0.5 rounded bg-[#354B60] text-[#F0F5F7] border border-[#B8D0DE]/18 text-[10px] font-bold">
                                            {{ getDeltaHours(idx) }}
                                        </span>
                                        <span class="text-[#B8D0DE]">
                                            <i class="bi bi-clock me-1"></i>{{ new Date(event.occurred_at).toLocaleString() }}
                                        </span>
                                    </div>
                                </div>

                                <p class="text-xs text-[#B8D0DE] mb-2 leading-relaxed">{{ event.description }}</p>

                                <!-- Weather Telemetry Snapshot Chip -->
                                <div v-if="event.weather_snapshot" class="my-2 px-3 py-1.5 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] inline-flex items-center gap-2 text-xs shadow-2xs">
                                    <i class="bi bi-cloud-sun text-amber-500"></i>
                                    <span class="font-bold text-[#F0F5F7]">{{ event.weather_snapshot.condition }}</span>
                                    <span class="text-[#F0F5F7]/30">&bull;</span>
                                    <span class="font-mono font-bold text-[#F0F5F7]">{{ event.weather_snapshot.temperature }}&deg;C</span>
                                    <span class="text-[#F0F5F7]/30">&bull;</span>
                                    <span class="text-[#B8D0DE] font-mono">Angin: {{ event.weather_snapshot.wind_speed ?? event.weather_snapshot.windspeed ?? '-' }} km/h</span>
                                </div>

                                <div class="flex items-center justify-between pt-2 border-t border-[#B8D0DE]/18 text-[10px] text-[#B8D0DE]/70 font-mono">
                                    <span v-if="event.latitude && event.longitude" class="text-[#F43F5E] font-bold hover:underline flex items-center gap-1">
                                        <i class="bi bi-geo-alt-fill text-xs"></i>{{ Number(event.latitude).toFixed(4) }}, {{ Number(event.longitude).toFixed(4) }} (Fokus Peta)
                                    </span>
                                    <span v-else></span>
                                    <span>Dicatat: <strong class="text-[#F0F5F7]">{{ event.creator?.name || 'System Auto' }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="py-6 text-center text-xs text-[#B8D0DE]/70 font-medium">
                        Belum ada checkpoint tercatat. Checkpoint baru akan muncul di sini secara kronologis.
                    </div>
                </div>

                <!-- Manifest Items Table (Line Items) -->
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-6 shadow-xs text-[#F0F5F7]">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                        <h2 class="text-sm font-bold text-[#F0F5F7] uppercase tracking-wider">
                            Manifest Muatan Kargo (Line Items)
                        </h2>
                        <div class="flex items-center gap-3">
                            <a
                                :href="`/shipments/${shipment.id}/export-manifest`"
                                download
                                class="text-xs font-bold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1 transition cursor-pointer"
                                title="Ekspor daftar rincian item manifest ke CSV"
                            >
                                <i class="bi bi-file-earmark-spreadsheet text-emerald-700"></i>
                                <span>Export Manifest CSV</span>
                            </a>
                            <button
                                type="button"
                                @click="showBolModal = true"
                                class="text-xs font-bold text-[#F43F5E] hover:underline inline-flex items-center gap-1 transition cursor-pointer"
                            >
                                <i class="bi bi-printer"></i>
                                <span>Cetak Dokumen</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#354B60] border-b border-[#B8D0DE]/18 text-[#F0F5F7] font-mono font-bold uppercase tracking-wider text-[10px]">
                                    <th class="py-2.5 px-3">SKU</th>
                                    <th class="py-2.5 px-3">Deskripsi</th>
                                    <th class="py-2.5 px-3 text-center">Qty</th>
                                    <th class="py-2.5 px-3 text-right">Berat (kg)</th>
                                    <th class="py-2.5 px-3 text-right">Volume (CBM)</th>
                                    <th class="py-2.5 px-3 text-right">Declared Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#B8D0DE]/15">
                                <tr v-for="item in shipment.items" :key="item.id" class="hover:bg-[#101820]/60">
                                    <td class="py-2.5 px-3 font-mono font-bold text-[#B8D0DE]">{{ item.sku || '-' }}</td>
                                    <td class="py-2.5 px-3 text-[#F0F5F7] font-medium">{{ item.description }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono font-bold text-[#F0F5F7]">{{ item.quantity }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-[#F0F5F7]">{{ Number(item.weight_kg).toFixed(2) }} kg</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-[#F0F5F7]">{{ Number(item.volume_cbm).toFixed(2) }} CBM</td>
                                    <td class="py-2.5 px-3 text-right font-mono text-emerald-400 font-bold">${{ Number(item.declared_value).toLocaleString() }}</td>
                                </tr>
                                <tr v-if="!(shipment.items && shipment.items.length)">
                                    <td colspan="6" class="py-4 text-center text-[#B8D0DE]/70 font-medium">
                                        Tidak ada rincian item spesifik pada manifest ini. Muatan dicatat secara gelondongan (Full Container Load).
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Specs & Operational Notes -->
            <div class="space-y-5">
                <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-6 shadow-xs space-y-4 text-xs text-[#F0F5F7]">
                    <h2 class="text-sm font-bold text-[#F0F5F7] pb-2 border-b border-[#B8D0DE]/18 uppercase tracking-wider">
                        Spesifikasi Teknis Muatan
                    </h2>

                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/18">
                        <span class="text-[#B8D0DE]">Total Berat:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ Number(shipment.total_weight_kg).toFixed(2) }} kg</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/18">
                        <span class="text-[#B8D0DE]">Total Volume:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ Number(shipment.total_volume_cbm).toFixed(2) }} CBM</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/18">
                        <span class="text-[#B8D0DE]">Klasifikasi Kargo:</span>
                        <span class="font-bold text-[#F0F5F7]">{{ shipment.cargo_type }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/18">
                        <span class="text-[#B8D0DE]">No. Referensi PO:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ shipment.reference_number || '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/18">
                        <span class="text-[#B8D0DE]">Koordinat Live:</span>
                        <span class="font-mono text-[#F0F5F7]">
                            {{ shipment.current_lat && shipment.current_lng ? `${Number(shipment.current_lat).toFixed(4)}, ${Number(shipment.current_lng).toFixed(4)}` : 'Origin Port' }}
                        </span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/18">
                        <span class="text-[#B8D0DE]">Emisi Karbon:</span>
                        <span class="font-mono font-bold text-emerald-400">{{ carbon.emissionsKg }} kg CO₂e</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-[#B8D0DE]">Didaftarkan Oleh:</span>
                        <span class="text-[#F0F5F7] font-bold">{{ shipment.creator?.name || 'System' }}</span>
                    </div>

                    <div v-if="shipment.notes" class="pt-3 border-t border-[#B8D0DE]/18">
                        <span class="text-[11px] font-bold text-[#B8D0DE] block mb-1.5">Catatan Operasional:</span>
                        <div class="p-3 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-xs text-[#F0F5F7] whitespace-pre-line leading-relaxed shadow-2xs">
                            {{ shipment.notes }}
                        </div>
                    </div>
                </div>

                <!-- Green Logistics GLEC Badge -->
                <div class="bg-[#101820] border border-emerald-600/30 rounded-2xl p-5 shadow-xs text-xs space-y-2 text-[#F0F5F7]">
                    <div class="flex items-center gap-2 text-emerald-400 font-bold">
                        <i class="bi bi-shield-check text-base text-emerald-700"></i>
                        <span>Green Logistics Certified</span>
                    </div>
                    <p class="text-[#B8D0DE] leading-relaxed text-[11px]">
                        Rute pengiriman ini diperhitungkan menggunakan protokol GLEC framework dengan faktor emisi moda {{ shipment.carrier?.transport_mode }}.
                    </p>
                    <div class="pt-2 flex items-center justify-between text-[10px] font-mono text-emerald-400 border-t border-[#B8D0DE]/18 font-bold">
                        <span>Efisiensi: {{ carbon.ecoRating }}</span>
                        <span>{{ carbon.factorLabel }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal 1: Append Checkpoint (Admin/Operator - Clean Minimalist) -->
        <Modal :show="showCheckpointModal" max-width="lg" @close="showCheckpointModal = false">
            <div class="p-5 sm:p-6 bg-[#354B60] text-[#F0F5F7] rounded-3xl border border-[#B8D0DE]/18 shadow-xl">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span>
                        <h3 class="text-sm font-bold text-[#F0F5F7]">Catat Checkpoint Tracking Baru</h3>
                    </div>
                    <button @click="showCheckpointModal = false" aria-label="Tutup Modal" class="text-[#F0F5F7]/70 hover:text-[#F0F5F7] cursor-pointer p-1">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <form @submit.prevent="submitCheckpoint" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-[#F0F5F7] mb-1">Lokasi Checkpoint</label>
                        <select v-model="checkpointForm.location_id" @change="onLocationSelect" class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] shadow-2xs">
                            <option value="">Titik Lepas Pantai / Koordinat Langsung</option>
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.code }} &bull; {{ loc.name }} ({{ loc.country }})
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-[#F0F5F7] mb-1">Status Progresi <span class="text-rose-600">*</span></label>
                            <select v-model="checkpointForm.status" required class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] shadow-2xs">
                                <option value="CREATED">CREATED</option>
                                <option value="BOOKED">BOOKED</option>
                                <option value="PICKED_UP">PICKED_UP</option>
                                <option value="IN_TRANSIT">IN_TRANSIT</option>
                                <option value="DELIVERED">DELIVERED</option>
                                <option value="CANCELLED">CANCELLED</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-[#F0F5F7] mb-1">Tipe Event <span class="text-rose-600">*</span></label>
                            <select v-model="checkpointForm.event_type" required class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] shadow-2xs">
                                <option value="NORMAL">NORMAL</option>
                                <option value="EXCEPTION">EXCEPTION</option>
                                <option value="SYSTEM">SYSTEM</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-[#F0F5F7] mb-1">Latitude</label>
                            <input v-model="checkpointForm.latitude" type="number" step="0.0000001" placeholder="Contoh: 1.290270" class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl font-mono text-[#F0F5F7] shadow-2xs" />
                        </div>
                        <div>
                            <label class="block font-bold text-[#F0F5F7] mb-1">Longitude</label>
                            <input v-model="checkpointForm.longitude" type="number" step="0.0000001" placeholder="Contoh: 103.851959" class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl font-mono text-[#F0F5F7] shadow-2xs" />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-[#F0F5F7] mb-1">Waktu Kejadian (Timestamp) <span class="text-rose-600">*</span></label>
                        <input v-model="checkpointForm.occurred_at" type="datetime-local" required class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] shadow-2xs" />
                        <span class="text-[10px] text-[#B8D0DE]">Waktu tidak boleh lebih lampau dari checkpoint terakhir.</span>
                    </div>

                    <div>
                        <label class="block font-bold text-[#F0F5F7] mb-1">Deskripsi Checkpoint <span class="text-rose-600">*</span></label>
                        <textarea v-model="checkpointForm.description" rows="2" placeholder="Catatan aktivitas kargo di pelabuhan / lepas pantai..." required class="w-full p-2.5 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] placeholder-[#B8D0DE]/50 shadow-2xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-[#B8D0DE]/18 flex justify-end gap-2">
                        <button type="button" @click="showCheckpointModal = false" class="px-4 py-2 border border-[#B8D0DE]/18 bg-[#101820] hover:bg-[#354B60] rounded-xl text-[#F0F5F7] font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="checkpointForm.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] font-semibold rounded-xl disabled:opacity-60 cursor-pointer shadow-xs">
                            Simpan Checkpoint
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Modal 2: Transition Status (Admin/Operator - Clean Minimalist) -->
        <Modal :show="showTransitionModal" max-width="md" @close="showTransitionModal = false">
            <div class="p-5 sm:p-6 bg-[#354B60] text-[#F0F5F7] rounded-3xl border border-[#B8D0DE]/18 shadow-xl">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#101820]"></span>
                        <h3 class="text-sm font-bold text-[#F0F5F7]">Transisi Status Pengiriman</h3>
                    </div>
                    <button @click="showTransitionModal = false" aria-label="Tutup Modal" class="text-[#F0F5F7]/70 hover:text-[#F0F5F7] cursor-pointer p-1">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <form @submit.prevent="submitTransition" class="space-y-4 text-xs">
                    <p class="text-[#B8D0DE]">Status saat ini: <strong class="text-[#F0F5F7] font-mono">{{ shipment.current_status }}</strong></p>

                    <div>
                        <label class="block font-bold text-[#F0F5F7] mb-1">Status Baru <span class="text-rose-600">*</span></label>
                        <select v-model="transitionForm.status" required class="w-full h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] shadow-2xs">
                            <option value="">Pilih Status Baru...</option>
                            <option v-for="st in ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED']" :key="st" :value="st">
                                {{ st }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-[#F0F5F7] mb-1">Alasan Perubahan Status</label>
                        <textarea v-model="transitionForm.reason" rows="2" placeholder="Catatan log audit transisi status..." class="w-full p-2.5 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[#F0F5F7] placeholder-[#B8D0DE]/50 shadow-2xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-[#B8D0DE]/18 flex justify-end gap-2">
                        <button type="button" @click="showTransitionModal = false" class="px-4 py-2 border border-[#B8D0DE]/18 bg-[#101820] hover:bg-[#354B60] rounded-xl text-[#F0F5F7] font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="transitionForm.processing" class="px-5 py-2 bg-[#101820] hover:bg-[#101820] text-[#F0F5F7] font-semibold rounded-xl disabled:opacity-60 cursor-pointer shadow-xs">
                            Perbarui Status
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- e-Bill of Lading Document Modal -->
        <BillOfLadingModal
            :show="showBolModal"
            :shipment="shipment"
            @close="showBolModal = false"
        />

        <!-- Floating Mobile Action Bar (Sticky Bottom on Mobile < sm) -->
        <div class="fixed bottom-0 left-0 right-0 z-30 sm:hidden bg-[#101820] border-t border-[#B8D0DE]/18 px-4 py-2.5 shadow-2xl flex items-center justify-around gap-2 text-[#F0F5F7]">
            <!-- 1. Share Public Tracking Link -->
            <button
                type="button"
                @click="copyPublicTrackingLink"
                class="flex flex-col items-center justify-center text-[10px] font-mono cursor-pointer active:scale-95 transition"
            >
                <i :class="['bi text-base', copiedLink ? 'bi-check2 text-emerald-400 font-bold' : 'bi-share text-[#F0F5F7]']"></i>
                <span class="mt-0.5">{{ copiedLink ? 'Tersalin' : 'Share' }}</span>
            </button>

            <!-- 2. e-Bill of Lading -->
            <button
                type="button"
                @click="showBolModal = true"
                class="flex flex-col items-center justify-center text-[10px] font-mono cursor-pointer active:scale-95 transition"
            >
                <i class="bi bi-file-earmark-text text-base text-[#F43F5E]"></i>
                <span class="mt-0.5">e-B/L</span>
            </button>

            <!-- 3. If Admin/Operator: Quick Simulate & Checkpoint -->
            <template v-if="isAdmin || isOperator">
                <button
                    type="button"
                    @click="simulateCheckpoint"
                    :disabled="isSimulating || shipment.current_status === 'DELIVERED' || shipment.current_status === 'CANCELLED'"
                    class="flex flex-col items-center justify-center text-[10px] font-mono cursor-pointer active:scale-95 transition disabled:opacity-40"
                >
                    <i :class="['bi text-base', isSimulating ? 'bi-arrow-clockwise animate-spin text-[#F43F5E]' : 'bi-lightning-charge-fill text-amber-300']"></i>
                    <span class="mt-0.5">{{ isSimulating ? 'Simulasi' : '⚡ Sim' }}</span>
                </button>

                <button
                    type="button"
                    @click="showCheckpointModal = true"
                    class="px-3.5 py-1.5 rounded-xl bg-[#F43F5E] text-[#F0F5F7] font-bold text-xs flex items-center gap-1 shadow-sm active:scale-95 cursor-pointer"
                >
                    <i class="bi bi-geo-alt-fill"></i>
                    <span>+ Checkpoint</span>
                </button>
            </template>
        </div>

        <!-- Safe Bottom Spacer for Mobile Viewport -->
        <div class="h-16 sm:hidden pointer-events-none"></div>
    </AuthenticatedLayout>
</template>
