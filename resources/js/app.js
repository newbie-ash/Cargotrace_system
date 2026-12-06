import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { MotionConfig } from 'motion-v';
import { initLenis } from './Composables/useLenis';
import { initTheme } from './Composables/useTheme';
import { t, setLocale, currentLocale } from './Utils/i18n';

const appName = 'Delixie';
const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const page = pages[`./Pages/${name}.vue`];
        if (!page) {
            throw new Error(`Inertia page not found: ./Pages/${name}.vue`);
        }
        return page();
    },
    setup({ el, App, props, plugin }) {
        // If backend passed a locale prop and localStorage is empty, align it
        if (props.initialPage?.props?.locale && !localStorage.getItem('cargotrace_locale')) {
            currentLocale.value = props.initialPage.props.locale;
        }

        const app = createApp({
            render: () => h(MotionConfig, { reducedMotion: 'user' }, () => h(App, props)),
        });
        app.use(plugin);
        app.config.globalProperties.$t = t;
        app.provide('locale', currentLocale);
        app.provide('setLocale', setLocale);
        initTheme();
        app.mount(el);
        initLenis();
    },
    progress: {
        color: '#F43F5E',
        showSpinner: false,
    },
});
