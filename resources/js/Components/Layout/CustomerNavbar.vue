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
    <header class="flex w-full max-w-3xl items-center justify-between gap-1.5 px-2 py-1 text-workspace-ink sm:gap-2.5 sm:px-3">
        <!-- Left: Brand Logo -->
        <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <Link href="/dashboard" class="flex items-center min-w-0 hover:opacity-90 transition" aria-label="Delixie Dashboard">
                    <DelixieLogo size-class="size-7 rounded-full bg-workspace-action p-1" wordmark-class="font-bold text-sm tracking-tight text-workspace-ink" />
                </Link>
        </div>

        <!-- Center: Horizontal Navigation (Desktop) -->
        <nav class="hidden lg:flex items-center gap-1 text-[11px] font-semibold">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex h-8 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 transition-colors',
                        isCurrent(item.href)
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                    :aria-current="isCurrent(item.href) ? 'page' : undefined"
                >
                    <i :class="[item.icon, 'text-[11px]']"></i>
                    <span>{{ item.label }}</span>
                </Link>
        </nav>

        <!-- Right: Actions & Profile -->
        <div class="flex shrink-0 items-center gap-1.5">
                <div class="hidden lg:block"><LanguageToggle compact /></div>
                <NotificationBell compact />

                <div ref="accountMenuRef" class="relative flex items-center gap-1.5 lg:pl-1.5 lg:border-l lg:border-workspace-muted/15">
                    <button type="button" @click="accountMenuOpen = !accountMenuOpen" :aria-expanded="accountMenuOpen" aria-label="Menu Akun" class="lg:hidden size-8 rounded-full bg-workspace-action text-workspace-paper font-semibold text-xs flex items-center justify-center font-mono shrink-0 cursor-pointer">
                        {{ initials }}
                    </button>
                    <Link href="/account/settings" aria-label="Pengaturan Akun" class="hidden lg:flex size-8 rounded-full bg-workspace-action text-workspace-paper font-semibold text-xs items-center justify-center font-mono shrink-0">
                        {{ initials }}
                    </Link>
                    <div v-if="accountMenuOpen" class="absolute right-0 top-full mt-3 w-56 max-w-[calc(100vw-2rem)] p-3 rounded-2xl border border-workspace-muted/20 bg-workspace-panel shadow-2xl lg:hidden">
                        <p class="text-xs font-semibold truncate px-2 mb-3">{{ user.name || 'Customer' }}</p>
                        <div class="px-2 mb-3"><LanguageToggle /></div>
                        <Link href="/account/settings" @click="accountMenuOpen = false" class="flex items-center gap-2 min-h-10 px-2 rounded-xl text-xs hover:bg-workspace-hover"><i class="bi bi-gear"></i>Pengaturan Akun</Link>
                        <button type="button" @click="logout" class="flex items-center gap-2 w-full min-h-10 px-2 rounded-xl text-xs hover:bg-workspace-hover cursor-pointer"><i class="bi bi-box-arrow-right"></i>Keluar</button>
                    </div>
                    <Link href="/account/settings" aria-label="Pengaturan Akun" title="Pengaturan Akun" class="hidden lg:flex size-8 rounded-full bg-workspace-subtle hover:bg-workspace-hover text-workspace-muted items-center justify-center transition-colors shrink-0">
                        <i class="bi bi-gear text-xs" aria-hidden="true"></i>
                    </Link>
                    <button
                        type="button"
                        @click="logout"
                        title="Keluar"
                        aria-label="Keluar"
                        class="hidden lg:flex size-8 rounded-full bg-workspace-subtle hover:bg-workspace-action/20 hover:text-workspace-action text-workspace-muted items-center justify-center transition cursor-pointer shrink-0"
                    >
                        <i class="bi bi-box-arrow-right text-xs"></i>
                    </button>
                </div>
        </div>
    </header>
</template>
