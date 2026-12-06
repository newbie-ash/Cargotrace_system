<script setup>
import { ref } from 'vue';
import { motion } from 'motion-v';
import { useCountUp } from '@/Composables/useGsapMotion';
import { dashboardCardMotion } from '@/Utils/motionPresets';

defineProps({
    stats: { type: Object, required: true },
});

const statsRef = ref(null);
useCountUp(statsRef, '.kpi-number');
</script>

<template>
    <div ref="statsRef" class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <motion.div v-bind="dashboardCardMotion(0)" class="audit-stat-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 text-workspace-ink hover:border-workspace-muted/40 transition-colors">
            <div class="w-8 h-8 rounded-xl bg-workspace-subtle border border-workspace-line text-workspace-muted flex items-center justify-center mb-3">
                <i class="bi bi-journal-text text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono tabular-nums">{{ stats.total_logs }}</div>
            <div class="text-xs text-workspace-muted mt-1">Total Log</div>
        </motion.div>

        <motion.div v-bind="dashboardCardMotion(1)" class="audit-stat-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 text-workspace-ink hover:border-workspace-muted/40 transition-colors">
            <div class="w-8 h-8 rounded-xl bg-workspace-subtle border border-workspace-taupe text-workspace-ink flex items-center justify-center mb-3">
                <i class="bi bi-calendar-check text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono text-workspace-ink tabular-nums">{{ stats.total_mutations_today }}</div>
            <div class="text-xs text-workspace-muted mt-1">Mutasi Hari Ini</div>
        </motion.div>

        <motion.div v-bind="dashboardCardMotion(2)" class="audit-stat-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 text-workspace-ink hover:border-workspace-muted/40 transition-colors">
            <div class="w-8 h-8 rounded-xl bg-workspace-action/12 border border-workspace-action/42 text-workspace-ink flex items-center justify-center mb-3">
                <i class="bi bi-people text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono tabular-nums">{{ stats.unique_actors_count }}</div>
            <div class="text-xs text-workspace-muted mt-1">Aktor Aktif</div>
        </motion.div>

        <motion.div v-bind="dashboardCardMotion(3)" class="audit-stat-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 text-workspace-ink hover:border-workspace-muted/40 transition-colors">
            <div class="w-8 h-8 rounded-xl bg-workspace-hover border border-workspace-taupe text-workspace-ink flex items-center justify-center mb-3">
                <i class="bi bi-exclamation-triangle text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono text-workspace-ink tabular-nums">{{ stats.critical_exceptions_count }}</div>
            <div class="text-xs text-workspace-muted mt-1">Insiden Audit</div>
        </motion.div>
    </div>
</template>
