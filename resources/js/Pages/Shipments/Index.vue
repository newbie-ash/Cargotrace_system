<script setup>
import { ref, computed, defineAsyncComponent } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import ShipmentFilterBar from '@/Components/Shipments/ShipmentFilterBar.vue';
import ShipmentSplitView from '@/Components/Shipments/ShipmentSplitView.vue';
import ShipmentGridView from '@/Components/Shipments/ShipmentGridView.vue';
import ShipmentTableView from '@/Components/Shipments/ShipmentTableView.vue';

const BillOfLadingModal = defineAsyncComponent(() => import('@/Components/BillOfLadingModal.vue'));

const props = defineProps({
    shipments: { type: Object, required: true },
    carriers: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');
const isOperator = computed(() => user.value.role === 'operator');
const isCustomer = computed(() => user.value.role === 'customer');

const savedViewMode = typeof window !== 'undefined' ? localStorage.getItem('cargotrace_shipments_view_mode') : null;
const mobileViewport = typeof window !== 'undefined' && window.matchMedia('(max-width: 639px)').matches;
const viewMode = ref(mobileViewport ? 'grid' : (savedViewMode || (isCustomer.value ? 'grid' : 'split')));

const setViewMode = (mode) => {
    viewMode.value = mode;
    if (typeof window !== 'undefined') localStorage.setItem('cargotrace_shipments_view_mode', mode);
};

const selectedSplitShipmentId = ref(null);
const selectedSplitShipment = computed(() => {
    const list = props.shipments.data || [];
    return list.find((s) => s.id === selectedSplitShipmentId.value) || list[0] || null;
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const carrierId = ref(props.filters.carrier_id || '');
const originId = ref(props.filters.origin_id || '');
const destinationId = ref(props.filters.destination_id || '');
const delay = ref(props.filters.delay || '');
const dateFrom = ref(props.filters.date_from || '');
const sortBy = ref(props.filters.sort_by || 'id');
const sortDirection = ref(props.filters.sort_direction || 'desc');

const showAdvancedFilters = ref(false);
const showBolModal = ref(false);
const bolShipment = ref(null);
const copiedShipmentId = ref(null);
const isLoading = ref(false);
const shipmentToDelete = ref(null);
const deleting = ref(false);

const exportCsvUrl = computed(() => {
    const params = new URLSearchParams();
    if (search.value) params.append('search', search.value);
    if (status.value) params.append('status', status.value);
    if (carrierId.value) params.append('carrier_id', carrierId.value);
    if (originId.value) params.append('origin_id', originId.value);
    if (destinationId.value) params.append('destination_id', destinationId.value);
    if (delay.value) params.append('delay', delay.value);
    if (dateFrom.value) params.append('date_from', dateFrom.value);
    const qs = params.toString();
    return `/shipments/export${qs ? '?' + qs : ''}`;
});

const filter = () => {
    isLoading.value = true;
    router.get('/shipments', {
        search: search.value || undefined,
        status: status.value || undefined,
        carrier_id: carrierId.value || undefined,
        origin_id: originId.value || undefined,
        destination_id: destinationId.value || undefined,
        delay: delay.value || undefined,
        date_from: dateFrom.value || undefined,
        sort_by: sortBy.value || undefined,
        sort_direction: sortDirection.value || undefined,
    }, {
        preserveState: true,
        replace: true,
        onFinish: () => { isLoading.value = false; },
    });
};

const setQuickStatus = (st) => {
    if (st === 'DELAYED') {
        status.value = '';
        delay.value = 'delayed';
    } else {
        delay.value = '';
        status.value = st;
    }
    filter();
};

const resetFilter = () => {
    isLoading.value = true;
    search.value = status.value = carrierId.value = originId.value = destinationId.value = delay.value = dateFrom.value = '';
    sortBy.value = 'id';
    sortDirection.value = 'desc';
    router.get('/shipments', {}, { preserveState: true, replace: true, onFinish: () => { isLoading.value = false; } });
};

const toggleSort = (col) => {
    sortDirection.value = sortBy.value === col ? (sortDirection.value === 'asc' ? 'desc' : 'asc') : 'desc';
    sortBy.value = col;
    filter();
};

const copyPublicTrackingLink = (shipment) => {
    if (!shipment?.shipment_number || !navigator.clipboard) return;
    navigator.clipboard.writeText(`${window.location.origin}/?track=${encodeURIComponent(shipment.shipment_number)}`).then(() => {
        copiedShipmentId.value = shipment.id;
        setTimeout(() => { copiedShipmentId.value = null; }, 2500);
    });
};

const executeDeleteShipment = () => {
    if (!shipmentToDelete.value) return;
    deleting.value = true;
    router.delete(`/shipments/${shipmentToDelete.value.id}`, {
        onFinish: () => { deleting.value = false; shipmentToDelete.value = null; },
    });
};

const BADGE_CLASSES = {
    BOOKED: 'bg-sky-500/15 text-sky-300 border-sky-400/25',
    PICKED_UP: 'bg-sky-500/15 text-sky-300 border-sky-400/25',
    IN_TRANSIT: 'bg-amber-500/15 text-amber-300 border-amber-400/25',
    DELIVERED: 'bg-emerald-500/15 text-emerald-300 border-emerald-400/25',
    CANCELLED: 'bg-rose-500/15 text-rose-300 border-rose-400/25',
};
const statusBadgeClass = (st) => BADGE_CLASSES[st] || 'bg-white/[0.06] text-[#B8D0DE] border-white/15';
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="isCustomer ? 'Kargo Saya' : 'Daftar Pengiriman'" />

        <!-- Minimal Header -->
        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#F0F5F7]">
                        {{ isCustomer ? 'Kargo Saya' : 'Daftar Pengiriman' }}
                    </h1>
                    <span class="px-2.5 py-0.5 rounded-lg bg-white/[0.06] border border-white/10 text-xs font-mono text-[#B8D0DE] tabular-nums">
                        {{ shipments.total || 0 }} kargo
                    </span>
                </div>
                <p class="text-xs text-[#B8D0DE]/70 mt-1">
                    {{ isCustomer ? 'Pantau armada, bagikan resi, dan unduh dokumen e-B/L' : 'Monitor pengiriman multimoda lintas pelabuhan secara langsung' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    :href="exportCsvUrl"
                    download="cargotrace_shipments.csv"
                    class="h-9 px-3.5 bg-white/[0.05] hover:bg-white/[0.09] border border-white/10 text-[#F0F5F7] text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-1.5"
                >
                    <i class="bi bi-file-earmark-spreadsheet text-emerald-300"></i>
                    <span class="hidden sm:inline">CSV</span>
                </a>

                <div class="flex items-center bg-white/[0.04] border border-white/10 p-1 rounded-xl text-xs font-medium">
                    <button
                        v-for="mode in [{ k: 'split', icon: 'bi-layout-split', l: 'Split' }, { k: 'table', icon: 'bi-table', l: 'Tabel' }, { k: 'grid', icon: 'bi-grid-fill', l: 'Kartu' }]"
                        :key="mode.k"
                        type="button"
                        @click="setViewMode(mode.k)"
                        :class="viewMode === mode.k ? 'bg-[#F43F5E] text-white' : 'text-[#B8D0DE]/80 hover:text-white'"
                        class="px-2.5 py-1 rounded-lg transition-colors inline-flex items-center gap-1 cursor-pointer"
                    >
                        <i :class="['bi', mode.icon]"></i>
                        <span class="hidden md:inline">{{ mode.l }}</span>
                    </button>
                </div>

                <Link
                    v-if="isAdmin || isOperator"
                    href="/shipments/create"
                    class="h-9 px-4 bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-1.5"
                >
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Pengiriman</span>
                </Link>
            </div>
        </div>

        <ShipmentFilterBar
            v-model:search="search"
            v-model:carrier-id="carrierId"
            v-model:origin-id="originId"
            v-model:destination-id="destinationId"
            v-model:date-from="dateFrom"
            v-model:show-advanced="showAdvancedFilters"
            :status="status"
            :delay="delay"
            :carriers="carriers"
            :locations="locations"
            @quick-status="setQuickStatus"
            @filter="filter"
            @reset="resetFilter"
        />

        <ShipmentSplitView
            v-if="viewMode === 'split'"
            :shipments="shipments.data || []"
            :selected-shipment="selectedSplitShipment"
            :status-badge-class="statusBadgeClass"
            @select="selectedSplitShipmentId = $event"
            @open-bol="bolShipment = $event; showBolModal = true"
        />

        <ShipmentGridView
            v-else-if="viewMode === 'grid'"
            :shipments="shipments.data || []"
            :copied-shipment-id="copiedShipmentId"
            :status-badge-class="statusBadgeClass"
            @copy-link="copyPublicTrackingLink"
            @open-bol="bolShipment = $event; showBolModal = true"
            @reset="resetFilter"
        />

        <ShipmentTableView
            v-else
            :shipments="shipments.data || []"
            :is-customer="isCustomer"
            :is-admin="isAdmin"
            :is-operator="isOperator"
            :is-loading="isLoading"
            :sort-by="sortBy"
            :sort-direction="sortDirection"
            :status-badge-class="statusBadgeClass"
            @toggle-sort="toggleSort"
            @open-bol="bolShipment = $event; showBolModal = true"
            @delete="shipmentToDelete = $event"
            @reset="resetFilter"
        />

        <!-- Pagination -->
        <div v-if="shipments.links?.length > 3" class="mt-4 rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#B8D0DE]">
            <div class="tabular-nums">
                {{ shipments.from || 0 }} - {{ shipments.to || 0 }} dari {{ shipments.total }} kargo
            </div>
            <div class="flex gap-1 flex-wrap justify-center">
                <template v-for="(link, i) in shipments.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition-colors', link.active ? 'bg-[#F43F5E] text-white border-[#F43F5E]' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08] text-[#F0F5F7]']"
                        v-html="link.label"
                        preserve-state
                    />
                    <span v-else class="px-3 py-1 rounded-lg text-[#B8D0DE]/50 font-mono text-xs" v-html="link.label" />
                </template>
            </div>
        </div>

        <ConfirmDialog
            :show="!!shipmentToDelete"
            title="Hapus Data Pengiriman?"
            message="Manifest kargo beserta riwayat tracking dan log auditnya akan dihapus permanen."
            :item-name="shipmentToDelete?.shipment_number || ''"
            confirm-text="Hapus"
            :loading="deleting"
            @close="shipmentToDelete = null"
            @confirm="executeDeleteShipment"
        />

        <BillOfLadingModal
            :show="showBolModal"
            :shipment="bolShipment"
            @close="showBolModal = false"
        />
    </AuthenticatedLayout>
</template>
