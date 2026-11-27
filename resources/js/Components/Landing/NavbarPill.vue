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
        class="fixed inset-x-0 top-4 z-50 flex justify-center px-4 pointer-events-none transition-transform duration-300 ease-out will-change-transform"
        :class="isScrolled ? 'translate-y-[-2px]' : 'translate-y-0'"
    >
        <nav
            aria-label="Navigasi Utama"
            class="pointer-events-auto rounded-full flex items-center transition-all duration-300 relative overflow-hidden bg-white/95 border border-slate-200/90 shadow-sm"
            :class="[
                isScrolled
                    ? 'w-12 h-12 justify-center p-0 shadow-md hover:scale-105 cursor-pointer'
                    : 'w-full max-w-4xl h-14 justify-between py-2 px-6 gap-6'
            ]"
        >
            <!-- Logo Delixie -->
            <Link
                href="/"
                @click="scrollToTop"
                :title="isScrolled ? 'Kembali ke atas' : 'Delixie Platform'"
                class="flex items-center justify-center hover:opacity-90 transition-opacity duration-200 group shrink-0"
                :class="isScrolled ? 'w-full h-full' : ''"
            >
                <DelixieLogo
                    :size-class="isScrolled ? 'w-7 h-7' : 'w-6 h-6'"
                    :show-wordmark="!isScrolled"
                    wordmark-class="font-bold tracking-tight text-[#1D1D1F] text-base"
                />
            </Link>

            <!-- Nav Links & Auth CTA (Brickwise & BloomFi Style) -->
            <div
                class="flex items-center justify-between flex-1 gap-6 transition-all duration-200 overflow-hidden whitespace-nowrap"
                :class="[
                    isScrolled
                        ? 'opacity-0 max-w-0 pointer-events-none'
                        : 'opacity-100 max-w-full'
                ]"
            >
                <!-- Nav Links -->
                <div class="hidden md:flex items-center text-[#6E6E73] font-medium gap-7 text-xs">
                    <button
                        type="button"
                        @click="emit('scrollTo', 'track')"
                        class="hover:text-[#1D1D1F] transition-colors duration-150 cursor-pointer"
                    >
                        Cek Resi
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'tariff')"
                        class="hover:text-[#1D1D1F] transition-colors duration-150 cursor-pointer"
                    >
                        Kalkulator Tarif
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'hubs')"
                        class="hover:text-[#1D1D1F] transition-colors duration-150 cursor-pointer"
                    >
                        Jaringan Hub
                    </button>
                    <a
                        href="#bento"
                        class="hover:text-[#1D1D1F] transition-colors duration-150 cursor-pointer"
                    >
                        Keunggulan
                    </a>
                </div>

                <!-- Auth CTA: Black Pill Button (Apple / BloomFi / Brickwise) -->
                <div class="flex items-center gap-3 shrink-0">
                    <Link
                        v-if="authUser"
                        href="/dashboard"
                        class="rounded-full bg-[#1D1D1F] hover:bg-[#2D2D2F] text-white font-medium transition-all duration-200 inline-flex items-center gap-1.5 px-5 py-2 text-xs shadow-xs cursor-pointer"
                    >
                        <span>Dashboard</span>
                        <i class="bi bi-arrow-right text-[11px]" aria-hidden="true"></i>
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="rounded-full bg-[#1D1D1F] hover:bg-[#2D2D2F] text-white font-medium transition-all duration-200 inline-flex items-center gap-1.5 px-5 py-2 text-xs shadow-xs cursor-pointer"
                    >
                        <span>Masuk Akun</span>
                        <i class="bi bi-arrow-right text-[11px]" aria-hidden="true"></i>
                    </Link>
                </div>
            </div>
        </nav>
    </header>
</template>
