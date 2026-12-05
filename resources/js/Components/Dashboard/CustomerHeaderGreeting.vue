<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    user: {
        type: Object,
        default: () => ({ name: 'Customer' }),
    },
    inTransitCount: {
        type: Number,
        default: 0,
    },
    isSyncing: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['syncLive']);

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
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="workspace-heading text-workspace-ink tracking-tight">
                    Pelacakan Kargo, {{ user?.name || 'Customer' }}
                </h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-workspace-subtle border border-workspace-line text-[11px] font-mono text-workspace-muted tabular-nums">
                    Perbarui tiap 30 detik
                </span>
            </div>
            <p class="text-xs sm:text-sm text-workspace-muted mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <span>{{ currentDate }}</span>
                <span class="hidden sm:inline">&middot;</span>
                <span class="tabular-nums text-workspace-muted">
                    {{ inTransitCount }} kargo dalam perjalanan
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <Link
                href="/documents"
                class="hidden lg:inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold text-workspace-ink bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line transition-colors"
            >
                <i class="bi bi-file-earmark-text text-workspace-muted"></i>
                <span>Arsip e-B/L</span>
            </Link>

            <button
                type="button"
                @click="emit('syncLive')"
                :disabled="isSyncing"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold text-workspace-paper bg-workspace-action hover:bg-workspace-action-hover transition-colors disabled:opacity-50 cursor-pointer"
            >
                <i class="bi bi-arrow-clockwise" :class="isSyncing ? 'animate-spin' : ''"></i>
                <span>{{ isSyncing ? 'Menyinkronkan' : 'Perbarui' }}</span>
            </button>
        </div>
    </div>
</template>
