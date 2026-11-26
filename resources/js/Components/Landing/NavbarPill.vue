<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';

defineProps({
    authUser: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['scrollTo']);

const isScrolled = ref(false);
let ticking = false;

const onScroll = () => {
    if (!ticking) {
        window.requestAnimationFrame(() => {
            const currentScroll = window.scrollY || document.documentElement.scrollTop;
            // Hysteresis threshold to prevent jitter when scrolling near boundary
            if (currentScroll > 75 && !isScrolled.value) {
                isScrolled.value = true;
            } else if (currentScroll < 35 && isScrolled.value) {
                isScrolled.value = false;
            }
            ticking = false;
        });
        ticking = true;
    }
};

const scrollToTop = (e) => {
    if (isScrolled.value) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', onScroll);
});
</script>

<template>
    <header
        class="fixed inset-x-0 top-3.5 z-50 flex justify-center px-4 pointer-events-none transition-transform duration-300 ease-out will-change-transform"
        :class="isScrolled ? 'translate-y-[-2px]' : 'translate-y-0'"
    >
        <nav
            aria-label="Navigasi Utama"
            class="pointer-events-auto rounded-full flex items-center transition-all duration-400 relative overflow-hidden backdrop-blur-2xl will-change-[width,max-width,transform]"
            :class="[
                isScrolled
                    ? 'w-14 h-14 justify-center p-0 shadow-[0_16px_36px_rgba(0,0,0,0.50)] hover:scale-105 hover:shadow-[0_0_24px_rgba(190,35,136,0.60)] cursor-pointer'
                    : 'w-full max-w-4xl h-14 justify-between py-2 px-5 sm:px-6 gap-3 sm:gap-6 shadow-[0_20px_50px_-10px_rgba(0,0,0,0.50)]'
            ]"
            style="
                background: linear-gradient(135deg, rgba(250, 239, 219, 0.26) 0%, rgba(255, 255, 255, 0.16) 50%, rgba(250, 239, 219, 0.20) 100%);
                backdrop-filter: blur(28px) saturate(190%);
                -webkit-backdrop-filter: blur(28px) saturate(190%);
                border: 1.2px solid rgba(250, 239, 219, 0.35);
                box-shadow: inset 0 2px 3px 0 rgba(255, 255, 255, 0.50), inset 0 -1.5px 2px 0 rgba(0, 0, 0, 0.25), 0 20px 45px -10px rgba(0, 0, 0, 0.55), 0 0 25px rgba(250, 239, 219, 0.10);
                transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1);
            "
        >
            <!-- Specular Top Highlight Beam (Frosted Glass Edge) -->
            <div
                class="absolute inset-x-6 top-0 h-[1.5px] bg-gradient-to-r from-transparent via-white/70 to-transparent pointer-events-none"
                aria-hidden="true"
            ></div>

            <!-- Logo Delixie (When Scrolled: Centered icon only, clicks to top) -->
            <Link
                href="/"
                @click="scrollToTop"
                :title="isScrolled ? 'Kembali ke atas' : 'Delixie Platform'"
                class="flex items-center justify-center hover:opacity-90 transition-opacity duration-200 group shrink-0"
                :class="isScrolled ? 'w-full h-full' : ''"
            >
                <DelixieLogo
                    :size-class="isScrolled ? 'w-8 h-8' : 'w-7 h-7'"
                    :show-wordmark="!isScrolled"
                    wordmark-class="font-extrabold tracking-tight text-[#FAEFDB] text-base sm:text-lg drop-shadow-xs"
                />
            </Link>

            <!-- Nav Links & Auth CTA (Smoothly faded without layout break) -->
            <div
                class="flex items-center justify-between flex-1 gap-3 sm:gap-6 transition-all duration-300 overflow-hidden whitespace-nowrap"
                :class="[
                    isScrolled
                        ? 'opacity-0 max-w-0 pointer-events-none'
                        : 'opacity-100 max-w-full'
                ]"
            >
                <!-- Nav Links -->
                <div class="hidden md:flex items-center font-bold text-[#FAEFDB] gap-6 text-xs">
                    <button
                        type="button"
                        @click="emit('scrollTo', 'track')"
                        class="hover:text-white transition-colors duration-200 cursor-pointer drop-shadow-xs"
                    >
                        Cek Resi
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'tariff')"
                        class="hover:text-white transition-colors duration-200 cursor-pointer drop-shadow-xs"
                    >
                        Cek Tarif
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'hubs')"
                        class="hover:text-white transition-colors duration-200 cursor-pointer drop-shadow-xs"
                    >
                        Jaringan Hub
                    </button>
                    <a
                        href="#bento"
                        class="hover:text-white transition-colors duration-200 cursor-pointer drop-shadow-xs"
                    >
                        Arsitektur
                    </a>
                </div>

                <!-- Auth CTA: Magenta Pill -->
                <div class="flex items-center gap-2 shrink-0">
                    <Link
                        v-if="authUser"
                        href="/dashboard"
                        class="rounded-full bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white font-bold transition-all duration-200 inline-flex items-center gap-2 px-5 py-2 text-xs shadow-md shadow-[#BE2388]/30 cursor-pointer"
                    >
                        <span>Dashboard</span>
                        <i class="bi bi-arrow-up-right text-[10px]" aria-hidden="true"></i>
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="rounded-full bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white font-bold transition-all duration-200 inline-flex items-center gap-2 px-5 py-2 text-xs shadow-md shadow-[#BE2388]/30 cursor-pointer"
                    >
                        <span>Masuk Portal</span>
                        <i class="bi bi-arrow-up-right text-[10px]" aria-hidden="true"></i>
                    </Link>
                </div>
            </div>
        </nav>
    </header>
</template>
