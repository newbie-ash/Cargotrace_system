<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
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

const renderCharts = () => {
    if (statusCanvas.value) {
        if (statusChartInstance) {
            statusChartInstance.destroy();
        }

        const labels = Object.keys(props.statusDistribution);
        const data = Object.values(props.statusDistribution);

        statusChartInstance = new Chart(statusCanvas.value, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data,
                    backgroundColor: [
                        '#012B23', // CREATED
                        '#0A3D32', // BOOKED
                        '#BE2388', // PICKED_UP
                        '#F59E0B', // IN_TRANSIT
                        '#10B981', // DELIVERED
                        '#F43F5E', // CANCELLED
                    ],
                    borderWidth: 3,
                    borderColor: '#FAEFDB',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            padding: 12,
                            color: '#012B23',
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 11,
                                weight: '600',
                            },
                        },
                    },
                },
                cutout: '70%',
            },
        });
    }

    if (carrierCanvas.value) {
        if (carrierChartInstance) {
            carrierChartInstance.destroy();
        }

        const labels = Object.keys(props.carrierDistribution);
        const data = Object.values(props.carrierDistribution);

        carrierChartInstance = new Chart(carrierCanvas.value, {
            type: 'bar',
            data: {
                labels: labels.length ? labels : ['Belum Ada Kargo'],
                datasets: [{
                    label: 'Jumlah Kargo',
                    data: labels.length ? data : [0],
                    backgroundColor: '#012B23',
                    hoverBackgroundColor: '#BE2388',
                    borderRadius: 8,
                    maxBarThickness: 32,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            color: '#012B23',
                            font: { family: 'JetBrains Mono, monospace', size: 10 },
                        },
                        grid: {
                            color: 'rgba(1, 43, 35, 0.10)',
                        },
                    },
                    x: {
                        ticks: {
                            color: '#012B23',
                            font: { family: 'Plus Jakarta Sans, sans-serif', size: 11, weight: '600' },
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
    if (statusChartInstance) statusChartInstance.destroy();
    if (carrierChartInstance) carrierChartInstance.destroy();
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Status Doughnut Chart Card in Warm Bone (30% Secondary Surface) -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-3xl p-6 shadow-md text-[#012B23]">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#012B23]/15">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-white border border-[#012B23]/15 text-[#012B23] flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-pie-chart-fill text-[#BE2388]"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-[#012B23] uppercase tracking-wider">Distribusi Status Kargo</h3>
                        <p class="text-[11px] font-normal text-[#012B23]/70">Proporsi pengiriman menurut fase siklus hidup</p>
                    </div>
                </div>
            </div>
            <div class="relative h-[260px] w-full flex items-center justify-center">
                <canvas ref="statusCanvas"></canvas>
            </div>
        </div>

        <!-- Carrier Bar Chart Card in Warm Bone (30% Secondary Surface) -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-3xl p-6 shadow-md text-[#012B23]">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#012B23]/15">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-white border border-[#012B23]/15 text-[#012B23] flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-bar-chart-fill text-[#012B23]"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-[#012B23] uppercase tracking-wider">Volume Muatan per Carrier</h3>
                        <p class="text-[11px] font-normal text-[#012B23]/70">Jumlah kargo aktif yang diangkut per armada</p>
                    </div>
                </div>
            </div>
            <div class="relative h-[260px] w-full">
                <canvas ref="carrierCanvas"></canvas>
            </div>
        </div>
    </div>
</template>
