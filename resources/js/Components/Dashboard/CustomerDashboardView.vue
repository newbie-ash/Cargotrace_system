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
        case 'IN_TRANSIT': return 'bg-amber-500/20 text-amber-300 border-amber-500/30';
        case 'DELIVERED': return 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30';
        case 'CANCELLED': return 'bg-rose-500/20 text-rose-300 border-rose-500/30';
        default: return 'bg-slate-500/20 text-slate-300 border-slate-500/30';
    }
};
</script>

<template>
    <div class="space-y-6">
        <CustomerSlideBanner />

        <!-- Welcome Banner in Dark Midnight Glass -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-[#F0F5F7]">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <h1 class="text-2xl font-extrabold text-[#F0F5F7] tracking-tight">Pelacakan Kargo Real-Time</h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#F43F5E]/15 text-[#F43F5E] border border-[#F43F5E]/30 text-[10px] font-mono font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E] animate-ping"></span>
                        LIVE TELEMETRY
                    </span>
                </div>
                <p class="text-xs text-[#B8D0DE]/70">
                    Selamat datang, <strong class="text-white">{{ user.name }}</strong>. Pantau pergerakan armada dan estimasi tiba kargo Anda secara akurat.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3 py-1.5 rounded-full bg-[#101820] border border-[#B8D0DE]/20 text-[11px] font-mono text-[#B8D0DE] font-bold">
                    Auto-Sync 30s
                </span>
                <button
                    type="button"
                    @click="emit('syncLive')"
                    :disabled="isSyncing"
                    class="px-4 py-2 rounded-full text-xs font-bold text-white bg-[#F43F5E] hover:bg-[#E11D48] transition-all shadow-[0_0_15px_rgba(244,63,94,0.4)] disabled:opacity-50 cursor-pointer"
                >
                    {{ isSyncing ? 'Sinkron...' : 'Perbarui' }}
                </button>
            </div>
        </div>

        <!-- 4 Customer KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all text-[#F0F5F7]">
                <p class="text-xs font-semibold text-[#B8D0DE]/80">Total Kargo</p>
                <p class="text-3xl font-black text-[#F0F5F7] font-mono mt-1">{{ stats.total_shipments }}</p>
                <p class="text-[11px] text-[#B8D0DE]/60 mt-0.5">Kontainer terdaftar</p>
            </div>
            <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all text-[#F0F5F7]">
                <p class="text-xs font-semibold text-amber-300/80">Dalam Pelayaran</p>
                <p class="text-3xl font-black text-amber-400 font-mono mt-1">{{ stats.in_transit }}</p>
                <p class="text-[11px] text-[#B8D0DE]/60 mt-0.5">Sedang menuju tujuan</p>
            </div>
            <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all text-[#F0F5F7]">
                <p class="text-xs font-semibold text-emerald-300/80">Tuntas Terkirim</p>
                <p class="text-3xl font-black text-emerald-400 font-mono mt-1">{{ stats.delivered }}</p>
                <p class="text-[11px] text-[#B8D0DE]/60 mt-0.5">Tiba di pelabuhan tujuan</p>
            </div>
            <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all text-[#F0F5F7]">
                <p class="text-xs font-semibold text-rose-300/80">Keterlambatan</p>
                <p class="text-3xl font-black text-rose-400 font-mono mt-1">{{ stats.delayed }}</p>
                <p class="text-[11px] text-[#B8D0DE]/60 mt-0.5">Delay rate: {{ stats.delay_rate }}%</p>
            </div>
        </div>

        <!-- Interactive Split Area -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Shipment Selector List -->
            <div class="lg:col-span-4 space-y-4">
                <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl text-[#F0F5F7]">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider">Pilih Kargo</h3>
                        <span class="text-xs font-mono text-[#F43F5E] font-bold">{{ filteredShipments.length }} Kargo</span>
                    </div>

                    <!-- Search Input -->
                    <input
                        v-model="shipmentSearch"
                        type="text"
                        placeholder="Cari No. Resi / Armada..."
                        class="w-full px-3.5 py-2 rounded-2xl bg-[#354B60]/30 border border-[#B8D0DE]/20 text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:border-[#F43F5E] transition-all mb-3"
                    />

                    <!-- Status Filter Tabs -->
                    <div class="flex gap-1 overflow-x-auto pb-1 mb-3 text-[11px] font-semibold">
                        <button
                            v-for="tab in ['ALL', 'IN_TRANSIT', 'DELIVERED', 'DELAYED']"
                            :key="tab"
                            type="button"
                            @click="statusFilterTab = tab"
                            :class="statusFilterTab === tab ? 'bg-[#F43F5E] text-white font-bold shadow-xs' : 'bg-[#354B60]/30 text-[#B8D0DE] hover:bg-[#354B60]/50'"
                            class="px-2.5 py-1 rounded-full whitespace-nowrap transition-all cursor-pointer"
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
                            :class="selectedShipmentId === s.id ? 'bg-[#F43F5E]/15 border-[#F43F5E] shadow-[0_0_15px_rgba(244,63,94,0.25)]' : 'bg-[#354B60]/20 border-[#B8D0DE]/10 hover:border-[#B8D0DE]/30'"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-mono font-bold text-[#F0F5F7]">{{ s.shipment_number }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="statusBadge(s.current_status)">
                                    {{ s.current_status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-[#B8D0DE] mt-1 truncate">{{ s.origin_location?.name }} &rarr; {{ s.destination_location?.name }}</p>
                            <p class="text-[10px] text-[#B8D0DE]/60 mt-0.5">{{ s.carrier?.name }} • {{ s.cargo_type }}</p>
                        </div>
                    </div>
                </div>

                <!-- Timeline for Selected Shipment -->
                <div v-if="selectedShipment" class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl text-[#F0F5F7]">
                    <h3 class="text-xs font-bold text-[#F0F5F7] uppercase tracking-wider mb-3">Timeline Checkpoint</h3>
                    <div class="relative pl-4 space-y-3 before:absolute before:left-1.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#B8D0DE]/20">
                        <div class="relative">
                            <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-[#10B981] ring-4 ring-[#10B981]/20"></span>
                            <p class="text-[10px] font-mono text-[#10B981] font-bold uppercase">Asal</p>
                            <p class="text-xs font-bold text-[#F0F5F7]">{{ selectedShipment.origin_location?.name }}</p>
                        </div>
                        <div v-for="(evt, idx) in selectedShipment.tracking_events || []" :key="idx" class="relative">
                            <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-[#F43F5E] ring-4 ring-[#F43F5E]/20"></span>
                            <p class="text-[10px] font-mono text-[#F43F5E] font-bold uppercase">{{ evt.location?.name || 'Checkpoint' }}</p>
                            <p class="text-xs text-[#B8D0DE]">{{ evt.status }}</p>
                        </div>
                        <div class="relative">
                            <span class="absolute -left-4 top-1 w-2.5 h-2.5 rounded-full bg-rose-500 ring-4 ring-rose-500/20"></span>
                            <p class="text-[10px] font-mono text-rose-400 font-bold uppercase">Tujuan</p>
                            <p class="text-xs font-bold text-[#F0F5F7]">{{ selectedShipment.destination_location?.name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Active Shipment Details & Map -->
            <div v-if="selectedShipment" class="lg:col-span-8 space-y-4">
                <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-6 shadow-xl text-[#F0F5F7]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#B8D0DE]/15">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase border" :class="statusBadge(selectedShipment.current_status)">
                                    {{ selectedShipment.current_status }}
                                </span>
                                <span class="text-xs font-mono text-[#B8D0DE]">{{ selectedShipment.carrier?.transport_mode }} FREIGHT</span>
                            </div>
                            <h2 class="text-2xl font-black font-mono text-white tracking-tight">{{ selectedShipment.shipment_number }}</h2>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="copyTrackingLink(selectedShipment.shipment_number)"
                                class="px-3.5 py-2 rounded-full text-xs font-semibold bg-[#354B60]/40 hover:bg-[#354B60]/70 text-[#F0F5F7] border border-[#B8D0DE]/20 transition-all cursor-pointer"
                            >
                                {{ copiedLink ? 'Tersalin!' : 'Bagikan Resi' }}
                            </button>
                            <button
                                type="button"
                                @click="emit('openBolModal', selectedShipment)"
                                class="px-4 py-2 rounded-full text-xs font-bold text-white bg-[#F43F5E] hover:bg-[#E11D48] transition-all shadow-[0_0_15px_rgba(244,63,94,0.4)] cursor-pointer"
                            >
                                e-B/L PDF
                            </button>
                        </div>
                    </div>

                    <!-- Specs row -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 border-b border-[#B8D0DE]/15 text-xs">
                        <div>
                            <p class="text-[#B8D0DE]/70 text-[10px] uppercase font-bold">Armada</p>
                            <p class="font-bold text-[#F0F5F7] mt-0.5 truncate">{{ selectedShipment.carrier?.name }}</p>
                        </div>
                        <div>
                            <p class="text-[#B8D0DE]/70 text-[10px] uppercase font-bold">Muatan</p>
                            <p class="font-bold text-[#F0F5F7] mt-0.5">{{ selectedShipment.weight_kg }} kg • {{ selectedShipment.cargo_type }}</p>
                        </div>
                        <div>
                            <p class="text-[#B8D0DE]/70 text-[10px] uppercase font-bold">Estimasi Tiba</p>
                            <p class="font-bold text-[#B8D0DE] mt-0.5 font-mono">
                                {{ selectedShipment.estimated_arrival ? new Date(selectedShipment.estimated_arrival).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }) : '-' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[#B8D0DE]/70 text-[10px] uppercase font-bold">Emisi Karbon</p>
                            <p class="font-bold text-emerald-400 mt-0.5 font-mono">{{ selectedCarbon.total_kg_co2 }} kg CO₂</p>
                        </div>
                    </div>

                    <!-- Map Container -->
                    <div class="mt-4 rounded-2xl overflow-hidden border border-[#B8D0DE]/15 h-96">
                        <ShipmentRouteMap :shipment="selectedShipment" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
