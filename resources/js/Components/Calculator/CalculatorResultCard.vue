<script setup>
defineProps({
    result: { type: Object, default: null },
    copiedEstimate: { type: Boolean, default: false },
});

const emit = defineEmits(['copyEstimate']);
</script>

<template>
    <div class="text-workspace-ink">
        <div v-if="result" class="space-y-4 pt-3 border-t border-workspace-line">
            <!-- Open 3 Metric Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs font-mono">
                <div>
                    <span class="text-[11px] font-sans text-workspace-muted block">Jarak Rute</span>
                    <div class="text-lg font-semibold text-workspace-ink tabular-nums mt-0.5">
                        {{ Number(result.distance_km).toLocaleString() }} km
                    </div>
                    <div class="text-[11px] text-workspace-muted">
                        {{ result.origin?.code }} &rarr; {{ result.destination?.code }}
                    </div>
                </div>

                <div>
                    <span class="text-[11px] font-sans text-workspace-muted block">Estimasi Transit</span>
                    <div class="text-lg font-semibold text-workspace-ink tabular-nums mt-0.5">
                        ~{{ result.estimated_transit_days }} hari
                    </div>
                    <div class="text-[11px] font-sans text-workspace-muted tabular-nums">
                        {{ result.estimated_transit_hours }} jam
                    </div>
                </div>

                <div>
                    <span class="text-[11px] font-sans text-workspace-muted block">Estimasi emisi</span>
                    <div class="text-lg font-semibold text-workspace-ink tabular-nums mt-0.5">
                        {{ result.carbon ? result.carbon.emissions_kg + ' kg CO₂e' : 'Belum tersedia' }}
                    </div>
                    <div v-if="result.carbon" class="text-[11px] text-workspace-muted">
                        {{ result.carbon.factor_g_tkm }} g CO₂e/tkm
                    </div>
                </div>
            </div>

            <!-- Primary Estimate Banner -->
            <div class="rounded-xl bg-workspace-action/12 border border-workspace-action/42 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] text-workspace-ink font-medium block">Estimasi Biaya Total</span>
                    <div class="text-2xl sm:text-3xl font-semibold font-mono text-workspace-ink tabular-nums mt-0.5">
                        ${{ Number(result.total_cost_usd).toLocaleString() }}
                    </div>
                    <div class="text-xs text-workspace-muted font-mono tabular-nums mt-0.5">
                        Rp {{ Number(result.total_cost_idr).toLocaleString() }}
                    </div>
                </div>

                <button
                    type="button"
                    @click="emit('copyEstimate')"
                    class="self-start sm:self-auto px-4 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl text-xs transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <i :class="['bi', copiedEstimate ? 'bi-check2' : 'bi-share']"></i>
                    <span>{{ copiedEstimate ? 'Tersalin' : 'Salin Estimasi' }}</span>
                </button>
            </div>

            <!-- Open Cost Breakdown -->
            <div class="pt-3 border-t border-workspace-line text-xs font-mono space-y-1.5 tabular-nums">
                <div class="flex justify-between text-workspace-muted">
                    <span>Base fee dokumen &amp; terminal</span>
                    <span class="text-workspace-ink">${{ result.breakdown?.base_fee_usd }}</span>
                </div>
                <div class="flex justify-between text-workspace-muted">
                    <span>Biaya berat ({{ result.effective_weight_kg }} kg)</span>
                    <span class="text-workspace-ink">${{ result.breakdown?.weight_cost_usd }}</span>
                </div>
                <div class="flex justify-between text-workspace-muted">
                    <span>Biaya jarak ({{ result.distance_km }} km)</span>
                    <span class="text-workspace-ink">${{ result.breakdown?.distance_cost_usd }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
