<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const searchInput = ref('');

const handleSearch = () => {
    const q = searchInput.value.trim();
    if (!q) return;
    router.get('/shipments', { search: q });
};

</script>

<template>
    <header class="flex w-full max-w-xl items-center gap-1.5 px-2 py-1 text-workspace-ink sm:gap-2 sm:px-2.5">
        <Link href="/dashboard" aria-label="Buka Dashboard" class="grid size-8 shrink-0 place-items-center rounded-full bg-workspace-action dark:bg-[#1E055E] dark:ring-1 dark:ring-[#966DFF]/40 lg:hidden">
            <DelixieLogo size-class="size-4" :show-wordmark="false" />
        </Link>

        <form class="relative min-w-0 flex-1" role="search" @submit.prevent="handleSearch">
            <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-workspace-muted" aria-hidden="true"></i>
            <input
                v-model="searchInput"
                type="search"
                aria-label="Cari nomor kargo"
                placeholder="Cari nomor kargo..."
                class="h-8 w-full rounded-full border border-workspace-line/80 bg-workspace-subtle pl-7 pr-3 text-xs text-workspace-ink placeholder-workspace-muted"
            />
        </form>

        <div class="flex shrink-0 items-center gap-1.5">
            <div class="hidden lg:block"><LanguageToggle compact /></div>
            <ThemeToggle compact />
            <NotificationBell compact />
        </div>
    </header>
</template>
