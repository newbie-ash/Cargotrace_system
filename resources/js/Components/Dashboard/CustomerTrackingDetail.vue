<script setup>
import { computed, defineAsyncComponent, onMounted, onUnmounted, ref } from 'vue';
import MobileRouteMap from '@/Components/MobileRouteMap.vue';
import { Link } from '@inertiajs/vue3';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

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
        case 'IN_TRANSIT': return 'bg-amber-500/15 text-amber-300 border-amber-400/25';
        case 'DELIVERED': return 'bg-emerald-500/15 text-emerald-300 border-emerald-400/25';
        case 'CANCELLED': return 'bg-rose-500/15 text-rose-300 border-rose-400/25';
        default: return 'bg-white/[0.06] text-[#B8D0DE] border-white/15';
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
    <div class="flex-1 flex flex-col min-w-0 rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-3 sm:p-6 text-[#F0F5F7]">
        <!-- Top Shipment Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-white/10">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-mono font-medium border" :class="statusBadge(shipment.current_status)">
                        {{ shipment.current_status }}
                    </span>
                    <span class="text-xs font-mono text-[#B8D0DE]/70">
                        {{ shipment.carrier?.transport_mode || 'SEA' }}
                    </span>
                </div>
                <Link
                    :href="`/shipments/${shipment.id}`"
                    class="text-xl sm:text-2xl font-semibold font-mono text-white tracking-tight hover:text-[#F43F5E] transition-colors inline-block truncate max-w-full"
                >
                    {{ shipment.shipment_number }}
                </Link>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="emit('copyTrackingLink', shipment.shipment_number)"
                    class="px-3.5 py-2 rounded-xl text-xs font-medium bg-white/[0.05] hover:bg-white/[0.09] text-[#F0F5F7] border border-white/10 transition-colors cursor-pointer"
                >
                    {{ copiedLink ? 'Tersalin' : 'Bagikan' }}
                </button>
                <button
                    type="button"
                    @click="emit('openBolModal', shipment)"
                    class="px-4 py-2 rounded-xl text-xs font-medium text-white bg-[#F43F5E] hover:bg-[#E11D48] transition-colors cursor-pointer"
                >
                    e-B/L PDF
                </button>
            </div>
        </div>

        <!-- Clean Open Spec Strip (No Nested Boxes) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 border-b border-white/10 text-xs">
            <div class="min-w-0">
                <p class="text-[#B8D0DE]/60 text-[11px]">Armada</p>
                <p class="font-medium text-[#F0F5F7] mt-0.5 truncate">{{ shipment.carrier?.name || '-' }}</p>
            </div>
            <div class="min-w-0">
                <p class="text-[#B8D0DE]/60 text-[11px]">Muatan</p>
                <p class="font-medium text-[#F0F5F7] mt-0.5 tabular-nums truncate">
                    {{ Number(shipment.total_weight_kg || shipment.weight_kg || 0).toFixed(0) }} kg &middot; {{ shipment.cargo_type || 'General' }}
                </p>
            </div>
            <div class="min-w-0">
                <p class="text-[#B8D0DE]/60 text-[11px]">Estimasi Tiba</p>
                <p class="font-medium text-[#B8D0DE] mt-0.5 font-mono tabular-nums">{{ formattedEta }}</p>
            </div>
            <div class="min-w-0">
                <p class="text-[#B8D0DE]/60 text-[11px]">Emisi Karbon</p>
                <p class="font-medium text-emerald-300 mt-0.5 font-mono tabular-nums">{{ selectedCarbon.emissionsKg }} kg CO₂</p>
            </div>
        </div>

        <!-- Live Route Map -->
        <div class="mt-4 rounded-xl overflow-hidden border border-white/10 min-w-0 flex flex-col sm:flex-1 sm:min-h-[400px]">
            <MobileRouteMap v-if="isMobile" :shipment="shipment" />
            <ShipmentRouteMap v-else :shipment="shipment" height="100%" />
        </div>
    </div>
</template>
