<script setup>
import { computed, ref } from 'vue';
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    locations: { type: Array, default: () => [] },
});

const { t } = useI18n();
const query = ref('');
const filteredHubs = computed(() => {
    const search = query.value.trim().toLowerCase();
    if (!search) return props.locations;

    return props.locations.filter(({ code, name, city, country }) =>
        [code, name, city, country].some(value => value?.toLowerCase().includes(search))
    );
});

function coordinates({ latitude, longitude }) {
    const values = [latitude, longitude].map(value => parseFloat(value));
    return values.every(Number.isFinite) ? values.map(value => value.toFixed(2)).join(', ') : '';
}
</script>

<template>
    <div class="tracking-wrap rounded-[1.5rem] border border-[var(--landing-border)] bg-white p-5 sm:p-6">
        <div class="relative">
            <i class="bi bi-search absolute left-3.5 top-3.5 text-[var(--landing-muted)] text-xs" aria-hidden="true"></i>
            <input
                id="hub-search"
                v-model="query"
                type="search"
                :aria-label="t('landing.hub_search')"
                :placeholder="t('utility.hub_search_placeholder')"
                class="h-11 w-full rounded-xl border border-[var(--landing-border)] bg-[var(--landing-paper)] pl-10 pr-4 text-sm"
            />
        </div>
        <ul v-if="filteredHubs.length" class="mt-4 grid max-h-72 gap-3 overflow-y-auto pr-1 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
            <li
                v-for="hub in filteredHubs"
                :key="hub.id"
                class="min-w-0 rounded-xl border border-[var(--landing-border)] bg-[var(--landing-paper)] p-3.5"
            >
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-mono text-xs font-bold">{{ hub.code }}</span>
                    <span class="rounded border border-[var(--landing-border)] px-1.5 py-0.5 font-mono text-[10px] text-[var(--landing-muted)]">
                        {{ hub.type }}
                    </span>
                </div>
                <div class="mt-1 break-words text-sm font-semibold">{{ hub.name }}</div>
                <div class="text-xs text-[var(--landing-muted)]">{{ [hub.city, hub.country].filter(Boolean).join(', ') }}</div>
                <div v-if="coordinates(hub)" class="mt-1 font-mono text-[10px] text-[var(--landing-muted)]">{{ coordinates(hub) }}</div>
            </li>
        </ul>
        <p v-else role="status" class="mt-4 text-sm text-[var(--landing-muted)]">{{ t('landing.no_hubs') }}</p>
    </div>
</template>
