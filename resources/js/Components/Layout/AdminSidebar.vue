<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const url = computed(() => page.url);
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');
const initials = computed(() => (user.value.name || 'User')
    .split(' ')
    .slice(0, 2)
    .map(part => part[0])
    .join('')
    .toUpperCase());

const props = defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
    mobileOpen: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'toggle-collapse']);

const closeMobile = () => emit('close');
const toggleCollapse = () => emit('toggle-collapse');

const isCurrent = (path) => {
    if (path === '/dashboard') return url.value === '/dashboard' || url.value.startsWith('/dashboard?');
    return url.value.startsWith(path);
};
</script>

<template>
    <!-- Mobile Backdrop -->
    <div
        v-if="mobileOpen"
        @click="closeMobile"
        class="fixed inset-0 z-40 bg-workspace-ink/60 lg:hidden"
        aria-hidden="true"
    ></div>

    <aside
        :class="[
            'app-glass delixie-scrollbar fixed top-[max(12px,env(safe-area-inset-top))] bottom-[max(12px,env(safe-area-inset-bottom))] left-3 z-50 w-72 max-w-[calc(100vw-1.5rem)] overflow-y-auto overscroll-contain lg:sticky lg:inset-auto lg:top-6 lg:h-[calc(100dvh-3rem)] lg:shrink-0 lg:self-start rounded-2xl p-4 flex flex-col justify-between text-workspace-ink font-sans motion-safe:transition-[transform,width] motion-safe:duration-200 ease-out',
            collapsed ? 'lg:w-[76px] lg:px-2.5' : 'lg:w-64',
            mobileOpen ? 'translate-x-0' : '-translate-x-[120%] lg:translate-x-0'
        ]"
    >
        <!-- Top: Brand & Navigation -->
        <div class="space-y-5">
            <!-- Brand Logo Header -->
            <div :class="['flex items-center justify-between gap-2 px-2 pt-1', collapsed ? 'lg:flex-col lg:items-center lg:gap-2 lg:px-0' : '']">
                <DelixieLogo
                    size-class="w-8 h-8 rounded-xl bg-workspace-action dark:bg-[#1E055E] dark:ring-1 dark:ring-[#966DFF]/40 p-1.5"
                    :wordmark-class="collapsed ? 'lg:hidden font-extrabold text-base tracking-tight text-workspace-ink' : 'font-extrabold text-base tracking-tight text-workspace-ink'"
                />
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="toggleCollapse"
                        :aria-expanded="!collapsed"
                        :aria-label="collapsed ? 'Perluas Sidebar' : 'Perkecil Sidebar'"
                        :title="collapsed ? 'Perluas Sidebar' : 'Perkecil Sidebar'"
                        class="hidden lg:flex size-7 rounded-lg bg-workspace-subtle/80 hover:bg-workspace-hover text-workspace-muted hover:text-workspace-ink items-center justify-center transition-colors cursor-pointer shrink-0"
                    >
                        <i :class="['bi text-xs', collapsed ? 'bi-chevron-right' : 'bi-chevron-left']" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        @click="closeMobile"
                        aria-label="Tutup Menu"
                        class="lg:hidden w-8 h-8 rounded-xl bg-workspace-subtle hover:bg-workspace-hover text-workspace-muted flex items-center justify-center cursor-pointer"
                    >
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Group 1: Dashboard -->
            <div class="space-y-1">
                <div :class="['text-[10px] font-mono font-bold uppercase tracking-wider text-workspace-muted/60 px-3 pb-1', collapsed ? 'lg:hidden' : '']">
                    Dashboard
                </div>

                <Link
                    href="/dashboard"
                    @click="closeMobile"
                    aria-label="Overview"
                    :title="collapsed ? 'Overview' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/dashboard')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Overview</span>
                </Link>

                <Link
                    href="/documents"
                    @click="closeMobile"
                    aria-label="Reports & e-B/L"
                    :title="collapsed ? 'Reports & e-B/L' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/documents')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Reports &amp; e-B/L</span>
                </Link>
            </div>

            <!-- Group 2: Logistics Operations -->
            <div class="space-y-1">
                <div v-if="collapsed" class="hidden lg:block mx-2 my-1.5 border-t border-workspace-line/70" aria-hidden="true"></div>
                <div :class="['text-[10px] font-mono font-bold uppercase tracking-wider text-workspace-muted/60 px-3 pb-1', collapsed ? 'lg:hidden' : '']">
                    Logistics
                </div>

                <Link
                    href="/shipments"
                    @click="closeMobile"
                    aria-label="Shipments"
                    :title="collapsed ? 'Shipments' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/shipments')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Shipments</span>
                </Link>

                <Link
                    href="/carriers"
                    @click="closeMobile"
                    aria-label="Carriers"
                    :title="collapsed ? 'Carriers' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/carriers')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Carriers</span>
                </Link>

                <Link
                    href="/locations"
                    @click="closeMobile"
                    aria-label="Port Hubs"
                    :title="collapsed ? 'Port Hubs' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/locations')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Port Hubs</span>
                </Link>

                <Link
                    href="/calculator"
                    @click="closeMobile"
                    aria-label="Tariff & Carbon"
                    :title="collapsed ? 'Tariff & Carbon' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/calculator')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Tariff &amp; Carbon</span>
                </Link>
            </div>

            <!-- Group 3: System & Audit -->
            <div class="space-y-1">
                <div v-if="collapsed" class="hidden lg:block mx-2 my-1.5 border-t border-workspace-line/70" aria-hidden="true"></div>
                <div :class="['text-[10px] font-mono font-bold uppercase tracking-wider text-workspace-muted/60 px-3 pb-1', collapsed ? 'lg:hidden' : '']">
                    System
                </div>

                <Link
                    href="/audit-logs"
                    @click="closeMobile"
                    aria-label="Audit Trail"
                    :title="collapsed ? 'Audit Trail' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/audit-logs')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Audit Trail</span>
                </Link>

                <Link
                    v-if="isAdmin"
                    href="/users"
                    @click="closeMobile"
                    aria-label="Users & RBAC"
                    :title="collapsed ? 'Users & RBAC' : undefined"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        collapsed ? 'lg:justify-center lg:px-0 lg:w-11 lg:h-10 lg:mx-auto' : '',
                        isCurrent('/users')
                            ? 'bg-workspace-action text-workspace-paper'
                            : 'text-workspace-ink/75 hover:bg-workspace-hover/40 hover:text-workspace-ink'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">Users &amp; RBAC</span>
                </Link>
            </div>
        </div>

        <!-- Bottom: Account controls for admin and operator -->
        <div class="pt-4 border-t border-workspace-muted/15 space-y-3">
            <div class="lg:hidden px-1"><LanguageToggle /></div>
            <div :class="['flex items-center gap-2 min-w-0', collapsed ? 'lg:flex-col lg:items-center lg:gap-2' : '']">
                <Link href="/account/settings" @click="closeMobile" :title="collapsed ? (user.name || 'Pengaturan Akun') : undefined" class="w-9 h-9 rounded-full bg-workspace-action text-workspace-paper font-semibold text-xs flex items-center justify-center font-mono shrink-0" aria-label="Pengaturan Akun">
                    {{ initials }}
                </Link>
                <Link href="/account/settings" @click="closeMobile" :class="['min-w-0 flex-1 leading-tight hover:opacity-80 transition-opacity', collapsed ? 'lg:hidden' : '']" aria-label="Profil dan Pengaturan Akun">
                    <span class="block text-xs font-extrabold text-workspace-ink truncate">{{ user.name || 'Pengguna' }}</span>
                    <span class="block text-[10px] text-workspace-action font-mono uppercase font-bold">{{ user.role || 'Operator' }}</span>
                </Link>
                <Link href="/account/settings" @click="closeMobile" aria-label="Pengaturan Akun" title="Pengaturan Akun" class="w-8 h-8 rounded-xl bg-workspace-subtle hover:bg-workspace-hover text-workspace-muted flex items-center justify-center transition-colors shrink-0">
                    <i class="bi bi-gear text-xs" aria-hidden="true"></i>
                </Link>
                <button type="button" @click="router.post('/logout')" aria-label="Keluar" title="Keluar" class="w-8 h-8 rounded-xl bg-workspace-subtle hover:bg-workspace-action/20 hover:text-workspace-action text-workspace-muted flex items-center justify-center transition cursor-pointer shrink-0">
                    <i class="bi bi-box-arrow-right text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </aside>
</template>
