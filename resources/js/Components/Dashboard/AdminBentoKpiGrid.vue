<script setup>
import { ref, computed } from 'vue';
import { PackageCheck } from 'lucide-vue-next';
import { motion } from 'motion-v';
import { useCountUp } from '@/Composables/useGsapMotion';
import { dashboardCardMotion } from '@/Utils/motionPresets';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
});

const gridRef = ref(null);
useCountUp(gridRef, '.kpi-number');

const onTimeRate = computed(() => {
    if (!Number(props.stats.total_shipments)) return '—';
    const delay = Number(props.stats.delay_rate || 0);
    return `${Math.max(0, (100 - delay)).toFixed(1)}%`;
});

const totalExceptions = computed(() => Number(props.stats.open_exceptions || 0));
</script>

<template>
    <div ref="gridRef" class="admin-kpi-grid grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 mb-6">
        <motion.div
            v-bind="dashboardCardMotion(0)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-muted mb-3">
                <i class="bi bi-truck text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ stats.active_carriers ?? 0 }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Armada Carrier Aktif</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(1)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border p-5 transition-colors flex flex-col justify-between text-workspace-ink"
            :class="totalExceptions > 0 ? 'border-workspace-action/30' : 'border-workspace-line hover:border-workspace-muted/40'"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-ink mb-3">
                <i class="bi bi-exclamation-triangle text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ totalExceptions }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Menunggu Review</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(2)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-ink mb-3">
                <i class="bi bi-water text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ stats.in_transit ?? 0 }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Dalam Perjalanan</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(3)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-muted mb-3">
                <i class="bi bi-box-seam text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ stats.total_shipments ?? 0 }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Total Kargo Terdaftar</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(4)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-ink mb-3">
                <i class="bi bi-graph-up-arrow text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ onTimeRate }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Kargo Tanpa Keterlambatan</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(5)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-muted mb-3">
                <i class="bi bi-geo-alt text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ stats.total_locations ?? 0 }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Hub &amp; Pelabuhan</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(6)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-ink mb-3">
                <i class="bi bi-clock-history text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ stats.delayed || 0 }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Kargo Terlambat ({{ stats.delay_rate ?? 0 }}%)</p>
            </div>
        </motion.div>

        <motion.div
            v-bind="dashboardCardMotion(7)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 hover:border-workspace-muted/40 transition-colors flex flex-col justify-between text-workspace-ink"
        >
            <div class="w-9 h-9 rounded-xl bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-muted mb-3">
                <PackageCheck :size="18" aria-hidden="true" />
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-workspace-ink font-mono tracking-tight tabular-nums">{{ stats.delivered ?? 0 }}</p>
                <p class="text-xs font-medium text-workspace-muted mt-1">Kargo Terkirim</p>
            </div>
        </motion.div>
    </div>
</template>

<style scoped>
@media (max-width: 639px) {
    .admin-kpi-grid .bento-kpi-card {
        min-width: 0;
        padding: 0.875rem;
    }

    .admin-kpi-grid .bento-kpi-card > div:first-child {
        margin-bottom: 0.5rem;
    }

    .admin-kpi-grid .bento-kpi-card p {
        overflow-wrap: anywhere;
    }
}
</style>
