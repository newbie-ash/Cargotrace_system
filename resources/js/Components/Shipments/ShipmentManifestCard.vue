<script setup>
import { formatEmissionEstimate } from '@/Utils/carbonCalculator';
defineProps({
    shipment: { type: Object, required: true },
    carbon: { type: Object, default: null },
});

const emit = defineEmits(['openBol']);
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mt-5">
        <!-- Left: Manifest Line Items Table -->
        <div class="lg:col-span-2 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-workspace-line">
                <h2 class="text-sm font-medium text-workspace-ink">Manifest Muatan</h2>
                <div class="flex items-center gap-3 text-xs">
                    <a
                        :href="`/shipments/${shipment.id}/export-manifest`"
                        download
                        class="text-workspace-ink hover:text-workspace-ink inline-flex items-center gap-1 transition-colors"
                    >
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <span>Export CSV</span>
                    </a>
                    <button
                        type="button"
                        @click="emit('openBol')"
                        class="text-workspace-ink hover:underline inline-flex items-center gap-1 transition-colors cursor-pointer"
                    >
                        <i class="bi bi-printer"></i>
                        <span>Cetak e-B/L</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-muted font-medium">
                            <th class="py-2.5 px-3">SKU</th>
                            <th class="py-2.5 px-3">Deskripsi</th>
                            <th class="py-2.5 px-3 text-center">Qty</th>
                            <th class="py-2.5 px-3 text-right">Berat</th>
                            <th class="py-2.5 px-3 text-right">Volume</th>
                            <th class="py-2.5 px-3 text-right">Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-workspace-line tabular-nums">
                        <tr v-for="item in shipment.items" :key="item.id" class="hover:bg-workspace-subtle">
                            <td class="py-2.5 px-3 font-mono text-workspace-muted">{{ item.sku || '-' }}</td>
                            <td class="py-2.5 px-3 text-workspace-ink">{{ item.description }}</td>
                            <td class="py-2.5 px-3 text-center font-mono">{{ item.quantity }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ Number(item.weight_kg).toFixed(1) }} kg</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ Number(item.volume_cbm).toFixed(2) }} CBM</td>
                            <td class="py-2.5 px-3 text-right font-mono text-workspace-ink">${{ Number(item.declared_value).toLocaleString() }}</td>
                        </tr>
                        <tr v-if="!(shipment.items && shipment.items.length)">
                            <td colspan="6" class="py-5 text-center text-workspace-muted">
                                Muatan dicatat secara gelondongan (Full Container Load)
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Technical Specs -->
        <div class="space-y-4">
            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 text-workspace-ink text-xs space-y-2.5">
                <h2 class="text-sm font-medium text-workspace-ink pb-2 border-b border-workspace-line">Spesifikasi Teknis</h2>

                <div class="flex justify-between py-1 border-b border-workspace-line">
                    <span class="text-workspace-muted">Total Berat</span>
                    <span class="font-mono tabular-nums">{{ Number(shipment.total_weight_kg || 0).toFixed(2) }} kg</span>
                </div>
                <div class="flex justify-between py-1 border-b border-workspace-line">
                    <span class="text-workspace-muted">Total Volume</span>
                    <span class="font-mono tabular-nums">{{ Number(shipment.total_volume_cbm || 0).toFixed(2) }} CBM</span>
                </div>
                <div class="flex justify-between py-1 border-b border-workspace-line">
                    <span class="text-workspace-muted">Klasifikasi</span>
                    <span>{{ shipment.cargo_type }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-workspace-line">
                    <span class="text-workspace-muted">Estimasi emisi</span>
                    <span class="font-mono text-workspace-ink tabular-nums">{{ formatEmissionEstimate(carbon) }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-workspace-muted">Dibuat Oleh</span>
                    <span>{{ shipment.creator?.name || 'System' }}</span>
                </div>

                <div v-if="shipment.notes" class="pt-3 border-t border-workspace-line text-workspace-muted whitespace-pre-line leading-relaxed">
                    {{ shipment.notes }}
                </div>
            </div>
        </div>
    </div>
</template>
