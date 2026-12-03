<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const url = computed(() => page.url);
const user = computed(() => page.props.auth?.user || {});
const accountMenuOpen = ref(false);
const accountMenuRef = ref(null);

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
    accountMenuOpen.value = false;
    router.post('/logout');
};

const closeAccountMenu = (event) => {
    if (!accountMenuRef.value?.contains(event.target)) accountMenuOpen.value = false;
};

const onEscape = (event) => {
    if (event.key === 'Escape') accountMenuOpen.value = false;
};

watch(url, () => { accountMenuOpen.value = false; });
onMounted(() => {
    document.addEventListener('pointerdown', closeAccountMenu);
    document.addEventListener('keydown', onEscape);
});
onUnmounted(() => {
    document.removeEventListener('pointerdown', closeAccountMenu);
    document.removeEventListener('keydown', onEscape);
});
</script>

<template>
    <div class="w-full relative z-40">
        <header class="app-glass w-full rounded-2xl px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 sm:gap-3 text-[#F0F5F7]">
            <!-- Left: Brand Logo -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <Link href="/dashboard" class="flex items-center min-w-0 hover:opacity-90 transition" aria-label="Delixie Dashboard">
                    <DelixieLogo size-class="w-7 h-7" wordmark-class="font-extrabold text-sm sm:text-lg tracking-tight text-[#F0F5F7]" />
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

                <div ref="accountMenuRef" class="relative flex items-center gap-2 lg:pl-2 lg:border-l lg:border-[#B8D0DE]/15">
                    <button type="button" @click="accountMenuOpen = !accountMenuOpen" :aria-expanded="accountMenuOpen" aria-label="Menu Akun" class="lg:hidden w-9 h-9 rounded-full bg-[#F43F5E] text-white font-semibold text-xs flex items-center justify-center font-mono shrink-0 cursor-pointer">
                        {{ initials }}
                    </button>
                    <Link href="/account/settings" aria-label="Pengaturan Akun" class="hidden lg:flex w-9 h-9 rounded-full bg-[#F43F5E] text-white font-semibold text-xs items-center justify-center font-mono shrink-0">
                        {{ initials }}
                    </Link>
                    <div v-if="accountMenuOpen" class="absolute right-0 top-full mt-3 w-56 max-w-[calc(100vw-2rem)] p-3 rounded-2xl border border-[#B8D0DE]/20 bg-[#101820] shadow-2xl lg:hidden">
                        <p class="text-xs font-semibold truncate px-2 mb-3">{{ user.name || 'Customer' }}</p>
                        <div class="px-2 mb-3"><LanguageToggle /></div>
                        <Link href="/account/settings" @click="accountMenuOpen = false" class="flex items-center gap-2 min-h-10 px-2 rounded-xl text-xs hover:bg-white/10"><i class="bi bi-gear"></i>Pengaturan Akun</Link>
                        <button type="button" @click="logout" class="flex items-center gap-2 w-full min-h-10 px-2 rounded-xl text-xs hover:bg-white/10 cursor-pointer"><i class="bi bi-box-arrow-right"></i>Keluar</button>
                    </div>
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

    </div>
</template>
