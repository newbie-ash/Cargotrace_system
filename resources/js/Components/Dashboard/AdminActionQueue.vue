<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    exceptions: {
        type: Array,
        default: () => [],
    },
    audits: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['resolveException', 'openQuickCheckpoint']);

const severityBadge = (type) => {
    switch (type) {
        case 'WEATHER_DELAY':
            return 'bg-amber-500/20 text-amber-300 border-amber-500/30';
        case 'CUSTOMS_HOLD':
            return 'bg-rose-500/20 text-rose-300 border-rose-500/30';
        case 'PORT_CONGESTION':
            return 'bg-sky-500/20 text-sky-300 border-sky-500/30';
        default:
            return 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30';
    }
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { hour: '2-digit', minute: '2-digit' });
};
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <!-- Exceptions Action Queue -->
        <div class="lg:col-span-7 rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
                    <h3 class="text-sm font-bold text-white tracking-wide">Exceptions Waiting for Review</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                        {{ exceptions.length }}
                    </span>
                </div>
                <button
                    type="button"
                    @click="emit('openQuickCheckpoint', null)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold text-cyan-300 bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-400/20 transition-all"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Log Checkpoint</span>
                </button>
            </div>

            <div v-if="exceptions.length === 0" class="py-8 text-center text-xs text-slate-400">
                <p>No operational exceptions currently waiting for review. All routes on schedule.</p>
            </div>

            <div v-else class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <div
                    v-for="exc in exceptions.slice(0, 5)"
                    :key="exc.id"
                    class="rounded-2xl bg-white/[0.03] border border-white/5 p-3.5 flex items-center justify-between gap-3 hover:border-amber-400/30 transition-all"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border" :class="severityBadge(exc.exception_type)">
                                {{ exc.exception_type || 'INCIDENT' }}
                            </span>
                            <span class="text-xs font-mono font-bold text-white truncate">
                                {{ exc.shipment?.shipment_number || 'TRK-UNKNOWN' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-1 truncate">{{ exc.description || 'Action required.' }}</p>
                        <p class="text-[10px] text-cyan-200/50 mt-0.5">{{ formatDate(exc.created_at) }}</p>
                    </div>

                    <button
                        type="button"
                        @click="emit('resolveException', exc)"
                        class="shrink-0 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-400 hover:bg-amber-300 text-slate-950 transition-all shadow-[0_0_12px_rgba(251,191,36,0.3)]"
                    >
                        Resolve
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Audit Log Trail -->
        <div class="lg:col-span-5 rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-white tracking-wide">Recent Audit Trail</h3>
                    <Link href="/audit-logs" class="text-xs font-medium text-cyan-400 hover:text-cyan-300 transition-colors">
                        View all &rarr;
                    </Link>
                </div>

                <div v-if="audits.length === 0" class="py-8 text-center text-xs text-slate-400">
                    <p>No audit events logged yet.</p>
                </div>

                <div v-else class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    <div
                        v-for="log in audits.slice(0, 5)"
                        :key="log.id"
                        class="text-xs p-2.5 rounded-xl bg-white/[0.02] border border-white/5 flex items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="text-slate-200 font-medium truncate">
                                <span class="text-cyan-300 font-bold">{{ log.user?.name || 'System' }}</span>
                                <span class="text-slate-400"> • {{ log.action }}</span>
                            </p>
                            <p class="text-[10px] text-cyan-200/50 mt-0.5 truncate">{{ log.auditable_type?.split('\\').pop() }} #{{ log.auditable_id }}</p>
                        </div>
                        <span class="text-[10px] font-mono text-slate-400 shrink-0">{{ formatDate(log.created_at) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
