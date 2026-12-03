<script setup>
import { Link } from '@inertiajs/vue3';
import EmptyState from '@/Components/EmptyState.vue';
import VehicleGraphic from '@/Components/VehicleGraphic.vue';
import { estimateCarbonFootprint, formatEmissionEstimate } from '@/Utils/carbonCalculator';

defineProps({
    shipments: { type: Array, default: () => [] },
    copiedShipmentId: { type: Number, default: null },
    statusBadgeClass: { type: Function, required: true },
});

const emit = defineEmits(['copyLink', 'openBol', 'reset']);
</script>

<template>
    <div v-if="shipments.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div
            v-for="s in shipments"
            :key="s.id"
            class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 hover:border-white/25 transition-colors p-5 flex flex-col justify-between text-[#F0F5F7]"
        >
            <div>
                <!-- Header Row -->
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-mono text-[#B8D0DE]/75">
                        {{ s.carrier?.transport_mode || 'SEA' }}
                    </span>
                    <span :class="['px-2 py-0.5 rounded-md border text-[10px] font-mono', statusBadgeClass(s.current_status)]">
                        {{ s.current_status }}
                    </span>
                </div>

                <Link :href="`/shipments/${s.id}`" class="text-base font-semibold font-mono text-[#F0F5F7] hover:text-[#F43F5E] transition-colors block truncate">
                    {{ s.shipment_number }}
                </Link>
                <p class="text-xs text-[#B8D0DE]/70 truncate mt-0.5 mb-3">
                    {{ s.carrier?.name || 'Carrier' }} &middot; {{ s.cargo_type || 'General' }}
                </p>

                <!-- Clean Vehicle Graphic -->
                <div class="rounded-xl bg-white/[0.03] border border-white/5 p-3 flex items-center justify-center mb-3">
                    <VehicleGraphic :mode="s.carrier?.transport_mode" class-name="h-24 w-auto max-w-full" />
                </div>

                <!-- Route & Carbon Strip (Open Horizontal, No Nested Boxes) -->
                <div class="flex items-center justify-between text-xs font-mono py-2 border-t border-white/10">
                    <span class="text-[#F0F5F7]">{{ s.origin_location?.code }} &rarr; {{ s.destination_location?.code }}</span>
                    <span class="text-[#F0F5F7] tabular-nums">{{ formatEmissionEstimate(estimateCarbonFootprint(s)) }}</span>
                </div>
            </div>

            <!-- Action Footer -->
            <div class="pt-3 border-t border-white/10 flex items-center gap-2 mt-2">
                <button
                    type="button"
                    @click="emit('copyLink', s)"
                    class="px-3 py-1.5 rounded-xl border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-xs font-medium text-[#F0F5F7] transition-colors cursor-pointer"
                >
                    {{ copiedShipmentId === s.id ? 'Tersalin' : 'Share' }}
                </button>
                <button
                    type="button"
                    @click="emit('openBol', s)"
                    class="px-3 py-1.5 rounded-xl border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-xs font-medium text-[#F0F5F7] transition-colors cursor-pointer"
                >
                    e-B/L
                </button>
                <Link
                    :href="`/shipments/${s.id}`"
                    class="px-3.5 py-1.5 rounded-xl bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium transition-colors ml-auto inline-flex items-center gap-1"
                >
                    <span>Lacak</span>
                    <i class="bi bi-arrow-right"></i>
                </Link>
            </div>
        </div>
    </div>

    <div v-else class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-8 text-[#F0F5F7]">
        <EmptyState
            icon="bi-box-seam"
            title="Tidak Ada Kargo Ditemukan"
            description="Ubah kata kunci atau reset filter."
        >
            <template #action>
                <button
                    type="button"
                    @click="emit('reset')"
                    class="px-4 py-1.5 bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium rounded-xl transition-colors cursor-pointer"
                >
                    Reset Filter
                </button>
            </template>
        </EmptyState>
    </div>
</template>
