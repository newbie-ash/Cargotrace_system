<script setup>
import { useI18n } from '@/Utils/i18n';

const { t } = useI18n();
defineEmits(['scrollToTrack']);
</script>

<template>
    <section class="mx-auto max-w-6xl px-4 pt-10 pb-8 sm:px-6 sm:pt-16 sm:pb-12">
        <h1 class="max-w-3xl text-3xl font-bold leading-tight tracking-tight text-[#F0F5F7] sm:text-5xl">
            {{ t('hero.title') }}
        </h1>
        <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#B8D0DE] sm:text-base">
            {{ t('hero.subtitle') }}
        </p>
        <button
            type="button"
            class="mt-5 min-h-11 rounded-lg bg-[#C82048] px-4 text-sm font-semibold text-white hover:bg-[#A9183A] cursor-pointer"
            @click="$emit('scrollToTrack')"
        >
            {{ t('hero.cta_track') }}
        </button>
    </section>
</template>
