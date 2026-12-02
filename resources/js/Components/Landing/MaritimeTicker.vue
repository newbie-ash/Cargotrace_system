<script setup>
import { ref } from 'vue';

const isPaused = ref(false);

const bottlenecks = [
    {
        id: 'malacca',
        location: 'Selat Malaka',
        code: 'STRAIT-MLC',
        status: 'OPERASIONAL NORMAL',
        statusType: 'normal',
        metrics: 'Arus 14.2 knot • Dwell 0.8j • 0 Hambatan Deviasi',
        icon: 'bi-water',
    },
    {
        id: 'suez',
        location: 'Terusan Suez',
        code: 'CANAL-SUZ',
        status: 'KONVOI AKTIF',
        statusType: 'normal',
        metrics: 'Konvoi Terjadwal • Patroli Aktif • Kliring Lancar',
        icon: 'bi-shield-check',
    },
    {
        id: 'tanjung-priok',
        location: 'Tanjung Priok (IDTPP)',
        code: 'HUB-JKT',
        status: 'KLIRING CEPAT',
        statusType: 'success',
        metrics: 'Yard Occupancy 58% • Waktu Sandar 2.1j • SLA 99.1%',
        icon: 'bi-geo-alt-fill',
    },
    {
        id: 'singapore',
        location: 'Port of Singapore (SGSIN)',
        code: 'HUB-SIN',
        status: 'SLA OPTIMAL',
        statusType: 'success',
        metrics: 'Berth Ketersediaan 94% • Transshipment SLA 99.4%',
        icon: 'bi-compass',
    },
    {
        id: 'rotterdam',
        location: 'Port of Rotterdam (NLRTM)',
        code: 'HUB-RTM',
        status: 'WASPADA CUACA',
        statusType: 'warning',
        metrics: 'Kabut Tipis 12°C • Ombak 1.1m • Jalur Terbuka',
        icon: 'bi-cloud-fog2',
    },
    {
        id: 'panama',
        location: 'Terusan Panama',
        code: 'CANAL-PAN',
        status: 'DRAF AMAN',
        statusType: 'normal',
        metrics: 'Neopanamax Draft 15.2m • 36 Transit / Hari',
        icon: 'bi-sliders',
    },
    {
        id: 'shanghai',
        location: 'Shanghai Port (CNSHG)',
        code: 'HUB-SHA',
        status: 'ARUS TINGGI',
        statusType: 'normal',
        metrics: 'Terminal Yangshan Penuh • Kliring Kontainer 98.7%',
        icon: 'bi-buildings',
    },
];

const badgeClass = (type) => {
    switch (type) {
        case 'success':
            return 'bg-emerald-950/70 backdrop-blur-[12px] border-emerald-500/40 text-emerald-300';
        case 'warning':
            return 'bg-amber-950/70 backdrop-blur-[12px] border-amber-500/40 text-amber-300';
        default:
            return 'bg-[#101820]/65 backdrop-blur-[12px] border-[#F43F5E]/40 text-[#B8D0DE]';
    }
};

const dotColorClass = (type) => {
    switch (type) {
        case 'success':
            return 'bg-emerald-500';
        case 'warning':
            return 'bg-amber-500';
        default:
            return 'bg-[#F43F5E]';
    }
};
</script>

<template>
    <section
        role="region"
        aria-label="Contoh koridor logistik global"
        class="w-full relative z-20 py-2 sm:py-2.5 overflow-hidden border-y border-[#B8D0DE]/15 bg-[#101820]/65 backdrop-blur-[12px]"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex items-center gap-3">
            <!-- Left Static Badge Label -->
            <div class="flex items-center gap-2 shrink-0 pr-3 border-r border-[#B8D0DE]/15">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#F43F5E] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-[#F43F5E]"></span>
                </span>
                <span class="text-[10px] sm:text-[11px] font-mono font-bold tracking-wider text-[#F0F5F7] uppercase flex items-center gap-1.5 whitespace-nowrap">
                    <span>CONTOH KORIDOR</span>
                </span>
            </div>

            <!-- Ticker Running Strip -->
            <div class="flex-1 overflow-hidden relative mask-gradient">
                <div
                    class="flex items-center gap-8 whitespace-nowrap ticker-track"
                    :style="{ animationPlayState: isPaused ? 'paused' : 'running' }"
                >
                    <!-- First Pass -->
                    <div
                        v-for="item in bottlenecks"
                        :key="'p1-' + item.id"
                        class="inline-flex items-center gap-2.5 text-xs text-[#F0F5F7] shrink-0"
                    >
                        <span class="font-medium text-[#F0F5F7] flex items-center gap-1.5">
                            <i :class="['bi', item.icon, 'text-[#F43F5E] text-[11px]']"></i>
                            <span>{{ item.location }}</span>
                        </span>

                        <span
                            :class="[
                                'px-2 py-0.5 rounded-full border text-[9px] font-mono font-bold uppercase inline-flex items-center gap-1 shadow-2xs',
                                badgeClass(item.statusType)
                            ]"
                        >
                            <span :class="['w-1.5 h-1.5 rounded-full', dotColorClass(item.statusType)]"></span>
                            <span>ILUSTRASI</span>
                        </span>

                        <span class="font-mono text-[10px] sm:text-[11px] text-[#B8D0DE]">
                            Data contoh, bukan status operasional langsung
                        </span>

                        <span class="text-[#F43F5E] ml-2" aria-hidden="true">&bull;</span>
                    </div>

                    <!-- Duplicate Pass for Seamless Infinite Loop -->
                    <div
                        v-for="item in bottlenecks"
                        :key="'p2-' + item.id"
                        class="inline-flex items-center gap-2.5 text-xs text-[#F0F5F7] shrink-0"
                        aria-hidden="true"
                    >
                        <span class="font-medium text-[#F0F5F7] flex items-center gap-1.5">
                            <i :class="['bi', item.icon, 'text-[#F43F5E] text-[11px]']"></i>
                            <span>{{ item.location }}</span>
                        </span>

                        <span
                            :class="[
                                'px-2 py-0.5 rounded-full border text-[9px] font-mono font-bold uppercase inline-flex items-center gap-1 shadow-2xs',
                                badgeClass(item.statusType)
                            ]"
                        >
                            <span :class="['w-1.5 h-1.5 rounded-full', dotColorClass(item.statusType)]"></span>
                            <span>ILUSTRASI</span>
                        </span>

                        <span class="font-mono text-[10px] sm:text-[11px] text-[#B8D0DE]">
                            Data contoh, bukan status operasional langsung
                        </span>

                        <span class="text-[#F43F5E] ml-2">&bull;</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
@keyframes ticker {
    0% {
        transform: translate3d(0, 0, 0);
    }
    100% {
        transform: translate3d(-50%, 0, 0);
    }
}

.ticker-track {
    display: inline-flex;
    width: max-content;
    animation: ticker 42s linear infinite;
    will-change: transform;
}

.mask-gradient {
    mask-image: linear-gradient(to right, transparent, black 4%, black 96%, transparent);
    -webkit-mask-image: linear-gradient(to right, transparent, black 4%, black 96%, transparent);
}

@media (max-width: 640px) {
    .ticker-track {
        animation-duration: 32s;
    }
}
</style>
