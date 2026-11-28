<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
    statusDistribution: {
        type: Object,
        required: true,
    },
    carrierDistribution: {
        type: Object,
        default: () => ({}),
    },
});

const statusCanvas = ref(null);
const carrierCanvas = ref(null);

let statusChartInstance = null;
let carrierChartInstance = null;

// Semantic Status Color Map (Apple 50-25-15-5-5 Dark Palette)
const statusColorMap = {
    CREATED: '#B8D0DE',    // Subtle Highlight / Secondary
    BOOKED: '#F43F5E',     // Primary Accent
    PICKED_UP: '#E11D48',  // Mid Slate Accent
    IN_TRANSIT: '#354B60', // Structural Surface
    DELIVERED: '#10B981',  // Soft Emerald
    CANCELLED: '#F43F5E',  // Soft Rose
};

const totalShipments = computed(() => {
    return Object.values(props.statusDistribution || {}).reduce((acc, v) => acc + (Number(v) || 0), 0);
});

const totalCarrierCargo = computed(() => {
    return Object.values(props.carrierDistribution || {}).reduce((acc, v) => acc + (Number(v) || 0), 0);
});

const destroyCharts = () => {
    if (statusChartInstance) {
        statusChartInstance.destroy();
        statusChartInstance = null;
    }
    if (carrierChartInstance) {
        carrierChartInstance.destroy();
        carrierChartInstance = null;
    }
};

const renderCharts = () => {
    destroyCharts();

    // 1. Status Doughnut Chart
    if (statusCanvas.value) {
        const labels = Object.keys(props.statusDistribution);
        const data = Object.values(props.statusDistribution);
        const colors = labels.map(st => statusColorMap[st] || '#F43F5E');

        statusChartInstance = new Chart(statusCanvas.value, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data,
                    backgroundColor: colors,
                    hoverBackgroundColor: colors.map(c => c === '#354B60' ? '#4A6580' : c),
                    hoverOffset: 6,
                    borderWidth: 2,
                    borderColor: '#354B60',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                resizeDelay: 150,
                devicePixelRatio: typeof window !== 'undefined' ? (window.devicePixelRatio || 2) : 2,
                animation: {
                    duration: 750,
                    easing: 'easeOutQuart',
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            boxHeight: 10,
                            borderRadius: 3,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 14,
                            color: '#B8D0DE',
                            font: {
                                family: '"Helvetica Neue", Helvetica, -apple-system, sans-serif',
                                size: 11,
                                weight: '500',
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#101820',
                        titleColor: '#F0F5F7',
                        bodyColor: '#B8D0DE',
                        borderColor: 'rgba(184, 208, 222, 0.25)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 12,
                        titleFont: { family: '"Helvetica Neue", Helvetica, sans-serif', weight: '600', size: 12 },
                        bodyFont: { family: 'JetBrains Mono, monospace', size: 11 },
                        callbacks: {
                            label: (context) => {
                                const val = Number(context.raw) || 0;
                                const pct = totalShipments.value > 0 ? Math.round((val / totalShipments.value) * 100) : 0;
                                return ` ${val} Kontainer (${pct}%)`;
                            },
                        },
                    },
                },
                cutout: '72%',
            },
        });
    }

    // 2. Carrier Volume Horizontal Bar Chart
    if (carrierCanvas.value) {
        const rawLabels = Object.keys(props.carrierDistribution);
        const data = Object.values(props.carrierDistribution);
        const labels = rawLabels.length ? rawLabels : ['Belum Ada Kargo'];

        const maxVal = Math.max(...data, 0);
        const backgroundColors = data.map(v => v === maxVal && v > 0 ? '#F43F5E' : '#3E576F');
        const hoverColors = data.map(v => v === maxVal && v > 0 ? '#85A6BE' : '#4D6B88');

        carrierChartInstance = new Chart(carrierCanvas.value, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Volume Kargo',
                    data: rawLabels.length ? data : [0],
                    backgroundColor: backgroundColors,
                    hoverBackgroundColor: hoverColors,
                    borderRadius: 6,
                    barThickness: 16,
                    maxBarThickness: 22,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                resizeDelay: 150,
                devicePixelRatio: typeof window !== 'undefined' ? (window.devicePixelRatio || 2) : 2,
                animation: {
                    duration: 700,
                    easing: 'easeOutQuart',
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: '#101820',
                        titleColor: '#F0F5F7',
                        bodyColor: '#B8D0DE',
                        borderColor: 'rgba(184, 208, 222, 0.25)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 12,
                        titleFont: { family: '"Helvetica Neue", Helvetica, sans-serif', weight: '600', size: 12 },
                        bodyFont: { family: 'JetBrains Mono, monospace', size: 11 },
                        callbacks: {
                            label: (context) => {
                                const val = Number(context.raw) || 0;
                                return ` ${val} Kontainer Aktif`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            color: '#B8D0DE',
                            font: { family: 'JetBrains Mono, monospace', size: 10, weight: '500' },
                        },
                        grid: {
                            color: 'rgba(184, 208, 222, 0.1)',
                        },
                    },
                    y: {
                        ticks: {
                            color: '#F0F5F7',
                            font: { family: '"Helvetica Neue", Helvetica, sans-serif', size: 11, weight: '500' },
                            padding: 8,
                            callback: function(value) {
                                const label = this.getLabelForValue(value) || '';
                                return label.length > 20 ? label.slice(0, 18) + '…' : label;
                            },
                        },
                        grid: {
                            display: false,
                        },
                    },
                },
            },
        });
    }
};

onMounted(() => {
    renderCharts();
});

watch(() => [props.statusDistribution, props.carrierDistribution], () => {
    renderCharts();
}, { deep: true });

onUnmounted(() => {
    destroyCharts();
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mb-6">
        <!-- Status Doughnut Chart Card (25% Surface #354B60) -->
        <article class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 sm:p-6 shadow-xl text-[#F0F5F7] flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-[#101820] border border-[#B8D0DE]/20 text-[#F43F5E] flex items-center justify-center text-xs shadow-sm">
                        <i class="bi bi-pie-chart-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-[#F0F5F7] uppercase tracking-wider">Distribusi Status Kargo</h3>
                        <p class="text-[11px] text-[#B8D0DE]">Proporsi pengiriman menurut fase siklus hidup</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#101820] text-[#B8D0DE] text-[10px] font-mono border border-[#B8D0DE]/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>LIVE FEED</span>
                    </span>
                    <span class="text-xs font-mono font-medium px-2.5 py-1 rounded-full bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] shadow-sm">
                        {{ totalShipments }} Total
                    </span>
                </div>
            </div>

            <!-- Canvas with Centered Metric Overlay & W3C ARIA Semantics -->
            <figure
                role="img"
                :aria-label="`Diagram donat distribusi status kargo: total ${totalShipments} kargo`"
                class="relative h-[250px] sm:h-[280px] w-full min-w-0 flex items-center justify-center my-auto overflow-hidden"
            >
                <!-- Centered Live Metric Inside Doughnut Ring -->
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none pb-10 sm:pb-12">
                    <span class="text-3xl sm:text-4xl font-semibold font-mono text-[#F0F5F7] tracking-tight">
                        {{ totalShipments }}
                    </span>
                    <span class="text-[10px] font-mono font-medium uppercase tracking-wider text-[#B8D0DE]">
                        Total Kargo
                    </span>
                </div>

                <div class="relative w-full h-full min-w-0 flex items-center justify-center">
                    <canvas ref="statusCanvas" class="max-w-full max-h-full"></canvas>
                </div>

                <!-- Hidden Table for Screen Readers -->
                <table class="sr-only">
                    <caption>Distribusi Status Pengiriman</caption>
                    <thead>
                        <tr><th>Status</th><th>Jumlah</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(count, status) in statusDistribution" :key="status">
                            <td>{{ status }}</td>
                            <td>{{ count }}</td>
                        </tr>
                    </tbody>
                </table>
            </figure>
        </article>

        <!-- Carrier Horizontal Bar Chart Card (25% Surface #354B60) -->
        <article class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-5 sm:p-6 shadow-xl text-[#F0F5F7] flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-[#101820] border border-[#B8D0DE]/20 text-[#F43F5E] flex items-center justify-center text-xs shadow-sm">
                        <i class="bi bi-bar-chart-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-[#F0F5F7] uppercase tracking-wider">Volume Muatan per Carrier</h3>
                        <p class="text-[11px] text-[#B8D0DE]">Peringkat volume kargo aktif yang diangkut per armada</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#101820] text-[#B8D0DE] text-[10px] font-mono border border-[#B8D0DE]/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>LIVE FEED</span>
                    </span>
                    <span class="text-xs font-mono font-medium px-2.5 py-1 rounded-full bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] shadow-sm">
                        {{ totalCarrierCargo }} Aktif
                    </span>
                </div>
            </div>

            <!-- Canvas with W3C ARIA Semantics -->
            <figure
                role="img"
                :aria-label="`Diagram batang volume muatan per carrier: total ${totalCarrierCargo} kargo aktif`"
                class="relative h-[250px] sm:h-[280px] w-full min-w-0 my-auto overflow-hidden"
            >
                <div class="relative w-full h-full min-w-0">
                    <canvas ref="carrierCanvas" class="w-full h-full"></canvas>
                </div>

                <!-- Hidden Table for Screen Readers -->
                <table class="sr-only">
                    <caption>Volume Pengiriman per Carrier</caption>
                    <thead>
                        <tr><th>Mitra Ekspedisi</th><th>Jumlah Kargo</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(count, carrier) in carrierDistribution" :key="carrier">
                            <td>{{ carrier }}</td>
                            <td>{{ count }}</td>
                        </tr>
                    </tbody>
                </table>
            </figure>
        </article>
    </div>
</template>
