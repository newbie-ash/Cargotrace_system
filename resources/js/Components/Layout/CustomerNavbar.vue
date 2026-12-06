<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { AnimatePresence, motion } from 'motion-v';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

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
    <header class="flex w-full max-w-5xl items-center justify-between gap-3 px-2.5 py-1 text-workspace-ink sm:gap-4 sm:px-3.5">
        <!-- Left: Brand Logo -->
        <div class="flex items-center shrink-0">
                <Link href="/dashboard" class="flex items-center shrink-0 hover:opacity-90 transition" aria-label="Delixie Dashboard">
                    <DelixieLogo size-class="size-7 rounded-full bg-workspace-action dark:bg-[#1E055E] dark:ring-1 dark:ring-[#966DFF]/40 p-1" wordmark-class="font-bold text-sm tracking-tight text-workspace-ink" />
                </Link>
        </div>

        <!-- Center: Horizontal Navigation (Desktop) -->
        <nav class="hidden lg:flex items-center gap-1.5 text-xs font-semibold">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex h-8 items-center gap-1.5 whitespace-nowrap rounded-full px-3 transition-colors',
                        isCurrent(item.href)
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                    :aria-current="isCurrent(item.href) ? 'page' : undefined"
                >
                    <i :class="[item.icon, 'text-xs']"></i>
                    <span>{{ item.label }}</span>
                </Link>
        </nav>

        <!-- Right: Actions & Profile -->
        <div class="flex shrink-0 items-center gap-2">
                <div class="hidden lg:block"><ThemeToggle compact /></div>
                <NotificationBell compact />

                <div ref="accountMenuRef" class="relative flex items-center lg:pl-2 lg:border-l lg:border-workspace-muted/15">
                    <button type="button" @click="accountMenuOpen = !accountMenuOpen" :aria-expanded="accountMenuOpen" aria-label="Menu Akun" title="Menu Profil & Akun" class="size-8 rounded-full bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-semibold text-xs flex items-center justify-center font-mono shrink-0 cursor-pointer active:scale-95 transition-all duration-150">
                        {{ initials }}
                    </button>
                    <AnimatePresence>
                        <motion.div
                            v-if="accountMenuOpen"
                            :initial="{ opacity: 0, y: -8, scale: 0.96 }"
                            :animate="{ opacity: 1, y: 0, scale: 1 }"
                            :exit="{ opacity: 0, y: -6, scale: 0.96 }"
                            :transition="{ type: 'spring', stiffness: 360, damping: 28 }"
                            class="absolute right-0 top-full mt-3 w-56 max-w-[calc(100vw-2rem)] p-2.5 rounded-2xl border border-workspace-muted/20 bg-workspace-panel shadow-2xl origin-top-right z-50"
                        >
                            <div class="px-2.5 py-1.5 mb-1.5 border-b border-workspace-line">
                                <p class="text-xs font-semibold text-workspace-ink truncate">{{ user.name || 'Customer' }}</p>
                                <p v-if="user.email" class="text-[11px] text-workspace-muted truncate">{{ user.email }}</p>
                            </div>
                            <div class="px-2 mb-2 mt-2"><LanguageToggle /></div>
                            <div class="lg:hidden px-2 mb-2"><ThemeToggle /></div>
                            <Link href="/account/settings" @click="accountMenuOpen = false" class="flex items-center gap-2 min-h-10 px-2.5 rounded-xl text-xs font-medium text-workspace-ink hover:bg-workspace-hover transition-colors"><i class="bi bi-gear text-workspace-muted"></i>Pengaturan Akun</Link>
                            <button type="button" @click="logout" class="flex items-center gap-2 w-full min-h-10 px-2.5 rounded-xl text-xs font-medium text-workspace-ink hover:bg-workspace-action/15 hover:text-workspace-action transition-colors cursor-pointer"><i class="bi bi-box-arrow-right text-workspace-muted"></i>Keluar</button>
                        </motion.div>
                    </AnimatePresence>
                </div>
        </div>
    </header>
</template>
