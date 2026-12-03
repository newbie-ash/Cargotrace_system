<script setup>
import { ref, computed } from 'vue';
import { useStaggerEntrance, useCountUp } from '@/Composables/useGsapMotion';

const gridRef = ref(null);
useStaggerEntrance(gridRef, '.bento-kpi-card', { y: 10, stagger: 0.045, duration: 0.38 });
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
        valueClass: 'text-[#F0F5F7]',
        iconClass: 'text-[#B8D0DE] bg-white/[0.05] border-white/10',
    },
    {
        label: 'Dalam Perjalanan',
        value: props.stats.in_transit ?? 0,
        icon: 'bi bi-water',
        valueClass: 'text-sky-300',
        iconClass: 'text-sky-300 bg-sky-500/10 border-sky-400/20',
    },
    {
        label: 'Tuntas Terkirim',
        value: props.stats.delivered ?? 0,
        icon: 'bi bi-check2-circle',
        valueClass: 'text-emerald-300',
        iconClass: 'text-emerald-300 bg-emerald-500/10 border-emerald-400/20',
    },
    {
        label: 'Keterlambatan',
        value: props.stats.delayed ?? 0,
        badge: Number(props.stats.delay_rate || 0) > 0 ? `${props.stats.delay_rate}% delay` : null,
        icon: 'bi bi-clock-history',
        valueClass: Number(props.stats.delayed || 0) > 0 ? 'text-rose-300' : 'text-[#F0F5F7]',
        iconClass: 'text-rose-300 bg-rose-500/10 border-rose-400/20',
    },
]);
</script>

<template>
    <div ref="gridRef" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <div
            v-for="card in cards"
            :key="card.label"
            class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-3.5 sm:p-5 flex flex-col justify-between transition-colors hover:border-white/20 min-w-0"
        >
            <div class="flex items-center justify-between gap-2 mb-2 sm:mb-4">
                <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0" :class="card.iconClass">
                    <i :class="[card.icon, 'text-base']"></i>
                </div>
                <span
                    v-if="card.badge"
                    class="text-[11px] font-mono text-rose-300 bg-rose-500/10 border border-rose-400/20 px-2 py-0.5 rounded-lg tabular-nums"
                >
                    {{ card.badge }}
                </span>
            </div>

            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold font-mono tracking-tight tabular-nums" :class="card.valueClass">
                    {{ card.value }}
                </p>
                <p class="text-[11px] sm:text-xs font-medium text-[#B8D0DE]/80 mt-1 break-words">
                    {{ card.label }}
                </p>
            </div>
        </div>
    </div>
</template>
