<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { usePageEntrance } from '@/Composables/useGsapMotion';
import { useSakuraRain } from '@/Composables/useSakuraRain';
import { useTheme } from '@/Composables/useTheme';

const props = defineProps({ editorial: Boolean });

const guestSlotRef = ref(null);
const { isDark } = useTheme();
if (props.editorial) {
    useSakuraRain();
}
usePageEntrance(guestSlotRef, { splitColumns: true });
</script>

<template>
    <div :class="editorial ? ['auth-stage', { 'auth-stage--dark': isDark }] : 'min-h-screen bg-[#101820] text-[#F0F5F7] flex flex-col justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8 relative selection:bg-[#F43F5E] selection:text-white'">
        <DynamicIslandToast />
        <div ref="guestSlotRef" :class="editorial ? 'auth-frame' : 'relative z-10 w-full'">
            <div v-if="editorial" class="auth-shell">
                <div class="auth-art">
                    <img :src="'/images/delixie-hero/auth-harbor.webp'" alt="" width="1122" height="1402" class="auth-art-image" />
                    <Link href="/" class="auth-brand group" aria-label="Delixie, kembali ke beranda">
                        <DelixieLogo size-class="size-7" wordmark-class="text-lg font-extrabold tracking-tight text-white" />
                    </Link>
                    <p>Dari pelabuhan<br />hingga tujuan.</p>
                </div>
                <main class="auth-panel">
                    <div class="auth-panel-inner">
                        <div class="auth-panel-bar">
                            <Link href="/" class="auth-mobile-brand inline-flex" aria-label="Delixie, kembali ke beranda">
                                <DelixieLogo size-class="size-8 rounded-xl bg-[#4a4640] dark:bg-[#280B75] p-1.5" wordmark-class="text-lg font-extrabold text-[#211923] dark:text-[#E8DFFF]" />
                            </Link>
                            <ThemeToggle compact />
                        </div>
                        <slot />
                    </div>
                </main>
            </div>
            <slot v-else />
        </div>
    </div>
</template>

<style scoped>
.auth-stage {
    display: grid;
    min-height: 100dvh;
    place-items: center;
    padding: clamp(.75rem, 3vw, 2.5rem);
    background:
        linear-gradient(120deg, #100b2094, #10152553 55%, #090b19b3),
        url('/images/delixie-hero/auth-harbor.webp') center 54% / cover no-repeat #121620;
    color: #211923;
}
.auth-frame { width: min(100%, 72rem); }
.auth-shell {
    display: grid;
    gap: .55rem;
    padding: .55rem;
    border: 1px solid #fff8;
    border-radius: clamp(1.25rem, 3vw, 2.25rem);
    background: #fcf9f6;
    box-shadow: 0 1.5rem 5rem #05071166;
}
.auth-art {
    position: relative;
    isolation: isolate;
    display: flex;
    min-height: 9.25rem;
    flex-direction: column;
    align-items: flex-start;
    justify-content: space-between;
    padding: clamp(1.25rem, 4vw, 2.6rem);
    border-radius: clamp(.9rem, 2.5vw, 1.75rem);
    overflow: hidden;
    background: #141627;
    color: #fff;
}
.auth-art-image, .auth-art::before { position: absolute; inset: 0; width: 100%; height: 100%; }
.auth-art-image { z-index: -2; object-fit: cover; object-position: center 62%; }
.auth-art::before {
    z-index: -1;
    background: linear-gradient(180deg, #0b0f225e, #0b0f2200 47%, #08091de8);
    content: "";
}
.auth-brand {
    display: inline-flex;
    align-self: flex-end;
    min-height: 2.75rem;
    align-items: center;
    border-radius: .25rem;
    text-shadow: 0 1px 8px #060913;
}
.auth-art p {
    max-width: 12ch;
    font: 400 clamp(2.25rem, 5vw, 4.7rem)/.96 Georgia, "Times New Roman", serif;
    letter-spacing: -.055em;
}
.auth-panel { display: grid; align-items: center; padding: clamp(1.25rem, 4vw, 3.25rem); }
.auth-panel-inner { position: relative; width: min(100%, 25rem); margin-inline: auto; }
.auth-panel-bar {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    margin-bottom: .75rem;
}
.auth-mobile-brand { display: none; }
.auth-panel :deep(.auth-heading) {
    margin-bottom: 1.5rem;
    font: 400 clamp(2.2rem, 5vw, 3.4rem)/1 Georgia, "Times New Roman", serif;
    letter-spacing: -.045em;
}
.auth-panel :deep(.auth-input) {
    width: 100%;
    min-height: 3rem;
    border: 1px solid #d9d0d7;
    border-radius: .75rem;
    background: #fff;
    padding: .6rem .85rem;
    font-size: 1rem;
    color: #211923;
}
.auth-panel :deep(.auth-input--password) { padding-inline-end: 3rem; }
.auth-panel :deep(.auth-submit) {
    display: flex;
    min-height: 3rem;
    width: 100%;
    align-items: center;
    justify-content: center;
    gap: .6rem;
    border-radius: .8rem;
    background: #b40062;
    font-weight: 650;
    color: #fff;
}
.auth-panel :deep(.auth-submit:hover:not(:disabled)) { background: #93004e; }
.auth-panel :deep(.auth-submit:disabled) { opacity: .65; }
.auth-shell :deep(:focus-visible) { outline: 2px solid #b40062; outline-offset: 3px; }
.auth-art :deep(:focus-visible) { outline-color: #ffc6e3; }
.auth-panel :deep(.auth-input[aria-invalid="true"]) { border-color: #a5143d; }
.auth-panel :deep(.auth-error) { margin-top: .35rem; color: #a5143d; font-size: .8rem; }
.auth-panel :deep(.auth-text-link) { color: #9a0054; font-weight: 650; text-underline-offset: .2em; }
.auth-panel :deep(.auth-text-link:hover) { text-decoration: underline; }

.auth-stage--dark {
    background:
        linear-gradient(120deg, rgba(20, 3, 62, 0.8), rgba(30, 5, 94, 0.5) 55%, rgba(20, 3, 62, 0.86)),
        url('/images/delixie-hero/auth-harbor.webp') center 54% / cover no-repeat #14033E;
    color: #E8DFFF;
}
.auth-stage--dark .auth-shell {
    border-color: rgba(150, 109, 255, 0.26);
    background: #1E055E;
    box-shadow: 0 1.5rem 5rem rgba(7, 1, 24, 0.65);
}
.auth-stage--dark .auth-panel :deep(.auth-input) {
    border-color: rgba(150, 109, 255, 0.3);
    background: #14033E;
    color: #E8DFFF;
}
.auth-stage--dark .auth-panel :deep(.auth-input::placeholder) {
    color: #BEB0EA;
}
.auth-stage--dark .auth-panel :deep(.auth-submit) {
    background: #966DFF;
    color: #1E055E;
}
.auth-stage--dark .auth-panel :deep(.auth-submit:hover:not(:disabled)) {
    background: #AA88FF;
}
.auth-stage--dark .auth-shell :deep(:focus-visible) {
    outline-color: #966DFF;
}
.auth-stage--dark .auth-panel :deep(.auth-text-link) {
    color: #E8DFFF;
}
.auth-stage--dark .auth-panel :deep(.auth-error) {
    color: #FDA4AF;
}

@media (min-width: 48rem) {
    .auth-shell { grid-template-columns: minmax(0, 1.12fr) minmax(0, 1fr); }
    .auth-art { min-height: min(40rem, 78svh); }
}
@media (max-width: 47.999rem) {
    .auth-art p { display: none; }
    .auth-panel { padding-block: .75rem 1.5rem; }
}
@media (max-height: 690px) and (max-width: 47.999rem) {
    .auth-art { display: none; }
    .auth-panel-bar { justify-content: space-between; }
    .auth-mobile-brand { display: inline-flex; }
}
</style>
