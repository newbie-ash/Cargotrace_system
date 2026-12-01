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
        <div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-[#F0F5F7] tracking-tight break-words">
                {{ greeting }}, {{ user?.name || 'Administrator' }}
            </h1>
            <p class="text-xs sm:text-sm text-[#B8D0DE]/70 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <span>{{ currentDate }}</span>
                <span class="hidden sm:inline">&middot;</span>
                <span :class="attentionCount > 0 ? 'text-[#F43F5E] font-medium' : 'text-[#B8D0DE]'">
                    {{ attentionCount }} status operasional memerlukan perhatian
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <Link
                href="/audit-logs"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-medium text-[#F0F5F7] bg-white/[0.05] hover:bg-white/[0.09] border border-white/10 transition-colors"
            >
                <i class="bi bi-clock-history text-[#B8D0DE]"></i>
                <span>Activity log</span>
            </Link>

            <Link
                href="/shipments/create"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-medium text-white bg-[#F43F5E] hover:bg-[#E11D48] transition-colors"
            >
                <i class="bi bi-plus-lg"></i>
                <span>Buat Pengiriman</span>
            </Link>
        </div>
    </div>
</template>
