<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const url = computed(() => page.url);
const user = computed(() => page.props.auth?.user || {});

const isCurrent = (path) => {
    if (path === '/dashboard') return url.value === '/dashboard' || url.value.startsWith('/dashboard?');
    return url.value.startsWith(path);
};

const initials = (user.name || 'Customer')
    .split(' ')
    .slice(0, 2)
    .map(w => w[0])
    .join('')
    .toUpperCase();

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <header class="w-full rounded-full px-5 sm:px-6 py-2.5 bg-white/[0.05] backdrop-blur-2xl border border-white/10 shadow-2xl flex items-center justify-between gap-3 text-slate-200 transition">
        <!-- Left: Brand Logo -->
        <div class="flex items-center gap-3 shrink-0">
            <Link href="/dashboard" class="flex items-center gap-2 hover:opacity-90 transition">
                <DelixieLogo size-class="w-7 h-7" wordmark-class="font-extrabold text-lg tracking-tight text-white" />
            </Link>
        </div>

        <!-- Center: Horizontal Navigation (Desktop) -->
        <nav class="hidden lg:flex items-center gap-1.5 text-xs font-semibold">
            <Link
                href="/dashboard"
                class="flex items-center gap-1.5 px-4 py-1.5 rounded-full transition duration-150"
                :class="isCurrent('/dashboard')
                    ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white'"
            >
                <i class="bi bi-grid-fill text-xs"></i>
                <span>Dashboard</span>
            </Link>
            <Link
                href="/shipments"
                class="flex items-center gap-1.5 px-4 py-1.5 rounded-full transition duration-150"
                :class="isCurrent('/shipments')
                    ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white'"
            >
                <i class="bi bi-box-seam-fill text-xs"></i>
                <span>Kargo Saya</span>
            </Link>
            <Link
                href="/documents"
                class="flex items-center gap-1.5 px-4 py-1.5 rounded-full transition duration-150"
                :class="isCurrent('/documents')
                    ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white'"
            >
                <i class="bi bi-file-earmark-text-fill text-xs"></i>
                <span>Dokumen &amp; e-B/L</span>
            </Link>
            <Link
                href="/calculator"
                class="flex items-center gap-1.5 px-4 py-1.5 rounded-full transition duration-150"
                :class="isCurrent('/calculator')
                    ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white'"
            >
                <i class="bi bi-calculator-fill text-xs"></i>
                <span>Kalkulator Tarif</span>
            </Link>
        </nav>

        <!-- Right: Actions, Language Toggle & Avatar -->
        <div class="flex items-center gap-2.5 shrink-0">
            <LanguageToggle />
            <NotificationBell />

            <div class="flex items-center gap-2 pl-2 border-l border-white/10">
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-500 to-sky-400 text-slate-950 font-black text-xs flex items-center justify-center font-mono shadow-[0_0_12px_rgba(6,182,212,0.5)]">
                    {{ initials }}
                </div>
                <div class="hidden sm:block text-left leading-tight">
                    <div class="text-xs font-extrabold text-white truncate max-w-[110px]">
                        {{ user.name || 'Customer' }}
                    </div>
                    <div class="text-[10px] text-cyan-400 font-mono uppercase font-bold">
                        Client
                    </div>
                </div>
                <button
                    type="button"
                    @click="logout"
                    title="Keluar"
                    class="ml-1 w-7 h-7 rounded-full bg-white/5 hover:bg-rose-500/20 hover:text-rose-300 text-slate-400 flex items-center justify-center transition cursor-pointer"
                >
                    <i class="bi bi-box-arrow-right text-xs"></i>
                </button>
            </div>
        </div>
    </header>
</template>
