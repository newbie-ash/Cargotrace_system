<script setup>
import HubDirectory from './HubDirectory.vue';
import { useI18n } from '@/Utils/i18n';

defineProps({
    locations: { type: Array, required: true },
    examples: { type: Object, required: true },
    selectedCode: { type: String, default: null },
    selectedMode: { type: String, default: null },
});
const view = defineModel({ type: String, required: true });
const emit = defineEmits(['select-hub', 'select-cargo']);
const { t } = useI18n();
</script>

<template>
    <div class="flex min-h-0 min-w-0 flex-col gap-3">
        <div class="flex flex-wrap gap-1.5" role="group" :aria-label="t('landing.hub_directory')">
            <button
                v-for="tab in ['ports', 'cargo']"
                :key="tab"
                type="button"
                :aria-pressed="view === tab"
                class="min-h-11 rounded-full border border-white/15 px-4 text-sm font-semibold text-slate-200 hover:bg-white/10 aria-pressed:border-pink-400/40 aria-pressed:bg-pink-400/15 aria-pressed:text-white"
                @click="view = tab"
            >
                {{ t('landing.hub_' + tab) }}
            </button>
        </div>
        <HubDirectory
            v-show="view === 'ports'"
            :locations="locations"
            :selected-code="selectedCode"
            @select="emit('select-hub', $event)"
        />
        <div v-if="view === 'cargo'" class="rounded-2xl border border-white/10 bg-white/5 p-2">
            <ul v-if="Object.keys(examples).length" class="grid gap-1">
                <li v-for="(example, mode) in examples" :key="mode">
                    <button
                        type="button"
                        :aria-pressed="selectedMode === mode"
                        class="flex w-full flex-wrap items-center justify-between gap-x-3 gap-y-0.5 rounded-lg border border-transparent px-3 py-2.5 text-left hover:bg-white/5 aria-pressed:border-pink-400/35 aria-pressed:bg-pink-400/10"
                        @click="emit('select-cargo', mode)"
                    >
                        <span class="text-sm font-semibold text-white">
                            {{ example.origin.city || example.origin.name }} → {{ example.destination.city || example.destination.name }}
                        </span>
                        <span class="text-xs font-semibold text-pink-200">{{ t('landing.demo_modes.' + mode) }}</span>
                    </button>
                </li>
            </ul>
            <p v-else class="px-3 py-2 text-sm text-slate-300">{{ t('landing.no_demo_routes') }}</p>
        </div>
    </div>
</template>
