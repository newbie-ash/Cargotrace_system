<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    statusDistribution: {
        type: Object,
        default: () => ({
            CREATED: 3,
            BOOKED: 5,
            PICKED_UP: 7,
            IN_TRANSIT: 12,
            DELIVERED: 38,
            CANCELLED: 2,
        }),
    },
    carrierDistribution: {
        type: Object,
        default: () => ({}),
    },
});

const activeFilter = ref('ALL');

const statusLabels = [
    { key: 'CREATED', label: 'Created', color: '#B8D0DE', active: false },
    { key: 'BOOKED', label: 'Booked', color: '#F43F5E', active: false },
    { key: 'PICKED_UP', label: 'Picked', color: '#E11D48', active: false },
    { key: 'IN_TRANSIT', label: 'Transit', color: '#F43F5E', active: true },
    { key: 'DELIVERED', label: 'Delivered', color: '#10B981', active: false },
    { key: 'CANCELLED', label: 'Cancelled', color: '#94A3B8', active: false },
];

const totalShipments = computed(() => {
    return Object.values(props.statusDistribution || {}).reduce((acc, v) => acc + (Number(v) || 0), 0) || 49;
});

const maxCount = computed(() => {
    const vals = Object.values(props.statusDistribution || {}).map(v => Number(v) || 0);
    return Math.max(...vals, 1);
});

const statusBars = computed(() => {
    const max = maxCount.value;
    return statusLabels.map((item) => {
        const count = Number(props.statusDistribution?.[item.key] || 0);
        const heightPercent = Math.max(15, Math.round((count / max) * 85));
        return {
            ...item,
            count,
            heightPercent,
        };
    });
});

const carrierLegend = computed(() => {
    const entries = Object.entries(props.carrierDistribution || {});
    if (entries.length > 0) {
        const colors = ['#F43F5E', '#10B981', '#38BDF8', '#F59E0B'];
        const dotClasses = ['bg-[#F43F5E]', 'bg-emerald-400', 'bg-sky-400', 'bg-amber-400'];
        return entries.slice(0, 4).map(([name, count], idx) => ({
            name,
            count: `${count} Kargo`,
            color: colors[idx % colors.length],
            dotClass: dotClasses[idx % dotClasses.length],
        }));
    }
    return [
        { name: 'Maersk Line', count: '18 Kargo', dotClass: 'bg-[#F43F5E]' },
        { name: 'CMA CGM', count: '14 Kargo', dotClass: 'bg-emerald-400' },
        { name: 'Hapag-Lloyd', count: '10 Kargo', dotClass: 'bg-sky-400' },
        { name: 'COSCO Shipping', count: '7 Kargo', dotClass: 'bg-amber-400' },
    ];
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <!-- Left: Status Distribution Bar Chart (No Price, Real Logistics Volume) -->
        <div class="lg:col-span-8 rounded-3xl bg-[#101820]/75 backdrop-blur-[14px] border border-[#B8D0DE]/15 p-6 shadow-xl flex flex-col justify-between text-[#F0F5F7]">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-[#F0F5F7] tracking-wide">Volume Kargo per Status</h2>
                        <p class="text-xs text-[#B8D0DE]/70 mt-0.5">{{ totalShipments }} total pengiriman aktif dalam manifesto logistik</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Filter selector -->
                        <div class="inline-flex p-1 rounded-full bg-[#101820] border border-[#B8D0DE]/20 text-[11px] font-semibold text-[#B8D0DE]">
                            <button
                                type="button"
                                @click="activeFilter = 'ALL'"
                                :class="activeFilter === 'ALL' ? 'bg-[#F43F5E] text-white shadow-xs' : 'hover:text-[#F0F5F7]'"
                                class="px-2.5 py-1 rounded-full transition-all"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                @click="activeFilter = 'TRANSIT'"
                                :class="activeFilter === 'TRANSIT' ? 'bg-[#354B60] text-white shadow-xs' : 'hover:text-[#F0F5F7]'"
                                class="px-2.5 py-1 rounded-full transition-all"
                            >
                                In Transit
                            </button>
                            <button
                                type="button"
                                @click="activeFilter = 'DELIVERED'"
                                :class="activeFilter === 'DELIVERED' ? 'bg-[#354B60] text-white shadow-xs' : 'hover:text-[#F0F5F7]'"
                                class="px-2.5 py-1 rounded-full transition-all"
                            >
                                Selesai
                            </button>
                        </div>

                        <Link
                            href="/shipments/create"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold text-white bg-[#354B60]/60 hover:bg-[#354B60] border border-[#B8D0DE]/20 transition-all shadow-xs"
                        >
                            <i class="bi bi-plus-lg text-xs"></i>
                            <span>+ Dispatch</span>
                        </Link>
                    </div>
                </div>

                <!-- Custom SVG Bar Chart -->
                <div class="relative h-44 sm:h-52 w-full mt-8 flex items-end justify-between gap-1.5 sm:gap-4 pl-7 sm:pl-9 pr-1 sm:pr-4 pb-6 border-b border-[#B8D0DE]/15">
                    <!-- Left Y-Axis Guides (Operational Volume Units) -->
                    <div class="absolute left-0 top-0 bottom-6 flex flex-col justify-between text-[10px] font-mono text-[#B8D0DE]/50 select-none">
                        <span>{{ maxCount }}</span>
                        <span>{{ Math.round(maxCount * 0.66) }}</span>
                        <span>{{ Math.round(maxCount * 0.33) }}</span>
                        <span>0</span>
                    </div>

                    <!-- Bars for Each Shipment Status -->
                    <div
                        v-for="(item, idx) in statusBars"
                        :key="idx"
                        class="flex-1 min-w-0 flex flex-col items-center h-full justify-end group relative"
                    >
                        <!-- Active Callout Pill -->
                        <div
                            v-if="item.active"
                            class="absolute -top-6 px-2 py-0.5 rounded-full bg-[#101820] border border-[#F43F5E] text-[9px] sm:text-[10px] font-bold text-[#F43F5E] shadow-[0_0_12px_rgba(244,63,94,0.4)] whitespace-nowrap animate-pulse"
                        >
                            {{ item.count }} Kargo
                        </div>

                        <!-- Bar Pillar -->
                        <div
                            class="w-full max-w-[30px] sm:max-w-[48px] rounded-t-xl transition-all duration-500 cursor-pointer"
                            :style="{ height: `${item.heightPercent}%` }"
                            :class="item.active
                                ? 'bg-gradient-to-t from-[#E11D48] to-[#F43F5E] shadow-[0_0_18px_rgba(244,63,94,0.5)]'
                                : 'bg-[#354B60]/50 hover:bg-[#354B60]/80 border-t border-[#B8D0DE]/25'"
                        ></div>

                        <!-- Status Label -->
                        <span
                            class="text-[10px] sm:text-[11px] font-medium mt-2 truncate max-w-full"
                            :class="item.active ? 'text-[#F43F5E] font-bold' : 'text-[#B8D0DE]/70'"
                        >
                            {{ item.label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Carrier Allocation Donut Chart -->
        <div class="lg:col-span-4 rounded-3xl bg-[#101820]/75 backdrop-blur-[14px] border border-[#B8D0DE]/15 p-6 shadow-xl flex flex-col justify-between text-[#F0F5F7]">
            <div>
                <h2 class="text-base font-bold text-[#F0F5F7] tracking-wide">Alokasi Mitra Armada</h2>
                <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Proporsi volume muatan per carrier rekanan</p>

                <!-- SVG Donut Chart -->
                <div class="relative w-40 h-40 mx-auto my-4 flex items-center justify-center">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="rgba(184,208,222,0.1)" stroke-width="12" />
                        <!-- Rose arc (Maersk 42%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#F43F5E" stroke-width="12" stroke-dasharray="100 240" stroke-dashoffset="0" />
                        <!-- Emerald arc (CMA CGM 28%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#10B981" stroke-width="12" stroke-dasharray="67 240" stroke-dashoffset="-104" />
                        <!-- Sky arc (Hapag 18%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#38BDF8" stroke-width="12" stroke-dasharray="43 240" stroke-dashoffset="-175" />
                        <!-- Amber arc (Cosco 12%) -->
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="#F59E0B" stroke-width="12" stroke-dasharray="29 240" stroke-dashoffset="-222" />
                    </svg>

                    <!-- Center Operational Metric -->
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-xl font-black text-white font-mono tracking-tight">{{ totalShipments }}</span>
                        <span class="text-[9px] uppercase tracking-wider text-[#B8D0DE]/70 font-bold">Total Kargo</span>
                    </div>
                </div>
            </div>

            <!-- Legend Grid -->
            <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-[#B8D0DE]/15 text-xs">
                <div v-for="(carrier, idx) in carrierLegend" :key="idx" class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full shrink-0" :class="carrier.dotClass"></span>
                    <div class="truncate">
                        <p class="text-[11px] text-[#F0F5F7] font-medium truncate">{{ carrier.name }}</p>
                        <p class="text-[10px] text-[#B8D0DE] font-bold font-mono">{{ carrier.count }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
