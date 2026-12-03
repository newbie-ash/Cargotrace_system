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
    <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-4 mb-5 space-y-3 text-[#F0F5F7]">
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
                            ? (tab.key === 'DELAYED' ? 'bg-rose-500/20 text-rose-300 border-rose-400/40' : 'bg-[#F43F5E] text-white border-[#F43F5E]')
                            : 'bg-white/[0.04] border-white/10 text-[#B8D0DE]/80 hover:bg-white/[0.08] hover:text-[#F0F5F7]'
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Search & Filter Controls -->
            <div class="flex items-center gap-2">
                <div class="relative flex-1 sm:w-64">
                    <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs"></i>
                    <input
                        :value="search"
                        @input="emit('update:search', $event.target.value)"
                        @keyup.enter="emit('filter')"
                        type="text"
                        placeholder="Cari resi atau ref"
                        class="w-full h-9 pl-8 pr-3 bg-white/[0.05] border border-white/10 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/45 focus:outline-none focus:border-[#F43F5E] transition-colors"
                    />
                </div>

                <button
                    type="button"
                    @click="emit('update:showAdvanced', !showAdvanced)"
                    :class="[
                        'h-9 px-3 border rounded-xl text-xs font-medium transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0',
                        showAdvanced ? 'bg-[#F43F5E]/15 text-[#F43F5E] border-[#F43F5E]/40' : 'bg-white/[0.05] hover:bg-white/[0.09] border-white/10 text-[#F0F5F7]'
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
                    class="h-9 px-3 border border-white/10 bg-white/[0.05] hover:bg-rose-500/15 hover:text-rose-300 hover:border-rose-400/30 rounded-xl text-xs text-[#B8D0DE] transition-colors cursor-pointer shrink-0"
                >
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </div>

        <!-- Collapsible Advanced Filters -->
        <div v-show="showAdvanced" class="pt-3 border-t border-white/10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div>
                <label class="block text-[#B8D0DE]/80 font-medium mb-1">Carrier</label>
                <select :value="carrierId" @change="emit('update:carrierId', $event.target.value); emit('filter')" class="w-full h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7]">
                    <option value="">Semua Carrier</option>
                    <option v-for="c in carriers" :key="c.id" :value="c.id">{{ c.name }} ({{ c.transport_mode }})</option>
                </select>
            </div>

            <div>
                <label class="block text-[#B8D0DE]/80 font-medium mb-1">Pelabuhan Asal</label>
                <select :value="originId" @change="emit('update:originId', $event.target.value); emit('filter')" class="w-full h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7]">
                    <option value="">Semua Lokasi Asal</option>
                    <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[#B8D0DE]/80 font-medium mb-1">Pelabuhan Tujuan</label>
                <select :value="destinationId" @change="emit('update:destinationId', $event.target.value); emit('filter')" class="w-full h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7]">
                    <option value="">Semua Lokasi Tujuan</option>
                    <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                </select>
            </div>

            <div>
                <label class="block text-[#B8D0DE]/80 font-medium mb-1">Keberangkatan Sejak</label>
                <input :value="dateFrom" @change="emit('update:dateFrom', $event.target.value); emit('filter')" type="date" class="w-full h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7]" />
            </div>
        </div>
    </div>
</template>
