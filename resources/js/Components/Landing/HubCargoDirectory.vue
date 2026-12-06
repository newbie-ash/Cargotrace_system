<script setup>
import { computed, ref } from 'vue';
import HubDirectory from './HubDirectory.vue';
import { useI18n } from '@/Utils/i18n';

const props = defineProps({
    locations: { type: Array, required: true },
    shipments: { type: Array, default: () => [] },
    examples: { type: Object, required: true },
    selectedCode: { type: String, default: null },
    selectedMode: { type: String, default: null },
    selectedCargoNumber: { type: String, default: null },
});
const view = defineModel({ type: String, required: true });
const emit = defineEmits(['select-hub', 'select-cargo']);
const { isId, t } = useI18n();
const query = ref('');
const cargoFilter = ref('all');
const cargoLabels = computed(() => isId.value
    ? { title: 'Daftar kargo', search: 'Cari resi atau rute', filters: 'Filter status kargo', all: 'Semua', transit: 'Transit', delivered: 'Tiba', late: 'Telat', empty: 'Tidak ada kargo yang cocok.' }
    : { title: 'Cargo list', search: 'Search tracking number or route', filters: 'Filter cargo status', all: 'All', transit: 'In transit', delivered: 'Delivered', late: 'Late', empty: 'No matching cargo.' });

const demoCargo = {
    LAND: { trackingNumber: 'DEMO-DARAT-01', status: 'delivered' },
    AIR: { trackingNumber: 'DEMO-UDARA-01', status: 'transit' },
    SEA: { trackingNumber: 'DEMO-LAUT-01', status: 'late' },
};
const cargoEntries = computed(() => {
    if (props.shipments.length) {
        return props.shipments.map((shipment) => ({
            key: shipment.shipment_number,
            selectionKey: shipment.shipment_number,
            mode: shipment.mode || 'SEA',
            trackingNumber: shipment.shipment_number,
            origin: shipment.origin,
            destination: shipment.destination,
            status: shipment.current_status === 'DELIVERED'
                ? 'delivered'
                : (shipment.is_delayed ? 'late' : 'transit'),
        }));
    }

    return Object.entries(props.examples).map(([mode, { origin, destination }]) => ({
        key: demoCargo[mode].trackingNumber,
        selectionKey: mode,
        mode,
        origin,
        destination,
        ...demoCargo[mode],
    }));
});
const visibleCargo = computed(() => {
    const term = query.value.trim().toLowerCase();
    const filter = cargoFilter.value;
    return cargoEntries.value.filter(({ mode, trackingNumber, status, origin, destination }) => {
        const matchesStatus = filter === 'all' || status === filter || (filter === 'transit' && status === 'late');
        const searchable = [trackingNumber, origin.code, origin.city, origin.name, destination.code, destination.city,
            destination.name, t('landing.demo_modes.' + mode)].join(' ').toLowerCase();
        return matchesStatus && searchable.includes(term);
    });
});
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
        <div class="hub-directory-panel">
            <HubDirectory
                v-show="view === 'ports'"
                class="hub-directory-view"
                :class="{ 'hub-directory-view--active': view === 'ports' }"
                :locations="locations"
                :selected-code="selectedCode"
                @select="emit('select-hub', $event)"
            />
            <div v-if="view === 'cargo'" class="hub-directory-view hub-directory-view--active flex min-h-0 flex-col gap-2 rounded-2xl border border-white/10 bg-white/5 p-3">
                <div class="flex shrink-0 items-center justify-between gap-2 px-1">
                    <h3 class="text-sm font-semibold text-slate-200">{{ cargoLabels.title }}</h3>
                    <span class="text-xs tabular-nums text-slate-300">{{ visibleCargo.length }} / {{ cargoEntries.length }}</span>
                </div>
                <div v-if="cargoEntries.length" class="relative shrink-0">
                    <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-300" aria-hidden="true"></i>
                    <input v-model="query" type="search" :aria-label="cargoLabels.search" :placeholder="cargoLabels.search"
                        class="h-10 w-full rounded-lg border border-white/10 bg-slate-950/30 pl-8 pr-2.5 text-sm text-white placeholder:text-slate-400 [color-scheme:dark]" />
                </div>
                <div v-if="cargoEntries.length" class="flex shrink-0 flex-wrap gap-1.5" role="group" :aria-label="cargoLabels.filters">
                    <button v-for="filter in ['all', 'transit', 'delivered', 'late']" :key="filter" type="button"
                        class="min-h-9 rounded-lg bg-white/5 px-2.5 text-xs font-medium text-slate-200 hover:bg-white/10 aria-pressed:bg-pink-600 aria-pressed:text-white"
                        :aria-pressed="cargoFilter === filter" @click="cargoFilter = filter">
                        {{ cargoLabels[filter] }}
                    </button>
                </div>
                <ul v-if="visibleCargo.length" class="cargo-list grid min-h-0 content-start gap-1.5 overflow-y-auto overscroll-y-contain pr-1">
                    <li v-for="example in visibleCargo" :key="example.key">
                        <button
                            type="button"
                            :aria-pressed="selectedCargoNumber ? selectedCargoNumber === example.trackingNumber : selectedMode === example.mode"
                            class="grid w-full gap-1 rounded-xl border border-white/10 bg-slate-950/15 px-3 py-2 text-left hover:bg-white/5 focus-visible:outline-offset-[-2px] aria-pressed:border-pink-400/45 aria-pressed:bg-pink-400/10"
                            @click="emit('select-cargo', example.selectionKey)"
                        >
                            <span class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
                                <span class="break-all font-mono text-xs font-semibold text-white">{{ example.trackingNumber }}</span>
                                <span class="cargo-status" :data-status="example.status">{{ cargoLabels[example.status] }}</span>
                            </span>
                            <span class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs text-slate-300">
                                <span>{{ example.origin.city || example.origin.name }} → {{ example.destination.city || example.destination.name }}</span>
                                <span class="text-pink-200">{{ t('landing.demo_modes.' + example.mode) }}</span>
                            </span>
                        </button>
                    </li>
                </ul>
                <p v-else class="px-2 py-1 text-sm text-slate-300" role="status">
                    {{ cargoEntries.length ? cargoLabels.empty : t('landing.no_demo_routes') }}
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.hub-directory-panel {
    /* Keep both tabs the same height, including empty and filtered results. */
    flex: none;
    block-size: 18rem;
}

.hub-directory-view { block-size: 100%; }
.cargo-list { scrollbar-width: thin; scrollbar-color: #5d6c80 transparent; }
.cargo-status {
    border-radius: .35rem;
    padding: .12rem .4rem;
    background: #fbbf2426;
    color: #fde68a;
    font-size: .6875rem;
    font-weight: 650;
}
.cargo-status[data-status="delivered"] { background: #34d39926; color: #a7f3d0; }
.cargo-status[data-status="late"] { background: #fb718526; color: #fecdd3; }

@media (prefers-reduced-motion: no-preference) {
    .hub-directory-view--active {
        animation: hub-directory-enter .16s ease-out;
    }
}

@keyframes hub-directory-enter {
    from { opacity: .65; }
    to { opacity: 1; }
}
</style>
