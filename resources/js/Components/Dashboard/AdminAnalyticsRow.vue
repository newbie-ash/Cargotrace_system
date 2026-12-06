<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import gsap from 'gsap';
import { motion } from 'motion-v';
import { dashboardCardMotion } from '@/Utils/motionPresets';

const rowRef = ref(null);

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
        default: () => ({}),
    },
    carrierDistribution: {
        type: Object,
        default: () => ({}),
    },
});

const statusLabels = [
    { key: 'CREATED', label: 'Created', active: false },
    { key: 'BOOKED', label: 'Booked', active: false },
    { key: 'PICKED_UP', label: 'Picked', active: false },
    { key: 'IN_TRANSIT', label: 'Transit', active: true },
    { key: 'DELIVERED', label: 'Delivered', active: false },
    { key: 'CANCELLED', label: 'Cancelled', active: false },
];

const totalShipments = computed(() => {
    return Object.values(props.statusDistribution || {}).reduce((acc, v) => acc + (Number(v) || 0), 0);
});

const maxCount = computed(() => {
    const vals = Object.values(props.statusDistribution || {}).map(v => Number(v) || 0);
    return Math.max(...vals, 1);
});

const statusBars = computed(() => {
    const max = maxCount.value;
    return statusLabels.map((item) => {
        const count = Number(props.statusDistribution?.[item.key] || 0);
        const heightPercent = count > 0 ? Math.max(4, Math.round((count / max) * 85)) : 0;
        return {
            ...item,
            count,
            heightPercent,
        };
    });
});

const carrierLegend = computed(() => {
    const entries = Object.entries(props.carrierDistribution || {}).filter(([, count]) => Number(count) > 0);
    const shown = entries.slice(0, 3);
    const remainder = entries.slice(3).reduce((sum, [, count]) => sum + Number(count), 0);
    if (remainder) shown.push(['Lainnya', remainder]);
    const colors = [
        'var(--color-chart-1, var(--color-workspace-action))',
        'var(--color-chart-2, var(--color-workspace-taupe))',
        'var(--color-chart-3, var(--color-workspace-greige))',
        'var(--color-chart-4, var(--color-workspace-line))',
    ];
    return shown.map(([name, count], idx) => ({ name, count: Number(count), color: colors[idx] }));
});

const carrierTotal = computed(() => Object.values(props.carrierDistribution || {}).reduce((sum, count) => sum + (Number(count) || 0), 0));
const circumference = 2 * Math.PI * 38;
const carrierArcs = computed(() => {
    let offset = 0;
    return carrierLegend.value.map((carrier) => {
        const length = carrier.count / carrierTotal.value * circumference;
        const arc = { ...carrier, length, offset: -offset };
        offset += length;
        return arc;
    });
});
</script>

<template>
    <div ref="rowRef" class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
        <!-- Left: Status Distribution Bar Chart -->
        <motion.div
            v-bind="dashboardCardMotion(0, { hoverY: -3, hoverScale: 1.005 })"
            :whilePress="undefined"
            class="analytics-card lg:col-span-8 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 flex flex-col justify-between text-workspace-ink"
        >
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-workspace-ink">Volume Kargo per Status</h2>
                        <p class="text-xs text-workspace-muted mt-0.5 tabular-nums">{{ totalShipments }} total pengiriman</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <Link
                            href="/shipments/create"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium text-workspace-ink bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line transition-colors"
                        >
                            <i class="bi bi-plus-lg"></i>
                            <span>Dispatch</span>
                        </Link>
                    </div>
                </div>

                <!-- Custom Bar Chart -->
                <div v-if="totalShipments" class="relative h-44 sm:h-52 w-full mt-8 flex items-end justify-between gap-1.5 sm:gap-4 pl-7 sm:pl-9 pr-1 sm:pr-4 pb-6 border-b border-workspace-line">
                    <div class="absolute left-0 top-0 bottom-6 flex flex-col justify-between text-[10px] font-mono text-workspace-muted tabular-nums select-none">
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
                            v-if="item.active && item.count > 0"
                            class="absolute -top-6 px-2 py-0.5 rounded-lg bg-workspace-panel border border-workspace-action/40 dark:border-[#FF6EB4]/45 text-[10px] font-mono font-medium text-workspace-action whitespace-nowrap tabular-nums"
                        >
                            {{ item.count }} kargo
                        </div>

                        <div
                            class="chart-bar w-full max-w-[30px] sm:max-w-[48px] rounded-t-xl transition-colors"
                            :style="{ height: `${item.heightPercent}%` }"
                            :class="item.active
                                ? 'bg-[var(--color-chart-active,var(--color-workspace-action))]'
                                : 'bg-[var(--color-chart-track,var(--color-workspace-line))] hover:bg-workspace-muted/60'"
                        ></div>

                        <span
                            class="text-[10px] sm:text-[11px] font-medium mt-2 truncate max-w-full"
                            :class="item.active ? 'text-workspace-action' : 'text-workspace-muted'"
                        >
                            {{ item.label }}
                        </span>
                    </div>
                </div>
                <div v-else class="h-44 sm:h-52 mt-8 flex items-center justify-center border border-dashed border-workspace-line rounded-xl text-xs text-workspace-muted">
                    Belum ada pengiriman untuk ditampilkan.
                </div>
            </div>
        </motion.div>

        <!-- Right: Carrier Allocation Donut Chart -->
        <motion.div
            v-bind="dashboardCardMotion(1, { hoverY: -3, hoverScale: 1.005 })"
            :whilePress="undefined"
            class="analytics-card lg:col-span-4 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 flex flex-col justify-between text-workspace-ink"
        >
            <div>
                <h2 class="text-base font-semibold text-workspace-ink">Alokasi Mitra Armada</h2>
                <p class="text-xs text-workspace-muted mt-0.5">Proporsi volume per carrier</p>

                <div class="relative w-40 h-40 mx-auto my-4 flex items-center justify-center">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="38" fill="transparent" stroke="var(--color-workspace-line)" stroke-width="12" />
                        <circle v-for="arc in carrierArcs" :key="arc.name" class="donut-arc" cx="50" cy="50" r="38" fill="transparent" :stroke="arc.color" stroke-width="12" :stroke-dasharray="`${arc.length} ${circumference}`" :stroke-dashoffset="arc.offset" />
                    </svg>

                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-xl font-semibold text-workspace-ink font-mono tabular-nums">{{ carrierTotal }}</span>
                        <span class="text-[10px] text-workspace-muted">Kargo per carrier</span>
                    </div>
                </div>
            </div>

            <div v-if="carrierLegend.length" class="grid grid-cols-2 gap-2.5 pt-3 border-t border-workspace-line text-xs">
                <div v-for="(carrier, idx) in carrierLegend" :key="idx" class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: carrier.color }"></span>
                    <div class="truncate">
                        <p class="text-[11px] text-workspace-ink font-medium truncate">{{ carrier.name }}</p>
                        <p class="text-[11px] text-workspace-muted font-mono tabular-nums">{{ carrier.count }} kargo</p>
                    </div>
                </div>
            </div>
            <p v-else class="pt-3 border-t border-workspace-line text-xs text-workspace-muted">Belum ada kargo yang dialokasikan ke carrier.</p>
        </motion.div>
    </div>
</template>
