<script setup>
import VehicleGraphic from '@/Components/VehicleGraphic.vue';

defineProps({
    transportMode: { type: String, required: true },
    result: { type: Object, default: null },
    copiedEstimate: { type: Boolean, default: false },
});

const emit = defineEmits(['copyEstimate']);
</script>

<template>
    <div class="flex-1 rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 text-[#F0F5F7] p-5 sm:p-6 flex flex-col justify-between space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-white/10">
            <div>
                <span class="text-[11px] text-[#B8D0DE]/65 block">Armada Terpilih</span>
                <div class="font-semibold text-[#F0F5F7] text-sm">
                    {{ transportMode === 'AIR' ? 'Pesawat Kargo Freighter' : (transportMode === 'LAND' ? 'Truk Kontainer Logistik' : 'Kapal Kontainer Samudera') }}
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-white/[0.06] border border-white/10 text-[#B8D0DE] text-[11px] font-mono">
                {{ transportMode }}
            </span>
        </div>

        <div class="rounded-xl bg-white/[0.03] border border-white/5 p-4 flex items-center justify-center">
            <VehicleGraphic :mode="transportMode" class-name="w-full max-w-sm h-32 sm:h-40" />
        </div>

        <div v-if="result" class="space-y-4 pt-3 border-t border-white/10">
            <!-- Open 3 Metric Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs font-mono">
                <div>
                    <span class="text-[11px] font-sans text-[#B8D0DE]/65 block">Jarak Rute</span>
                    <div class="text-lg font-semibold text-[#F0F5F7] tabular-nums mt-0.5">
                        {{ Number(result.distance_km).toLocaleString() }} km
                    </div>
                    <div class="text-[11px] text-[#B8D0DE]/70">
                        {{ result.origin?.code }} &rarr; {{ result.destination?.code }}
                    </div>
                </div>

                <div>
                    <span class="text-[11px] font-sans text-[#B8D0DE]/65 block">Estimasi Transit</span>
                    <div class="text-lg font-semibold text-[#F0F5F7] tabular-nums mt-0.5">
                        ~{{ result.estimated_transit_days }} hari
                    </div>
                    <div class="text-[11px] font-sans text-[#B8D0DE]/70 tabular-nums">
                        {{ result.estimated_transit_hours }} jam
                    </div>
                </div>

                <div>
                    <span class="text-[11px] font-sans text-emerald-300/80 block">Jejak Karbon</span>
                    <div class="text-lg font-semibold text-emerald-300 tabular-nums mt-0.5">
                        {{ result.carbon_kg }} kg
                    </div>
                    <div class="text-[11px] font-sans text-emerald-300/75">
                        {{ result.carbon_rating }}
                    </div>
                </div>
            </div>

            <!-- Primary Estimate Banner -->
            <div class="rounded-xl bg-[#F43F5E]/15 border border-[#F43F5E]/40 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] text-[#F43F5E] font-medium block">Estimasi Biaya Total</span>
                    <div class="text-2xl sm:text-3xl font-semibold font-mono text-white tabular-nums mt-0.5">
                        ${{ Number(result.total_cost_usd).toLocaleString() }}
                    </div>
                    <div class="text-xs text-[#B8D0DE]/80 font-mono tabular-nums mt-0.5">
                        Rp {{ Number(result.total_cost_idr).toLocaleString() }}
                    </div>
                </div>

                <button
                    type="button"
                    @click="emit('copyEstimate')"
                    class="self-start sm:self-auto px-4 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <i :class="['bi', copiedEstimate ? 'bi-check2' : 'bi-share']"></i>
                    <span>{{ copiedEstimate ? 'Tersalin' : 'Salin Estimasi' }}</span>
                </button>
            </div>

            <!-- Open Cost Breakdown -->
            <div class="pt-3 border-t border-white/10 text-xs font-mono space-y-1.5 tabular-nums">
                <div class="flex justify-between text-[#B8D0DE]/80">
                    <span>Base fee dokumen &amp; terminal</span>
                    <span class="text-[#F0F5F7]">${{ result.breakdown?.base_fee_usd }}</span>
                </div>
                <div class="flex justify-between text-[#B8D0DE]/80">
                    <span>Biaya berat ({{ result.effective_weight_kg }} kg)</span>
                    <span class="text-[#F0F5F7]">${{ result.breakdown?.weight_cost_usd }}</span>
                </div>
                <div class="flex justify-between text-[#B8D0DE]/80">
                    <span>Biaya jarak ({{ result.distance_km }} km)</span>
                    <span class="text-[#F0F5F7]">${{ result.breakdown?.distance_cost_usd }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
