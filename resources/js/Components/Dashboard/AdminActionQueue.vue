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
        <div class="lg:col-span-7 rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 sm:p-6 shadow-xl text-[#F0F5F7]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping shrink-0"></span>
                    <h3 class="text-sm font-bold text-[#F0F5F7] tracking-wide">Tiket Exception Perlu Review</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                        {{ exceptions.length }}
                    </span>
                </div>
                <button
                    type="button"
                    @click="emit('openQuickCheckpoint', null)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold text-[#F0F5F7] bg-[#354B60]/50 hover:bg-[#354B60] border border-[#B8D0DE]/20 transition-all cursor-pointer"
                >
                    <i class="bi bi-plus-lg text-xs"></i>
                    <span>Log Checkpoint</span>
                </button>
            </div>

            <div v-if="exceptions.length === 0" class="py-8 text-center text-xs text-[#B8D0DE]/70">
                <p>Tidak ada tiket insiden terbuka saat ini. Seluruh pengapalan sesuai jadwal.</p>
            </div>

            <div v-else class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <div
                    v-for="exc in exceptions.slice(0, 5)"
                    :key="exc.id"
                    class="rounded-2xl bg-[#354B60]/20 border border-[#B8D0DE]/10 p-3.5 flex items-center justify-between gap-3 hover:border-amber-400/40 transition-all"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border" :class="severityBadge(exc.exception_type)">
                                {{ exc.exception_type || 'INCIDENT' }}
                            </span>
                            <span class="text-xs font-mono font-bold text-[#F0F5F7] truncate">
                                {{ exc.shipment?.shipment_number || 'TRK-UNKNOWN' }}
                            </span>
                        </div>
                        <p class="text-xs text-[#B8D0DE] mt-1 truncate">{{ exc.description || 'Tindakan mitigasi diperlukan.' }}</p>
                        <p class="text-[10px] text-[#B8D0DE]/50 mt-0.5">{{ formatDate(exc.created_at) }}</p>
                    </div>

                    <button
                        type="button"
                        @click="emit('resolveException', exc)"
                        class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#F43F5E] hover:bg-[#E11D48] text-white transition-all shadow-[0_0_12px_rgba(244,63,94,0.35)] cursor-pointer"
                    >
                        Resolve
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Audit Log Trail -->
        <div class="lg:col-span-5 rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-6 shadow-xl flex flex-col justify-between text-[#F0F5F7]">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-[#F0F5F7] tracking-wide">Audit Trail Terbaru</h3>
                    <Link href="/audit-logs" class="text-xs font-medium text-[#F43F5E] hover:underline transition-colors">
                        Lihat semua &rarr;
                    </Link>
                </div>

                <div v-if="audits.length === 0" class="py-8 text-center text-xs text-[#B8D0DE]/70">
                    <p>Belum ada catatan aktivitas tercatat.</p>
                </div>

                <div v-else class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    <div
                        v-for="log in audits.slice(0, 5)"
                        :key="log.id"
                        class="text-xs p-2.5 rounded-xl bg-[#354B60]/20 border border-[#B8D0DE]/10 flex items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="text-[#F0F5F7] font-medium truncate">
                                <span class="text-[#F43F5E] font-bold">{{ log.user?.name || 'System' }}</span>
                                <span class="text-[#B8D0DE]/80"> • {{ log.action }}</span>
                            </p>
                            <p class="text-[10px] text-[#B8D0DE]/60 mt-0.5 truncate">{{ log.auditable_type?.split('\\').pop() }} #{{ log.auditable_id }}</p>
                        </div>
                        <span class="text-[10px] font-mono text-[#B8D0DE]/60 shrink-0">{{ formatDate(log.created_at) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
