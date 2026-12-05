<script setup>
import { formatEmissionEstimate } from '@/Utils/carbonCalculator';
import VehicleGraphic from '@/Components/VehicleGraphic.vue';

defineProps({
    shipment: { type: Object, required: true },
    carbon: { type: Object, default: null },
});
</script>

<template>
    <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 mb-5 text-workspace-ink space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
            <!-- Left Open Specs -->
            <div class="lg:col-span-3 space-y-4 text-xs">
                <div>
                    <span class="text-[11px] text-workspace-muted block">Armada Pengangkut</span>
                    <div class="font-semibold text-workspace-ink text-sm truncate mt-0.5">{{ shipment.carrier?.name || 'Carrier' }}</div>
                    <div class="text-[11px] text-workspace-muted font-mono">{{ shipment.carrier?.code }} &middot; {{ shipment.carrier?.transport_mode }}</div>
                </div>
                <div class="pt-3 border-t border-workspace-line">
                    <span class="text-[11px] text-workspace-muted block">Muatan</span>
                    <div class="font-semibold text-workspace-ink text-sm truncate mt-0.5">{{ shipment.cargo_type || 'General Cargo' }}</div>
                    <div class="text-[11px] text-workspace-muted font-mono tabular-nums">
                        {{ Number(shipment.total_weight_kg || 0).toFixed(1) }} kg &middot; {{ Number(shipment.total_volume_cbm || 0).toFixed(2) }} CBM
                    </div>
                </div>
            </div>

            <!-- Center Vehicle Graphic -->
            <div class="lg:col-span-6 flex flex-col items-center justify-center py-2">
                <VehicleGraphic :mode="shipment.carrier?.transport_mode" class-name="w-full max-w-md h-36 sm:h-44" />
            </div>

            <!-- Right Open Specs -->
            <div class="lg:col-span-3 space-y-4 text-xs">
                <div>
                    <span class="text-[11px] text-workspace-ink block">Jejak Karbon</span>
                    <div class="font-semibold text-workspace-ink text-sm font-mono tabular-nums mt-0.5">{{ formatEmissionEstimate(carbon) }}</div>
                </div>
                <div class="pt-3 border-t border-workspace-line">
                    <span class="text-[11px] text-workspace-muted block">Referensi PO</span>
                    <div class="font-mono text-workspace-ink truncate mt-0.5">{{ shipment.reference_number || '-' }}</div>
                    <div class="text-[11px] text-workspace-muted font-mono tabular-nums mt-0.5">
                        {{ shipment.current_lat && shipment.current_lng ? `${Number(shipment.current_lat).toFixed(4)}, ${Number(shipment.current_lng).toFixed(4)}` : 'Origin Port' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Route Progression Stepper Bar -->
        <div class="pt-4 border-t border-workspace-line flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs font-mono">
            <div>
                <span class="text-[11px] font-sans text-workspace-muted block">Pelabuhan Muat</span>
                <strong class="text-workspace-ink text-sm">{{ shipment.origin_location?.code }}</strong>
                <span class="text-[11px] font-sans text-workspace-muted ml-1.5">{{ shipment.origin_location?.name }}</span>
            </div>

            <div class="flex-1 sm:px-6">
                <div class="w-full h-1.5 bg-workspace-hover rounded-full overflow-hidden">
                    <div
                        class="h-full bg-workspace-action rounded-full transition-[width] duration-300"
                        :class="shipment.current_status === 'DELIVERED' ? 'bg-workspace-subtle' : ''"
                        :style="{ width: shipment.current_status === 'DELIVERED' ? '100%' : (shipment.current_status === 'IN_TRANSIT' ? '60%' : '20%') }"
                    ></div>
                </div>
            </div>

            <div class="sm:text-right">
                <span class="text-[11px] font-sans text-workspace-muted block">Pelabuhan Bongkar</span>
                <strong class="text-workspace-ink text-sm">{{ shipment.destination_location?.code }}</strong>
                <span class="text-[11px] font-sans text-workspace-muted ml-1.5">{{ shipment.destination_location?.name }}</span>
            </div>
        </div>
    </div>
</template>
