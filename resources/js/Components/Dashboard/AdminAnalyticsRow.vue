<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { motion } from 'motion-v';
import { useTheme } from '@/Composables/useTheme';
import { dashboardCardMotion } from '@/Utils/motionPresets';
import {
    buildCarrierDonutConfig,
    buildStatusBarConfig,
    createChart,
    resolveDashboardChartPalette,
} from '@/Utils/dashboardCharts';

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

const rowRef = ref(null);
const barCanvasRef = ref(null);
const donutCanvasRef = ref(null);
const { isDark } = useTheme();
const activePalette = ref(resolveDashboardChartPalette(null, isDark.value));

let statusChart = null;
let carrierChart = null;

const totalShipments = computed(() =>
    Object.values(props.statusDistribution || {}).reduce((acc, v) => acc + (Number(v) || 0), 0)
);

const statusCounts = computed(() =>
    statusLabels.map((item) => Number(props.statusDistribution?.[item.key] || 0))
);

const activeStatusIndex = statusLabels.findIndex((item) => item.active);

const carrierItems = computed(() => {
    const entries = Object.entries(props.carrierDistribution || {}).filter(
        ([, count]) => Number(count) > 0
    );
    const shown = entries.slice(0, 3).map(([name, count]) => ({ name, count: Number(count) }));
    const remainder = entries.slice(3).reduce((sum, [, count]) => sum + Number(count), 0);
    if (remainder > 0) {
        shown.push({ name: 'Lainnya', count: remainder });
    }
    return shown;
});

const carrierLegend = computed(() =>
    carrierItems.value.map((item, idx) => ({
        ...item,
        color: activePalette.value.donutColors[idx % activePalette.value.donutColors.length],
    }))
);

const carrierTotal = computed(() =>
    Object.values(props.carrierDistribution || {}).reduce(
        (sum, count) => sum + (Number(count) || 0),
        0
    )
);

function prefersReducedMotion() {
    return typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
}

function syncBarChart(mode = undefined) {
    if (!totalShipments.value || !barCanvasRef.value) {
        statusChart?.destroy();
        statusChart = null;
        return;
    }

    const config = buildStatusBarConfig({
        labels: statusLabels.map((item) => item.label),
        counts: statusCounts.value,
        activeIndex: activeStatusIndex,
        palette: activePalette.value,
        reducedMotion: prefersReducedMotion(),
    });

    if (!statusChart) {
        statusChart = createChart(barCanvasRef.value, config);
        return;
    }

    statusChart.data = config.data;
    statusChart.options = config.options;
    statusChart.update(mode);
}

function syncDonutChart(mode = undefined) {
    if (!donutCanvasRef.value) {
        carrierChart?.destroy();
        carrierChart = null;
        return;
    }

    const config = buildCarrierDonutConfig({
        items: carrierItems.value,
        palette: activePalette.value,
        reducedMotion: prefersReducedMotion(),
    });

    if (!carrierChart) {
        carrierChart = createChart(donutCanvasRef.value, config);
        return;
    }

    carrierChart.data = config.data;
    carrierChart.options = config.options;
    carrierChart.update(mode);
}

async function refreshCharts(updateMode = undefined) {
    await nextTick();
    activePalette.value = resolveDashboardChartPalette(rowRef.value, isDark.value);
    syncBarChart(updateMode);
    syncDonutChart(updateMode);
}

onMounted(() => {
    refreshCharts();
});

watch(
    [() => props.statusDistribution, () => props.carrierDistribution],
    () => refreshCharts(),
    { deep: true }
);

watch(isDark, () => refreshCharts('none'));

onUnmounted(() => {
    statusChart?.destroy();
    statusChart = null;
    carrierChart?.destroy();
    carrierChart = null;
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

                <div v-if="totalShipments" class="relative h-48 sm:h-56 w-full mt-4">
                    <canvas
                        ref="barCanvasRef"
                        role="img"
                        aria-label="Grafik batang volume kargo per status pengiriman"
                    ></canvas>
                </div>
                <div v-else class="h-48 sm:h-56 mt-4 flex items-center justify-center border border-dashed border-workspace-line rounded-xl text-xs text-workspace-muted">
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
                    <canvas
                        ref="donutCanvasRef"
                        role="img"
                        aria-label="Grafik donat alokasi volume mitra armada"
                    ></canvas>

                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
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
