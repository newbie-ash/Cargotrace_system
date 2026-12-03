<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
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
    <header class="app-glass w-full relative z-40 rounded-2xl px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 sm:gap-4 text-[#F0F5F7]">
        <!-- Left: Global Search Input -->
        <div class="flex items-center gap-2 sm:gap-3 flex-1 min-w-0 max-w-xl">
            <div class="relative flex-1 min-w-0">
                <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs"></i>
                <input
                    v-model="searchInput"
                    @keyup.enter="handleSearch"
                    type="text"
                    placeholder="Cari nomor kargo..."
                    class="w-full h-9 pl-8 sm:pl-9 pr-3 sm:pr-14 rounded-2xl bg-[#354B60]/30 border border-[#B8D0DE]/20 text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-1 focus:ring-[#F43F5E] focus:border-[#F43F5E] transition"
                />
            </div>
        </div>

        <!-- Right: Actions -->
        <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
            <!-- Language Toggle Pill -->
            <div class="hidden lg:block"><LanguageToggle /></div>

            <!-- Notification Bell -->
            <NotificationBell />

        </div>
    </header>
</template>
