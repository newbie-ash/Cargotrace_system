<script setup>
import { ref } from 'vue';
import { useStaggerEntrance, useCountUp } from '@/Composables/useGsapMotion';

defineProps({
    stats: { type: Object, required: true },
});

const statsRef = ref(null);
useStaggerEntrance(statsRef, '.audit-stat-card', { y: 10, stagger: 0.045, duration: 0.38 });
useCountUp(statsRef, '.kpi-number');
</script>

<template>
    <div ref="statsRef" class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <div class="audit-stat-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 text-[#F0F5F7]">
            <div class="w-8 h-8 rounded-xl bg-white/[0.05] border border-white/10 text-[#B8D0DE] flex items-center justify-center mb-3">
                <i class="bi bi-journal-text text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono tabular-nums">{{ stats.total_logs }}</div>
            <div class="text-xs text-[#B8D0DE]/75 mt-1">Total Log</div>
        </div>

        <div class="audit-stat-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 text-[#F0F5F7]">
            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-400/20 text-emerald-300 flex items-center justify-center mb-3">
                <i class="bi bi-calendar-check text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono text-emerald-300 tabular-nums">{{ stats.total_mutations_today }}</div>
            <div class="text-xs text-[#B8D0DE]/75 mt-1">Mutasi Hari Ini</div>
        </div>

        <div class="audit-stat-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 text-[#F0F5F7]">
            <div class="w-8 h-8 rounded-xl bg-[#F43F5E]/10 border border-[#F43F5E]/20 text-[#F43F5E] flex items-center justify-center mb-3">
                <i class="bi bi-people text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono tabular-nums">{{ stats.unique_actors_count }}</div>
            <div class="text-xs text-[#B8D0DE]/75 mt-1">Aktor Aktif</div>
        </div>

        <div class="audit-stat-card rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 text-[#F0F5F7]">
            <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-400/20 text-amber-300 flex items-center justify-center mb-3">
                <i class="bi bi-exclamation-triangle text-sm"></i>
            </div>
            <div class="kpi-number text-2xl font-semibold font-mono text-amber-300 tabular-nums">{{ stats.critical_exceptions_count }}</div>
            <div class="text-xs text-[#B8D0DE]/75 mt-1">Insiden Audit</div>
        </div>
    </div>
</template>
