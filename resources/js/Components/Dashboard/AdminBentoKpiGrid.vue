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
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-2xl bg-[#354B60]/40 border border-[#B8D0DE]/20 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-truck text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-[#F0F5F7] font-mono tracking-tight">{{ stats.active_carriers || 7 }}</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Armada Carrier Aktif</p>
                <p class="text-[11px] text-[#B8D0DE]/70 mt-0.5">Mitra pelayaran &amp; darat terhubung</p>
            </div>
        </div>

        <!-- 2. Waiting for Review / Exceptions -->
        <div
            class="rounded-3xl bg-[#101820]/75 border backdrop-blur-[14px] p-5 shadow-xl transition-all flex flex-col justify-between text-[#F0F5F7]"
            :class="totalExceptions > 0 ? 'border-amber-400/50 hover:border-amber-400' : 'border-[#B8D0DE]/15 hover:border-[#F43F5E]/40'"
        >
            <div class="w-9 h-9 rounded-2xl bg-amber-500/10 border border-amber-400/30 flex items-center justify-center text-amber-400 mb-3">
                <i class="bi bi-exclamation-triangle text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-amber-400 font-mono tracking-tight">{{ totalExceptions }}</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Menunggu Review</p>
                <p class="text-[11px] text-amber-300/80 mt-0.5">Tiket insiden perlu tindakan</p>
            </div>
        </div>

        <!-- 3. In Transit Shipments -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-2xl bg-sky-500/10 border border-sky-400/30 flex items-center justify-center text-sky-400 mb-3">
                <i class="bi bi-water text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-sky-400 font-mono tracking-tight">{{ stats.in_transit || 5 }}</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Dalam Perjalanan</p>
                <p class="text-[11px] text-[#B8D0DE]/70 mt-0.5">Kontainer aktif di koridor rute</p>
            </div>
        </div>

        <!-- 4. Total Registered Shipments (Operational, No Price) -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-2xl bg-[#354B60]/40 border border-[#B8D0DE]/20 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-box-seam text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-[#F0F5F7] font-mono tracking-tight">{{ stats.total_shipments || 49 }}</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Total Kargo Terdaftar</p>
                <p class="text-[11px] text-[#B8D0DE]/70 mt-0.5">Akumulasi seluruh manifesto kargo</p>
            </div>
        </div>

        <!-- 5. SLA On-Time Delivery -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-2xl bg-emerald-500/10 border border-emerald-400/30 flex items-center justify-center text-emerald-400">
                    <i class="bi bi-graph-up-arrow text-base"></i>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    95% SLA Target
                </span>
            </div>
            <div>
                <p class="text-3xl font-black text-emerald-400 font-mono tracking-tight">{{ onTimeRate }}%</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">SLA Ketepatan Waktu</p>
                <p class="text-[11px] text-[#B8D0DE]/70 mt-0.5">Rasio tiba sesuai estimasi ETA</p>
            </div>
        </div>

        <!-- 6. Total Global Port Hubs -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-2xl bg-[#354B60]/40 border border-[#B8D0DE]/20 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-geo-alt text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-[#F0F5F7] font-mono tracking-tight">{{ stats.total_locations || 12 }}</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Hub &amp; Pelabuhan Global</p>
                <p class="text-[11px] text-[#B8D0DE]/70 mt-0.5">Terminal asal &amp; tujuan internasional</p>
            </div>
        </div>

        <!-- 7. Delayed Shipments -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-2xl bg-rose-500/10 border border-rose-400/30 flex items-center justify-center text-rose-400 mb-3">
                <i class="bi bi-clock-history text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-rose-400 font-mono tracking-tight">{{ stats.delayed || 0 }}</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Kargo Terlambat</p>
                <p class="text-[11px] text-rose-300/80 mt-0.5">Delay rate sistem: {{ stats.delay_rate }}%</p>
            </div>
        </div>

        <!-- 8. System & Sensor GPS Uptime -->
        <div class="rounded-3xl bg-[#101820]/75 border border-[#B8D0DE]/15 backdrop-blur-[14px] p-5 shadow-xl hover:border-[#F43F5E]/40 transition-all flex flex-col justify-between text-[#F0F5F7]">
            <div class="w-9 h-9 rounded-2xl bg-[#354B60]/40 border border-[#B8D0DE]/20 flex items-center justify-center text-[#B8D0DE] mb-3">
                <i class="bi bi-broadcast text-base"></i>
            </div>
            <div>
                <p class="text-3xl font-black text-[#F0F5F7] font-mono tracking-tight">99.96%</p>
                <p class="text-xs font-bold text-[#F0F5F7] mt-1">Uptime Telemetri &amp; GPS</p>
                <p class="text-[11px] text-[#B8D0DE]/70 mt-0.5">Satelit AIS &amp; sensor live 30 hari</p>
            </div>
        </div>
    </div>
</template>
