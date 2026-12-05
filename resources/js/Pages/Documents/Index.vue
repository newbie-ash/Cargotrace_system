<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BillOfLadingModal from '@/Components/BillOfLadingModal.vue';
import { estimateCarbonFootprint, formatEmissionEstimate } from '@/Utils/carbonCalculator';

const props = defineProps({
    documents: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref(props.filters.search || '');
const showBolModal = ref(false);
const activeShipment = ref(null);

const filter = () => {
    router.get(
        '/documents',
        { search: search.value },
        { preserveState: true, replace: true }
    );
};

const openDocument = (shipment) => {
    activeShipment.value = shipment;
    showBolModal.value = true;
};
</script>

<template>
    <Head title="Arsip Dokumen & e-Bill of Lading" />

    <AuthenticatedLayout>
        <div class="space-y-6 text-workspace-ink">
            <!-- Header Banner (Liquid Glass) -->
            <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5 mb-1.5">
                        <div class="w-8 h-8 rounded-xl bg-workspace-action/12 text-workspace-ink flex items-center justify-center text-sm shadow-xs border border-workspace-action/42 shrink-0">
                            <i class="bi bi-file-earmark-check-fill"></i>
                        </div>
                        <h1 class="text-lg sm:text-2xl font-black text-workspace-ink tracking-tight">
                            Arsip Dokumen &amp; e-Bill of Lading
                        </h1>
                        <span class="px-3 py-0.5 rounded-full bg-workspace-action/12 text-workspace-ink border border-workspace-action/42 text-xs font-mono font-bold shadow-xs">
                            {{ documents.total || 0 }} Dokumen
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-workspace-muted max-w-2xl font-light">
                        Cari dokumen e-B/L dan rincian muatan dari pengiriman yang tercatat.
                    </p>
                </div>

                <!-- Search Input -->
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <div class="relative w-full md:w-80">
                        <i class="bi bi-search absolute left-3.5 top-3 text-workspace-muted text-xs"></i>
                        <input
                            v-model="search"
                            @keyup.enter="filter"
                            type="text"
                            placeholder="Cari No. B/L, PO, atau Muatan..."
                            class="w-full h-10 pl-9 pr-3 rounded-2xl bg-workspace-subtle border border-workspace-line text-xs text-workspace-ink placeholder-workspace-muted focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action shadow-inner transition"
                        />
                    </div>
                    <button
                        type="button"
                        @click="filter"
                        class="h-10 px-5 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-bold rounded-2xl text-xs transition cursor-pointer shadow-sm shrink-0"
                    >
                        Cari
                    </button>
                </div>
            </div>

            <div v-if="documents.data?.length" class="space-y-4">
                <div
                    v-for="s in documents.data"
                    :key="s.id"
                    class="grid gap-4 rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-4 sm:p-5 text-workspace-ink transition-colors hover:border-workspace-action/42 md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] md:items-center xl:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_auto]"
                >
                    <!-- Left: Shipment ID & Route -->
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-workspace-hover border border-workspace-line text-workspace-muted text-[10px] font-mono font-bold uppercase">
                                {{ s.carrier?.transport_mode }} FREIGHT
                            </span>
                        </div>

                        <div>
                            <div class="text-sm sm:text-base font-semibold font-mono text-workspace-ink tracking-tight break-words">
                                {{ s.shipment_number }}
                            </div>
                            <div class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-workspace-muted">
                                <span class="min-w-0 break-words">Ref PO: {{ s.reference_number || '-' }}</span>
                                <span>Diterbitkan: {{ new Date(s.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}</span>
                            </div>
                        </div>

                        <!-- Route Strip -->
                        <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1 pt-0.5 text-xs text-workspace-ink">
                            <span>{{ s.origin_location?.code }} ({{ s.origin_location?.city }})</span>
                            <i class="bi bi-arrow-right text-workspace-muted" aria-hidden="true"></i>
                            <span>{{ s.destination_location?.code }} ({{ s.destination_location?.city }})</span>
                        </div>
                    </div>

                    <!-- Center: Open Clean Spec Metrics (No Box-Inside-Box Noise) -->
                    <div class="grid min-w-0 grid-cols-2 gap-2.5 rounded-2xl border border-workspace-line bg-workspace-subtle px-3 py-2.5 text-xs sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)]">
                        <div class="col-span-2 sm:col-span-1 min-w-0">
                            <span class="text-[10px] uppercase text-workspace-muted block font-bold">Armada</span>
                            <strong class="mt-1 block break-words font-medium text-workspace-ink">{{ s.carrier?.name || '-' }}</strong>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] uppercase text-workspace-muted block font-bold">Berat &amp; Vol</span>
                            <strong class="mt-1 block break-words font-medium tabular-nums text-workspace-ink">{{ s.total_weight_kg == null ? '—' : Number(s.total_weight_kg).toFixed(0) + ' kg' }} · {{ s.total_volume_cbm == null ? '—' : Number(s.total_volume_cbm).toFixed(1) + ' CBM' }}</strong>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] uppercase text-workspace-ink block font-bold">Estimasi emisi</span>
                            <strong class="mt-1 block break-words font-medium tabular-nums text-workspace-ink">{{ formatEmissionEstimate(estimateCarbonFootprint(s)) }}</strong>
                        </div>
                    </div>

                    <!-- Right: Action Buttons -->
                    <div class="flex flex-wrap items-center gap-2 md:col-span-2 xl:col-span-1 xl:justify-end">
                        <button
                            type="button"
                            @click="openDocument(s)"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-workspace-action px-3 text-xs font-semibold text-workspace-paper transition-colors hover:bg-workspace-action-hover cursor-pointer"
                        >
                            <i class="bi bi-printer-fill"></i>
                            <span>Cetak / e-B/L</span>
                        </button>

                        <Link
                            :href="`/shipments/${s.id}`"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-workspace-line bg-workspace-hover px-3 text-xs font-semibold text-workspace-ink transition-colors hover:bg-workspace-subtle"
                        >
                            <span>Lacak Kargo</span>
                            <i class="bi bi-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="documents.links?.length > 3" class="flex justify-center pt-4">
                    <div class="flex items-center gap-1 workspace-panel bg-workspace-panel border border-workspace-line p-1 rounded-2xl shadow-xs">
                        <Component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, idx) in documents.links"
                            :key="idx"
                            :href="link.url"
                            v-html="link.label"
                            :class="[
                                'px-3 py-1.5 rounded-xl text-xs font-semibold transition',
                                link.active ? 'bg-workspace-action text-workspace-paper font-bold shadow-xs' : 'text-workspace-muted hover:bg-workspace-hover',
                                !link.url ? 'opacity-40 cursor-not-allowed' : ''
                            ]"
                        />
                    </div>
                </div>
            </div>

            <div v-else class="text-center py-16 workspace-panel bg-workspace-panel rounded-3xl border border-workspace-line">
                <i class="bi bi-folder-x text-3xl text-workspace-muted"></i>
                <p class="text-sm font-semibold text-workspace-muted mt-2">Tidak ada dokumen ditemukan.</p>
            </div>
        </div>

        <BillOfLadingModal
            :show="showBolModal"
            :shipment="activeShipment"
            @close="showBolModal = false"
        />
    </AuthenticatedLayout>
</template>
