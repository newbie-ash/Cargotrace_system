<script setup>
import { ref } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const user = page.props.auth?.user || {};
const searchInput = ref('');

const emit = defineEmits(['toggleSidebar']);

const initials = (user.name || 'Admin')
    .split(' ')
    .slice(0, 2)
    .map(w => w[0])
    .join('')
    .toUpperCase();

const handleSearch = () => {
    const q = searchInput.value.trim();
    if (!q) return;
    router.get('/shipments', { search: q });
};

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <header class="w-full relative z-40 rounded-2xl sm:rounded-3xl bg-[#101820]/75 backdrop-blur-[14px] border border-[#B8D0DE]/15 shadow-xl px-3 sm:px-6 py-2.5 flex items-center justify-between gap-2 sm:gap-4 text-[#F0F5F7]">
        <!-- Left: Mobile Drawer Button & Global Search Input -->
        <div class="flex items-center gap-2 sm:gap-3 flex-1 min-w-0 max-w-xl">
            <button
                type="button"
                @click="emit('toggleSidebar')"
                aria-label="Buka Menu Navigasi"
                class="lg:hidden w-9 h-9 rounded-xl bg-[#354B60]/40 hover:bg-[#354B60]/70 border border-[#B8D0DE]/20 text-[#F0F5F7] flex items-center justify-center shrink-0 cursor-pointer transition"
            >
                <i class="bi bi-list text-base"></i>
            </button>

            <div class="relative flex-1 min-w-0">
                <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs"></i>
                <input
                    v-model="searchInput"
                    @keyup.enter="handleSearch"
                    type="text"
                    placeholder="Cari kargo, carrier, hub..."
                    class="w-full h-9 pl-8 sm:pl-9 pr-3 sm:pr-14 rounded-2xl bg-[#354B60]/30 border border-[#B8D0DE]/20 text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-1 focus:ring-[#F43F5E] focus:border-[#F43F5E] transition"
                />
                <div class="hidden sm:block absolute right-2.5 top-2 px-1.5 py-0.5 rounded-lg bg-[#354B60]/40 text-[10px] font-mono text-[#B8D0DE]/70 font-bold pointer-events-none border border-[#B8D0DE]/15">
                    Ctrl K
                </div>
            </div>
        </div>

        <!-- Right: Actions & User Info -->
        <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
            <!-- Language Toggle Pill -->
            <LanguageToggle />

            <!-- Notification Bell -->
            <NotificationBell />

            <!-- User Profile Avatar Pill -->
            <div class="flex items-center gap-2 pl-1.5 sm:pl-2 border-l border-[#B8D0DE]/15">
                <div class="w-8 h-8 rounded-full bg-[#F43F5E] text-white font-black text-xs flex items-center justify-center font-mono shadow-[0_0_12px_rgba(244,63,94,0.45)] shrink-0">
                    {{ initials }}
                </div>
                <div class="hidden md:block text-left leading-tight">
                    <div class="text-xs font-extrabold text-[#F0F5F7] truncate max-w-[120px]">
                        {{ user.name || 'Administrator' }}
                    </div>
                    <div class="text-[10px] text-[#F43F5E] font-mono uppercase font-bold">
                        {{ user.role || 'Admin' }}
                    </div>
                </div>
                <button
                    type="button"
                    @click="logout"
                    title="Sign Out"
                    class="w-7 h-7 rounded-xl bg-white/5 hover:bg-[#F43F5E]/20 hover:text-[#F43F5E] text-[#B8D0DE] flex items-center justify-center transition cursor-pointer shrink-0"
                >
                    <i class="bi bi-box-arrow-right text-xs"></i>
                </button>
            </div>
        </div>
    </header>
</template>
