<script setup>
import { usePage } from '@inertiajs/vue3';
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
    <footer class="border-t border-white/10 bg-[#101820] text-[var(--landing-paper)]">
        <div class="landing-frame pt-12 pb-7 sm:pt-16 lg:pt-20">
            <div class="grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
                <div class="sm:col-span-2 lg:col-span-1">
                    <a href="/" class="group inline-flex min-h-11 items-center">
                        <DelixieLogo
                            size-class="h-8 w-8"
                            wordmark-class="text-2xl font-extrabold tracking-tight text-[var(--landing-paper)]"
                        />
                    </a>
                    <p class="mt-3 max-w-[28rem] text-sm leading-7 text-slate-300 sm:text-base">
                        {{ t('landing.about_description') }}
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
                        <li v-if="page.props.auth?.user">
                            <a href="/dashboard" class="footer-link">{{ t('nav.dashboard') }}</a>
                        </li>
                        <template v-else>
                            <li><a href="/login" class="footer-link">{{ t('nav.login') }}</a></li>
                            <li><a href="/register" class="footer-link">{{ t('nav.register') }}</a></li>
                        </template>
                    </ul>
                </nav>
            </div>

            <div class="mt-10 border-t border-white/10 pt-6 text-sm text-slate-400 sm:mt-14">
                <p>&copy; {{ new Date().getFullYear() }} Delixie. {{ isId ? 'Seluruh hak cipta dilindungi.' : 'All rights reserved.' }}</p>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.footer-heading {
    margin-bottom: .65rem;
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
    font-size: .9375rem;
    text-align: left;
}

button.footer-link { cursor: pointer; }
.footer-link:is(:hover, :focus-visible) {
    color: #fff;
    text-decoration: underline;
    text-underline-offset: .25em;
}
</style>
