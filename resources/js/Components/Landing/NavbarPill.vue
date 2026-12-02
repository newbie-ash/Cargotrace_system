<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';
import { useI18n } from '@/Utils/i18n';

const { t } = useI18n();

defineProps({
    authUser: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['scrollTo']);

const isScrolled = ref(false);
const navRef = ref(null);
const manuallyExpanded = ref(false);
let expandedAtScroll = 0;
let ticking = false;

const updateScrollState = () => {
    const currentScroll = window.scrollY || document.documentElement.scrollTop;
    if (currentScroll < 35 || (manuallyExpanded.value && Math.abs(currentScroll - expandedAtScroll) > 48)) {
        manuallyExpanded.value = false;
    }
    if (manuallyExpanded.value) {
        isScrolled.value = false;
    } else if (currentScroll > 75) {
        isScrolled.value = true;
    } else if (currentScroll < 35) {
        isScrolled.value = false;
    }
};

const onScroll = () => {
    if (!ticking) {
        window.requestAnimationFrame(() => {
            updateScrollState();
            ticking = false;
        });
        ticking = true;
    }
};

const onLogoClick = () => {
    if (isScrolled.value) {
        expandedAtScroll = window.scrollY || document.documentElement.scrollTop;
        manuallyExpanded.value = true;
        isScrolled.value = false;
    } else if (window.scrollY > 35) {
        window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
};

const closeOnOutsideClick = (event) => {
    if (manuallyExpanded.value && !navRef.value?.contains(event.target)) {
        manuallyExpanded.value = false;
        updateScrollState();
    }
};

const closeOnEscape = (event) => {
    if (event.key === 'Escape' && manuallyExpanded.value) {
        manuallyExpanded.value = false;
        updateScrollState();
        navRef.value?.querySelector('button')?.focus();
    }
};

onMounted(() => {
    updateScrollState();
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('pointerdown', closeOnOutsideClick);
    document.addEventListener('keydown', closeOnEscape);
});

onUnmounted(() => {
    window.removeEventListener('scroll', onScroll);
    document.removeEventListener('pointerdown', closeOnOutsideClick);
    document.removeEventListener('keydown', closeOnEscape);
});
</script>

<template>
    <header
        class="fixed inset-x-0 top-4 z-50 flex justify-center px-4 pointer-events-none motion-safe:transition-transform motion-safe:duration-500 motion-safe:ease-out"
        :class="isScrolled ? 'translate-y-[-2px]' : 'translate-y-0'"
    >
        <nav
            ref="navRef"
            aria-label="Navigasi Utama"
            class="pointer-events-auto max-w-4xl rounded-full flex items-center motion-safe:transition-[width,height,padding,box-shadow] motion-safe:duration-500 motion-safe:ease-[cubic-bezier(0.22,1,0.36,1)] relative overflow-hidden bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7]"
            :class="[
                isScrolled
                    ? 'w-12 h-12 justify-center p-0 shadow-md'
                    : 'w-full max-w-4xl h-14 justify-between py-2 px-4 sm:px-6 gap-3 sm:gap-6'
            ]"
        >
            <!-- Logo Delixie -->
            <button
                type="button"
                @click="onLogoClick"
                :aria-label="isScrolled ? 'Buka navigasi' : 'Kembali ke atas'"
                :aria-expanded="!isScrolled"
                class="flex items-center justify-center hover:opacity-90 transition-opacity duration-200 group shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F43F5E]"
                :class="isScrolled ? 'w-full h-full' : ''"
            >
                <DelixieLogo
                    :size-class="isScrolled ? 'w-7 h-7' : 'w-6 h-6'"
                    :show-wordmark="!isScrolled"
                    wordmark-class="font-bold tracking-tight text-[#F0F5F7] text-base"
                />
            </button>

            <!-- Nav Links & Auth CTA (Brickwise & BloomFi Style) -->
            <div
                :inert="isScrolled ? '' : null"
                :aria-hidden="isScrolled"
                class="flex items-center justify-end md:justify-between flex-1 gap-3 sm:gap-6 motion-safe:transition-[opacity,max-width] motion-safe:duration-300 overflow-hidden whitespace-nowrap"
                :class="[
                    isScrolled
                        ? 'opacity-0 max-w-0 pointer-events-none'
                        : 'opacity-100 max-w-full motion-safe:delay-100'
                ]"
            >
                <!-- Nav Links -->
                <div class="hidden md:flex items-center text-[#B8D0DE] font-medium gap-7 text-xs">
                    <button
                        type="button"
                        @click="emit('scrollTo', 'track')"
                        class="hover:text-[#F0F5F7] transition-colors duration-150 cursor-pointer"
                    >
                        {{ t('nav.track_instant') }}
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'tariff')"
                        class="hover:text-[#F0F5F7] transition-colors duration-150 cursor-pointer"
                    >
                        {{ t('nav.tariff_calculator') }}
                    </button>
                    <button
                        type="button"
                        @click="emit('scrollTo', 'hubs')"
                        class="hover:text-[#F0F5F7] transition-colors duration-150 cursor-pointer"
                    >
                        {{ t('nav.hub_network') }}
                    </button>
                    <a
                        href="#bento"
                        class="hover:text-[#F0F5F7] transition-colors duration-150 cursor-pointer"
                    >
                        {{ t('nav.advantages') }}
                    </a>
                </div>

                <!-- Language Toggle & Auth CTA -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <LanguageToggle />

                    <Link
                        v-if="authUser"
                        href="/dashboard"
                        class="rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] font-medium transition-all duration-200 inline-flex items-center gap-1.5 px-5 py-2 text-xs shadow-xs cursor-pointer"
                    >
                        <span>{{ t('nav.dashboard') }}</span>
                        <i class="bi bi-arrow-right text-[11px]" aria-hidden="true"></i>
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] font-medium transition-all duration-200 inline-flex items-center gap-1.5 px-5 py-2 text-xs shadow-xs cursor-pointer"
                    >
                        <span>{{ t('nav.login') }}</span>
                        <i class="bi bi-arrow-right text-[11px]" aria-hidden="true"></i>
                    </Link>
                </div>
            </div>
        </nav>
    </header>
</template>
