<script setup>
defineProps({
    search: String,
    status: String,
    delay: String,
    carrierId: [String, Number],
    originId: [String, Number],
    destinationId: [String, Number],
    dateFrom: String,
    showAdvanced: Boolean,
    carriers: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
});

const emit = defineEmits([
    'update:search',
    'update:carrierId',
    'update:originId',
    'update:destinationId',
    'update:dateFrom',
    'update:showAdvanced',
    'quickStatus',
    'filter',
    'reset',
]);

const quickTabs = [
    { key: '', label: 'Semua' },
    { key: 'IN_TRANSIT', label: 'Dalam Pelayaran' },
    { key: 'DELIVERED', label: 'Tuntas Terkirim' },
    { key: 'DELAYED', label: 'Terlambat' },
];
</script>

<template>
    <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-4 mb-5 space-y-3 text-workspace-ink">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <!-- Quick Status Tabs -->
            <div class="flex flex-nowrap overflow-x-auto min-w-0 max-w-full items-center gap-1.5 pb-1 text-xs font-medium delixie-scrollbar">
                <button
                    v-for="tab in quickTabs"
                    :key="tab.key || 'ALL'"
                    type="button"
                    @click="emit('quickStatus', tab.key)"
                    :class="[
                        'shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl border transition-colors cursor-pointer',
                        (tab.key === 'DELAYED' ? delay === 'delayed' : (status === tab.key && delay !== 'delayed'))
                            ? (tab.key === 'DELAYED' ? 'bg-workspace-greige text-workspace-ink border-workspace-action/42' : 'bg-workspace-action text-workspace-paper border-workspace-action')
                            : 'bg-workspace-subtle border-workspace-line text-workspace-muted hover:bg-workspace-hover hover:text-workspace-ink'
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Search & Filter Controls -->
            <div class="flex items-center gap-2">
                <div class="relative flex-1 sm:w-64">
                    <i class="bi bi-search absolute left-3 top-2.5 text-workspace-muted text-xs"></i>
                    <input
                        :value="search"
                        @input="emit('update:search', $event.target.value)"
                        @keyup.enter="emit('filter')"
                        type="text"
                        placeholder="Cari resi atau ref"
                        class="w-full h-9 pl-8 pr-3 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-workspace-ink placeholder-workspace-muted focus:outline-none focus:border-workspace-action transition-colors"
                    />
                </div>

                <button
                    type="button"
                    @click="emit('update:showAdvanced', !showAdvanced)"
                    :class="[
                        'h-9 px-3 border rounded-xl text-xs font-medium transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0',
                        showAdvanced ? 'bg-workspace-action/12 text-workspace-ink border-workspace-action/42' : 'bg-workspace-subtle hover:bg-workspace-hover border-workspace-line text-workspace-ink'
                    ]"
                    title="Filter Lanjutan"
                >
                    <i class="bi bi-sliders"></i>
                    <span class="hidden sm:inline">Filter</span>
                </button>

                <button
                    type="button"
                    @click="emit('reset')"
                    title="Reset Filter"
                    aria-label="Reset Filter"
                    class="h-9 px-3 border border-workspace-line bg-workspace-subtle hover:bg-workspace-greige hover:text-workspace-ink hover:border-workspace-action/42 rounded-xl text-xs text-workspace-muted transition-colors cursor-pointer shrink-0"
                >
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </div>

        <!-- Collapsible Advanced Filters -->
        <div v-show="showAdvanced" class="pt-3 border-t border-workspace-line grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div>
                <label class="block text-workspace-muted font-medium mb-1">Carrier</label>
                <select :value="carrierId" @change="emit('update:carrierId', $event.target.value); emit('filter')" class="w-full h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-xs text-workspace-ink">
                    <option value="">Semua Carrier</option>
                    <option v-for="c in carriers" :key="c.id" :value="c.id">{{ c.name }} ({{ c.transport_mode }})</option>
                </select>
            </div>

            <div>
                <label class="block text-workspace-muted font-medium mb-1">Pelabuhan Asal</label>
                <select :value="originId" @change="emit('update:originId', $event.target.value); emit('filter')" class="w-full h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-xs text-workspace-ink">
                    <option value="">Semua Lokasi Asal</option>
                    <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                </select>
            </div>

            <div>
                <label class="block text-workspace-muted font-medium mb-1">Pelabuhan Tujuan</label>
                <select :value="destinationId" @change="emit('update:destinationId', $event.target.value); emit('filter')" class="w-full h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-xs text-workspace-ink">
                    <option value="">Semua Lokasi Tujuan</option>
                    <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                </select>
            </div>

            <div>
                <label class="block text-workspace-muted font-medium mb-1">Keberangkatan Sejak</label>
                <input :value="dateFrom" @change="emit('update:dateFrom', $event.target.value); emit('filter')" type="date" class="w-full h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-xs text-workspace-ink" />
            </div>
        </div>
    </div>
</template>
