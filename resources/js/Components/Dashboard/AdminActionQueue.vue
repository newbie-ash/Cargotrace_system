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
            return 'bg-[#F43F5E]/20 text-[#F43F5E] border-[#F43F5E]/30';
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
        <div class="lg:col-span-7 rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 sm:p-6 text-[#F0F5F7]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-amber-400 shrink-0"></span>
                    <h3 class="text-sm font-semibold text-[#F0F5F7]">Tiket Exception</h3>
                    <span class="px-2 py-0.5 rounded-lg text-[11px] font-mono bg-amber-500/15 text-amber-300 border border-amber-400/25 tabular-nums">
                        {{ exceptions.length }}
                    </span>
                </div>
                <button
                    type="button"
                    @click="emit('openQuickCheckpoint', null)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium text-[#F0F5F7] bg-white/[0.05] hover:bg-white/[0.09] border border-white/10 transition-colors cursor-pointer"
                >
                    <i class="bi bi-plus-lg"></i>
                    <span>Log Checkpoint</span>
                </button>
            </div>

            <div v-if="exceptions.length === 0" class="py-8 text-center text-xs text-[#B8D0DE]/65">
                <p>Tidak ada tiket insiden terbuka</p>
            </div>

            <div v-else class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <div
                    v-for="exc in exceptions.slice(0, 5)"
                    :key="exc.id"
                    class="rounded-xl bg-white/[0.03] border border-white/10 p-3.5 flex items-center justify-between gap-3 hover:border-amber-400/35 transition-colors"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono border" :class="severityBadge(exc.exception_type)">
                                {{ exc.exception_type || 'INCIDENT' }}
                            </span>
                            <span class="text-xs font-mono font-medium text-[#F0F5F7] truncate">
                                {{ exc.shipment?.shipment_number || 'TRK-UNKNOWN' }}
                            </span>
                        </div>
                        <p class="text-xs text-[#B8D0DE]/80 mt-1 truncate">{{ exc.description || 'Tindakan mitigasi diperlukan' }}</p>
                    </div>

                    <button
                        type="button"
                        @click="emit('resolveException', exc)"
                        class="shrink-0 px-3.5 py-1.5 rounded-xl text-xs font-medium bg-[#F43F5E] hover:bg-[#E11D48] text-white transition-colors cursor-pointer"
                    >
                        Resolve
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Audit Log Trail -->
        <div class="lg:col-span-5 rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 sm:p-6 flex flex-col justify-between text-[#F0F5F7]">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-[#F0F5F7]">Audit Trail Terbaru</h3>
                    <Link href="/audit-logs" class="text-xs font-medium text-[#F43F5E] hover:underline">
                        Semua &rarr;
                    </Link>
                </div>

                <div v-if="audits.length === 0" class="py-8 text-center text-xs text-[#B8D0DE]/65">
                    <p>Belum ada catatan aktivitas</p>
                </div>

                <div v-else class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    <div
                        v-for="log in audits.slice(0, 5)"
                        :key="log.id"
                        class="text-xs p-2.5 rounded-xl bg-white/[0.03] border border-white/10 flex items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="text-[#F0F5F7] truncate">
                                <span class="text-[#F43F5E] font-medium">{{ log.user?.name || 'System' }}</span>
                                <span class="text-[#B8D0DE]/80"> &middot; {{ log.action }}</span>
                            </p>
                            <p class="text-[11px] text-[#B8D0DE]/60 mt-0.5 truncate">{{ log.auditable_type?.split('\\').pop() }} #{{ log.auditable_id }}</p>
                        </div>
                        <span class="text-[11px] font-mono text-[#B8D0DE]/60 shrink-0 tabular-nums">{{ formatDate(log.created_at) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
