<script setup>
import { ref, computed, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import SkeletonLoader from '@/Components/SkeletonLoader.vue';

const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const page = usePage();
const user = computed(() => page.props.auth?.user || {});

const isAdmin = computed(() => user.value.role === 'admin');
const isOperator = computed(() => user.value.role === 'operator');
const isCustomer = computed(() => user.value.role === 'customer');

const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const quickSearch = ref('');
const quickSearchInput = ref(null);
const isNavigating = ref(false);
const navSkeletonVariant = ref('cards');
let navTimer = null;
let removeStartListener = null;
let removeFinishListener = null;

const toggleCollapse = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    try {
        localStorage.setItem('delixie_sidebar_collapsed', String(sidebarCollapsed.value));
    } catch {
        // Ignore storage quota / privacy mode errors
    }
};

const submitQuickSearch = () => {
    const term = quickSearch.value.trim();
    if (!term) return;
    router.get('/shipments', { search: term });
};

const handleKeydown = (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        quickSearchInput.value?.focus();
    }
};

const logout = () => {
    router.post('/logout');
};

onMounted(() => {
    try {
        sidebarCollapsed.value = localStorage.getItem('delixie_sidebar_collapsed') === 'true';
    } catch {
        sidebarCollapsed.value = false;
    }
    window.addEventListener('keydown', handleKeydown);

    removeStartListener = router.on('start', (event) => {
        if (event.detail?.visit?.preserveState || event.detail?.visit?.prefetch) return;
        const path = event.detail?.visit?.url?.pathname || '';
        if (/^\/shipments\/\d+/.test(path)) {
            navSkeletonVariant.value = 'detail';
        } else if (/^\/(shipments|carriers|locations|users)/.test(path)) {
            navSkeletonVariant.value = 'table';
        } else {
            navSkeletonVariant.value = 'cards';
        }
        if (navTimer) clearTimeout(navTimer);
        navTimer = setTimeout(() => {
            isNavigating.value = true;
        }, 120);
    });

    removeFinishListener = router.on('finish', () => {
        if (navTimer) clearTimeout(navTimer);
        isNavigating.value = false;
    });
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    if (navTimer) clearTimeout(navTimer);
    if (removeStartListener) removeStartListener();
    if (removeFinishListener) removeFinishListener();
});
</script>

<template>
    <div class="min-h-screen bg-transparent text-[#1D1D1F] flex flex-col font-sans selection:bg-[#BE2388] selection:text-white">
        <!-- Dynamic Island Flash Notification -->
        <DynamicIslandToast />

        <!-- Top Subtle Brand Accent Line / Global Progress Pulse Beam -->
        <div class="h-0.5 relative sticky top-0 z-50 overflow-hidden">
            <div class="h-full bg-gradient-to-r from-[#1D1D1F] via-[#0071E3] to-[#F5F5F7]"></div>
            <div
                v-if="isNavigating"
                class="absolute inset-0 bg-gradient-to-r from-transparent via-[#BE2388] to-transparent animate-pulse"
                aria-hidden="true"
            ></div>
        </div>

        <!-- Customer Layout (Full-Width with Floating Pill Top Navbar) -->
        <div v-if="isCustomer" class="flex flex-col flex-1 min-h-screen">
            <!-- Customer Floating Pill Top Navbar (Balanced Clearance & Minimalist User Info) -->
            <div class="sticky top-5 z-40 px-4 sm:px-6 max-w-7xl mx-auto w-full mb-8 sm:mb-10">
                <header
                    class="w-full rounded-full px-5 sm:px-6 py-2.5 bg-white border border-slate-200/80 shadow-sm flex items-center justify-between gap-3 text-[#1D1D1F] transition-all duration-200"
                >
                    <!-- Left: Brand Logo -->
                    <div class="flex items-center gap-2.5 shrink-0">
                        <Link href="/dashboard" class="flex items-center gap-2 hover:opacity-90 transition group">
                            <DelixieLogo size-class="w-7 h-7" wordmark-class="font-extrabold text-lg tracking-tight text-[#1D1D1F]" />
                        </Link>
                    </div>

                    <!-- Center: Horizontal Navigation Pills (Desktop >= 1024px) -->
                    <nav class="hidden lg:flex items-center gap-1 text-xs font-semibold" aria-label="Navigasi Customer">
                        <Link
                            href="/dashboard"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full transition"
                            :class="$page.url === '/dashboard' || $page.url.startsWith('/dashboard?')
                                ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                : 'text-[#1D1D1F]/75 hover:bg-slate-100 hover:text-[#1D1D1F]'"
                        >
                            <i class="bi bi-grid-1x2-fill text-xs"></i>
                            <span>Dashboard</span>
                        </Link>
                        <Link
                            href="/shipments"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full transition"
                            :class="$page.url.startsWith('/shipments')
                                ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                : 'text-[#1D1D1F]/75 hover:bg-slate-100 hover:text-[#1D1D1F]'"
                        >
                            <i class="bi bi-box-seam-fill text-xs"></i>
                            <span>Kargo Saya</span>
                        </Link>
                        <Link
                            href="/documents"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full transition"
                            :class="$page.url.startsWith('/documents')
                                ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                : 'text-[#1D1D1F]/75 hover:bg-slate-100 hover:text-[#1D1D1F]'"
                        >
                            <i class="bi bi-file-earmark-text-fill text-xs"></i>
                            <span>Dokumen &amp; e-B/L</span>
                        </Link>
                        <Link
                            href="/calculator"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full transition"
                            :class="$page.url.startsWith('/calculator')
                                ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                : 'text-[#1D1D1F]/75 hover:bg-slate-100 hover:text-[#1D1D1F]'"
                        >
                            <i class="bi bi-calculator-fill text-xs"></i>
                            <span>Kalkulator Tarif</span>
                        </Link>
                    </nav>

                    <!-- Right: Quick Search + Notifications + User Avatar Icon + Logout -->
                    <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                        <!-- Quick Search Input (Desktop) -->
                        <form @submit.prevent="submitQuickSearch" class="hidden sm:block relative w-36 md:w-44 focus-within:w-56 transition-all duration-200">
                            <i class="bi bi-search absolute left-3 top-2 text-[#1D1D1F]/45 text-xs pointer-events-none"></i>
                            <input
                                ref="quickSearchInput"
                                v-model="quickSearch"
                                type="text"
                                placeholder="Lacak resi..."
                                aria-label="Cari Nomor Resi"
                                class="w-full h-8 pl-8 pr-11 rounded-full bg-white border border-slate-200/80 text-xs text-[#1D1D1F] placeholder-[#012B23]/45 focus:outline-none focus:ring-1 focus:ring-[#BE2388] focus:border-[#BE2388] transition shadow-2xs"
                            />
                            <kbd class="hidden md:inline-block absolute right-2.5 top-1.5 px-1.5 py-0.5 rounded bg-white border border-slate-200/80 font-mono text-[9px] font-bold text-[#1D1D1F]/60 pointer-events-none">
                                ⌘K
                            </kbd>
                        </form>

                        <NotificationBell />

                        <!-- Minimalist User Avatar Icon & Logout -->
                        <div class="flex items-center gap-2 pl-2 border-l border-slate-200/80">
                            <div
                                class="relative cursor-pointer group"
                                :title="`${user.name} • ${user.company_name || 'Customer'}`"
                            >
                                <div class="w-8 h-8 rounded-full bg-[#1D1D1F] text-[#1D1D1F] flex items-center justify-center font-mono font-bold text-xs shadow-xs shrink-0">
                                    {{ (user.name || 'C').slice(0, 2).toUpperCase() }}
                                </div>
                                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-600 border-2 border-white"></span>
                            </div>

                            <!-- Logout Button -->
                            <button
                                @click="logout"
                                class="w-8 h-8 rounded-full text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                                title="Keluar Akun"
                                aria-label="Keluar Akun"
                            >
                                <i class="bi bi-box-arrow-right text-xs"></i>
                            </button>
                        </div>
                    </div>
                </header>
            </div>

            <!-- Customer Full-Width Main Content with Generous Top Clearance -->
            <main class="flex-1 p-4 lg:p-6 pt-6 sm:pt-8 pb-24 lg:pb-8 max-w-7xl mx-auto w-full">
                <SkeletonLoader v-if="isNavigating" :variant="navSkeletonVariant" />
                <slot v-else />
            </main>

            <!-- Mobile Floating Bottom Bar (< 1024px, Apple HIG & Material 3 Touch Standards) -->
            <nav
                aria-label="Navigasi Mobile Customer"
                class="lg:hidden fixed inset-x-4 z-40 rounded-full px-2 py-1.5 flex items-center justify-around shadow-xl bg-white border border-slate-200/80 text-[#1D1D1F]"
                style="bottom: max(0.75rem, env(safe-area-inset-bottom, 0.75rem));"
            >
                <Link
                    href="/dashboard"
                    class="min-h-[44px] min-w-[48px] flex flex-col items-center justify-center gap-0.5 px-2.5 py-1 rounded-full transition text-[10px] font-semibold"
                    :class="$page.url.startsWith('/dashboard') ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs' : 'text-[#1D1D1F]'"
                >
                    <i class="bi bi-grid-1x2-fill text-sm"></i>
                    <span>Dashboard</span>
                </Link>
                <Link
                    href="/shipments"
                    class="min-h-[44px] min-w-[48px] flex flex-col items-center justify-center gap-0.5 px-2.5 py-1 rounded-full transition text-[10px] font-semibold"
                    :class="$page.url.startsWith('/shipments') ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs' : 'text-[#1D1D1F]'"
                >
                    <i class="bi bi-box-seam-fill text-sm"></i>
                    <span>Kargo</span>
                </Link>
                <Link
                    href="/documents"
                    class="min-h-[44px] min-w-[48px] flex flex-col items-center justify-center gap-0.5 px-2.5 py-1 rounded-full transition text-[10px] font-semibold"
                    :class="$page.url.startsWith('/documents') ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs' : 'text-[#1D1D1F]'"
                >
                    <i class="bi bi-file-earmark-text-fill text-sm"></i>
                    <span>e-B/L</span>
                </Link>
                <Link
                    href="/calculator"
                    class="min-h-[44px] min-w-[48px] flex flex-col items-center justify-center gap-0.5 px-2.5 py-1 rounded-full transition text-[10px] font-semibold"
                    :class="$page.url.startsWith('/calculator') ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs' : 'text-[#1D1D1F]'"
                >
                    <i class="bi bi-calculator-fill text-sm"></i>
                    <span>Tarif</span>
                </Link>
                <button
                    type="button"
                    @click="logout"
                    class="min-h-[44px] min-w-[48px] flex flex-col items-center justify-center gap-0.5 px-2.5 py-1 rounded-full transition text-[10px] font-semibold text-rose-700 cursor-pointer hover:bg-rose-50"
                >
                    <i class="bi bi-box-arrow-right text-sm"></i>
                    <span>Keluar</span>
                </button>
            </nav>
        </div>

        <!-- Admin & Operator Layout (Floating Pill Sidebar + Floating Header) -->
        <div v-else class="flex flex-1 min-h-screen">
            <!-- Mobile Sidebar Backdrop -->
            <div v-if="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-[#1D1D1F]/60 z-40 lg:hidden"></div>

            <!-- Desktop & Mobile Floating Pill Sidebar (30% Bone Secondary Surface - Clean Minimalist) -->
            <aside
                :class="[
                    'fixed inset-y-4 left-4 z-50 w-72 lg:w-64 lg:sticky lg:inset-auto lg:top-4 lg:m-4 lg:mr-0',
                    'bg-white border border-slate-200/80 flex flex-col justify-between transition-all duration-200 shadow-md text-[#1D1D1F]',
                    'rounded-[24px] overflow-hidden',
                    sidebarCollapsed ? 'lg:w-[76px]' : 'lg:w-64',
                    sidebarOpen
                        ? 'translate-x-0 opacity-100 pointer-events-auto'
                        : '-translate-x-[180%] opacity-0 pointer-events-none lg:translate-x-0 lg:opacity-100 lg:pointer-events-auto'
                ]"
                style="height: calc(100vh - 2rem);"
            >
                <div class="flex flex-col flex-1 overflow-y-auto p-3.5 relative z-10">
                    <!-- Brand Header -->
                    <div
                        class="flex items-center pb-3 mb-3 border-b border-slate-200/80"
                        :class="sidebarCollapsed ? 'lg:flex-col lg:gap-2 justify-between' : 'justify-between'"
                    >
                        <Link href="/dashboard" class="flex items-center hover:opacity-90 transition group overflow-hidden">
                            <DelixieLogo
                                size-class="w-7 h-7"
                                :show-wordmark="!sidebarCollapsed"
                                wordmark-class="font-extrabold text-lg tracking-tight text-[#1D1D1F]"
                            />
                        </Link>

                        <div class="flex items-center gap-1">
                            <!-- Notification Bell in Sidebar Header -->
                            <NotificationBell />

                            <!-- Desktop Sidebar Collapse Toggle Button -->
                            <button
                                type="button"
                                @click="toggleCollapse"
                                class="hidden lg:flex w-8 h-8 rounded-xl border border-slate-200/80 bg-white hover:bg-[#1D1D1F] hover:text-[#1D1D1F] text-[#1D1D1F] items-center justify-center transition cursor-pointer shadow-2xs"
                                :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Ciutkan Sidebar'"
                                :aria-label="sidebarCollapsed ? 'Perluas Sidebar' : 'Ciutkan Sidebar'"
                            >
                                <i :class="['bi text-xs', sidebarCollapsed ? 'bi-layout-sidebar' : 'bi-layout-sidebar-inset']"></i>
                            </button>

                            <!-- Mobile Close Button -->
                            <button
                                @click="sidebarOpen = false"
                                class="lg:hidden p-1.5 text-[#1D1D1F]/70 hover:text-[#1D1D1F] cursor-pointer"
                                aria-label="Tutup Menu"
                            >
                                <i class="bi bi-x-lg text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Minimalist Quick Search in Sidebar -->
                    <div class="mb-3">
                        <form v-if="!sidebarCollapsed" @submit.prevent="submitQuickSearch" class="relative">
                            <i class="bi bi-search absolute left-3 top-2.5 text-[#1D1D1F]/40 text-xs pointer-events-none"></i>
                            <input
                                ref="quickSearchInput"
                                v-model="quickSearch"
                                type="text"
                                placeholder="Cari kargo..."
                                aria-label="Cari kargo"
                                class="w-full h-8 pl-8 pr-9 rounded-xl bg-white border border-slate-200/80 text-xs text-[#1D1D1F] placeholder-[#012B23]/40 focus:outline-none focus:ring-1 focus:ring-[#BE2388] focus:border-[#BE2388] transition shadow-2xs"
                            />
                            <kbd class="absolute right-2 top-1.5 px-1 py-0.5 rounded bg-white border border-slate-200/80 font-mono text-[8px] font-bold text-[#1D1D1F]/60 pointer-events-none">
                                ⌘K
                            </kbd>
                        </form>
                        <button
                            v-else
                            type="button"
                            @click="toggleCollapse"
                            class="hidden lg:flex w-full h-8 rounded-xl bg-white border border-slate-200/80 text-[#1D1D1F] items-center justify-center hover:bg-[#1D1D1F] hover:text-[#1D1D1F] transition shadow-2xs cursor-pointer"
                            title="Cari kargo (Ctrl+K)"
                            aria-label="Cari kargo"
                        >
                            <i class="bi bi-search text-xs"></i>
                        </button>
                    </div>

                    <!-- Navigation Links -->
                    <nav class="space-y-1 text-xs font-semibold" aria-label="Navigasi Operasional">
                        <div
                            v-if="!sidebarCollapsed"
                            class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#1D1D1F]/60 px-3 pt-2 pb-1"
                        >
                            Operasional
                        </div>

                        <Link
                            href="/dashboard"
                            :title="sidebarCollapsed ? 'Dashboard' : undefined"
                            :class="[
                                'flex items-center gap-2.5 py-2.5 rounded-2xl transition',
                                sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5',
                                $page.url === '/dashboard' || $page.url.startsWith('/dashboard?')
                                    ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                    : 'text-[#1D1D1F]/80 hover:bg-slate-100 hover:text-[#1D1D1F]'
                            ]"
                        >
                            <i class="bi bi-grid-1x2 text-sm shrink-0"></i>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Dashboard</span>
                        </Link>

                        <Link
                            href="/shipments"
                            :title="sidebarCollapsed ? 'Shipments' : undefined"
                            :class="[
                                'flex items-center gap-2.5 py-2.5 rounded-2xl transition',
                                sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5',
                                $page.url.startsWith('/shipments')
                                    ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                    : 'text-[#1D1D1F]/80 hover:bg-slate-100 hover:text-[#1D1D1F]'
                            ]"
                        >
                            <i class="bi bi-box-seam text-sm shrink-0"></i>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Shipments</span>
                        </Link>

                        <div
                            v-if="!sidebarCollapsed"
                            class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#1D1D1F]/60 px-3 pt-4 pb-1"
                        >
                            Master Data
                        </div>
                        <div v-else class="hidden lg:block my-2.5 border-t border-slate-200/80"></div>

                        <Link
                            href="/carriers"
                            :title="sidebarCollapsed ? 'Carriers' : undefined"
                            :class="[
                                'flex items-center gap-2.5 py-2.5 rounded-2xl transition',
                                sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5',
                                $page.url.startsWith('/carriers')
                                    ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                    : 'text-[#1D1D1F]/80 hover:bg-slate-100 hover:text-[#1D1D1F]'
                            ]"
                        >
                            <i class="bi bi-truck text-sm shrink-0"></i>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Carriers</span>
                        </Link>

                        <Link
                            href="/locations"
                            :title="sidebarCollapsed ? 'Locations' : undefined"
                            :class="[
                                'flex items-center gap-2.5 py-2.5 rounded-2xl transition',
                                sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5',
                                $page.url.startsWith('/locations')
                                    ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                    : 'text-[#1D1D1F]/80 hover:bg-slate-100 hover:text-[#1D1D1F]'
                            ]"
                        >
                            <i class="bi bi-geo-alt text-sm shrink-0"></i>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Locations</span>
                        </Link>

                        <Link
                            v-if="isAdmin"
                            href="/users"
                            :title="sidebarCollapsed ? 'Users & RBAC' : undefined"
                            :class="[
                                'flex items-center gap-2.5 py-2.5 rounded-2xl transition',
                                sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5',
                                $page.url.startsWith('/users')
                                    ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                    : 'text-[#1D1D1F]/80 hover:bg-slate-100 hover:text-[#1D1D1F]'
                            ]"
                        >
                            <i class="bi bi-people text-sm shrink-0"></i>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Users &amp; RBAC</span>
                        </Link>

                        <Link
                            v-if="isAdmin"
                            href="/audit-logs"
                            :title="sidebarCollapsed ? 'Audit Trail' : undefined"
                            :class="[
                                'flex items-center gap-2.5 py-2.5 rounded-2xl transition',
                                sidebarCollapsed ? 'lg:justify-center lg:px-0 px-3.5' : 'px-3.5',
                                $page.url.startsWith('/audit-logs')
                                    ? 'bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] text-white font-bold shadow-xs'
                                    : 'text-[#1D1D1F]/80 hover:bg-slate-100 hover:text-[#1D1D1F]'
                            ]"
                        >
                            <i class="bi bi-shield-lock text-sm shrink-0"></i>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Audit Trail</span>
                        </Link>
                    </nav>
                </div>

                <!-- Sidebar Footer (Icon User Profile & Minimalist Logout) -->
                <div class="p-2.5 border-t border-slate-200/80 relative z-10">
                    <div
                        class="flex items-center justify-between gap-2 p-1.5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs"
                        :class="sidebarCollapsed ? 'lg:flex-col lg:p-2' : ''"
                    >
                        <!-- User Icon / Avatar with Role Indicator Dot -->
                        <div
                            class="relative flex items-center justify-center cursor-pointer group shrink-0"
                            :title="`${user.name} • ${isAdmin ? 'Administrator' : 'Operator'}`"
                        >
                            <div class="w-8 h-8 rounded-xl bg-[#1D1D1F] text-[#1D1D1F] flex items-center justify-center font-mono font-bold text-xs shadow-xs">
                                {{ (user.name || 'U').slice(0, 2).toUpperCase() }}
                            </div>
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-600 border-2 border-white"></span>
                        </div>

                        <!-- User Meta (Shown when Expanded) -->
                        <div v-if="!sidebarCollapsed" class="min-w-0 flex-1 px-1">
                            <div class="font-bold text-xs text-[#1D1D1F] truncate leading-tight">{{ user.name }}</div>
                            <div class="text-[10px] font-mono text-[#6E6E73] uppercase tracking-wider truncate">
                                {{ isAdmin ? 'Admin' : 'Operator' }}
                            </div>
                        </div>

                        <!-- Minimalist Logout Button -->
                        <button
                            @click="logout"
                            class="w-8 h-8 rounded-xl text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer shrink-0"
                            title="Keluar dari Akun"
                            aria-label="Keluar dari Akun"
                        >
                            <i class="bi bi-box-arrow-right text-sm"></i>
                        </button>
                    </div>
                </div>
            </aside>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Mobile Floating Pill Header (Clean Minimalist Solid, < 1024px) -->
                <div class="lg:hidden sticky top-2.5 z-30 px-3 mb-2">
                    <header
                        class="rounded-full bg-white border border-slate-200/80 shadow-sm px-3 py-1.5 flex items-center justify-between text-[#1D1D1F]"
                    >
                        <button
                            @click="sidebarOpen = true"
                            class="w-10 h-10 rounded-full border border-slate-200/80 bg-white text-[#1D1D1F] flex items-center justify-center cursor-pointer shadow-2xs hover:bg-[#1D1D1F] hover:text-[#1D1D1F] transition"
                            aria-label="Buka Menu Navigasi"
                        >
                            <i class="bi bi-list text-xl"></i>
                        </button>
                        <DelixieLogo size-class="w-6 h-6" wordmark-class="font-extrabold text-base text-[#1D1D1F]" />
                        <div class="flex items-center gap-1.5">
                            <NotificationBell />
                            <button
                                @click="logout"
                                class="w-10 h-10 rounded-full text-rose-700 hover:bg-rose-50 flex items-center justify-center cursor-pointer transition"
                                aria-label="Keluar dari Akun"
                            >
                                <i class="bi bi-box-arrow-right text-base"></i>
                            </button>
                        </div>
                    </header>
                </div>

                <!-- Page Content Body -->
                <main class="flex-1 p-4 lg:p-6 max-w-7xl mx-auto w-full">
                    <SkeletonLoader v-if="isNavigating" :variant="navSkeletonVariant" />
                    <slot v-else />
                </main>
            </div>
        </div>

        <!-- Interactive Logistics AI Copilot (Draggable) -->
        <DraggableAiCopilot />
    </div>
</template>
