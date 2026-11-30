<script setup>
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
    <div v-if="scorecards.length" class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-6 shadow-xl mb-6 text-[#F0F5F7]">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-bold text-[#F0F5F7] tracking-wide">Carrier SLA &amp; Reliability Scorecard</h3>
                <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Metrik ketepatan waktu otomatis dihitung berdasarkan kronologi checkpoint tracking</p>
            </div>
            <span class="text-xs font-mono text-[#F43F5E] bg-[#F43F5E]/10 border border-[#F43F5E]/20 px-3 py-1 rounded-full self-start font-bold">
                {{ scorecards.length }} Active Carriers
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-[#B8D0DE]/15 text-[#B8D0DE] font-semibold">
                        <th class="py-3 px-3">Carrier Name</th>
                        <th class="py-3 px-3">Mode</th>
                        <th class="py-3 px-3 text-center">Total Cargo</th>
                        <th class="py-3 px-3 text-center">In Transit</th>
                        <th class="py-3 px-3 text-center">Delayed</th>
                        <th class="py-3 px-3 text-center">On-Time SLA</th>
                        <th class="py-3 px-3 text-right">Performance Tier</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#B8D0DE]/10">
                    <tr v-for="carrier in scorecards" :key="carrier.id" class="hover:bg-[#354B60]/20 transition-colors">
                        <td class="py-3 px-3 font-semibold text-[#F0F5F7]">
                            {{ carrier.name }}
                            <span class="text-[10px] text-[#B8D0DE]/60 font-mono ml-1.5">({{ carrier.code }})</span>
                        </td>
                        <td class="py-3 px-3 text-[#B8D0DE]">
                            <i :class="[modeIcon(carrier.transport_mode), 'mr-1.5 text-xs text-[#F43F5E]']"></i>
                            {{ carrier.transport_mode }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-[#F0F5F7]">{{ carrier.total_shipments }}</td>
                        <td class="py-3 px-3 text-center font-mono text-sky-400 font-bold">{{ carrier.in_transit }}</td>
                        <td class="py-3 px-3 text-center font-mono" :class="carrier.delayed > 0 ? 'text-rose-400 font-bold' : 'text-[#B8D0DE]/60'">
                            {{ carrier.delayed }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono font-bold" :class="carrier.on_time_rate >= 90 ? 'text-emerald-400' : 'text-amber-400'">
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
