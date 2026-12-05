<script setup>
import { computed, defineAsyncComponent, onMounted, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { estimateCarbonFootprint, formatEmissionEstimate } from '@/Utils/carbonCalculator';

const ShipmentRouteMap = defineAsyncComponent(() => import('@/Components/ShipmentRouteMap.vue'));
const isMobile = ref(typeof window !== 'undefined' && window.matchMedia('(max-width: 639px)').matches);
let mobileQuery;
const updateViewport = (event) => { isMobile.value = event.matches; };
onMounted(() => {
    mobileQuery = window.matchMedia('(max-width: 639px)');
    isMobile.value = mobileQuery.matches;
    mobileQuery.addEventListener('change', updateViewport);
});
onUnmounted(() => mobileQuery?.removeEventListener('change', updateViewport));

const props = defineProps({
    shipment: {
        type: Object,
        required: true,
    },
    copiedLink: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['copyTrackingLink', 'openBolModal']);

const selectedCarbon = computed(() => estimateCarbonFootprint(props.shipment));

const statusBadge = (st) => {
    switch (st) {
        case 'IN_TRANSIT': return 'bg-workspace-hover text-workspace-ink border-workspace-taupe';
        case 'DELIVERED': return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
        case 'CANCELLED': return 'bg-workspace-greige text-workspace-ink border-workspace-action/42';
        default: return 'bg-workspace-subtle text-workspace-muted border-workspace-line';
    }
};

const formattedEta = computed(() => {
    if (!props.shipment?.estimated_arrival) return '-';
    return new Date(props.shipment.estimated_arrival).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
});
</script>

<template>
    <div class="flex-1 flex flex-col min-w-0 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-3 sm:p-6 text-workspace-ink">
        <!-- Top Shipment Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-workspace-line">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-mono font-medium border" :class="statusBadge(shipment.current_status)">
                        {{ shipment.current_status }}
                    </span>
                    <span class="text-xs font-mono text-workspace-muted">
                        {{ shipment.carrier?.transport_mode || 'SEA' }}
                    </span>
                </div>
                <Link
                    :href="`/shipments/${shipment.id}`"
                    class="text-xl sm:text-2xl font-semibold font-mono text-workspace-ink tracking-tight hover:text-workspace-action transition-colors inline-block truncate max-w-full"
                >
                    {{ shipment.shipment_number }}
                </Link>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="emit('copyTrackingLink', shipment.shipment_number)"
                    class="px-3.5 py-2 rounded-xl text-xs font-medium bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink border border-workspace-line transition-colors cursor-pointer"
                >
                    {{ copiedLink ? 'Tersalin' : 'Bagikan' }}
                </button>
                <button
                    type="button"
                    @click="emit('openBolModal', shipment)"
                    class="px-4 py-2 rounded-xl text-xs font-medium text-workspace-paper bg-workspace-action hover:bg-workspace-action-hover transition-colors cursor-pointer"
                >
                    e-B/L PDF
                </button>
            </div>
        </div>

        <!-- Clean Open Spec Strip (No Nested Boxes) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 border-b border-workspace-line text-xs">
            <div class="min-w-0">
                <p class="text-workspace-muted text-[11px]">Armada</p>
                <p class="font-medium text-workspace-ink mt-0.5 truncate">{{ shipment.carrier?.name || '-' }}</p>
            </div>
            <div class="min-w-0">
                <p class="text-workspace-muted text-[11px]">Muatan</p>
                <p class="font-medium text-workspace-ink mt-0.5 tabular-nums truncate">
                    {{ Number(shipment.total_weight_kg || shipment.weight_kg || 0).toFixed(0) }} kg &middot; {{ shipment.cargo_type || 'General' }}
                </p>
            </div>
            <div class="min-w-0">
                <p class="text-workspace-muted text-[11px]">Estimasi Tiba</p>
                <p class="font-medium text-workspace-muted mt-0.5 font-mono tabular-nums">{{ formattedEta }}</p>
            </div>
            <div class="min-w-0">
                <p class="text-workspace-muted text-[11px]">Estimasi emisi</p>
                <p class="font-medium text-workspace-ink mt-0.5 font-mono tabular-nums">{{ formatEmissionEstimate(selectedCarbon) }}</p>
            </div>
        </div>

        <!-- Live Route Map -->
        <div class="mt-4 rounded-xl overflow-hidden border border-workspace-line min-w-0 flex flex-col h-[clamp(320px,52svh,460px)] sm:h-auto sm:flex-1 sm:min-h-[400px]">
            <ShipmentRouteMap :shipment="shipment" :mobile="isMobile" height="100%" />
        </div>
    </div>
</template>
