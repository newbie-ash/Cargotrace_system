<script setup>
import { ref, computed, watch } from 'vue';
import { motion } from 'motion-v';
import CustomerHeaderGreeting from '@/Components/Dashboard/CustomerHeaderGreeting.vue';
import CustomerBentoKpiGrid from '@/Components/Dashboard/CustomerBentoKpiGrid.vue';
import CustomerTrackingDetail from '@/Components/Dashboard/CustomerTrackingDetail.vue';
import { dashboardCardMotion } from '@/Utils/motionPresets';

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
        case 'IN_TRANSIT': return 'bg-workspace-hover text-workspace-ink border-workspace-taupe';
        case 'DELIVERED': return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
        case 'CANCELLED': return 'bg-workspace-greige text-workspace-ink border-workspace-action/42';
        default: return 'bg-workspace-subtle text-workspace-muted border-workspace-line';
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
                <motion.div
                    v-bind="dashboardCardMotion(0, { hoverY: -3, hoverScale: 1.004 })"
                    :whilePress="undefined"
                    class="order-1 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-4 sm:p-5 text-workspace-ink"
                >
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-medium text-workspace-muted">Daftar Kargo</h3>
                        <span class="text-xs font-mono text-workspace-muted tabular-nums">{{ filteredShipments.length }}</span>
                    </div>

                    <input
                        v-model="shipmentSearch"
                        type="text"
                        placeholder="Cari resi atau armada"
                        class="w-full h-9 px-3 rounded-xl bg-workspace-subtle border border-workspace-line text-xs text-workspace-ink placeholder-workspace-muted focus:outline-none focus:border-workspace-action transition-colors mb-3"
                    />

                    <div class="flex gap-1.5 overflow-x-auto pb-1 mb-3 text-xs font-medium">
                        <button
                            v-for="tab in filterTabs"
                            :key="tab.key"
                            type="button"
                            @click="statusFilterTab = tab.key"
                            :class="statusFilterTab === tab.key ? 'bg-workspace-action text-workspace-paper' : 'bg-workspace-subtle text-workspace-muted hover:bg-workspace-hover'"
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
                                ? 'bg-workspace-action/10 border-workspace-action/30'
                                : 'bg-workspace-subtle border-workspace-line hover:border-workspace-muted/40'"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-mono font-medium text-workspace-ink truncate">{{ s.shipment_number }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono border shrink-0" :class="statusBadge(s.current_status)">
                                    {{ s.current_status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-workspace-muted mt-1 truncate">
                                {{ s.origin_location?.code || s.origin_location?.name }} &rarr; {{ s.destination_location?.code || s.destination_location?.name }}
                            </p>
                        </div>

                        <p v-if="!filteredShipments.length" class="py-6 text-center text-xs text-workspace-muted">
                            Tidak ada kargo ditemukan
                        </p>
                    </div>
                </motion.div>

                <!-- Minimal Checkpoint Timeline -->
                <motion.div
                    v-if="selectedShipment"
                    v-bind="dashboardCardMotion(1, { hoverY: -3, hoverScale: 1.004 })"
                    :whilePress="undefined"
                    class="order-3 lg:order-none rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-4 sm:p-5 text-workspace-ink"
                >
                    <h3 class="text-xs font-medium text-workspace-muted mb-3">Rute Checkpoint</h3>
                    <div class="relative pl-4 space-y-3 before:absolute before:left-[5px] before:top-1.5 before:bottom-1.5 before:w-px before:bg-workspace-line">
                        <div class="relative">
                            <span class="absolute -left-4 top-1.5 w-2 h-2 rounded-full bg-workspace-subtle"></span>
                            <p class="text-[11px] text-workspace-muted">Asal</p>
                            <p class="text-xs font-medium text-workspace-ink truncate">{{ selectedShipment.origin_location?.name }}</p>
                        </div>
                        <div v-for="(evt, idx) in (selectedShipment.tracking_events || []).slice(-3)" :key="idx" class="relative">
                            <span class="absolute -left-4 top-1.5 w-2 h-2 rounded-full bg-workspace-action"></span>
                            <p class="text-[11px] text-workspace-action font-mono">{{ evt.status }}</p>
                            <p class="text-xs text-workspace-muted truncate">{{ evt.location?.name || 'Transit Hub' }}</p>
                        </div>
                        <div class="relative">
                            <span class="absolute -left-4 top-1.5 w-2 h-2 rounded-full bg-workspace-muted/55"></span>
                            <p class="text-[11px] text-workspace-muted">Tujuan</p>
                            <p class="text-xs font-medium text-workspace-ink truncate">{{ selectedShipment.destination_location?.name }}</p>
                        </div>
                    </div>
                </motion.div>
            </div>

            <!-- Right: Selected Shipment Map & Specs -->
            <motion.div
                v-if="selectedShipment"
                v-bind="dashboardCardMotion(2, { hoverY: -3, hoverScale: 1.003 })"
                :whilePress="undefined"
                class="order-2 lg:order-none lg:col-span-8 flex flex-col min-w-0"
            >
                <CustomerTrackingDetail
                    :shipment="selectedShipment"
                    :copied-link="copiedLink"
                    @copy-tracking-link="copyTrackingLink"
                    @open-bol-modal="emit('openBolModal', $event)"
                />
            </motion.div>
        </div>
    </div>
</template>
