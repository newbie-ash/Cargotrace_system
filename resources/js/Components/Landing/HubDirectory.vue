<script setup>
import { computed, ref } from 'vue';
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    locations: { type: Array, default: () => [] },
    selectedCode: { type: String, default: null },
});
const emit = defineEmits(['select']);

const { t } = useI18n();
const query = ref('');
const filteredHubs = computed(() => {
    const search = query.value.trim().toLowerCase();
    if (!search) return props.locations;

    return props.locations.filter(({ code, name, city, country }) =>
        [code, name, city, country].some(value => value?.toLowerCase().includes(search))
    );
});

function selectSearchResult() {
    const search = query.value.trim().toLowerCase();
    if (!search) return;

    const hub = filteredHubs.value.find(({ code, name }) =>
        [code, name].some(value => value?.toLowerCase() === search)
    ) ?? filteredHubs.value[0];

    if (hub) emit('select', hub);
}

function coordinates({ latitude, longitude }) {
    const values = [latitude, longitude].map(value => parseFloat(value));
    return values.every(Number.isFinite) ? values.map(value => value.toFixed(2)).join(', ') : '';
}
</script>

<template>
    <div class="flex min-h-0 min-w-0 flex-col rounded-2xl border border-white/10 bg-white/5 p-3">
        <form class="relative shrink-0" role="search" @submit.prevent="selectSearchResult">
            <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-300" aria-hidden="true"></i>
            <input
                id="hub-search"
                v-model="query"
                type="search"
                :aria-label="t('landing.hub_search')"
                :placeholder="t('utility.hub_search_placeholder')"
                class="h-11 w-full rounded-lg border border-white/10 bg-slate-950/30 pl-8 pr-2.5 text-sm text-white placeholder:text-slate-400 [color-scheme:dark]"
            />
        </form>
        <ul v-if="filteredHubs.length" class="hub-list mt-2 grid min-h-0 max-h-52 grid-cols-1 content-start gap-x-3 overflow-y-auto overscroll-y-contain px-1 min-[24rem]:grid-cols-2">
            <li
                v-for="hub in filteredHubs"
                :key="hub.id"
                class="min-w-0 border-b border-white/10"
            >
                <button
                    type="button"
                    class="hub-result block w-full rounded-md px-2 py-2.5 text-left transition-colors hover:bg-white/5"
                    :class="{ 'bg-pink-400/10': selectedCode === hub.code }"
                    :aria-current="selectedCode === hub.code ? 'location' : undefined"
                    @click="emit('select', hub)"
                >
                    <span class="flex flex-wrap items-center gap-2 font-mono text-[11px]">
                        <span class="font-semibold text-pink-300">{{ hub.code }}</span>
                        <span class="text-slate-400">{{ hub.type }}</span>
                    </span>
                    <span class="mt-0.5 block break-words text-sm font-semibold">{{ hub.name }}</span>
                    <span class="block text-xs text-slate-300">{{ [hub.city, hub.country].filter(Boolean).join(', ') }}</span>
                    <span v-if="coordinates(hub)" class="mt-0.5 block font-mono text-[11px] text-slate-400">{{ coordinates(hub) }}</span>
                </button>
            </li>
        </ul>
        <p v-else role="status" class="mt-3 text-sm text-slate-300">{{ t('landing.no_hubs') }}</p>
    </div>
</template>

<style scoped>
.hub-list {
    scrollbar-width: thin;
    scrollbar-color: #5d6c80 transparent;
}

.hub-result:focus-visible { outline-offset: -2px; }
</style>
