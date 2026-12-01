<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import gsap from 'gsap';
import { useStaggerEntrance } from '@/Composables/useGsapMotion';

const rowRef = ref(null);
useStaggerEntrance(rowRef, '.analytics-card', { y: 12, stagger: 0.08, duration: 0.44 });

let chartCtx = null;
onMounted(() => {
    if (!rowRef.value || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    chartCtx = gsap.context(() => {
        gsap.from('.chart-bar', {
            scaleY: 0,
            transformOrigin: 'bottom center',
            duration: 0.55,
            stagger: 0.05,
            ease: 'power3.out',
            clearProps: 'transform',
        });
        gsap.from('.donut-arc', {
            opacity: 0,
            scale: 0.92,
            transformOrigin: '50% 50%',
            duration: 0.55,
            stagger: 0.06,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
        });
    }, rowRef.value);
});
onUnmounted(() => chartCtx?.revert());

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
    <div ref="rowRef" class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <!-- Left: Status Distribution Bar Chart -->
        <div class="analytics-card lg:col-span-8 rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 flex flex-col justify-between text-[#F0F5F7]">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-[#F0F5F7]">Volume Kargo per Status</h2>
                        <p class="text-xs text-[#B8D0DE]/70 mt-0.5 tabular-nums">{{ totalShipments }} total pengiriman aktif</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="inline-flex p-1 rounded-xl bg-white/[0.04] border border-white/10 text-xs font-medium text-[#B8D0DE]">
                            <button
                                type="button"
                                @click="activeFilter = 'ALL'"
                                :class="activeFilter === 'ALL' ? 'bg-[#F43F5E] text-white' : 'hover:text-white'"
                                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                @click="activeFilter = 'TRANSIT'"
                                :class="activeFilter === 'TRANSIT' ? 'bg-white/15 text-white' : 'hover:text-white'"
                                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer"
                            >
                                Transit
                            </button>
                            <button
                                type="button"
                                @click="activeFilter = 'DELIVERED'"
                                :class="activeFilter === 'DELIVERED' ? 'bg-white/15 text-white' : 'hover:text-white'"
                                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer"
                            >
                                Selesai
                            </button>
                        </div>

                        <Link
                            href="/shipments/create"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium text-[#F0F5F7] bg-white/[0.05] hover:bg-white/[0.09] border border-white/10 transition-colors"
                        >
                            <i class="bi bi-plus-lg"></i>
                            <span>Dispatch</span>
                        </Link>
                    </div>
                </div>

                <!-- Custom Bar Chart -->
                <div class="relative h-44 sm:h-52 w-full mt-8 flex items-end justify-between gap-1.5 sm:gap-4 pl-7 sm:pl-9 pr-1 sm:pr-4 pb-6 border-b border-white/10">
                    <div class="absolute left-0 top-0 bottom-6 flex flex-col justify-between text-[10px] font-mono text-[#B8D0DE]/50 tabular-nums select-none">
                        <span>{{ maxCount }}</span>
                        <span>{{ Math.round(maxCount * 0.66) }}</span>
                        <span>{{ Math.round(maxCount * 0.33) }}</span>
                        <span>0</span>
                    </div>

                    <div
                        v-for="(item, idx) in statusBars"
                        :key="idx"
                        class="flex-1 min-w-0 flex flex-col items-center h-full justify-end group relative"
                    >
                        <div
                            v-if="item.active"
                            class="absolute -top-6 px-2 py-0.5 rounded-lg bg-[#101820]/90 border border-[#F43F5E]/60 text-[10px] font-mono font-medium text-[#F43F5E] whitespace-nowrap tabular-nums"
                        >
                            {{ item.count }} kargo
                        </div>

                        <div
                            class="chart-bar w-full max-w-[30px] sm:max-w-[48px] rounded-t-xl transition-colors"
                            :style="{ height: `${item.heightPercent}%` }"
                            :class="item.active
                                ? 'bg-[#F43F5E]'
                                : 'bg-white/15 hover:bg-white/25'"
                        ></div>

                        <span
                            class="text-[10px] sm:text-[11px] font-medium mt-2 truncate max-w-full"
                            :class="item.active ? 'text-[#F43F5E]' : 'text-[#B8D0DE]/70'"
                        >
                            {{ item.label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Carrier Allocation Donut Chart -->
        <div class="analytics-card lg:col-span-4 rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 flex flex-col justify-between text-[#F0F5F7]">
            <div>
                <h2 class="text-base font-semibold text-[#F0F5F7]">Alokasi Mitra Armada</h2>
                <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Proporsi volume per carrier</p>

                <div class="relative w-40 h-40 mx-auto my-4 flex items-center justify-center">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="rgba(255,255,255,0.08)" stroke-width="12" />
                        <circle class="donut-arc" cx="50" cy="50" r="38" fill="transparent" stroke="#F43F5E" stroke-width="12" stroke-dasharray="100 240" stroke-dashoffset="0" />
                        <circle class="donut-arc" cx="50" cy="50" r="38" fill="transparent" stroke="#10B981" stroke-width="12" stroke-dasharray="67 240" stroke-dashoffset="-104" />
                        <circle class="donut-arc" cx="50" cy="50" r="38" fill="transparent" stroke="#38BDF8" stroke-width="12" stroke-dasharray="43 240" stroke-dashoffset="-175" />
                        <circle class="donut-arc" cx="50" cy="50" r="38" fill="transparent" stroke="#F59E0B" stroke-width="12" stroke-dasharray="29 240" stroke-dashoffset="-222" />
                    </svg>

                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-xl font-semibold text-white font-mono tabular-nums">{{ totalShipments }}</span>
                        <span class="text-[10px] text-[#B8D0DE]/70">Total kargo</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-white/10 text-xs">
                <div v-for="(carrier, idx) in carrierLegend" :key="idx" class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full shrink-0" :class="carrier.dotClass"></span>
                    <div class="truncate">
                        <p class="text-[11px] text-[#F0F5F7] font-medium truncate">{{ carrier.name }}</p>
                        <p class="text-[11px] text-[#B8D0DE]/75 font-mono tabular-nums">{{ carrier.count }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
