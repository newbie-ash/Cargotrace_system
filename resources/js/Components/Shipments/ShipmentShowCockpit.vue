<script setup>
import VehicleGraphic from '@/Components/VehicleGraphic.vue';

defineProps({
    shipment: { type: Object, required: true },
    carbon: { type: Object, required: true },
});
</script>

<template>
    <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 mb-5 text-[#F0F5F7] space-y-5">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
            <!-- Left Open Specs -->
            <div class="lg:col-span-3 space-y-4 text-xs">
                <div>
                    <span class="text-[11px] text-[#B8D0DE]/60 block">Armada Pengangkut</span>
                    <div class="font-semibold text-[#F0F5F7] text-sm truncate mt-0.5">{{ shipment.carrier?.name || 'Carrier' }}</div>
                    <div class="text-[11px] text-[#B8D0DE]/70 font-mono">{{ shipment.carrier?.code }} &middot; {{ shipment.carrier?.transport_mode }}</div>
                </div>
                <div class="pt-3 border-t border-white/10">
                    <span class="text-[11px] text-[#B8D0DE]/60 block">Muatan</span>
                    <div class="font-semibold text-[#F0F5F7] text-sm truncate mt-0.5">{{ shipment.cargo_type || 'General Cargo' }}</div>
                    <div class="text-[11px] text-[#B8D0DE]/70 font-mono tabular-nums">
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
                    <span class="text-[11px] text-emerald-300/80 block">Jejak Karbon</span>
                    <div class="font-semibold text-emerald-300 text-sm font-mono tabular-nums mt-0.5">{{ carbon.emissionsKg }} kg CO₂e</div>
                    <div class="text-[11px] text-[#B8D0DE]/70">{{ carbon.ecoRating }}</div>
                </div>
                <div class="pt-3 border-t border-white/10">
                    <span class="text-[11px] text-[#B8D0DE]/60 block">Referensi PO</span>
                    <div class="font-mono text-[#F0F5F7] truncate mt-0.5">{{ shipment.reference_number || '-' }}</div>
                    <div class="text-[11px] text-[#B8D0DE]/65 font-mono tabular-nums mt-0.5">
                        {{ shipment.current_lat && shipment.current_lng ? `${Number(shipment.current_lat).toFixed(4)}, ${Number(shipment.current_lng).toFixed(4)}` : 'Origin Port' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Route Progression Stepper Bar -->
        <div class="pt-4 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs font-mono">
            <div>
                <span class="text-[11px] font-sans text-[#B8D0DE]/60 block">Pelabuhan Muat</span>
                <strong class="text-[#F0F5F7] text-sm">{{ shipment.origin_location?.code }}</strong>
                <span class="text-[11px] font-sans text-[#B8D0DE]/75 ml-1.5">{{ shipment.origin_location?.name }}</span>
            </div>

            <div class="flex-1 sm:px-6">
                <div class="w-full h-1.5 bg-white/10 rounded-full overflow-hidden">
                    <div
                        class="h-full bg-[#F43F5E] rounded-full transition-[width] duration-300"
                        :class="shipment.current_status === 'DELIVERED' ? 'bg-emerald-400' : ''"
                        :style="{ width: shipment.current_status === 'DELIVERED' ? '100%' : (shipment.current_status === 'IN_TRANSIT' ? '60%' : '20%') }"
                    ></div>
                </div>
            </div>

            <div class="sm:text-right">
                <span class="text-[11px] font-sans text-[#B8D0DE]/60 block">Pelabuhan Bongkar</span>
                <strong class="text-emerald-300 text-sm">{{ shipment.destination_location?.code }}</strong>
                <span class="text-[11px] font-sans text-[#B8D0DE]/75 ml-1.5">{{ shipment.destination_location?.name }}</span>
            </div>
        </div>
    </div>
</template>
