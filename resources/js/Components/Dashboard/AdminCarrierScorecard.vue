<script setup>
import { motion } from 'motion-v';
import { dashboardCardMotion } from '@/Utils/motionPresets';

const props = defineProps({
    scorecards: {
        type: Array,
        default: () => [],
    },
});

const modeIcon = (mode) => {
    switch ((mode || '').toUpperCase()) {
        case 'AIR': return 'bi bi-airplane-fill';
        case 'LAND': return 'bi bi-truck-front-fill';
        default: return 'bi bi-water';
    }
};
</script>

<template>
    <motion.div
        v-if="scorecards.length"
        v-bind="dashboardCardMotion(2, { hoverY: -3, hoverScale: 1.003 })"
        :whilePress="undefined"
        class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 mb-6 text-workspace-ink"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-semibold text-workspace-ink">Carrier SLA Scorecard</h3>
                <p class="text-xs text-workspace-muted mt-0.5">Ketepatan waktu berdasarkan kronologi checkpoint</p>
            </div>
            <span class="text-xs font-mono text-workspace-muted bg-workspace-subtle border border-workspace-line px-3 py-1 rounded-lg self-start tabular-nums">
                {{ scorecards.length }} carrier aktif
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-workspace-line text-workspace-muted font-medium">
                        <th class="py-3 px-3">Carrier</th>
                        <th class="py-3 px-3">Moda</th>
                        <th class="py-3 px-3 text-center">Total</th>
                        <th class="py-3 px-3 text-center">Transit</th>
                        <th class="py-3 px-3 text-center">Delayed</th>
                        <th class="py-3 px-3 text-center">On-Time SLA</th>
                        <th class="py-3 px-3 text-right">Tier</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-workspace-line tabular-nums">
                    <tr v-for="carrier in scorecards" :key="carrier.id" class="hover:bg-workspace-subtle transition-colors">
                        <td class="py-3 px-3 font-medium text-workspace-ink">
                            {{ carrier.name }}
                            <span class="text-[11px] text-workspace-muted font-mono ml-1">({{ carrier.code }})</span>
                        </td>
                        <td class="py-3 px-3 text-workspace-muted">
                            <i :class="[modeIcon(carrier.transport_mode), 'mr-1.5 text-xs text-workspace-action']"></i>
                            {{ carrier.transport_mode }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-workspace-ink">{{ carrier.total_shipments }}</td>
                        <td class="py-3 px-3 text-center font-mono text-workspace-ink">{{ carrier.in_transit }}</td>
                        <td class="py-3 px-3 text-center font-mono" :class="carrier.delayed > 0 ? 'text-workspace-ink' : 'text-workspace-muted'">
                            {{ carrier.delayed }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono font-medium" :class="carrier.on_time_rate == null ? 'text-workspace-muted' : carrier.on_time_rate >= 90 ? 'text-workspace-ink' : 'text-workspace-ink'">
                            {{ carrier.on_time_rate == null ? '—' : `${carrier.on_time_rate}%` }}
                        </td>
                        <td class="py-3 px-3 text-right">
                            <span
                                class="inline-flex px-2.5 py-0.5 rounded-md text-[10px] font-medium border"
                                :class="carrier.tier?.code === 'TIER_C' ? 'bg-workspace-greige text-workspace-ink border-workspace-action/42' : 'bg-workspace-subtle text-workspace-muted border-workspace-line'"
                            >
                                {{ carrier.tier?.label || 'Tier B' }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </motion.div>
    <div v-else class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink">
        <h3 class="text-sm font-semibold">Carrier Scorecard</h3>
        <p class="text-xs text-workspace-muted mt-2">Belum ada carrier aktif untuk dinilai.</p>
    </div>
</template>
