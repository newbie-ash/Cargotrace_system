<script setup>
import { ref } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const user = page.props.auth?.user || {};
const searchInput = ref('');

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
    <header class="w-full rounded-2xl sm:rounded-3xl bg-white/[0.05] backdrop-blur-2xl border border-white/10 shadow-xl px-4 sm:px-6 py-2.5 flex items-center justify-between gap-4 text-slate-200">
        <!-- Left: Global Search Input -->
        <div class="relative flex-1 max-w-xl">
            <i class="bi bi-search absolute left-3.5 top-2.5 text-slate-400 text-xs"></i>
            <input
                v-model="searchInput"
                @keyup.enter="handleSearch"
                type="text"
                placeholder="Search shipments, carriers, port hubs, exceptions..."
                class="w-full h-9 pl-9 pr-14 rounded-2xl bg-slate-900/40 border border-white/10 text-xs text-white placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 focus:border-cyan-400 transition"
            />
            <div class="absolute right-2.5 top-2 px-1.5 py-0.5 rounded-lg bg-white/10 text-[10px] font-mono text-slate-400 font-bold pointer-events-none">
                Ctrl K
            </div>
        </div>

        <!-- Right: Actions & User Info -->
        <div class="flex items-center gap-3 shrink-0">
            <!-- Language Toggle Pill -->
            <LanguageToggle />

            <!-- Notification Bell -->
            <NotificationBell />

            <!-- User Profile Avatar Pill -->
            <div class="flex items-center gap-2.5 pl-2 border-l border-white/10">
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-500 to-sky-400 text-slate-950 font-black text-xs flex items-center justify-center font-mono shadow-[0_0_12px_rgba(6,182,212,0.5)]">
                    {{ initials }}
                </div>
                <div class="hidden md:block text-left leading-tight">
                    <div class="text-xs font-extrabold text-white truncate max-w-[120px]">
                        {{ user.name || 'Administrator' }}
                    </div>
                    <div class="text-[10px] text-cyan-400 font-mono uppercase font-bold">
                        {{ user.role || 'Admin' }}
                    </div>
                </div>
                <button
                    type="button"
                    @click="logout"
                    title="Sign Out"
                    class="ml-1 w-7 h-7 rounded-xl bg-white/5 hover:bg-rose-500/20 hover:text-rose-300 text-slate-400 flex items-center justify-center transition cursor-pointer"
                >
                    <i class="bi bi-box-arrow-right text-xs"></i>
                </button>
            </div>
        </div>
    </header>
</template>
