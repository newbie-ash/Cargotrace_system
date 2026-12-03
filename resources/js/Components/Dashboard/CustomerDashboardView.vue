<script setup>
import { ref, computed, watch } from 'vue';
import CustomerHeaderGreeting from '@/Components/Dashboard/CustomerHeaderGreeting.vue';
import CustomerBentoKpiGrid from '@/Components/Dashboard/CustomerBentoKpiGrid.vue';
import CustomerTrackingDetail from '@/Components/Dashboard/CustomerTrackingDetail.vue';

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

const filterTabs = [
    { key: 'ALL', label: 'Semua' },
    { key: 'IN_TRANSIT', label: 'Transit' },
    { key: 'DELIVERED', label: 'Tiba' },
    { key: 'DELAYED', label: 'Telat' },
];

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
                (s.carrier?.name || '').toLowerCase().includes(q)
        );
    }
    if (statusFilterTab.value === 'IN_TRANSIT') return list.filter((s) => s.current_status === 'IN_TRANSIT');
    if (statusFilterTab.value === 'DELIVERED') return list.filter((s) => s.current_status === 'DELIVERED');
    if (statusFilterTab.value === 'DELAYED') return list.filter((s) => s.is_delayed);
    return list;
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
        case 'IN_TRANSIT': return 'bg-amber-500/15 text-amber-300 border-amber-400/25';
        case 'DELIVERED': return 'bg-emerald-500/15 text-emerald-300 border-emerald-400/25';
        case 'CANCELLED': return 'bg-rose-500/15 text-rose-300 border-rose-400/25';
        default: return 'bg-white/[0.06] text-[#B8D0DE] border-white/15';
    }
};
</script>

<template>
    <div class="space-y-6">
        <CustomerHeaderGreeting
            :user="user"
            :in-transit-count="stats.in_transit || 0"
            :is-syncing="isSyncing"
            @sync-live="emit('syncLive')"
        />

        <CustomerBentoKpiGrid :stats="stats" />

        <!-- Interactive Split Tracking Area -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start lg:items-stretch">
            <!-- Left: Minimal Shipment Selector & Checkpoint Timeline -->
            <div class="contents lg:block lg:col-span-4 lg:space-y-4">
                <div class="order-1 rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-4 sm:p-5 text-[#F0F5F7]">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-medium text-[#B8D0DE]">Daftar Kargo</h3>
                        <span class="text-xs font-mono text-[#B8D0DE]/70 tabular-nums">{{ filteredShipments.length }}</span>
                    </div>

                    <input
                        v-model="shipmentSearch"
                        type="text"
                        placeholder="Cari resi atau armada"
                        class="w-full h-9 px-3 rounded-xl bg-white/[0.05] border border-white/10 text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/45 focus:outline-none focus:border-[#F43F5E] transition-colors mb-3"
                    />

                    <div class="flex gap-1.5 overflow-x-auto pb-1 mb-3 text-xs font-medium">
                        <button
                            v-for="tab in filterTabs"
                            :key="tab.key"
                            type="button"
                            @click="statusFilterTab = tab.key"
                            :class="statusFilterTab === tab.key ? 'bg-[#F43F5E] text-white' : 'bg-white/[0.05] text-[#B8D0DE]/80 hover:bg-white/[0.09]'"
                            class="px-3 py-1 rounded-lg whitespace-nowrap transition-colors cursor-pointer"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                        <div
                            v-for="s in filteredShipments"
                            :key="s.id"
                            @click="selectedShipmentId = s.id"
                            class="p-3 rounded-xl border transition-colors cursor-pointer"
                            :class="selectedShipmentId === s.id
                                ? 'bg-[#F43F5E]/15 border-[#F43F5E]/60'
                                : 'bg-white/[0.03] border-white/10 hover:border-white/20'"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-mono font-medium text-[#F0F5F7] truncate">{{ s.shipment_number }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono border shrink-0" :class="statusBadge(s.current_status)">
                                    {{ s.current_status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-[#B8D0DE]/70 mt-1 truncate">
                                {{ s.origin_location?.code || s.origin_location?.name }} &rarr; {{ s.destination_location?.code || s.destination_location?.name }}
                            </p>
                        </div>

                        <p v-if="!filteredShipments.length" class="py-6 text-center text-xs text-[#B8D0DE]/60">
                            Tidak ada kargo ditemukan
                        </p>
                    </div>
                </div>

                <!-- Minimal Checkpoint Timeline -->
                <div v-if="selectedShipment" class="order-3 lg:order-none rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-4 sm:p-5 text-[#F0F5F7]">
                    <h3 class="text-xs font-medium text-[#B8D0DE] mb-3">Rute Checkpoint</h3>
                    <div class="relative pl-4 space-y-3 before:absolute before:left-[5px] before:top-1.5 before:bottom-1.5 before:w-px before:bg-white/15">
                        <div class="relative">
                            <span class="absolute -left-4 top-1.5 w-2 h-2 rounded-full bg-emerald-400"></span>
                            <p class="text-[11px] text-[#B8D0DE]/60">Asal</p>
                            <p class="text-xs font-medium text-[#F0F5F7] truncate">{{ selectedShipment.origin_location?.name }}</p>
                        </div>
                        <div v-for="(evt, idx) in (selectedShipment.tracking_events || []).slice(-3)" :key="idx" class="relative">
                            <span class="absolute -left-4 top-1.5 w-2 h-2 rounded-full bg-[#F43F5E]"></span>
                            <p class="text-[11px] text-[#F43F5E] font-mono">{{ evt.status }}</p>
                            <p class="text-xs text-[#B8D0DE] truncate">{{ evt.location?.name || 'Transit Hub' }}</p>
                        </div>
                        <div class="relative">
                            <span class="absolute -left-4 top-1.5 w-2 h-2 rounded-full bg-white/40"></span>
                            <p class="text-[11px] text-[#B8D0DE]/60">Tujuan</p>
                            <p class="text-xs font-medium text-[#F0F5F7] truncate">{{ selectedShipment.destination_location?.name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Selected Shipment Map & Specs -->
            <div v-if="selectedShipment" class="order-2 lg:order-none lg:col-span-8 flex flex-col min-w-0">
                <CustomerTrackingDetail
                    :shipment="selectedShipment"
                    :copied-link="copiedLink"
                    @copy-tracking-link="copyTrackingLink"
                    @open-bol-modal="emit('openBolModal', $event)"
                />
            </div>
        </div>
    </div>
</template>
