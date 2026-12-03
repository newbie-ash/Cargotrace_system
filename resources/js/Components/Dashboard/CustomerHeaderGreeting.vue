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
                <h1 class="text-2xl sm:text-3xl font-semibold text-[#F0F5F7] tracking-tight">
                    Pelacakan Kargo, {{ user?.name || 'Customer' }}
                </h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/[0.06] border border-white/10 text-[11px] font-mono text-[#B8D0DE] tabular-nums">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Live 30s
                </span>
            </div>
            <p class="text-xs sm:text-sm text-[#B8D0DE]/70 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <span>{{ currentDate }}</span>
                <span class="hidden sm:inline">&middot;</span>
                <span class="tabular-nums text-[#B8D0DE]">
                    {{ inTransitCount }} kargo dalam perjalanan
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <Link
                href="/documents"
                class="hidden lg:inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-medium text-[#F0F5F7] bg-white/[0.05] hover:bg-white/[0.09] border border-white/10 transition-colors"
            >
                <i class="bi bi-file-earmark-text text-[#B8D0DE]"></i>
                <span>Arsip e-B/L</span>
            </Link>

            <button
                type="button"
                @click="emit('syncLive')"
                :disabled="isSyncing"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-medium text-white bg-[#F43F5E] hover:bg-[#E11D48] transition-colors disabled:opacity-50 cursor-pointer"
            >
                <i class="bi bi-arrow-clockwise" :class="isSyncing ? 'animate-spin' : ''"></i>
                <span>{{ isSyncing ? 'Menyinkronkan' : 'Perbarui' }}</span>
            </button>
        </div>
    </div>
</template>
