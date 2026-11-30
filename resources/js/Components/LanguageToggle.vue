<script setup>
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});

const { locale, setLocale } = useI18n();
</script>

<template>
    <div
        role="group"
        aria-label="Pilihan Bahasa / Language Selection"
        class="inline-flex items-center p-0.5 rounded-full bg-[#101820]/80 backdrop-blur-[12px] border border-[#B8D0DE]/18 text-xs font-mono shadow-xs select-none"
    >
        <button
            type="button"
            @click="setLocale('id')"
            :class="[
                'px-2.5 py-1 rounded-full transition-all duration-200 cursor-pointer flex items-center gap-1 font-bold',
                locale === 'id'
                    ? 'bg-[#F43F5E] text-white shadow-xs'
                    : 'text-[#B8D0DE]/80 hover:text-white hover:bg-[#354B60]/40'
            ]"
            :aria-pressed="locale === 'id'"
            title="Bahasa Indonesia"
        >
            <span class="text-[10px] sm:text-xs">ID</span>
        </button>

        <button
            type="button"
            @click="setLocale('en')"
            :class="[
                'px-2.5 py-1 rounded-full transition-all duration-200 cursor-pointer flex items-center gap-1 font-bold',
                locale === 'en'
                    ? 'bg-[#F43F5E] text-white shadow-xs'
                    : 'text-[#B8D0DE]/80 hover:text-white hover:bg-[#354B60]/40'
            ]"
            :aria-pressed="locale === 'en'"
            title="English"
        >
            <span class="text-[10px] sm:text-xs">EN</span>
        </button>
    </div>
</template>
