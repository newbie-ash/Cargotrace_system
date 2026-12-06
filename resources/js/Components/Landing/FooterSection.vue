<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import { useI18n } from '@/Utils/i18n';

defineEmits(['scrollTo']);

const page = usePage();
const { isId, t } = useI18n();
const navigation = [
    { href: '#tentang', label: 'landing.about' },
    { href: '#layanan', label: 'landing.services' },
    { href: '#transportasi', label: 'landing.transport' },
    { href: '#bento', label: 'nav.hub_network' },
];
const contacts = [
    { label: 'Instagram', handle: '@fkrisinulingga', href: 'https://www.instagram.com/fkrisinulingga?jplx=MThza2prMnIwcDlsOQ==', icon: 'bi-instagram' },
    { label: 'WhatsApp', handle: '+62 895-6013-22323', href: 'https://wa.me/62895601322323?text=Halo%20Dev%20CargoTrace%2C%20saya%20ingin%20bertanya%20bertanya%20seputar%20web.', icon: 'bi-whatsapp' },
    { label: 'Telegram', handle: '@Fikri_DiGebukAI', href: 'https://t.me/Fikri_DiGebukAI', icon: 'bi-telegram' },
];
</script>

<template>
    <footer class="relative overflow-hidden border-t border-white/10 dark:border-[#966DFF]/20 bg-[#101820] dark:bg-[#0D0229] text-[#f8f7f4] dark:text-[#E8DFFF]">
        <div class="relative z-10 landing-frame pt-6 pb-4 lg:pt-8">
            <div class="grid grid-cols-2 gap-x-5 gap-y-5 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
                <div class="col-span-2 lg:col-span-1">
                    <a href="/" class="group inline-flex min-h-11 items-center lg:min-h-8">
                        <DelixieLogo
                            size-class="size-6"
                            wordmark-class="text-lg font-extrabold tracking-tight text-[#f8f7f4] dark:text-[#E8DFFF]"
                        />
                    </a>
                    <p class="mt-1 max-w-[22rem] text-sm leading-5 text-slate-300">
                        {{ t('hero.title') }}
                    </p>
                </div>

                <nav aria-labelledby="footer-navigation">
                    <h2 id="footer-navigation" class="footer-heading">
                        {{ isId ? 'Navigasi' : 'Navigation' }}
                    </h2>
                    <ul>
                        <li v-for="item in navigation" :key="item.href">
                            <a :href="item.href" class="footer-link">{{ t(item.label) }}</a>
                        </li>
                    </ul>
                </nav>

                <nav aria-labelledby="footer-access">
                    <h2 id="footer-access" class="footer-heading">
                        {{ isId ? 'Portal & Akses' : 'Portal & Access' }}
                    </h2>
                    <ul>
                        <li>
                            <button type="button" class="footer-link" @click="$emit('scrollTo', 'track')">
                                {{ t('hero.cta_track') }}
                            </button>
                        </li>
                        <li>
                            <button type="button" class="footer-link" @click="$emit('scrollTo', 'tariff')">
                                {{ t('nav.tariff_calculator') }}
                            </button>
                        </li>
                        <template v-if="page.props.auth?.user">
                            <li><a href="/dashboard" class="footer-link">{{ isId ? 'Buka Dashboard' : 'Open Dashboard' }}</a></li>
                            <li><Link href="/logout" method="post" as="button" replace class="footer-link">{{ isId ? 'Keluar' : 'Sign out' }}</Link></li>
                        </template>
                        <template v-else>
                            <li><a href="/login" class="footer-link">{{ t('nav.login') }}</a></li>
                            <li><a href="/register" class="footer-link">{{ t('nav.register') }}</a></li>
                        </template>
                    </ul>
                </nav>

                <nav aria-labelledby="footer-contact" class="col-span-2 lg:col-span-1">
                    <h2 id="footer-contact" class="footer-heading">
                        {{ isId ? 'Kontak' : 'Contact' }}
                    </h2>
                    <ul>
                        <li v-for="item in contacts" :key="item.label">
                            <a :href="item.href" target="_blank" rel="noopener noreferrer" class="footer-link gap-2">
                                <i :class="['bi', item.icon, 'text-sm shrink-0']" aria-hidden="true"></i>
                                <span>{{ item.label }} &middot; {{ item.handle }}</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div
                class="footer-silhouette pointer-events-none mt-5 overflow-hidden flex justify-center text-[#f8f7f4]/[0.08] dark:text-[#966DFF]/[0.14]"
                aria-hidden="true"
            >
                <DelixieLogo
                    silhouette
                    class="footer-silhouette-mark"
                    size-class="footer-silhouette-icon"
                    wordmark-class="footer-silhouette-wordmark"
                />
            </div>

            <div class="border-t border-white/15 dark:border-[#966DFF]/25 pt-3.5 pb-2 text-xs text-slate-400">
                <p>&copy; {{ new Date().getFullYear() }} Delixie. {{ isId ? 'Seluruh hak cipta dilindungi.' : 'All rights reserved.' }}</p>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.footer-heading {
    margin-bottom: .3rem;
    color: #a8bece;
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .14em;
    text-transform: uppercase;
}

.footer-link {
    display: inline-flex;
    min-height: 2.75rem;
    align-items: center;
    color: #cbd5e1;
    font-size: .8125rem;
    text-align: left;
}

@media (min-width: 64rem) {
    .footer-link { min-height: 1.85rem; }
}

button.footer-link { cursor: pointer; }
.footer-link:is(:hover, :focus-visible) {
    color: #fff;
    text-decoration: underline;
    text-underline-offset: .25em;
}

.footer-silhouette {
    user-select: none;
    -webkit-mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.95) 12%, rgba(0, 0, 0, 0.25) 86%, transparent 100%);
    mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.95) 12%, rgba(0, 0, 0, 0.25) 86%, transparent 100%);
}

.footer-silhouette-mark {
    gap: clamp(.55rem, 1.8vw, 1.35rem);
    max-width: 100%;
    transform: translateY(10%);
}

.footer-silhouette :deep(.footer-silhouette-icon) {
    width: clamp(2.4rem, 6.8vw, 5.5rem);
    height: clamp(2.4rem, 6.8vw, 5.5rem);
}

.footer-silhouette :deep(.footer-silhouette-wordmark) {
    font-size: clamp(2.7rem, 8.2vw, 6.6rem);
    font-weight: 800;
    letter-spacing: -0.045em;
    line-height: 0.85;
    color: currentColor;
}
</style>
