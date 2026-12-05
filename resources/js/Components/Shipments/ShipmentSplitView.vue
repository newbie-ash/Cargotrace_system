<script setup>
import { defineAsyncComponent } from 'vue';
import { Link } from '@inertiajs/vue3';
import { estimateCarbonFootprint, formatEmissionEstimate } from '@/Utils/carbonCalculator';

const ShipmentRouteMap = defineAsyncComponent(() => import('@/Components/ShipmentRouteMap.vue'));

defineProps({
    shipments: { type: Array, default: () => [] },
    selectedShipment: { type: Object, default: null },
    statusBadgeClass: { type: Function, required: true },
});

const emit = defineEmits(['select', 'openBol']);
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Left: Scrollable Shipment Selector Container -->
        <div class="lg:col-span-5 relative">
            <div
                class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-4 text-workspace-ink flex flex-col"
                :class="selectedShipment ? 'max-h-[420px] lg:max-h-none lg:absolute lg:inset-0' : ''"
            >
                <div class="shrink-0 flex items-center justify-between gap-2 pb-3 mb-3 border-b border-workspace-line">
                    <h3 class="text-xs font-medium text-workspace-muted">Daftar Pengiriman</h3>
                    <span class="text-[11px] font-mono text-workspace-muted tabular-nums">
                        {{ shipments.length }} kargo
                    </span>
                </div>

                <div v-if="shipments.length" class="flex-1 min-h-0 overflow-y-auto delixie-scrollbar pr-1.5 space-y-2.5">
                    <div
                        v-for="s in shipments"
                        :key="s.id"
                        @click="emit('select', s.id)"
                        :class="[
                            'w-full text-left p-3.5 rounded-xl border transition-colors cursor-pointer text-workspace-ink',
                            selectedShipment?.id === s.id
                                ? 'bg-workspace-action/12 border-workspace-action/42'
                                : 'bg-workspace-subtle hover:border-workspace-line border-workspace-line'
                        ]"
                    >
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="font-mono font-semibold text-xs text-workspace-ink truncate">
                                {{ s.shipment_number }}
                            </span>
                            <span :class="['px-2 py-0.5 rounded-md border text-[10px] font-mono shrink-0', statusBadgeClass(s.current_status)]">
                                {{ s.current_status }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-workspace-muted mt-2">
                            <span class="text-workspace-ink">
                                {{ s.origin_location?.code }} &rarr; {{ s.destination_location?.code }}
                            </span>
                            <span v-if="s.is_delayed" class="text-workspace-ink tabular-nums">
                                +{{ s.delay_duration_hours }}j Delay
                            </span>
                            <span v-else class="text-workspace-ink">
                                On-Time
                            </span>
                        </div>
                    </div>
                </div>

                <div v-else class="py-10 text-center text-xs text-workspace-muted">
                    Tidak ada kargo sesuai kriteria pencarian
                </div>
            </div>
        </div>

        <!-- Right: Spatial Preview Cockpit -->
        <div class="lg:col-span-7 flex flex-col space-y-4">
            <div v-if="selectedShipment" class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 text-workspace-ink space-y-4">
                <!-- Map Moment -->
                <div class="rounded-xl overflow-hidden border border-workspace-line">
                    <ShipmentRouteMap
                        :shipment="selectedShipment"
                        height="320px"
                        :live-mode="false"
                    />
                </div>

                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-workspace-line">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-0.5">
                            <h3 class="text-lg font-semibold font-mono text-workspace-ink truncate">
                                {{ selectedShipment.shipment_number }}
                            </h3>
                            <span :class="['px-2 py-0.5 rounded-md border text-[10px] font-mono', statusBadgeClass(selectedShipment.current_status)]">
                                {{ selectedShipment.current_status }}
                            </span>
                        </div>
                        <p class="text-xs text-workspace-muted truncate">
                            {{ selectedShipment.carrier?.name || '-' }} &middot; {{ selectedShipment.customer?.name || 'Customer' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="emit('openBol', selectedShipment)"
                            class="px-3 py-1.5 rounded-xl border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium text-workspace-ink transition-colors cursor-pointer"
                        >
                            e-B/L
                        </button>
                        <Link
                            :href="`/shipments/${selectedShipment.id}`"
                            class="px-4 py-1.5 rounded-xl bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium transition-colors inline-flex items-center gap-1.5"
                        >
                            <span>Detail</span>
                            <i class="bi bi-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Clean 4-Metric Strip (No Box-Inside-Box) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs font-mono">
                    <div>
                        <span class="text-[11px] font-sans text-workspace-muted block">Asal</span>
                        <strong class="text-workspace-ink">{{ selectedShipment.origin_location?.code }}</strong>
                    </div>
                    <div>
                        <span class="text-[11px] font-sans text-workspace-muted block">Tujuan</span>
                        <strong class="text-workspace-ink">{{ selectedShipment.destination_location?.code }}</strong>
                    </div>
                    <div>
                        <span class="text-[11px] font-sans text-workspace-muted block">Bobot</span>
                        <strong class="text-workspace-ink tabular-nums">{{ Number(selectedShipment.total_weight_kg || 0).toFixed(0) }} kg</strong>
                    </div>
                    <div>
                        <span class="text-[11px] font-sans text-workspace-muted block">Emisi</span>
                        <strong class="text-workspace-ink tabular-nums">{{ formatEmissionEstimate(estimateCarbonFootprint(selectedShipment)) }}</strong>
                    </div>
                </div>
            </div>

            <div v-else class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-10 text-center text-xs text-workspace-muted">
                Pilih kargo di kiri untuk melihat rute peta
            </div>
        </div>
    </div>
</template>
