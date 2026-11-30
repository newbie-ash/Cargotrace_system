<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    user: {
        type: Object,
        default: () => ({ name: 'Operator' }),
    },
    attentionCount: {
        type: Number,
        default: 0,
    },
});

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 17) return 'Good afternoon';
    if (hour < 21) return 'Good evening';
    return 'Good night';
});

const currentDate = computed(() => {
    return new Intl.DateTimeFormat('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    }).format(new Date());
});
</script>

<template>
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                {{ greeting }}, {{ user?.name || 'Commander' }}
            </h1>
            <p class="text-sm text-cyan-200/70 mt-1 flex items-center gap-2">
                <span>{{ currentDate }}</span>
                <span>•</span>
                <span class="text-cyan-400 font-medium">
                    {{ attentionCount }} {{ attentionCount === 1 ? 'matter needs' : 'matters need' }} operational attention
                </span>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <Link
                href="/audit-logs"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-semibold text-slate-200 bg-white/10 hover:bg-white/15 border border-white/10 backdrop-blur-md transition-all shadow-sm hover:shadow"
            >
                <svg class="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Activity log</span>
            </Link>

            <Link
                href="/shipments/create"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-bold text-slate-950 bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 transition-all shadow-[0_0_20px_rgba(34,211,238,0.4)] hover:shadow-[0_0_25px_rgba(34,211,238,0.6)]"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>+ New Shipment</span>
            </Link>
        </div>
    </div>
</template>
