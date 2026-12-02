<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const url = computed(() => page.url);
const user = computed(() => page.props.auth?.user || {});
const mobileMenuOpen = ref(false);

const navItems = [
    { href: '/dashboard', label: 'Dashboard', icon: 'bi bi-grid-1x2-fill' },
    { href: '/shipments', label: 'Kargo Saya', icon: 'bi bi-box-seam-fill' },
    { href: '/documents', label: 'Dokumen & e-B/L', icon: 'bi bi-file-earmark-text-fill' },
    { href: '/calculator', label: 'Kalkulator Tarif', icon: 'bi bi-calculator-fill' },
];

const isCurrent = (path) => {
    if (path === '/dashboard') return url.value === '/dashboard' || url.value.startsWith('/dashboard?');
    return url.value.startsWith(path);
};

const initials = (user.value.name || 'Customer')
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
    <div class="w-full relative z-40">
        <header class="app-glass w-full rounded-2xl px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 sm:gap-3 text-[#F0F5F7]">
            <!-- Left: Mobile Toggle + Brand Logo -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Menu Navigasi"
                    class="lg:hidden w-10 h-10 shrink-0 rounded-xl bg-[#354B60]/40 hover:bg-[#354B60]/70 border border-[#B8D0DE]/20 text-[#F0F5F7] flex items-center justify-center cursor-pointer transition"
                >
                    <i :class="[mobileMenuOpen ? 'bi bi-x-lg' : 'bi bi-list', 'text-sm']"></i>
                </button>
                <Link href="/dashboard" class="flex items-center min-w-0 hover:opacity-90 transition" aria-label="Delixie Dashboard">
                    <DelixieLogo size-class="w-7 h-7" wordmark-class="font-extrabold text-sm sm:text-lg tracking-tight text-[#F0F5F7] hidden min-[400px]:inline" />
                </Link>
            </div>

            <!-- Center: Horizontal Navigation (Desktop) -->
            <nav class="hidden lg:flex items-center gap-1.5 text-xs font-semibold">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex items-center gap-2 px-4 py-1.5 rounded-full transition-all duration-200',
                        isCurrent(item.href)
                            ? 'bg-[#F43F5E] text-white'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <i :class="[item.icon, 'text-xs']"></i>
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <!-- Right: Actions & Profile -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="hidden lg:block"><LanguageToggle /></div>
                <NotificationBell />

                <div class="flex items-center gap-2 lg:pl-2 lg:border-l lg:border-[#B8D0DE]/15">
                    <Link href="/account/settings" aria-label="Pengaturan Akun" class="w-9 h-9 rounded-full bg-[#F43F5E] text-white font-semibold text-xs flex items-center justify-center font-mono shrink-0">
                        {{ initials }}
                    </Link>
                    <Link href="/account/settings" aria-label="Pengaturan Akun" title="Pengaturan Akun" class="hidden lg:flex w-7 h-7 rounded-xl bg-white/5 hover:bg-white/10 text-[#B8D0DE] items-center justify-center transition-colors shrink-0">
                        <i class="bi bi-gear text-xs" aria-hidden="true"></i>
                    </Link>
                    <button
                        type="button"
                        @click="logout"
                        title="Sign Out"
                        class="hidden lg:flex w-7 h-7 rounded-xl bg-white/5 hover:bg-[#F43F5E]/20 hover:text-[#F43F5E] text-[#B8D0DE] items-center justify-center transition cursor-pointer shrink-0"
                    >
                        <i class="bi bi-box-arrow-right text-xs"></i>
                    </button>
                </div>
            </div>
        </header>

        <!-- Mobile Dropdown Navigation -->
        <nav
            v-if="mobileMenuOpen"
            class="app-glass lg:hidden mt-2 rounded-2xl p-2 space-y-1 text-xs font-semibold"
            aria-label="Navigasi mobile"
        >
            <Link
                v-for="item in navItems"
                :key="item.href"
                :href="item.href"
                @click="mobileMenuOpen = false"
                :class="[
                    'flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200',
                    isCurrent(item.href)
                        ? 'bg-[#F43F5E] text-white'
                        : 'text-[#F0F5F7]/80 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                ]"
            >
                <i :class="[item.icon, 'text-xs']"></i>
                <span>{{ item.label }}</span>
            </Link>
            <div class="border-t border-white/10 mt-2 pt-2 px-2 flex items-center justify-between gap-2">
                <LanguageToggle />
                <div class="flex items-center gap-2">
                    <Link href="/account/settings" @click="mobileMenuOpen = false" class="min-w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center" aria-label="Pengaturan Akun"><i class="bi bi-gear"></i></Link>
                    <button type="button" @click="logout" class="min-w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button>
                </div>
            </div>
        </nav>
    </div>
</template>
