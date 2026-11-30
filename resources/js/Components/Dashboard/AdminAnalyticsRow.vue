<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const activeTimeframe = ref('6m');

const monthlyBars = [
    { month: 'Jul', value: '$38,200', heightPercent: 54, active: false },
    { month: 'Aug', value: '$35,400', heightPercent: 50, active: false },
    { month: 'Sep', value: '$48,900', heightPercent: 68, active: false },
    { month: 'Oct', value: '$43,100', heightPercent: 60, active: false },
    { month: 'Nov', value: '$56,800', heightPercent: 80, active: false },
    { month: 'Dec', value: '$42,500', heightPercent: 62, active: true },
];

const fleetModes = [
    { label: 'LAND (Trucking)', value: '$109.3K', count: '42 trucks', color: '#10b981', dotClass: 'bg-emerald-400' },
    { label: 'SEA (Maritime)', value: '$48.1K', count: '18 vessels', color: '#06b6d4', dotClass: 'bg-cyan-400' },
    { label: 'AIR (Air Freight)', value: '$26.4K', count: '6 flights', color: '#f97316', dotClass: 'bg-orange-400' },
    { label: 'RAIL (Intermodal)', value: '$52.9K', count: '12 trains', color: '#38bdf8', dotClass: 'bg-sky-400' },
];
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <!-- Left Column: Freight Volume & Tariffs Bar Chart -->
        <div class="lg:col-span-8 rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl flex flex-col justify-between">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-white tracking-wide">Freight Volume & Tariffs</h2>
                        <p class="text-xs text-cyan-200/60 mt-0.5">$236,700 aggregate tariffs across 37 routes in last 6 months</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Timeframe selector -->
                        <div class="inline-flex p-1 rounded-full bg-slate-900/60 border border-white/10 text-[11px] font-semibold text-slate-400">
                            <button
                                type="button"
                                @click="activeTimeframe = '3m'"
                                :class="activeTimeframe === '3m' ? 'bg-cyan-500/20 text-cyan-300 shadow-sm' : 'hover:text-slate-200'"
                                class="px-2.5 py-1 rounded-full transition-all"
                            >
                                3 months
                            </button>
                            <button
                                type="button"
                                @click="activeTimeframe = '6m'"
                                :class="activeTimeframe === '6m' ? 'bg-slate-800 text-white shadow-sm' : 'hover:text-slate-200'"
                                class="px-2.5 py-1 rounded-full transition-all"
                            >
                                6 months
                            </button>
                            <button
                                type="button"
                                @click="activeTimeframe = '8m'"
                                :class="activeTimeframe === '8m' ? 'bg-cyan-500/20 text-cyan-300 shadow-sm' : 'hover:text-slate-200'"
                                class="px-2.5 py-1 rounded-full transition-all"
                            >
                                8 months
                            </button>
                        </div>

                        <Link
                            href="/shipments/create"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold text-white bg-slate-900/80 hover:bg-slate-800 border border-white/10 transition-all shadow-sm"
                        >
                            <span>+ Record a deal</span>
                        </Link>
                    </div>
                </div>

                <!-- Custom SVG Bar Chart -->
                <div class="relative h-44 sm:h-52 w-full mt-6 flex items-end justify-between gap-2 sm:gap-4 px-2 sm:px-6 pb-6 border-b border-white/10">
                    <!-- Left Y-Axis Guides -->
                    <div class="absolute left-0 top-0 bottom-6 flex flex-col justify-between text-[10px] font-mono text-cyan-200/40 select-none">
                        <span>$60K</span>
                        <span>$40K</span>
                        <span>$20K</span>
                        <span>0</span>
                    </div>

                    <!-- Bars -->
                    <div
                        v-for="(item, idx) in monthlyBars"
                        :key="idx"
                        class="flex-1 flex flex-col items-center h-full justify-end group relative pl-5 sm:pl-6"
                    >
                        <!-- Active Month Callout Pill (for Dec) -->
                        <div
                            v-if="item.active"
                            class="absolute -top-6 px-2 py-0.5 rounded-full bg-slate-900 border border-cyan-400/40 text-[10px] font-bold text-cyan-300 shadow-[0_0_12px_rgba(34,211,238,0.3)] whitespace-nowrap animate-pulse"
                        >
                            {{ item.value }}
                        </div>

                        <!-- Bar Pillar -->
                        <div
                            class="w-8 sm:w-12 rounded-t-xl transition-all duration-500 cursor-pointer"
                            :style="{ height: `${item.heightPercent}%` }"
                            :class="item.active
                                ? 'bg-gradient-to-t from-cyan-600 to-cyan-400 shadow-[0_0_20px_rgba(6,182,212,0.45)]'
                                : 'bg-cyan-500/25 hover:bg-cyan-500/40 border-t border-cyan-300/30'"
                        ></div>

                        <!-- Month label -->
                        <span
                            class="text-[11px] font-medium mt-2"
                            :class="item.active ? 'text-cyan-300 font-bold' : 'text-slate-400'"
                        >
                            {{ item.month }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Transport Mode Fleet Allocation Donut -->
        <div class="lg:col-span-4 rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-6 shadow-xl flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-white tracking-wide">Fleet by Transport Mode</h2>
                <p class="text-xs text-cyan-200/60 mt-0.5">Last 6 months. Operational carrier split.</p>

                <!-- SVG Donut Chart -->
                <div class="relative w-40 h-40 mx-auto my-4 flex items-center justify-center">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
                        <!-- Background track -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="rgba(255,255,255,0.05)" stroke-width="12" />
                        <!-- Green arc (Land 46%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#10b981" stroke-width="12" stroke-dasharray="110 240" stroke-dashoffset="0" />
                        <!-- Cyan arc (Sea 22%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#06b6d4" stroke-width="12" stroke-dasharray="53 240" stroke-dashoffset="-114" />
                        <!-- Sky arc (Rail 20%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#38bdf8" stroke-width="12" stroke-dasharray="48 240" stroke-dashoffset="-170" />
                        <!-- Orange arc (Air 12%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#f97316" stroke-width="12" stroke-dasharray="29 240" stroke-dashoffset="-220" />
                    </svg>

                    <!-- Center bold metric -->
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-lg font-black text-white tracking-tight">$236.7K</span>
                        <span class="text-[9px] uppercase tracking-wider text-cyan-200/60 font-semibold">Tariffs</span>
                    </div>
                </div>
            </div>

            <!-- Legend Grid -->
            <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-white/10 text-xs">
                <div v-for="(mode, idx) in fleetModes" :key="idx" class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full shrink-0" :class="mode.dotClass"></span>
                    <div class="truncate">
                        <p class="text-[11px] text-slate-300 font-medium truncate">{{ mode.label }}</p>
                        <p class="text-[10px] text-cyan-300 font-bold font-mono">{{ mode.value }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
