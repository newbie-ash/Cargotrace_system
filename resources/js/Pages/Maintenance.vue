<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';

// Live Countdown Timer (Configured for 2 hours estimated maintenance window)
const hours = ref(1);
const minutes = ref(47);
const seconds = ref(25);
const progressPercent = ref(88);
const isChecking = ref(false);

let timerInterval = null;

onMounted(() => {
    timerInterval = setInterval(() => {
        if (seconds.value > 0) {
            seconds.value--;
        } else {
            seconds.value = 59;
            if (minutes.value > 0) {
                minutes.value--;
            } else {
                minutes.value = 59;
                if (hours.value > 0) {
                    hours.value--;
                }
            }
        }
    }, 1000);
});

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
});

const checkStatus = () => {
    isChecking.value = true;
    setTimeout(() => {
        window.location.href = '/';
    }, 1200);
};
</script>

<template>
    <div class="min-h-screen bg-[#012B23] text-[#FAEFDB] font-sans selection:bg-[#BE2388] selection:text-white relative overflow-hidden flex flex-col justify-between">
        <Head title="System Update Underway — Delixie CargoTrace" />

        <!-- Ambient Background Glows & Geometric Waves -->
        <div class="absolute -top-48 -left-48 w-96 h-96 bg-[#BE2388]/20 rounded-full blur-[130px] pointer-events-none"></div>
        <div class="absolute -bottom-48 -right-48 w-[500px] h-[500px] bg-[#0A3D32] rounded-full blur-[150px] pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[400px] bg-[#FAEFDB]/5 rounded-full blur-[160px] pointer-events-none"></div>

        <!-- Top Navigation Header -->
        <header class="relative z-10 w-full max-w-7xl mx-auto px-6 py-6 sm:py-8 flex items-center justify-between">
            <Link href="/" class="inline-flex items-center gap-3 hover:opacity-90 transition group">
                <DelixieLogo
                    size-class="w-9 h-9"
                    wordmark-class="font-extrabold text-2xl sm:text-3xl tracking-tight text-[#FAEFDB]"
                    wordmark-text="Delixie"
                />
            </Link>

            <!-- Status Indicator Pill (Ref 1 & 3) -->
            <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs font-mono font-bold backdrop-blur-md shadow-xs">
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                <span>SYSTEM UPGRADE IN PROGRESS</span>
            </div>
        </header>

        <!-- Main Body: Two Column Responsive Canvas (Ref 1, 2 & 3) -->
        <main class="relative z-10 w-full max-w-7xl mx-auto px-6 py-4 lg:py-8 flex-1 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
            
            <!-- KOLOM KIRI: Typography, Headline, Countdown, Progress (Ref 1 & 2) -->
            <div class="lg:col-span-6 space-y-6 sm:space-y-8">
                <!-- Badge & Headline -->
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 text-xs font-mono font-bold text-[#BE2388] tracking-widest uppercase">
                        <i class="bi bi-tools" aria-hidden="true"></i>
                        <span>Scheduled Platform Maintenance</span>
                    </div>

                    <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight leading-[1.08] text-[#FAEFDB]">
                        System Update
                        <span class="block text-transparent bg-clip-text bg-gradient-to-r from-[#FAEFDB] via-[#E2B7D6] to-[#BE2388]">Under Construction.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#FAEFDB]/80 font-normal leading-relaxed max-w-xl">
                        Kami sedang melakukan peningkatan infrastruktur rute maritim global, optimalisasi engine AIS telemetri, dan sinkronisasi database pelabuhan. Kami akan segera kembali beroperasi.
                    </p>
                </div>

                <!-- LIVE COUNTDOWN TIMER (Ref 2) -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-5 sm:p-6 backdrop-blur-xl shadow-2xl">
                    <div class="flex items-center justify-between text-xs font-mono font-bold text-[#FAEFDB]/70 mb-4">
                        <span class="flex items-center gap-2">
                            <i class="bi bi-clock-history text-amber-400" aria-hidden="true"></i>
                            <span>ESTIMATED RETURN IN</span>
                        </span>
                        <span class="text-[#BE2388] font-bold">~ 2 Hours Window</span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 sm:gap-4 text-center">
                        <!-- Hours -->
                        <div class="bg-[#02211B] border border-white/10 rounded-2xl py-3 px-2 shadow-inner">
                            <span class="block text-3xl sm:text-5xl font-black font-mono text-[#FAEFDB] tracking-tight">
                                {{ String(hours).padStart(2, '0') }}
                            </span>
                            <span class="text-[10px] sm:text-xs font-bold text-[#FAEFDB]/60 uppercase tracking-widest mt-1 block">HOURS</span>
                        </div>

                        <!-- Minutes -->
                        <div class="bg-[#02211B] border border-white/10 rounded-2xl py-3 px-2 shadow-inner">
                            <span class="block text-3xl sm:text-5xl font-black font-mono text-[#FAEFDB] tracking-tight">
                                {{ String(minutes).padStart(2, '0') }}
                            </span>
                            <span class="text-[10px] sm:text-xs font-bold text-[#FAEFDB]/60 uppercase tracking-widest mt-1 block">MINUTES</span>
                        </div>

                        <!-- Seconds -->
                        <div class="bg-[#02211B] border border-white/10 rounded-2xl py-3 px-2 shadow-inner">
                            <span class="block text-3xl sm:text-5xl font-black font-mono text-[#BE2388] tracking-tight animate-pulse">
                                {{ String(seconds).padStart(2, '0') }}
                            </span>
                            <span class="text-[10px] sm:text-xs font-bold text-[#FAEFDB]/60 uppercase tracking-widest mt-1 block">SECONDS</span>
                        </div>
                    </div>
                </div>

                <!-- SYSTEM UPDATE PROGRESS BAR (Ref 1) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs font-mono font-bold">
                        <span class="text-[#FAEFDB]/90 flex items-center gap-2">
                            <i class="bi bi-arrow-repeat animate-spin text-[#BE2388]" aria-hidden="true"></i>
                            <span>UPDATING VESSEL ROUTE CACHE...</span>
                        </span>
                        <span class="text-amber-400 font-extrabold">{{ progressPercent }}%</span>
                    </div>

                    <div class="w-full h-3.5 bg-black/40 rounded-full overflow-hidden p-0.5 border border-white/10">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-[#BE2388] via-[#F59E0B] to-[#BE2388] bg-[length:200%_100%] animate-pulse transition-all duration-500"
                            :style="{ width: progressPercent + '%' }"
                        ></div>
                    </div>
                </div>

                <!-- Action CTA Buttons -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="button"
                        @click="checkStatus"
                        :disabled="isChecking"
                        class="px-6 py-3.5 rounded-2xl bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white font-bold text-sm transition-all duration-200 shadow-lg shadow-[#BE2388]/30 flex items-center gap-2.5 cursor-pointer disabled:opacity-60"
                    >
                        <i :class="isChecking ? 'bi bi-arrow-clockwise animate-spin' : 'bi bi-arrow-clockwise'" aria-hidden="true"></i>
                        <span>{{ isChecking ? 'Memeriksa Server...' : 'Cek Status Sistem' }}</span>
                    </button>

                    <a
                        href="https://wa.me/62895601322323?text=Halo%20Tim%20Support%20Delixie%2C%20saya%20ingin%20menanyakan%20status%20pemeliharaan%20sistem."
                        target="_blank"
                        rel="noopener noreferrer"
                        class="px-6 py-3.5 rounded-2xl bg-white/10 hover:bg-emerald-500/20 border border-white/20 hover:border-emerald-500/40 text-[#FAEFDB] font-bold text-sm transition-all duration-200 backdrop-blur-md flex items-center gap-2 group"
                    >
                        <i class="bi bi-whatsapp text-emerald-400 text-base group-hover:scale-110 transition-transform" aria-hidden="true"></i>
                        <span>Hubungi Tim Support</span>
                    </a>
                </div>
            </div>

            <!-- KOLOM KANAN: Modern Illustrated Construction & Gear Frame (Ref 1, 2 & 3) -->
            <div class="lg:col-span-6 flex justify-center">
                <div class="w-full max-w-lg bg-gradient-to-b from-[#0A3D32]/80 to-[#02211B]/90 border border-white/15 rounded-[36px] p-6 sm:p-8 backdrop-blur-2xl shadow-[0_30px_90px_rgba(0,0,0,0.6)] relative overflow-hidden">
                    
                    <!-- Decorative Hazard Tape on Corner (Ref 2) -->
                    <div class="absolute -right-12 top-7 rotate-45 bg-amber-400 text-[#012B23] font-black text-[10px] tracking-widest py-1 px-14 shadow-md uppercase select-none pointer-events-none">
                        MAINTENANCE
                    </div>

                    <!-- Browser Window Mockup Frame Header (Ref 1 & 3) -->
                    <div class="flex items-center justify-between pb-5 border-b border-white/10 mb-6">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500/90 inline-block"></span>
                            <span class="w-3 h-3 rounded-full bg-amber-400/90 inline-block"></span>
                            <span class="w-3 h-3 rounded-full bg-emerald-400/90 inline-block"></span>
                        </div>
                        <div class="px-4 py-1 rounded-full bg-black/40 border border-white/10 text-[11px] font-mono text-[#FAEFDB]/60 flex items-center gap-2">
                            <i class="bi bi-lock-fill text-amber-400 text-[10px]" aria-hidden="true"></i>
                            <span>delixie.onrender.com/updating</span>
                        </div>
                    </div>

                    <!-- Interactive SVG Vector Stage: Gears, Crane, and Caution Signs (Ref 1, 2, 3) -->
                    <div class="relative py-8 flex flex-col items-center justify-center">
                        
                        <!-- Rotating Modern Gears (Ref 1) -->
                        <div class="relative w-48 h-48 sm:w-56 sm:h-56 flex items-center justify-center">
                            
                            <!-- Main Large Gear (Rotates Clockwise) -->
                            <div class="absolute w-36 h-36 sm:w-44 sm:h-44 border-[6px] border-dashed border-[#BE2388] rounded-full animate-[spin_18s_linear_infinite] flex items-center justify-center shadow-[0_0_40px_rgba(190,35,136,0.35)]">
                                <div class="w-24 h-24 rounded-full bg-[#012B23] border border-white/20 flex items-center justify-center">
                                    <i class="bi bi-gear-wide-connected text-3xl sm:text-4xl text-[#FAEFDB]" aria-hidden="true"></i>
                                </div>
                            </div>

                            <!-- Small Top-Right Interlocking Gear (Rotates Counter-Clockwise) -->
                            <div class="absolute -top-1 -right-1 w-20 h-20 border-[4px] border-dashed border-amber-400 rounded-full animate-[spin_10s_linear_infinite_reverse] flex items-center justify-center">
                                <div class="w-10 h-10 rounded-full bg-[#02211B] border border-amber-400/40 flex items-center justify-center">
                                    <i class="bi bi-gear-fill text-lg text-amber-400" aria-hidden="true"></i>
                                </div>
                            </div>

                            <!-- Floating Cloud Upload Icon (Ref 1) -->
                            <div class="absolute -top-3 -left-3 px-3 py-1.5 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md flex items-center gap-1.5 shadow-lg">
                                <i class="bi bi-cloud-arrow-up-fill text-sky-400 text-sm" aria-hidden="true"></i>
                                <span class="text-[10px] font-mono font-bold text-sky-300">CLOUD SYNC</span>
                            </div>

                            <!-- Floating Warning Triangle (Ref 2) -->
                            <div class="absolute -bottom-2 -left-2 px-3 py-1.5 rounded-2xl bg-amber-500/20 border border-amber-500/40 backdrop-blur-md flex items-center gap-1.5 shadow-lg">
                                <i class="bi bi-exclamation-triangle-fill text-amber-400 text-sm" aria-hidden="true"></i>
                                <span class="text-[10px] font-mono font-bold text-amber-300">UNDER CONSTRUCTION</span>
                            </div>
                        </div>

                        <!-- Logistics Crane Hook Vector Lifting System Box (Ref 2 & 3) -->
                        <div class="w-full mt-6 pt-6 border-t border-white/10 flex items-center justify-between text-xs font-mono text-[#FAEFDB]/70">
                            <div class="flex items-center gap-2">
                                <i class="bi bi-truck text-amber-400 text-base" aria-hidden="true"></i>
                                <span>FLEET TELEMETRY: <strong>PAUSED</strong></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="bi bi-database-check text-emerald-400 text-base" aria-hidden="true"></i>
                                <span>DB INTEGRITY: <strong>100%</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Tasks Checklist -->
                    <div class="mt-4 p-4 rounded-2xl bg-black/30 border border-white/10 space-y-2 text-xs">
                        <div class="flex items-center justify-between text-emerald-400">
                            <span class="flex items-center gap-2">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span>Database Migration & Table Sharding</span>
                            </span>
                            <span class="font-mono text-[10px] font-bold">DONE</span>
                        </div>
                        <div class="flex items-center justify-between text-emerald-400">
                            <span class="flex items-center gap-2">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span>Global Container Route Cache</span>
                            </span>
                            <span class="font-mono text-[10px] font-bold">DONE</span>
                        </div>
                        <div class="flex items-center justify-between text-amber-300 animate-pulse">
                            <span class="flex items-center gap-2">
                                <i class="bi bi-arrow-repeat animate-spin" aria-hidden="true"></i>
                                <span>Vessel GPS Telemetry & Weather API</span>
                            </span>
                            <span class="font-mono text-[10px] font-bold">IN PROGRESS</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer Bar -->
        <footer class="relative z-10 w-full max-w-7xl mx-auto px-6 py-5 border-t border-white/10 text-center text-xs text-[#FAEFDB]/60 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                &copy; {{ new Date().getFullYear() }} Delixie Logistics Platform. Hak cipta dilindungi.
            </div>
            <div class="flex items-center gap-4 text-xs font-semibold text-[#FAEFDB]/80">
                <span>Status: Maintenance Window</span>
                <span>•</span>
                <a href="https://github.com/newbie-ash/Cargotrace_system" target="_blank" class="hover:text-white transition">GitHub Repo</a>
                <span>•</span>
                <a href="https://wa.me/62895601322323?text=Halo%20Tim%20Support%20Delixie%2C%20saya%20butuh%20bantuan." target="_blank" rel="noopener noreferrer" class="hover:text-emerald-400 transition flex items-center gap-1">
                    <i class="bi bi-whatsapp text-emerald-400" aria-hidden="true"></i>
                    <span>Bantuan (WhatsApp)</span>
                </a>
            </div>
        </footer>
    </div>
</template>
