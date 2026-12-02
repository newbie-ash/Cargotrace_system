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
    <div v-if="scorecards.length" class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 sm:p-6 mb-6 text-[#F0F5F7]">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-semibold text-[#F0F5F7]">Carrier SLA Scorecard</h3>
                <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Ketepatan waktu berdasarkan kronologi checkpoint</p>
            </div>
            <span class="text-xs font-mono text-[#B8D0DE] bg-white/[0.05] border border-white/10 px-3 py-1 rounded-lg self-start tabular-nums">
                {{ scorecards.length }} carrier aktif
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/10 text-[#B8D0DE] font-medium">
                        <th class="py-3 px-3">Carrier</th>
                        <th class="py-3 px-3">Moda</th>
                        <th class="py-3 px-3 text-center">Total</th>
                        <th class="py-3 px-3 text-center">Transit</th>
                        <th class="py-3 px-3 text-center">Delayed</th>
                        <th class="py-3 px-3 text-center">On-Time SLA</th>
                        <th class="py-3 px-3 text-right">Tier</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10 tabular-nums">
                    <tr v-for="carrier in scorecards" :key="carrier.id" class="hover:bg-white/[0.03] transition-colors">
                        <td class="py-3 px-3 font-medium text-[#F0F5F7]">
                            {{ carrier.name }}
                            <span class="text-[11px] text-[#B8D0DE]/60 font-mono ml-1">({{ carrier.code }})</span>
                        </td>
                        <td class="py-3 px-3 text-[#B8D0DE]">
                            <i :class="[modeIcon(carrier.transport_mode), 'mr-1.5 text-xs text-[#F43F5E]']"></i>
                            {{ carrier.transport_mode }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-[#F0F5F7]">{{ carrier.total_shipments }}</td>
                        <td class="py-3 px-3 text-center font-mono text-sky-300">{{ carrier.in_transit }}</td>
                        <td class="py-3 px-3 text-center font-mono" :class="carrier.delayed > 0 ? 'text-rose-300' : 'text-[#B8D0DE]/60'">
                            {{ carrier.delayed }}
                        </td>
                        <td class="py-3 px-3 text-center font-mono font-medium" :class="carrier.on_time_rate == null ? 'text-[#B8D0DE]/60' : carrier.on_time_rate >= 90 ? 'text-emerald-300' : 'text-amber-300'">
                            {{ carrier.on_time_rate == null ? '—' : `${carrier.on_time_rate}%` }}
                        </td>
                        <td class="py-3 px-3 text-right">
                            <span
                                class="inline-flex px-2.5 py-0.5 rounded-md text-[10px] font-medium border"
                                :class="carrier.tier?.badge || 'bg-white/[0.06] text-[#B8D0DE] border-white/10'"
                            >
                                {{ carrier.tier?.label || 'Tier B' }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div v-else class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 sm:p-6 text-[#F0F5F7]">
        <h3 class="text-sm font-semibold">Carrier Scorecard</h3>
        <p class="text-xs text-[#B8D0DE]/70 mt-2">Belum ada carrier aktif untuk dinilai.</p>
    </div>
</template>
