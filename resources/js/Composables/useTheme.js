import { computed, ref } from 'vue';

const STORAGE_KEY = 'delixie.theme';

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

const readInitialTheme = () => {
    if (typeof window === 'undefined') return 'light';
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'dark' || stored === 'light') return stored;
    } catch {
        // Ignore restricted storage environments.
    }
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
};

export const currentTheme = ref(readInitialTheme());

function applyThemeClass(nextTheme) {
    currentTheme.value = nextTheme;
    if (typeof document === 'undefined') return;
    document.documentElement.classList.toggle('dark', nextTheme === 'dark');
    try {
        window.localStorage.setItem(STORAGE_KEY, nextTheme);
    } catch {
        // Ignore storage write errors.
    }
}

export function initTheme() {
    applyThemeClass(readInitialTheme());
}

/**
 * Toggle between light and dark themes using a radial View Transition from
 * the trigger button center, falling back to CSS color transitions.
 */
export function toggleTheme(event) {
    const nextTheme = currentTheme.value === 'dark' ? 'light' : 'dark';
    if (typeof document === 'undefined' || prefersReducedMotion()) {
        applyThemeClass(nextTheme);
        return;
    }

    const trigger = event?.currentTarget;
    const rect = trigger?.getBoundingClientRect?.();
    const x = rect ? rect.left + rect.width / 2 : window.innerWidth / 2;
    const y = rect ? rect.top + rect.height / 2 : 0;
    const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y)
    );

    if (typeof document.startViewTransition === 'function') {
        const root = document.documentElement;
        root.classList.add('theme-view-transition');
        const transition = document.startViewTransition(() => {
            applyThemeClass(nextTheme);
        });

        transition.ready
            .then(() => {
                document.documentElement.animate(
                    {
                        clipPath: [
                            `circle(0px at ${x}px ${y}px)`,
                            `circle(${endRadius}px at ${x}px ${y}px)`,
                        ],
                    },
                    {
                        duration: 500,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        pseudoElement: '::view-transition-new(root)',
                    }
                );
            })
            .catch(() => {})
            .finally(() => {
                transition.finished?.finally(() => root.classList.remove('theme-view-transition'));
            });
        return;
    }

    document.documentElement.classList.add('theme-transitioning');
    applyThemeClass(nextTheme);
    window.setTimeout(() => {
        document.documentElement.classList.remove('theme-transitioning');
    }, 380);
}

export function useTheme() {
    const isDark = computed(() => currentTheme.value === 'dark');
    return {
        theme: currentTheme,
        isDark,
        toggleTheme,
    };
}
