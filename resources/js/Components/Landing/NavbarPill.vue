<script setup>
import { Link } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';
import { useI18n } from '@/Utils/i18n';

defineProps({ authUser: { type: Object, default: null } });
defineEmits(['scrollTo']);
const { t } = useI18n();
</script>

<template>
    <header class="border-b border-white/10 pt-[env(safe-area-inset-top)]">
        <nav aria-label="Navigasi utama" class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 py-2 sm:px-6">
            <Link href="/" aria-label="Delixie" class="inline-flex min-h-11 shrink-0 items-center">
                <DelixieLogo size-class="size-6" wordmark-class="hidden min-[360px]:inline font-bold text-sm" />
            </Link>
            <div class="hidden items-center gap-5 lg:flex">
                <button type="button" class="min-h-11 cursor-pointer text-sm hover:underline" @click="$emit('scrollTo', 'track')">
                    {{ t('nav.track_instant') }}
                </button>
                <button type="button" class="min-h-11 cursor-pointer text-sm hover:underline" @click="$emit('scrollTo', 'tariff')">
                    {{ t('nav.tariff_calculator') }}
                </button>
                <a href="#bento" class="inline-flex min-h-11 items-center text-sm hover:underline">{{ t('nav.hub_network') }}</a>
            </div>
            <div class="flex items-center gap-2 sm:gap-4">
                <LanguageToggle />
                <Link :href="authUser ? '/dashboard' : '/login'" class="inline-flex min-h-11 items-center rounded-lg border border-white/20 px-3 text-sm font-semibold hover:bg-white/10">
                    {{ t(authUser ? 'nav.dashboard' : 'nav.login') }}
                </Link>
            </div>
        </nav>
    </header>
</template>
