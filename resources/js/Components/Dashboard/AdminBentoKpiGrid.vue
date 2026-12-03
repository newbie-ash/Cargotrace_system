<script setup>
import { ref, computed } from 'vue';
import { useStaggerEntrance, useCountUp } from '@/Composables/useGsapMotion';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
});

const gridRef = ref(null);
useStaggerEntrance(gridRef, '.bento-kpi-card', { y: 10, stagger: 0.04, duration: 0.38 });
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
        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-truck text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-[#F0F5F7] font-mono tracking-tight tabular-nums">{{ stats.active_carriers ?? 0 }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Armada Carrier Aktif</p>
            </div>
        </div>

        <div
            class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border backdrop-blur-xl p-5 transition-colors flex flex-col justify-between text-[#F0F5F7]"
            :class="totalExceptions > 0 ? 'border-amber-400/40' : 'border-white/10 hover:border-white/20'"
        >
            <div class="w-9 h-9 rounded-xl bg-amber-500/10 border border-amber-400/25 flex items-center justify-center text-amber-300 mb-3">
                <i class="bi bi-exclamation-triangle text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-amber-300 font-mono tracking-tight tabular-nums">{{ totalExceptions }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Menunggu Review</p>
            </div>
        </div>

        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-sky-500/10 border border-sky-400/25 flex items-center justify-center text-sky-300 mb-3">
                <i class="bi bi-water text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-sky-300 font-mono tracking-tight tabular-nums">{{ stats.in_transit ?? 0 }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Dalam Perjalanan</p>
            </div>
        </div>

        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-box-seam text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-[#F0F5F7] font-mono tracking-tight tabular-nums">{{ stats.total_shipments ?? 0 }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Total Kargo Terdaftar</p>
            </div>
        </div>

        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-400/25 flex items-center justify-center text-emerald-300 mb-3">
                <i class="bi bi-graph-up-arrow text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-emerald-300 font-mono tracking-tight tabular-nums">{{ onTimeRate }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Kargo Tanpa Keterlambatan</p>
            </div>
        </div>

        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-geo-alt text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-[#F0F5F7] font-mono tracking-tight tabular-nums">{{ stats.total_locations ?? 0 }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Hub &amp; Pelabuhan</p>
            </div>
        </div>

        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-rose-500/10 border border-rose-400/25 flex items-center justify-center text-rose-300 mb-3">
                <i class="bi bi-clock-history text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-rose-300 font-mono tracking-tight tabular-nums">{{ stats.delayed || 0 }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Kargo Terlambat ({{ stats.delay_rate ?? 0 }}%)</p>
            </div>
        </div>

        <div class="bento-kpi-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 border border-white/10 backdrop-blur-xl p-5 hover:border-white/20 transition-colors flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-box2-check text-base"></i>
            </div>
            <div>
                <p class="kpi-number text-2xl sm:text-3xl font-semibold text-[#F0F5F7] font-mono tracking-tight tabular-nums">{{ stats.delivered ?? 0 }}</p>
                <p class="text-xs font-medium text-[#B8D0DE]/80 mt-1">Kargo Terkirim</p>
            </div>
        </div>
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
