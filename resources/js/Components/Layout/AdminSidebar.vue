<script setup>
import { computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';

const page = usePage();
const url = computed(() => page.url);
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');

defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
    mobileOpen: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

const closeMobile = () => emit('close');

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
        class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs lg:hidden"
        aria-hidden="true"
    ></div>

    <aside
        :class="[
            'app-glass fixed top-[max(12px,env(safe-area-inset-top))] bottom-[max(12px,env(safe-area-inset-bottom))] left-3 z-50 w-72 max-w-[calc(100vw-1.5rem)] overflow-y-auto lg:static lg:inset-auto lg:w-64 lg:shrink-0 lg:overflow-visible rounded-2xl p-4 flex flex-col justify-between text-[#F0F5F7] font-sans motion-safe:transition-transform motion-safe:duration-300 ease-out',
            mobileOpen ? 'translate-x-0' : '-translate-x-[120%] lg:translate-x-0'
        ]"
    >
        <!-- Top: Brand & Navigation -->
        <div class="space-y-6">
            <!-- Brand Logo Header -->
            <div class="flex items-center justify-between gap-3 px-2 pt-1">
                <DelixieLogo size-class="w-9 h-9" wordmark-class="font-extrabold text-base tracking-tight text-[#F0F5F7]" />
                <button
                    type="button"
                    @click="closeMobile"
                    aria-label="Tutup Menu"
                    class="lg:hidden w-8 h-8 rounded-xl bg-white/5 hover:bg-white/10 text-[#B8D0DE] flex items-center justify-center cursor-pointer"
                >
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <!-- Group 1: Dashboard -->
            <div class="space-y-1">
                <div class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#B8D0DE]/60 px-3 pb-1">
                    Dashboard
                </div>

                <Link
                    href="/dashboard"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/dashboard')
                            ? 'bg-[#F43F5E] text-white'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Overview</span>
                </Link>

                <Link
                    href="/documents"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/documents')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Reports &amp; e-B/L</span>
                </Link>
            </div>

            <!-- Group 2: Logistics Operations -->
            <div class="space-y-1">
                <div class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#B8D0DE]/60 px-3 pb-1">
                    Logistics
                </div>

                <Link
                    href="/shipments"
                    @click="closeMobile"
                    :class="[
                        'flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/shipments')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Shipments</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-[#F43F5E]/20 text-[#F43F5E] border border-[#F43F5E]/30">
                        Active
                    </span>
                </Link>

                <Link
                    href="/carriers"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/carriers')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>Carriers</span>
                </Link>

                <Link
                    href="/locations"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/locations')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Port Hubs</span>
                </Link>

                <Link
                    href="/calculator"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/calculator')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Tariff &amp; Carbon</span>
                </Link>
            </div>

            <!-- Group 3: System & Audit -->
            <div class="space-y-1">
                <div class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#B8D0DE]/60 px-3 pb-1">
                    System
                </div>

                <Link
                    href="/audit-logs"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/audit-logs')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Audit Trail</span>
                </Link>

                <Link
                    v-if="isAdmin"
                    href="/users"
                    @click="closeMobile"
                    :class="[
                        'flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all duration-200',
                        isCurrent('/users')
                            ? 'bg-[#F43F5E] text-white shadow-[0_0_18px_rgba(244,63,94,0.45)]'
                            : 'text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7]'
                    ]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>Users &amp; RBAC</span>
                </Link>
            </div>
        </div>

        <!-- Bottom: Account access -->
        <div class="pt-4 border-t border-[#B8D0DE]/15">
            <div class="lg:hidden px-3.5 pb-3"><LanguageToggle /></div>
            <Link href="/account/settings" @click="closeMobile" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold text-[#F0F5F7]/75 hover:bg-[#354B60]/40 hover:text-[#F0F5F7] transition-colors">
                <i class="bi bi-gear w-4 text-center"></i>
                <span>Pengaturan Akun</span>
            </Link>
            <button type="button" @click="router.post('/logout')" class="lg:hidden flex items-center gap-3 w-full px-3.5 py-2.5 rounded-2xl text-xs font-semibold text-[#F0F5F7]/75 hover:bg-[#354B60]/40 cursor-pointer">
                <i class="bi bi-box-arrow-right w-4 text-center"></i><span>Keluar</span>
            </button>
        </div>
    </aside>
</template>
