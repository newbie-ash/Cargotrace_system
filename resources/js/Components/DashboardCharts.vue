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

// Semantic Status Color Map (Maritime Enterprise Palette)
const statusColorMap = {
    CREATED: '#CFC5B2',    // Muted Bone Neutral
    BOOKED: '#28584E',     // Soft Sea Teal
    PICKED_UP: '#0D5C4D',  // Mid Ocean Teal
    IN_TRANSIT: '#012B23', // Signature Deep Teal (Core Operational Flow)
    DELIVERED: '#059669',  // Standard Maritime Emerald
    CANCELLED: '#BE2388',  // Primary Magenta Alert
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
        const colors = labels.map(st => statusColorMap[st] || '#012B23');

        statusChartInstance = new Chart(statusCanvas.value, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data,
                    backgroundColor: colors,
                    hoverBackgroundColor: colors.map(c => c === '#012B23' ? '#0A3D32' : c),
                    hoverOffset: 6,
                    borderWidth: 3,
                    borderColor: '#FAEFDB',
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
                            color: '#012B23',
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 11,
                                weight: 'bold',
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#012B23',
                        titleColor: '#FAEFDB',
                        bodyColor: '#FAEFDB',
                        borderColor: 'rgba(190, 35, 136, 0.45)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 12,
                        titleFont: { family: 'Plus Jakarta Sans', weight: 'bold', size: 12 },
                        bodyFont: { family: 'JetBrains Mono', size: 11 },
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

    // 2. Carrier Volume Horizontal Bar Chart (Clean Horizontal Layout, Zero Slanted Text)
    if (carrierCanvas.value) {
        const rawLabels = Object.keys(props.carrierDistribution);
        const data = Object.values(props.carrierDistribution);
        const labels = rawLabels.length ? rawLabels : ['Belum Ada Kargo'];

        // Highlight top carrier with Vivid Magenta, others with Deep Teal
        const maxVal = Math.max(...data, 0);
        const backgroundColors = data.map(v => v === maxVal && v > 0 ? '#BE2388' : '#012B23');
        const hoverColors = data.map(v => v === maxVal && v > 0 ? '#D42B8A' : '#0A3D32');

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
                indexAxis: 'y', // Renders bars horizontally so carrier labels are 100% horizontal and legible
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
                        backgroundColor: '#012B23',
                        titleColor: '#FAEFDB',
                        bodyColor: '#FAEFDB',
                        borderColor: 'rgba(190, 35, 136, 0.45)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 12,
                        titleFont: { family: 'Plus Jakarta Sans', weight: 'bold', size: 12 },
                        bodyFont: { family: 'JetBrains Mono', size: 11 },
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
                            color: '#012B23',
                            font: { family: 'JetBrains Mono, monospace', size: 10, weight: 'bold' },
                        },
                        grid: {
                            color: 'rgba(1, 43, 35, 0.08)',
                        },
                    },
                    y: {
                        ticks: {
                            color: '#012B23',
                            font: { family: 'Plus Jakarta Sans, sans-serif', size: 11, weight: '600' },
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
        <!-- Status Doughnut Chart Card in Warm Bone (30% Secondary Surface) -->
        <article class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl p-5 sm:p-6 shadow-md text-[#012B23] flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#012B23]/15">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-white border border-[#012B23]/15 text-[#012B23] flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-pie-chart-fill text-[#BE2388]"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-[#012B23] uppercase tracking-wider">Distribusi Status Kargo</h3>
                        <p class="text-[11px] font-semibold text-[#0A3D32]">Proporsi pengiriman menurut fase siklus hidup</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#012B23] text-[#FAEFDB] text-[10px] font-mono font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>LIVE FEED</span>
                    </span>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-white border border-[#012B23]/15 text-[#012B23] shadow-2xs">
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
                    <span class="text-3xl sm:text-4xl font-extrabold font-mono text-[#012B23] tracking-tight">
                        {{ totalShipments }}
                    </span>
                    <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#0A3D32]">
                        Total Kargo
                    </span>
                </div>

                <div class="relative w-full h-full min-w-0 flex items-center justify-center">
                    <canvas ref="statusCanvas" class="max-w-full max-h-full"></canvas>
                </div>

                <!-- Hidden Table for Screen Readers (W3C WCAG 2.1 AAA Compliance) -->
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

        <!-- Carrier Horizontal Bar Chart Card in Warm Bone (30% Secondary Surface) -->
        <article class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl p-5 sm:p-6 shadow-md text-[#012B23] flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#012B23]/15">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-white border border-[#012B23]/15 text-[#012B23] flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-bar-chart-fill text-[#BE2388]"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-[#012B23] uppercase tracking-wider">Volume Muatan per Carrier</h3>
                        <p class="text-[11px] font-semibold text-[#0A3D32]">Peringkat volume kargo aktif yang diangkut per armada</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#012B23] text-[#FAEFDB] text-[10px] font-mono font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>LIVE FEED</span>
                    </span>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-white border border-[#012B23]/15 text-[#012B23] shadow-2xs">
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

                <!-- Hidden Table for Screen Readers (W3C WCAG 2.1 AAA Compliance) -->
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
