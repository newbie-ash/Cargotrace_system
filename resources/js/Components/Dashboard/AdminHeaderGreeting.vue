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
            <h1 class="text-xl sm:text-3xl font-extrabold text-[#F0F5F7] tracking-tight break-words">
                {{ greeting }}, {{ user?.name || 'Administrator' }}
            </h1>
            <p class="text-xs sm:text-sm text-[#B8D0DE]/70 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <span>{{ currentDate }}</span>
                <span class="hidden sm:inline">•</span>
                <span :class="attentionCount > 0 ? 'text-[#F43F5E] font-bold' : 'text-[#B8D0DE] font-medium'">
                    {{ attentionCount }} status operasional memerlukan perhatian
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
            <Link
                href="/audit-logs"
                class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-full text-xs font-semibold text-[#F0F5F7] bg-[#101820]/80 hover:bg-[#354B60]/40 border border-[#B8D0DE]/20 backdrop-blur-md transition-all shadow-sm hover:shadow"
            >
                <i class="bi bi-clock-history text-[#B8D0DE]"></i>
                <span>Activity log</span>
            </Link>

            <Link
                href="/shipments/create"
                class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 rounded-full text-xs font-bold text-white bg-[#F43F5E] hover:bg-[#E11D48] transition-all shadow-[0_0_18px_rgba(244,63,94,0.45)] hover:shadow-[0_0_24px_rgba(244,63,94,0.65)]"
            >
                <i class="bi bi-plus-lg font-bold"></i>
                <span>Buat Pengiriman</span>
            </Link>
        </div>
    </div>
</template>
