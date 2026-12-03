<script setup>
import { Head } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const devWaUrl = 'https://wa.me/62895601322323?text=Halo%20Dev%20CargoTrace%2C%20saya%20ingin%20menanyakan%20status%20pemeliharaan%20sistem.';
const devTelegramUrl = 'https://t.me/Fikri_DiGebukAI';
const devInstagramUrl = 'https://www.instagram.com/fkrisinulingga?hvrq=MThza2prMnIwcDlsOQ==';
</script>

<template>
    <Head title="Pemeliharaan — Delixie" />
    <main class="grid min-h-[100svh] place-items-center bg-canvas px-4 py-8 text-text-main">
        <div class="w-full max-w-lg space-y-4">
            <DelixieLogo size-class="size-8" wordmark-class="text-lg font-bold" />
            <h1 class="text-2xl font-bold sm:text-3xl">Pemeliharaan sistem dulu boss, izin kompe</h1>
            <p class="text-sm text-text-muted">CargoTrace sedang dalam pemeliharaan. Silakan cek status lagi nanti. Mode ON AKTIF!!</p>
            <a href="/" class="inline-flex min-h-11 items-center rounded-lg bg-[#C82048] px-4 text-sm font-semibold text-white hover:bg-[#A9183A]">Cek status layanan</a>
            <div class="space-y-2 border-t border-white/15 pt-4">
                <p class="text-sm font-semibold">Hubungi pengembang</p>
                    <div class="flex flex-wrap items-center justify-start gap-3">
                        <!-- Direct WhatsApp Button -->
                        <a
                            :href="devWaUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/20 px-3 text-sm hover:bg-white/10"
                        >
                            <i class="bi bi-whatsapp text-sm" aria-hidden="true"></i>
                            <span>WhatsApp</span>
                        </a>

                        <!-- Telegram Button -->
                        <a
                            :href="devTelegramUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/20 px-3 text-sm hover:bg-white/10"
                        >
                            <i class="bi bi-telegram text-sm" aria-hidden="true"></i>
                            <span>Telegram</span>
                        </a>

                        <!-- Instagram Button -->
                        <a
                            :href="devInstagramUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/20 px-3 text-sm hover:bg-white/10"
                        >
                            <i class="bi bi-instagram text-sm" aria-hidden="true"></i>
                            <span>Instagram</span>
                        </a>
                    </div>

            </div>
        </div>
    </main>
</template>
