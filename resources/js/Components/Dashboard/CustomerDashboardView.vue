<script setup>
import { ref, computed, watch, defineAsyncComponent } from 'vue';
import CustomerSlideBanner from '@/Components/CustomerSlideBanner.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

const ShipmentRouteMap = defineAsyncComponent(() => import('@/Components/ShipmentRouteMap.vue'));

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    user: {
        type: Object,
        default: () => ({ name: 'Customer' }),
    },
    isSyncing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['syncLive', 'openBolModal']);

const customerShipments = computed(() => props.stats.recent_shipments || []);
const selectedShipmentId = ref(null);
const shipmentSearch = ref('');
const statusFilterTab = ref('ALL');
const copiedLink = ref(false);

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

const filteredShipments = computed(() => {
    let list = customerShipments.value;
    if (shipmentSearch.value.trim()) {
        const q = shipmentSearch.value.trim().toLowerCase();
        list = list.filter(
            (s) =>
                (s.shipment_number || '').toLowerCase().includes(q) ||
                (s.cargo_type || '').toLowerCase().includes(q) ||
                (s.carrier?.name || '').toLowerCase().includes(q)
        );
    }
    if (statusFilterTab.value === 'IN_TRANSIT') return list.filter((s) => s.current_status === 'IN_TRANSIT');
    if (statusFilterTab.value === 'DELIVERED') return list.filter((s) => s.current_status === 'DELIVERED');
    if (statusFilterTab.value === 'DELAYED') return list.filter((s) => s.is_delayed);
    return list;
});

const selectedCarbon = computed(() => {
    return estimateCarbonFootprint(selectedShipment.value);
});

const copyTrackingLink = (num) => {
    if (!num) return;
    const url = `${window.location.origin}/?track=${encodeURIComponent(num)}`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            copiedLink.value = true;
            setTimeout(() => (copiedLink.value = false), 2500);
        });
    }
};

const statusBadge = (st) => {
    switch (st) {
        case 'IN_TRANSIT': return 'bg-cyan-500/20 text-cyan-300 border-cyan-400/30';
        case 'DELIVERED': return 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30';
        case 'CANCELLED': return 'bg-rose-500/20 text-rose-300 border-rose-400/30';
        default: return 'bg-slate-500/20 text-slate-300 border-slate-400/30';
    }
};
</script>

<template>
    <div class="space-y-6">
        <CustomerSlideBanner />

        <!-- Welcome Banner in Liquid Glass -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <h1 class="text-2xl font-extrabold text-white tracking-tight">Pelacakan Kargo Real-Time</h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-cyan-500/10 text-cyan-300 border border-cyan-400/20 text-[10px] font-mono font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-ping"></span>
                        LIVE TELEMETRY
                    </span>
                </div>
                <p class="text-xs text-cyan-200/70">
                    Selamat datang, <strong class="text-white">{{ user.name }}</strong>. Pantau pergerakan armada dan estimasi tiba kargo Anda secara akurat.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3 py-1.5 rounded-full bg-slate-900/60 border border-white/10 text-[11px] font-mono text-cyan-300 font-bold">
                    Auto-Sync 30s
                </span>
                <button
                    type="button"
                    @click="emit('syncLive')"
                    :disabled="isSyncing"
                    class="px-4 py-2 rounded-full text-xs font-bold text-slate-950 bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 transition-all shadow-[0_0_15px_rgba(34,211,238,0.4)] disabled:opacity-50"
                >
                    {{ isSyncing ? 'Sinkron...' : 'Perbarui' }}
                </button>
            </div>
        </div>

        <!-- 4 Customer KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all">
                <p class="text-xs font-semibold text-cyan-200/70">Total Kargo</p>
                <p class="text-3xl font-black text-white font-mono mt-1">{{ stats.total_shipments }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Kontainer terdaftar</p>
            </div>
            <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all">
                <p class="text-xs font-semibold text-amber-300/80">Dalam Pelayaran</p>
                <p class="text-3xl font-black text-amber-300 font-mono mt-1">{{ stats.in_transit }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Sedang menuju tujuan</p>
            </div>
            <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all">
                <p class="text-xs font-semibold text-emerald-300/80">Tuntas Terkirim</p>
                <p class="text-3xl font-black text-emerald-300 font-mono mt-1">{{ stats.delivered }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Tiba di pelabuhan tujuan</p>
            </div>
            <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all">
                <p class="text-xs font-semibold text-rose-300/80">Keterlambatan</p>
                <p class="text-3xl font-black text-rose-300 font-mono mt-1">{{ stats.delayed }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Delay rate: {{ stats.delay_rate }}%</p>
            </div>
        </div>

        <!-- Interactive Split Area -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Shipment Selector List -->
            <div class="lg:col-span-4 space-y-4">
                <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold text-white uppercase tracking-wider">Pilih Kargo</h3>
                        <span class="text-xs font-mono text-cyan-300">{{ filteredShipments.length }} Kargo</span>
                    </div>

                    <!-- Search Input -->
                    <input
                        v-model="shipmentSearch"
                        type="text"
                        placeholder="Cari No. Resi / Armada..."
                        class="w-full px-3.5 py-2 rounded-2xl bg-white/5 border border-white/10 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-cyan-400 transition-all mb-3"
                    />

                    <!-- Status Filter Tabs -->
                    <div class="flex gap-1 overflow-x-auto pb-1 mb-3 text-[11px] font-semibold">
                        <button
                            v-for="tab in ['ALL', 'IN_TRANSIT', 'DELIVERED', 'DELAYED']"
                            :key="tab"
                            type="button"
                            @click="statusFilterTab = tab"
                            :class="statusFilterTab === tab ? 'bg-cyan-500 text-slate-950 font-bold' : 'bg-white/5 text-slate-300 hover:bg-white/10'"
                            class="px-2.5 py-1 rounded-full whitespace-nowrap transition-all"
                        >
                            {{ tab }}
                        </button>
                    </div>

                    <!-- Shipment List Cards -->
                    <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                        <div
                            v-for="s in filteredShipments"
                            :key="s.id"
                            @click="selectedShipmentId = s.id"
                            class="p-3 rounded-2xl border transition-all cursor-pointer"
                            :class="selectedShipmentId === s.id ? 'bg-cyan-500/15 border-cyan-400 shadow-[0_0_15px_rgba(6,182,212,0.25)]' : 'bg-white/[0.02] border-white/5 hover:border-white/20'"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-mono font-bold text-white">{{ s.shipment_number }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="statusBadge(s.current_status)">
                                    {{ s.current_status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-cyan-200/70 mt-1 truncate">{{ s.origin_location?.name }} &rarr; {{ s.destination_location?.name }}</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">{{ s.carrier?.name }} • {{ s.cargo_type }}</p>
                        </div>
                    </div>
                </div>

                <!-- Timeline for Selected Shipment -->
                <div v-if="selectedShipment" class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl">
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-3">Timeline Checkpoint</h3>
                    <div class="relative pl-4 space-y-3 before:absolute before:left-1.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-white/10">
                        <div class="relative">
                            <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-cyan-400 ring-4 ring-cyan-900/50"></span>
                            <p class="text-[10px] font-mono text-cyan-300 font-bold uppercase">Asal</p>
                            <p class="text-xs font-bold text-white">{{ selectedShipment.origin_location?.name }}</p>
                        </div>
                        <div v-for="(evt, idx) in selectedShipment.tracking_events || []" :key="idx" class="relative">
                            <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-amber-400 ring-4 ring-amber-900/50"></span>
                            <p class="text-[10px] font-mono text-amber-300 font-bold uppercase">{{ evt.location?.name || 'Checkpoint' }}</p>
                            <p class="text-xs text-slate-200">{{ evt.status }}</p>
                        </div>
                        <div class="relative">
                            <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-4 ring-emerald-900/50"></span>
                            <p class="text-[10px] font-mono text-emerald-300 font-bold uppercase">Tujuan</p>
                            <p class="text-xs font-bold text-white">{{ selectedShipment.destination_location?.name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Active Shipment Details & Map -->
            <div v-if="selectedShipment" class="lg:col-span-8 space-y-4">
                <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/10">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase border" :class="statusBadge(selectedShipment.current_status)">
                                    {{ selectedShipment.current_status }}
                                </span>
                                <span class="text-xs font-mono text-cyan-300">{{ selectedShipment.carrier?.transport_mode }} FREIGHT</span>
                            </div>
                            <h2 class="text-2xl font-black font-mono text-white tracking-tight">{{ selectedShipment.shipment_number }}</h2>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="copyTrackingLink(selectedShipment.shipment_number)"
                                class="px-3 py-2 rounded-full text-xs font-semibold bg-white/10 hover:bg-white/15 text-slate-200 border border-white/10 transition-all"
                            >
                                {{ copiedLink ? 'Tersalin!' : 'Bagikan' }}
                            </button>
                            <button
                                type="button"
                                @click="emit('openBolModal', selectedShipment)"
                                class="px-4 py-2 rounded-full text-xs font-bold text-slate-950 bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 transition-all shadow-[0_0_15px_rgba(34,211,238,0.4)]"
                            >
                                e-B/L PDF
                            </button>
                        </div>
                    </div>

                    <!-- Specs row -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 border-b border-white/10 text-xs">
                        <div>
                            <p class="text-cyan-200/60 text-[10px] uppercase font-bold">Armada</p>
                            <p class="font-bold text-white mt-0.5 truncate">{{ selectedShipment.carrier?.name }}</p>
                        </div>
                        <div>
                            <p class="text-cyan-200/60 text-[10px] uppercase font-bold">Muatan</p>
                            <p class="font-bold text-white mt-0.5">{{ selectedShipment.weight_kg }} kg • {{ selectedShipment.cargo_type }}</p>
                        </div>
                        <div>
                            <p class="text-cyan-200/60 text-[10px] uppercase font-bold">Estimasi Tiba</p>
                            <p class="font-bold text-cyan-300 mt-0.5 font-mono">
                                {{ selectedShipment.estimated_arrival ? new Date(selectedShipment.estimated_arrival).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }) : '-' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-cyan-200/60 text-[10px] uppercase font-bold">Emisi Karbon</p>
                            <p class="font-bold text-emerald-300 mt-0.5 font-mono">{{ selectedCarbon.total_kg_co2 }} kg CO₂</p>
                        </div>
                    </div>

                    <!-- Map Container -->
                    <div class="mt-4 rounded-2xl overflow-hidden border border-white/10 h-96">
                        <ShipmentRouteMap :shipment="selectedShipment" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
