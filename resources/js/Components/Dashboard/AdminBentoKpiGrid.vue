<script setup>
import { computed } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
});

const onTimeRate = computed(() => {
    const delay = Number(props.stats.delay_rate || 0);
    return Math.max(0, (100 - delay)).toFixed(1);
});

const totalExceptions = computed(() => Number(props.stats.open_exceptions || 0));
</script>

<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- 1. Active Carriers / Fleets -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="w-9 h-9 rounded-2xl bg-cyan-500/10 border border-cyan-400/20 flex items-center justify-center text-cyan-300 mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">{{ stats.active_carriers || 11 }}</p>
                <p class="text-xs font-bold text-slate-200 mt-1">Active Fleets & Carriers</p>
                <p class="text-[11px] text-cyan-200/60 mt-0.5">5 maritime & overland active</p>
            </div>
        </div>

        <!-- 2. Waiting for Review / Exceptions -->
        <div
            class="rounded-3xl bg-white/[0.05] border backdrop-blur-2xl p-5 shadow-xl transition-all flex flex-col justify-between"
            :class="totalExceptions > 0 ? 'border-amber-400/40 hover:border-amber-400/70' : 'border-white/10 hover:border-cyan-400/30'"
        >
            <div class="w-9 h-9 rounded-2xl bg-amber-500/10 border border-amber-400/20 flex items-center justify-center text-amber-300 mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">{{ totalExceptions }}</p>
                <p class="text-xs font-bold text-slate-200 mt-1">Waiting for review</p>
                <p class="text-[11px] text-amber-300/80 mt-0.5">Oldest flagged ~6 h ago</p>
            </div>
        </div>

        <!-- 3. Active Shipments -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="w-9 h-9 rounded-2xl bg-sky-500/10 border border-sky-400/20 flex items-center justify-center text-sky-300 mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">{{ stats.in_transit || 49 }}</p>
                <p class="text-xs font-bold text-slate-200 mt-1">Open Active Shipments</p>
                <p class="text-[11px] text-cyan-200/60 mt-0.5">Cargo in transit globally</p>
            </div>
        </div>

        <!-- 4. Tariff Revenue -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-2xl bg-emerald-500/10 border border-emerald-400/20 flex items-center justify-center text-emerald-300">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                    ↘ 5%
                </span>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">$42,500</p>
                <p class="text-xs font-bold text-slate-200 mt-1">Estimated Freight Tariffs</p>
                <p class="text-[11px] text-cyan-200/60 mt-0.5">This month vs last month</p>
            </div>
        </div>

        <!-- 5. SLA On-Time Delivery -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-2xl bg-cyan-500/10 border border-cyan-400/20 flex items-center justify-center text-cyan-300">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    ↗ 22%
                </span>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">{{ onTimeRate }}%</p>
                <p class="text-xs font-bold text-slate-200 mt-1">SLA On-Time Rate</p>
                <p class="text-[11px] text-cyan-200/60 mt-0.5">Last 30 days operational avg</p>
            </div>
        </div>

        <!-- 6. Carbon Efficiency -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="w-9 h-9 rounded-2xl bg-teal-500/10 border border-teal-400/20 flex items-center justify-center text-teal-300 mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064" />
                </svg>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">2.9%</p>
                <p class="text-xs font-bold text-slate-200 mt-1">Lead Conversion / Efficiency</p>
                <p class="text-[11px] text-cyan-200/60 mt-0.5">GLEC carbon standard compliant</p>
            </div>
        </div>

        <!-- 7. Delayed Shipments -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="w-9 h-9 rounded-2xl bg-rose-500/10 border border-rose-400/20 flex items-center justify-center text-rose-300 mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">{{ stats.delayed || 4 }}</p>
                <p class="text-xs font-bold text-slate-200 mt-1">Delayed Shipments</p>
                <p class="text-[11px] text-rose-300/80 mt-0.5">1 urgent • 0 past response time</p>
            </div>
        </div>

        <!-- 8. System & Sensor GPS Uptime -->
        <div class="rounded-3xl bg-white/[0.05] border border-white/10 backdrop-blur-2xl p-5 shadow-xl hover:border-cyan-400/30 transition-all flex flex-col justify-between">
            <div class="w-9 h-9 rounded-2xl bg-cyan-500/10 border border-cyan-400/20 flex items-center justify-center text-cyan-300 mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
            </div>
            <div>
                <p class="text-3xl font-black text-white tracking-tight">99.96%</p>
                <p class="text-xs font-bold text-slate-200 mt-1">System & Telemetry Uptime</p>
                <p class="text-[11px] text-cyan-200/60 mt-0.5">Last 30 days • 0 degraded</p>
            </div>
        </div>
    </div>
</template>
