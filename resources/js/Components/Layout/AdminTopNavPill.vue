<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const searchInput = ref('');

const handleSearch = () => {
    const q = searchInput.value.trim();
    if (!q) return;
    router.get('/shipments', { search: q });
};

</script>

<template>
    <header class="flex w-full max-w-2xl items-center gap-2 px-2.5 py-1.5 text-workspace-ink sm:gap-3 sm:px-3.5">
        <Link href="/dashboard" aria-label="Buka Dashboard" class="grid size-9 shrink-0 place-items-center rounded-full bg-workspace-action lg:hidden">
            <DelixieLogo size-class="size-5" :show-wordmark="false" />
        </Link>

        <form class="relative min-w-0 flex-1" role="search" @submit.prevent="handleSearch">
            <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-workspace-muted" aria-hidden="true"></i>
            <input
                v-model="searchInput"
                type="search"
                aria-label="Cari nomor kargo"
                placeholder="Cari nomor kargo..."
                class="h-10 w-full rounded-full border border-workspace-line bg-workspace-subtle pl-8 pr-3 text-xs text-workspace-ink placeholder-workspace-muted"
            />
        </form>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <div class="hidden lg:block"><LanguageToggle /></div>
            <NotificationBell />
        </div>
    </header>
</template>
