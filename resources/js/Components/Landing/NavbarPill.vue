<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Menu, X } from 'lucide-vue-next';
import { Link } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import LanguageToggle from '@/Components/LanguageToggle.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { scrollToTarget } from '@/Composables/useLenis';
import { useI18n } from '@/Utils/i18n';

defineProps({ accountHref: { type: String, required: true } });
const emit = defineEmits(['scrollTo', 'replaySplash']);
const { isId, t } = useI18n();
const nav = ref(null);
const logoButton = ref(null);
const menuOpen = ref(false);
const menuButton = ref(null);
const scrolled = ref(false);
const expandedAt = ref(null);
const pointerNear = ref(false);
const focusInside = ref(false);
const compact = computed(() => scrolled.value && expandedAt.value === null
    && !pointerNear.value && !focusInside.value && !menuOpen.value);
let scrollFrame = 0;
let pointerExitTimer;

function compactWhenScrolled() {
    const position = window.scrollY;
    if (position < 36 || (expandedAt.value !== null && Math.abs(position - expandedAt.value) > 48)) {
        expandedAt.value = null;
    }
    if (position > 76) scrolled.value = true;
    if (position < 36) scrolled.value = false;
    if (!compact.value) return;

    menuOpen.value = false;
    if (nav.value?.contains(document.activeElement)) logoButton.value?.focus({ preventScroll: true });
}

function onScroll() {
    if (scrollFrame) return;
    scrollFrame = window.requestAnimationFrame(() => {
        scrollFrame = 0;
        compactWhenScrolled();
    });
}

function useLogo() {
    if (compact.value && window.matchMedia('(max-width: 63.999rem)').matches) {
        expandedAt.value = window.scrollY;
        menuOpen.value = true;
        return;
    }
    emit('replaySplash');
    scrollToTarget(0);
}

function closeExpanded() {
    window.clearTimeout(pointerExitTimer);
    pointerNear.value = false;
    expandedAt.value = null;
    focusInside.value = false;
    menuOpen.value = false;
    compactWhenScrolled();
}

function onFocusIn(event) {
    focusInside.value = event.target !== logoButton.value;
}

function onFocusOut(event) {
    if (!nav.value?.contains(event.relatedTarget)) {
        focusInside.value = false;
        expandedAt.value = null;
        menuOpen.value = false;
    }
}

function onPointerApproach(event) {
    if (event.pointerType !== 'mouse') return;
    window.clearTimeout(pointerExitTimer);
    pointerNear.value = true;
}

function onPointerExit(event) {
    if (event.pointerType !== 'mouse') return;
    window.clearTimeout(pointerExitTimer);
    pointerExitTimer = window.setTimeout(() => {
        pointerNear.value = false;
        compactWhenScrolled();
    }, 180);
}

function onOutsidePress(event) {
    if (nav.value?.contains(event.target)) return;
    menuOpen.value = false;
    closeExpanded();
}

function track() {
    closeExpanded();
    emit('scrollTo', 'track');
}

function onEscape() {
    if (menuOpen.value) {
        menuOpen.value = false;
        menuButton.value?.focus({ preventScroll: true });
        return;
    }
    closeExpanded();
}

onMounted(() => {
    compactWhenScrolled();
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('pointerdown', onOutsidePress);
});

onUnmounted(() => {
    window.removeEventListener('scroll', onScroll);
    document.removeEventListener('pointerdown', onOutsidePress);
    window.cancelAnimationFrame(scrollFrame);
    window.clearTimeout(pointerExitTimer);
});
</script>

<template>
    <header class="pointer-events-none fixed inset-x-0 top-[max(1rem,env(safe-area-inset-top))] z-40" @keydown.esc="onEscape">
        <nav
            ref="nav"
            :aria-label="t('landing.navigation')"
            class="delixie-pill pointer-events-auto relative mx-auto flex items-center justify-between gap-2 rounded-full text-white"
            :class="{ 'delixie-pill--compact': compact }"
            @pointerenter="onPointerApproach"
            @pointerleave="onPointerExit"
            @focusin="onFocusIn"
            @focusout="onFocusOut"
        >
            <button
                ref="logoButton"
                type="button"
                class="inline-flex min-h-11 min-w-11 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-full text-sm font-bold tracking-tight"
                :aria-label="compact ? t('landing.open_menu') : (isId ? 'Delixie, kembali ke atas' : 'Delixie, back to top')"
                :aria-expanded="compact ? false : undefined"
                :aria-controls="compact ? 'delixie-nav-links delixie-nav-actions' : undefined"
                @click="useLogo"
            >
                <span class="grid size-6 place-items-center rounded-full bg-white/5 ring-1 ring-white/15">
                    <DelixieLogo size-class="size-4" :show-wordmark="false" />
                </span>
                <span v-if="!compact" class="delixie-pill-content">Delixie</span>
            </button>
            <div
                id="delixie-nav-links"
                v-show="!compact"
                :class="menuOpen ? 'flex' : 'hidden'"
                class="delixie-pill-content delixie-mobile-drawer absolute inset-x-0 top-full mt-2.5 flex-col gap-0.5 rounded-3xl border border-white/20 p-4 text-white shadow-2xl lg:static lg:m-0 lg:flex lg:flex-row lg:items-center lg:gap-3 lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none xl:gap-4"
            >
                <a href="#tentang" class="inline-flex min-h-10 items-center rounded-xl px-2.5 text-sm font-medium text-white/90 hover:bg-white/8 hover:text-white lg:min-h-11 lg:px-0 lg:hover:bg-transparent lg:hover:underline" @click="closeExpanded">{{ t('landing.about') }}</a>
                <a href="#layanan" class="inline-flex min-h-10 items-center rounded-xl px-2.5 text-sm font-medium text-white/90 hover:bg-white/8 hover:text-white lg:min-h-11 lg:px-0 lg:hover:bg-transparent lg:hover:underline" @click="closeExpanded">{{ t('landing.services') }}</a>
                <a href="#transportasi" class="inline-flex min-h-10 items-center rounded-xl px-2.5 text-sm font-medium text-white/90 hover:bg-white/8 hover:text-white lg:min-h-11 lg:px-0 lg:hover:bg-transparent lg:hover:underline" @click="closeExpanded">{{ t('landing.transport') }}</a>
                <a href="#bento" class="inline-flex min-h-10 items-center rounded-xl px-2.5 text-sm font-medium text-white/90 hover:bg-white/8 hover:text-white lg:min-h-11 lg:px-0 lg:hover:bg-transparent lg:hover:underline" @click="closeExpanded">{{ t('nav.hub_network') }}</a>
                <button type="button" class="inline-flex min-h-10 cursor-pointer items-center rounded-xl px-2.5 text-left text-sm font-medium text-white/90 hover:bg-white/8 hover:text-white lg:min-h-11 lg:px-0 lg:hover:bg-transparent lg:hover:underline" @click="track">{{ t('hero.cta_track') }}</button>

                <div class="mt-2 border-t border-white/15 pt-3 space-y-3 lg:hidden">
                    <div class="flex items-center justify-between px-2.5">
                        <span class="text-xs font-medium text-white/65">{{ isId ? 'Bahasa' : 'Language' }}</span>
                        <div class="delixie-pill-language"><LanguageToggle compact /></div>
                    </div>
                    <div class="flex items-center justify-between px-2.5">
                        <span class="text-xs font-medium text-white/65">{{ isId ? 'Tema' : 'Theme' }}</span>
                        <ThemeToggle surface="pill" />
                    </div>

                    <div v-if="accountHref === '/dashboard'" class="pt-1">
                        <Link href="/dashboard" class="landing-action landing-action-primary w-full justify-center rounded-full text-sm" @click="closeExpanded">
                            {{ isId ? 'Buka Dashboard' : 'Open Dashboard' }}
                        </Link>
                    </div>
                    <div v-else class="flex flex-col gap-2 pt-1">
                        <Link href="/login" class="inline-flex min-h-10 items-center justify-center rounded-full text-sm font-semibold text-white/90 hover:bg-white/8 hover:text-white transition-colors" @click="closeExpanded">
                            {{ isId ? 'Masuk' : 'Sign In' }}
                        </Link>
                        <Link href="/register" class="landing-action landing-action-primary w-full justify-center rounded-full text-sm" @click="closeExpanded">
                            {{ isId ? 'Daftar' : 'Register' }}
                        </Link>
                    </div>
                </div>
            </div>
            <div id="delixie-nav-actions" v-show="!compact" class="delixie-pill-content flex items-center gap-2 justify-self-end">
                <div class="delixie-pill-language hidden lg:block"><LanguageToggle compact /></div>
                <div class="hidden lg:block"><ThemeToggle compact surface="pill" /></div>
                <button
                    ref="menuButton"
                    type="button"
                    class="grid size-9 shrink-0 place-items-center rounded-full border border-white/25 bg-white/5 text-white hover:bg-white/12 transition-colors cursor-pointer lg:hidden"
                    :aria-label="t(menuOpen ? 'landing.close_menu' : 'landing.open_menu')"
                    :aria-expanded="menuOpen"
                    aria-controls="delixie-nav-links"
                    @click="menuOpen = !menuOpen"
                >
                    <X v-if="menuOpen" :size="17" aria-hidden="true" />
                    <Menu v-else :size="17" aria-hidden="true" />
                </button>
                <Link :href="accountHref" class="landing-action landing-action-primary landing-nav-start hidden lg:inline-flex whitespace-nowrap">
                    {{ accountHref === '/dashboard' ? (isId ? 'Buka Dashboard' : 'Open Dashboard') : t('nav.login') }}
                </Link>
            </div>
        </nav>
    </header>
</template>

<style scoped>
.delixie-pill {
    isolation: isolate;
    width: min(calc(100% - 2rem), 60rem);
    min-height: 3.125rem;
    padding: .125rem clamp(.6rem, 1.3vw, .95rem);
    border: 1px solid var(--landing-pill-border, rgb(255 255 255 / .24));
    background: var(--landing-pill-bg, #22232b);
    box-shadow: 0 10px 26px rgb(12 13 18 / .21), inset 0 1px 0 rgb(255 255 255 / .22);
    transition: width .42s cubic-bezier(.22, 1, .36, 1), min-height .42s, padding .42s;
}

.delixie-pill--compact {
    width: 3rem;
    min-height: 3rem;
    justify-content: center;
    padding: 0;
}

@media (any-hover: hover) and (any-pointer: fine) {
    .delixie-pill::before {
        content: "";
        position: absolute;
        inset: -12px;
        z-index: -1;
        border-radius: inherit;
    }
}

.delixie-mobile-drawer {
    background: var(--landing-drawer-bg, #1f1f27);
}

@media (max-width: 63.999rem) {
    .delixie-mobile-drawer.flex {
        transform-origin: top center;
        animation: delixie-drawer-in .26s cubic-bezier(.22, 1, .36, 1) both;
    }

    @keyframes delixie-drawer-in {
        from {
            opacity: 0;
            transform: translateY(-6px) scale(.97);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
}

.delixie-pill-language :deep([role="group"]) {
    padding: 2px;
    border: 1px solid rgb(255 255 255 / .16);
    border-radius: 999px;
    background: rgb(255 255 255 / .08);
}

.delixie-pill-language :deep(button) {
    min-width: 1.5rem;
    min-height: 1.5rem;
    padding-inline: .3rem;
    border-radius: 999px;
}

.delixie-pill-language :deep(button span) { font-size: .625rem; }
#delixie-nav-links > :is(a, button) { font-size: .8rem; }
.delixie-pill .landing-nav-start { padding: .25rem .6rem; font-size: .7rem; }

@media (min-width: 64rem) {
    .delixie-pill .landing-nav-start { min-height: 1.75rem; }
}

@media (max-width: 63.999rem) {
    .delixie-pill .landing-nav-start {
        display: none;
    }
}

@supports (backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px)) {
    .delixie-pill {
        background:
            linear-gradient(115deg, rgb(255 255 255 / .12), transparent 34%),
            linear-gradient(180deg, rgb(23 23 30 / .72), rgb(19 19 26 / .84));
        -webkit-backdrop-filter: blur(16px) saturate(1.35);
        backdrop-filter: blur(16px) saturate(1.35);
    }

    .delixie-mobile-drawer {
        background:
            linear-gradient(145deg, rgb(255 255 255 / .08), transparent 40%),
            rgb(22 22 29 / .95);
        -webkit-backdrop-filter: blur(18px) saturate(1.35);
        backdrop-filter: blur(18px) saturate(1.35);
    }
}

@media (min-width: 64rem) {
    .delixie-mobile-drawer {
        background: transparent;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
}

@media (prefers-reduced-transparency: reduce) {
    .delixie-pill,
    .delixie-mobile-drawer {
        background: #22232b;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
}

@media (min-width: 64rem) {
    .delixie-pill:not(.delixie-pill--compact) {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .delixie-pill:not(.delixie-pill--compact) .delixie-pill-content {
        animation: show-pill-content .22s .16s both;
    }
}

@keyframes show-pill-content {
    from { opacity: 0; }
    to { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
    .delixie-pill { transition: none; }
}
</style>
