<script setup>
const props = defineProps({
    scorecards: {
        type: Array,
        default: () => [],
    },
});

const modeIcon = (mode) => {
    switch ((mode || '').toUpperCase()) {
        case 'AIR': return '✈️';
        case 'LAND': return '🚛';
        default: return '🚢';
    }
};
</script>

<template>
    <div v-if="scorecards.length" class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-bold text-white tracking-wide">Carrier SLA & Reliability Scorecard</h3>
                <p class="text-xs text-cyan-200/60 mt-0.5">Automated on-time delivery metric based on chronological tracking checkpoints</p>
            </div>
            <span class="text-xs font-mono text-cyan-300 bg-cyan-500/10 border border-cyan-400/20 px-3 py-1 rounded-full self-start">
                {{ scorecards.length }} Active Carriers
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/10 text-cyan-200/70 font-semibold">
                        <th class="py-3 px-3">Carrier Name</th>
                        <th class="py-3 px-3">Mode</th>
                        <th class="py-3 px-3 text-center">Total Cargo</th>
                        <th class="py-3 px-3 text-center">In Transit</th>
                        <th class="py-3 px-3 text-center">Delayed</th>
                        <th class="py-3 px-3 text-center">On-Time SLA</th>
                        <th class="py-3 px-3 text-right">Performance Tier</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <tr v-for="carrier in scorecards" :key="carrier.id" class="hover:bg-white/[0.02] transition-colors">
                        <td class="py-3 px-3 font-semibold text-white">
                            {{ carrier.name }}
                            <span class="text-[10px] text-cyan-400/70 font-mono ml-1.5">({{ carrier.code }})</span>
                        </td>
                        <td class="py-3 px-3 text-slate-300">
                            <span class="mr-1">{{ modeIcon(carrier.transport_mode) }}</span>
                            {{ carrier.transport_mode }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-slate-200">{{ carrier.total_shipments }}</td>
                        <td class="py-3 px-3 text-center font-mono text-cyan-300">{{ carrier.in_transit }}</td>
                        <td class="py-3 px-3 text-center font-mono" :class="carrier.delayed > 0 ? 'text-rose-400 font-bold' : 'text-slate-400'">
                            {{ carrier.delayed }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono font-bold" :class="carrier.on_time_rate >= 90 ? 'text-emerald-300' : 'text-amber-300'">
                            {{ carrier.on_time_rate }}%
                        </td>
                        <td class="py-3 px-3 text-right">
                            <span
                                class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold border"
                                :class="carrier.tier?.badge || 'bg-slate-500/20 text-slate-300 border-slate-500/30'"
                            >
                                {{ carrier.tier?.label || 'Tier B' }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
