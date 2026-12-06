<script setup>
import { Link } from '@inertiajs/vue3';
import { motion } from 'motion-v';
import { dashboardCardMotion } from '@/Utils/motionPresets';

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
            return 'bg-workspace-hover text-workspace-ink border-workspace-taupe';
        case 'CUSTOMS_HOLD':
            return 'bg-workspace-greige text-workspace-ink border-workspace-action/42';
        case 'PORT_CONGESTION':
            return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
        default:
            return 'bg-workspace-action/10 text-workspace-action border-workspace-action/30';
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
        <motion.div
            v-bind="dashboardCardMotion(0, { hoverY: -3, hoverScale: 1.004 })"
            :whilePress="undefined"
            class="lg:col-span-7 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink"
        >
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-sm font-semibold text-workspace-ink">Tiket Exception</h3>
                    <span class="px-2 py-0.5 rounded-lg text-[11px] font-mono bg-workspace-hover text-workspace-ink border border-workspace-taupe tabular-nums">
                        {{ exceptions.length }}
                    </span>
                </div>
                <button
                    type="button"
                    @click="emit('openQuickCheckpoint', null)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium text-workspace-ink bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line transition-colors cursor-pointer"
                >
                    <i class="bi bi-plus-lg"></i>
                    <span>Log Checkpoint</span>
                </button>
            </div>

            <div v-if="exceptions.length === 0" class="py-8 text-center text-xs text-workspace-muted">
                <p>Tidak ada tiket insiden terbuka</p>
            </div>

            <div v-else class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <div
                    v-for="exc in exceptions.slice(0, 5)"
                    :key="exc.id"
                    class="rounded-xl bg-workspace-subtle border border-workspace-line p-3.5 flex items-center justify-between gap-3 hover:border-workspace-taupe transition-colors"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-mono border" :class="severityBadge(exc.exception_type)">
                                {{ exc.exception_type || 'INCIDENT' }}
                            </span>
                            <span class="text-xs font-mono font-medium text-workspace-ink truncate">
                                {{ exc.shipment?.shipment_number || 'TRK-UNKNOWN' }}
                            </span>
                        </div>
                        <p class="text-xs text-workspace-muted mt-1 truncate">{{ exc.description || 'Tindakan mitigasi diperlukan' }}</p>
                    </div>

                    <button
                        type="button"
                        @click="emit('resolveException', exc)"
                        class="shrink-0 px-3.5 py-1.5 rounded-xl text-xs font-medium bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper transition-colors cursor-pointer"
                    >
                        Resolve
                    </button>
                </div>
            </div>
        </motion.div>

        <!-- Recent Audit Log Trail -->
        <motion.div
            v-bind="dashboardCardMotion(1, { hoverY: -3, hoverScale: 1.004 })"
            :whilePress="undefined"
            class="lg:col-span-5 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 flex flex-col justify-between text-workspace-ink"
        >
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-workspace-ink">Audit Trail Terbaru</h3>
                    <Link href="/audit-logs" class="text-xs font-medium text-workspace-action hover:underline">
                        Semua &rarr;
                    </Link>
                </div>

                <div v-if="audits.length === 0" class="py-8 text-center text-xs text-workspace-muted">
                    <p>Belum ada catatan aktivitas</p>
                </div>

                <div v-else class="space-y-2 max-h-72 overflow-y-auto pr-1">
                    <div
                        v-for="log in audits.slice(0, 5)"
                        :key="log.id"
                        class="text-xs p-2.5 rounded-xl bg-workspace-subtle border border-workspace-line flex items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="text-workspace-ink truncate">
                                <span class="text-workspace-action font-medium">{{ log.user?.name || 'System' }}</span>
                                <span class="text-workspace-muted"> &middot; {{ log.action }}</span>
                            </p>
                            <p class="text-[11px] text-workspace-muted mt-0.5 truncate">{{ log.auditable_type?.split('\\').pop() }} #{{ log.auditable_id }}</p>
                        </div>
                        <span class="text-[11px] font-mono text-workspace-muted shrink-0 tabular-nums">{{ formatDate(log.created_at) }}</span>
                    </div>
                </div>
            </div>
        </motion.div>
    </div>
</template>
