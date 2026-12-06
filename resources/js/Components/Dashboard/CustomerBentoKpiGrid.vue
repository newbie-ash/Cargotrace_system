<script setup>
import { ref, computed } from 'vue';
import { motion } from 'motion-v';
import { useCountUp } from '@/Composables/useGsapMotion';
import { dashboardCardMotion } from '@/Utils/motionPresets';

const gridRef = ref(null);
useCountUp(gridRef, '.kpi-number');

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
});

const cards = computed(() => [
    {
        label: 'Total Kargo',
        value: props.stats.total_shipments ?? 0,
        icon: 'bi bi-box-seam',
        valueClass: 'text-workspace-ink',
        iconClass: 'text-workspace-muted bg-workspace-subtle border-workspace-line',
    },
    {
        label: 'Dalam Perjalanan',
        value: props.stats.in_transit ?? 0,
        icon: 'bi bi-water',
        valueClass: 'text-workspace-ink',
        iconClass: 'text-workspace-ink bg-workspace-subtle border-workspace-line',
    },
    {
        label: 'Tuntas Terkirim',
        value: props.stats.delivered ?? 0,
        icon: 'bi bi-check2-circle',
        valueClass: 'text-workspace-ink',
        iconClass: 'text-workspace-ink bg-workspace-subtle border-workspace-line',
    },
    {
        label: 'Keterlambatan',
        value: props.stats.delayed ?? 0,
        badge: Number(props.stats.delay_rate || 0) > 0 ? `${props.stats.delay_rate}% delay` : null,
        icon: 'bi bi-clock-history',
        valueClass: 'text-workspace-ink',
        iconClass: 'text-workspace-ink bg-workspace-subtle border-workspace-line',
    },
]);
</script>

<template>
    <div ref="gridRef" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <motion.div
            v-for="(card, index) in cards"
            :key="card.label"
            v-bind="dashboardCardMotion(index)"
            class="bento-kpi-card rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-3.5 sm:p-5 flex flex-col justify-between transition-colors hover:border-workspace-muted/40 min-w-0"
        >
            <div class="flex items-center justify-between gap-2 mb-2 sm:mb-4">
                <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0" :class="card.iconClass">
                    <i :class="[card.icon, 'text-base']"></i>
                </div>
                <span
                    v-if="card.badge"
                    class="text-[11px] font-mono text-workspace-ink bg-workspace-subtle border border-workspace-line px-2 py-0.5 rounded-lg tabular-nums"
                >
                    {{ card.badge }}
                </span>
            </div>

            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold font-mono tracking-tight tabular-nums" :class="card.valueClass">
                    {{ card.value }}
                </p>
                <p class="text-[11px] sm:text-xs font-medium text-workspace-muted mt-1 break-words">
                    {{ card.label }}
                </p>
            </div>
        </motion.div>
    </div>
</template>
