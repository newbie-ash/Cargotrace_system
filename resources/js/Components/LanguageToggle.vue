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
        :class="[
            'inline-flex items-center p-0.5 bg-[#101820] workspace:bg-workspace-panel border border-[#B8D0DE]/18 workspace:border-workspace-line text-xs font-mono shadow-xs select-none',
            compact ? 'rounded-full' : 'rounded-lg'
        ]"
    >
        <button
            type="button"
            @click="setLocale('id')"
            :class="[
                'justify-center transition-all duration-200 cursor-pointer flex items-center gap-1',
                compact ? 'h-7 px-2.5 rounded-full text-[11px] font-semibold' : 'min-h-10 min-w-10 px-2 rounded-md text-xs font-bold',
                locale === 'id'
                    ? 'bg-white/10 workspace:bg-workspace-hover text-white workspace:text-workspace-ink'
                    : 'text-[#B8D0DE]/80 workspace:text-workspace-muted hover:text-white workspace:hover:text-workspace-ink hover:bg-[#354B60]/40 workspace:hover:bg-workspace-subtle'
            ]"
            :aria-pressed="locale === 'id'"
            title="Bahasa Indonesia"
        >
            <span :class="compact ? 'text-[11px]' : 'text-[10px] sm:text-xs'">ID</span>
        </button>

        <button
            type="button"
            @click="setLocale('en')"
            :class="[
                'justify-center transition-all duration-200 cursor-pointer flex items-center gap-1',
                compact ? 'h-7 px-2.5 rounded-full text-[11px] font-semibold' : 'min-h-10 min-w-10 px-2 rounded-md text-xs font-bold',
                locale === 'en'
                    ? 'bg-white/10 workspace:bg-workspace-hover text-white workspace:text-workspace-ink'
                    : 'text-[#B8D0DE]/80 workspace:text-workspace-muted hover:text-white workspace:hover:text-workspace-ink hover:bg-[#354B60]/40 workspace:hover:bg-workspace-subtle'
            ]"
            :aria-pressed="locale === 'en'"
            title="English"
        >
            <span :class="compact ? 'text-[11px]' : 'text-[10px] sm:text-xs'">EN</span>
        </button>
    </div>
</template>
