<script setup>
import { computed } from 'vue';
import { Moon, Sun } from 'lucide-vue-next';
import { useTheme } from '@/Composables/useTheme';
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
    surface: {
        type: String,
        default: 'workspace',
    },
});

const { isDark, toggleTheme } = useTheme();
const { isId } = useI18n();

const label = computed(() => {
    if (isId.value) return isDark.value ? 'Beralih ke mode terang' : 'Beralih ke mode gelap';
    return isDark.value ? 'Switch to light mode' : 'Switch to dark mode';
});

const buttonClasses = computed(() => {
    if (props.surface === 'pill') {
        return props.compact
            ? 'grid size-8 shrink-0 place-items-center rounded-full border border-white/18 bg-white/8 text-white/90 hover:bg-white/16 hover:text-white transition-colors cursor-pointer'
            : 'inline-flex h-9 items-center gap-2 rounded-full border border-white/18 bg-white/8 px-3 text-xs font-semibold text-white/90 hover:bg-white/16 hover:text-white transition-colors cursor-pointer';
    }
    return props.compact
        ? 'grid size-8 shrink-0 place-items-center rounded-full border border-workspace-line dark:border-[#966DFF]/35 bg-workspace-subtle dark:bg-[#280B75] text-workspace-ink dark:text-[#E8DFFF] hover:bg-workspace-hover dark:hover:bg-[#351194] hover:border-workspace-brand/50 transition-colors cursor-pointer'
        : 'inline-flex h-9 items-center gap-2 rounded-full border border-workspace-line dark:border-[#966DFF]/35 bg-workspace-subtle dark:bg-[#280B75] px-3 text-xs font-semibold text-workspace-ink dark:text-[#E8DFFF] hover:bg-workspace-hover dark:hover:bg-[#351194] transition-colors cursor-pointer';
});
</script>

<template>
    <button
        type="button"
        :class="buttonClasses"
        :aria-label="label"
        :aria-pressed="isDark"
        :title="label"
        @click="toggleTheme($event)"
    >
        <span class="relative grid size-4 place-items-center">
            <Sun
                :size="15"
                :class="[
                    'absolute transition-all duration-300',
                    isDark ? 'rotate-0 scale-100 opacity-100 text-[#E8DFFF]' : '-rotate-90 scale-0 opacity-0'
                ]"
                aria-hidden="true"
            />
            <Moon
                :size="14"
                :class="[
                    'absolute transition-all duration-300',
                    isDark ? 'rotate-90 scale-0 opacity-0' : 'rotate-0 scale-100 opacity-100'
                ]"
                aria-hidden="true"
            />
        </span>
        <span v-if="!compact">{{ isDark ? (isId ? 'Gelap' : 'Dark') : (isId ? 'Terang' : 'Light') }}</span>
    </button>
</template>
