<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const url = computed(() => page.url);
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');

defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
});

const isCurrent = (path) => {
    if (path === '/dashboard') return url.value === '/dashboard' || url.value.startsWith('/dashboard?');
    return url.value.startsWith(path);
};
</script>

<template>
    <aside
        class="w-64 shrink-0 rounded-3xl bg-white/[0.05] backdrop-blur-2xl border border-white/10 shadow-2xl p-4 flex flex-col justify-between text-slate-300 font-sans transition-all duration-300"
    >
        <!-- Top: Brand & Workspace -->
        <div class="space-y-6">
            <div class="flex items-center gap-3 px-2 pt-1">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-cyan-500 to-sky-400 text-slate-950 flex items-center justify-center font-black font-mono shadow-[0_0_18px_#06b6d4] text-base">
                    &lt;CT&gt;
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-extrabold text-white tracking-tight leading-tight truncate">
                        CargoTrace Admin
                    </div>
                    <div class="text-[10px] text-cyan-400 font-mono tracking-wider uppercase font-semibold">
                        Control Center
                    </div>
                </div>
            </div>

            <!-- Navigation Sections -->
            <nav class="space-y-5 text-xs font-medium">
                <!-- Section: DASHBOARD -->
                <div>
                    <div class="px-3 pb-2 text-[10px] font-mono tracking-widest text-slate-400 uppercase font-bold">
                        Dashboard
                    </div>
                    <div class="space-y-1">
                        <Link
                            href="/dashboard"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/dashboard')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-grid-fill text-sm"></i>
                                <span>Overview</span>
                            </div>
                        </Link>
                        <Link
                            href="/documents"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/documents')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-file-earmark-text text-sm"></i>
                                <span>Reports &amp; e-B/L</span>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Section: LOGISTICS -->
                <div>
                    <div class="px-3 pb-2 text-[10px] font-mono tracking-widest text-slate-400 uppercase font-bold">
                        Logistics
                    </div>
                    <div class="space-y-1">
                        <Link
                            href="/shipments"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/shipments')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-box-seam text-sm"></i>
                                <span>Shipments</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold"
                                :class="isCurrent('/shipments') ? 'bg-slate-950/30 text-slate-950' : 'bg-cyan-500/20 text-cyan-300'">
                                Active
                            </span>
                        </Link>
                        <Link
                            href="/carriers"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/carriers')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-truck text-sm"></i>
                                <span>Carriers</span>
                            </div>
                        </Link>
                        <Link
                            href="/locations"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/locations')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-geo-alt text-sm"></i>
                                <span>Port Hubs</span>
                            </div>
                        </Link>
                        <Link
                            href="/calculator"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/calculator')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-calculator text-sm"></i>
                                <span>Tariff &amp; Carbon</span>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Section: SYSTEM -->
                <div v-if="isAdmin">
                    <div class="px-3 pb-2 text-[10px] font-mono tracking-widest text-slate-400 uppercase font-bold">
                        System
                    </div>
                    <div class="space-y-1">
                        <Link
                            href="/audit-logs"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/audit-logs')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-clock-history text-sm"></i>
                                <span>Audit Trail</span>
                            </div>
                        </Link>
                        <Link
                            href="/users"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl transition duration-150"
                            :class="isCurrent('/users')
                                ? 'bg-cyan-500 text-slate-950 font-bold shadow-[0_0_18px_rgba(6,182,212,0.6)]'
                                : 'text-slate-300 hover:bg-white/[0.08] hover:text-white'"
                        >
                            <div class="flex items-center gap-3">
                                <i class="bi bi-shield-lock text-sm"></i>
                                <span>Users &amp; RBAC</span>
                            </div>
                        </Link>
                    </div>
                </div>
            </nav>
        </div>

        <!-- Bottom: Active Fleet Quota Card -->
        <div class="mt-6 pt-4 border-t border-white/10 px-2 space-y-2 text-[11px]">
            <div class="flex items-center justify-between text-slate-300 font-mono">
                <span class="font-bold text-white">Fleet Corridors</span>
                <span class="text-cyan-400 font-bold">10 of 15 Active</span>
            </div>
            <div class="w-full bg-slate-800/80 h-1.5 rounded-full overflow-hidden">
                <div class="bg-gradient-to-r from-cyan-500 to-sky-400 h-full w-2/3 rounded-full"></div>
            </div>
        </div>
    </aside>
</template>
