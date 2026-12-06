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
    if (hour < 12) return 'Selamat pagi';
    if (hour < 15) return 'Selamat siang';
    if (hour < 18) return 'Selamat sore';
    return 'Selamat malam';
});

const currentDate = computed(() => {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
});
</script>

<template>
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div class="min-w-0">
            <h1 class="workspace-heading text-workspace-ink tracking-tight break-words">
                {{ greeting }}, {{ user?.name || 'Administrator' }}
            </h1>
            <p class="text-xs sm:text-sm text-workspace-muted mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <span>{{ currentDate }}</span>
                <span class="hidden sm:inline">&middot;</span>
                <span :class="attentionCount > 0 ? 'text-workspace-action font-medium' : 'text-workspace-muted'">
                    {{ attentionCount }} status operasional memerlukan perhatian
                </span>
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-2.5">
            <Link
                href="/audit-logs"
                class="inline-flex items-center gap-2 whitespace-nowrap px-4 py-2 rounded-full text-xs font-semibold text-workspace-ink bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line transition-colors"
            >
                <i class="bi bi-clock-history text-workspace-muted"></i>
                <span>Activity log</span>
            </Link>

            <Link
                href="/shipments/create"
                class="inline-flex items-center gap-2 whitespace-nowrap px-4 py-2 rounded-full text-xs font-semibold text-workspace-paper bg-workspace-action hover:bg-workspace-action-hover transition-colors"
            >
                <i class="bi bi-plus-lg"></i>
                <span>Buat Pengiriman</span>
            </Link>
        </div>
    </div>
</template>
