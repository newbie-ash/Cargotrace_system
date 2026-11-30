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
    <header class="w-full relative z-40 rounded-full px-5 sm:px-6 py-2.5 bg-[#101820]/75 backdrop-blur-[14px] border border-[#B8D0DE]/15 shadow-xl flex items-center justify-between gap-3 text-[#F0F5F7] transition">
        <!-- Left: Brand Logo -->
        <div class="flex items-center gap-3 shrink-0">
            <Link href="/dashboard" class="flex items-center gap-2 hover:opacity-90 transition">
                <DelixieLogo size-class="w-7 h-7" wordmark-class="font-extrabold text-lg tracking-tight text-[#F0F5F7]" />
            </Link>
        </div>

        <!-- Center: Horizontal Navigation (Desktop) -->
        <nav class="hidden lg:flex items-center gap-1.5 text-xs font-semibold">
            <Link
                href="/dashboard"
                :class="[
                    'flex items-center gap-2 px-4 py-1.5 rounded-full transition-all duration-200',
                    isCurrent('/dashboard')
                        ? 'bg-[#F43F5E] text-white shadow-[0_0_15px_rgba(244,63,94,0.45)]'
                        : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                ]"
            >
                <i class="bi bi-grid-1x2-fill text-xs"></i>
                <span>Dashboard</span>
            </Link>

            <Link
                href="/shipments"
                :class="[
                    'flex items-center gap-2 px-4 py-1.5 rounded-full transition-all duration-200',
                    isCurrent('/shipments')
                        ? 'bg-[#F43F5E] text-white shadow-[0_0_15px_rgba(244,63,94,0.45)]'
                        : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                ]"
            >
                <i class="bi bi-box-seam-fill text-xs"></i>
                <span>Kargo Saya</span>
            </Link>

            <Link
                href="/documents"
                :class="[
                    'flex items-center gap-2 px-4 py-1.5 rounded-full transition-all duration-200',
                    isCurrent('/documents')
                        ? 'bg-[#F43F5E] text-white shadow-[0_0_15px_rgba(244,63,94,0.45)]'
                        : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                ]"
            >
                <i class="bi bi-file-earmark-text-fill text-xs"></i>
                <span>Dokumen &amp; e-B/L</span>
            </Link>

            <Link
                href="/calculator"
                :class="[
                    'flex items-center gap-2 px-4 py-1.5 rounded-full transition-all duration-200',
                    isCurrent('/calculator')
                        ? 'bg-[#F43F5E] text-white shadow-[0_0_15px_rgba(244,63,94,0.45)]'
                        : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                ]"
            >
                <i class="bi bi-calculator-fill text-xs"></i>
                <span>Kalkulator Tarif</span>
            </Link>
        </nav>

        <!-- Right: Actions & Profile -->
        <div class="flex items-center gap-3 shrink-0">
            <LanguageToggle />
            <NotificationBell />

            <div class="flex items-center gap-2.5 pl-2 border-l border-[#B8D0DE]/15">
                <div class="w-8 h-8 rounded-full bg-[#F43F5E] text-white font-bold text-xs flex items-center justify-center font-mono shadow-[0_0_10px_rgba(244,63,94,0.4)]">
                    {{ initials }}
                </div>
                <button
                    type="button"
                    @click="logout"
                    title="Sign Out"
                    class="w-7 h-7 rounded-xl bg-white/5 hover:bg-[#F43F5E]/20 hover:text-[#F43F5E] text-[#B8D0DE] flex items-center justify-center transition cursor-pointer"
                >
                    <i class="bi bi-box-arrow-right text-xs"></i>
                </button>
            </div>
        </div>
    </header>
</template>
