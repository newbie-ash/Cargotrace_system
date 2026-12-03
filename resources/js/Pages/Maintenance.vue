<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import TelemetryWaveBg from '@/Components/TelemetryWaveBg.vue';
import { useStaggerEntrance } from '@/Composables/useGsapMotion';

const maintRoot = ref(null);
useStaggerEntrance(maintRoot, '.maint-reveal', { y: 12, stagger: 0.06, duration: 0.45 });

// Live Countdown Timer (Configured for 2 hours estimated maintenance window)
const hours = ref(1);
const minutes = ref(45);
const seconds = ref(58);
const isChecking = ref(false);

const devWaUrl = 'https://wa.me/62895601322323?text=Halo%20Dev%20CargoTrace%2C%20saya%20ingin%20menanyakan%20status%20pemeliharaan%20sistem.';
const devTelegramUrl = 'https://t.me/Fikri_DiGebukAI';
const devInstagramUrl = 'https://www.instagram.com/fkrisinulingga?hvrq=MThza2prMnIwcDlsOQ==';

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
        window.location.reload();
    }, 1000);
};
</script>

<template>
    <div class="min-h-screen bg-canvas text-text-main font-sans selection:bg-accent selection:text-white relative overflow-hidden flex flex-col items-center justify-center p-4 sm:p-6">
        <TelemetryWaveBg variant="landing" :fixed="true" />
        <Head title="Pemeliharaan Sistem — CargoTrace Delixie" />

        <div ref="maintRoot" class="relative z-10 w-full max-w-xl text-center space-y-6">
            <!-- Brand Logo -->
            <div class="maint-reveal flex justify-center">
                <DelixieLogo
                    size-class="w-10 h-10"
                    wordmark-class="font-extrabold text-2xl tracking-tight text-text-main"
                    wordmark-text="Delixie"
                />
            </div>

            <!-- Main Liquid Glass Card -->
            <div class="maint-reveal bg-canvas/65 backdrop-blur-[12px] border border-text-muted/15 rounded-3xl p-6 sm:p-10 shadow-2xl text-center space-y-8">
                
                <!-- 1. Pesan (Status & Deskripsi) -->
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-400 text-xs font-mono font-bold">
                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                        <span>PEMELIHARAAN SISTEM</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-text-main">
                        Sistem Lagi di Maintenance Bos, SABAR AJA...
                    </h1>

                    <p class="text-sm text-text-muted leading-relaxed max-w-md mx-auto">
                        Kami sedang melakukan pembaruan rutin pada infrastruktur dan server untuk meningkatkan kecepatan serta keandalan pelacakan kargo. Layanan akan segera kembali beroperasi.
                    </p>
                </div>

                <!-- 2. Countdown Timer -->
                <div class="space-y-3">
                    <div class="text-[11px] font-mono font-bold tracking-wider uppercase text-text-muted/70">
                        Kemungkinan Selesai
                    </div>

                    <div class="grid grid-cols-3 gap-3 sm:gap-4 max-w-md mx-auto">
                        <!-- Hours -->
                        <div class="bg-canvas/80 border border-text-muted/15 rounded-2xl py-3 px-2 shadow-inner">
                            <span class="block text-3xl sm:text-4xl font-black font-mono text-text-main tracking-tight">
                                {{ String(hours).padStart(2, '0') }}
                            </span>
                            <span class="text-[10px] font-bold text-text-muted/60 uppercase tracking-widest mt-1 block">JAM</span>
                        </div>

                        <!-- Minutes -->
                        <div class="bg-canvas/80 border border-text-muted/15 rounded-2xl py-3 px-2 shadow-inner">
                            <span class="block text-3xl sm:text-4xl font-black font-mono text-text-main tracking-tight">
                                {{ String(minutes).padStart(2, '0') }}
                            </span>
                            <span class="text-[10px] font-bold text-text-muted/60 uppercase tracking-widest mt-1 block">MENIT</span>
                        </div>

                        <!-- Seconds -->
                        <div class="bg-canvas/80 border border-text-muted/15 rounded-2xl py-3 px-2 shadow-inner">
                            <span class="block text-3xl sm:text-4xl font-black font-mono text-accent tracking-tight animate-pulse">
                                {{ String(seconds).padStart(2, '0') }}
                            </span>
                            <span class="text-[10px] font-bold text-text-muted/60 uppercase tracking-widest mt-1 block">DETIK</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Nomor Developer & Kontak Bantuan -->
                <div class="pt-4 border-t border-text-muted/15 space-y-3">
                    <div class="text-xs text-text-muted">
                        Butuh bantuan operasional atau info teknis mendesak?
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <!-- Direct WhatsApp Button -->
                        <a
                            :href="devWaUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="px-4 py-2.5 rounded-xl bg-emerald-600/90 hover:bg-emerald-600 text-white font-bold text-xs transition inline-flex items-center justify-center gap-2 shadow-md shadow-emerald-900/30"
                        >
                            <i class="bi bi-whatsapp text-sm" aria-hidden="true"></i>
                            <span>WhatsApp</span>
                        </a>

                        <!-- Telegram Button -->
                        <a
                            :href="devTelegramUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="px-4 py-2.5 rounded-xl bg-[#229ED9]/90 hover:bg-[#229ED9] text-white font-bold text-xs transition inline-flex items-center justify-center gap-2 shadow-md shadow-sky-900/30"
                        >
                            <i class="bi bi-telegram text-sm" aria-hidden="true"></i>
                            <span>Telegram</span>
                        </a>

                        <!-- Instagram Button -->
                        <a
                            :href="devInstagramUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="px-4 py-2.5 rounded-xl bg-linear-to-r from-[#833AB4] via-[#FD1D1D] to-[#F77737] hover:opacity-95 text-white font-bold text-xs transition inline-flex items-center justify-center gap-2 shadow-md shadow-rose-900/30"
                        >
                            <i class="bi bi-instagram text-sm" aria-hidden="true"></i>
                            <span>Instagram</span>
                        </a>
                    </div>

                    <!-- Refresh Button -->
                    <div class="pt-2">
                        <button
                            type="button"
                            @click="checkStatus"
                            :disabled="isChecking"
                            class="text-xs text-text-muted/70 hover:text-text-main transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                        >
                            <i :class="['bi bi-arrow-clockwise', isChecking ? 'animate-spin' : '']"></i>
                            <span>{{ isChecking ? 'Memeriksa status...' : 'Cek apakah sistem sudah aktif' }}</span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="text-xs text-text-muted/50">
                &copy; {{ new Date().getFullYear() }} Delixie Logistics Platform. Hak cipta dilindungi.
            </div>
        </div>
    </div>
</template>
