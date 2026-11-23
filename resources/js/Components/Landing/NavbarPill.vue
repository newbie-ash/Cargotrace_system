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

const handleScroll = () => {
    isScrolled.value = window.scrollY > 50;
};

const scrollToTop = (e) => {
    if (isScrolled.value) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
    <header
        class="fixed inset-x-0 z-50 flex justify-center px-4 pointer-events-none transition-all duration-500 ease-out"
        :class="isScrolled ? 'top-3' : 'top-5'"
    >
        <nav
            aria-label="Navigasi Utama"
            class="pointer-events-auto w-full rounded-full flex items-center transition-all duration-500 ease-out relative overflow-hidden backdrop-blur-2xl"
            :class="[
                isScrolled
                    ? 'max-w-[56px] h-14 justify-center p-0 shadow-[0_20px_45px_rgba(0,0,0,0.55)] hover:scale-110 hover:shadow-[0_0_28px_rgba(190,35,136,0.65)] cursor-pointer'
                    : 'max-w-4xl justify-between py-2.5 px-6 gap-4 sm:gap-8 shadow-[0_20px_50px_-10px_rgba(0,0,0,0.50)]'
            ]"
            style="
                background: linear-gradient(135deg, rgba(250, 239, 219, 0.26) 0%, rgba(255, 255, 255, 0.16) 50%, rgba(250, 239, 219, 0.20) 100%);
                backdrop-filter: blur(32px) saturate(200%);
                -webkit-backdrop-filter: blur(32px) saturate(200%);
                border: 1.2px solid rgba(250, 239, 219, 0.35);
                box-shadow: inset 0 2px 3px 0 rgba(255, 255, 255, 0.50), inset 0 -1.5px 2px 0 rgba(0, 0, 0, 0.25), 0 20px 45px -10px rgba(0, 0, 0, 0.55), 0 0 25px rgba(250, 239, 219, 0.10);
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
                class="flex items-center justify-center hover:opacity-90 transition group shrink-0"
                :class="isScrolled ? 'w-full h-full' : ''"
            >
                <DelixieLogo
                    :size-class="isScrolled ? 'w-8 h-8' : 'w-7 h-7'"
                    :show-wordmark="!isScrolled"
                    wordmark-class="font-extrabold tracking-tight text-[#FAEFDB] text-base sm:text-lg transition-all duration-300 drop-shadow-xs"
                />
            </Link>

            <!-- Nav Links & Auth CTA (Smoothly hidden when scrolled to leave only logo) -->
            <div
                v-show="!isScrolled"
                class="flex items-center justify-between flex-1 gap-4 sm:gap-8 transition-opacity duration-300"
            >
                <!-- Nav Links -->
                <div class="hidden md:flex items-center font-bold text-[#FAEFDB] gap-7 text-xs">
                    <button
                        type="button"
                        @click="emit('scrollTo', 'track')"
                        class="hover:text-white transition cursor-pointer drop-shadow-xs"
                    >
                        Cek Resi
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'tariff')"
                        class="hover:text-white transition cursor-pointer drop-shadow-xs"
                    >
                        Cek Tarif
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'hubs')"
                        class="hover:text-white transition cursor-pointer drop-shadow-xs"
                    >
                        Jaringan Hub
                    </button>
                    <a
                        href="#bento"
                        class="hover:text-white transition cursor-pointer drop-shadow-xs"
                    >
                        Arsitektur
                    </a>
                </div>

                <!-- Auth CTA: Magenta Pill matching reference -->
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
