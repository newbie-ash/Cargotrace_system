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
</script>

<template>
    <footer class="border-t border-white/10 dark:border-[#966DFF]/20 bg-[#101820] dark:bg-[#0D0229] text-[#f8f7f4] dark:text-[#E8DFFF]">
        <div class="landing-frame pt-6 pb-4 lg:pt-8">
            <div class="grid grid-cols-2 gap-x-5 gap-y-4 lg:grid-cols-[2fr_1fr_1fr]">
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
            </div>

            <div class="mt-4 border-t border-white/10 pt-3 text-xs text-slate-400">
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
</style>
