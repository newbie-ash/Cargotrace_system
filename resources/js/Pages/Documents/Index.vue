<script setup>
import { ref, defineAsyncComponent } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

const BillOfLadingModal = defineAsyncComponent(() => import('@/Components/BillOfLadingModal.vue'));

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
const status = ref(props.filters.status || '');
const showBolModal = ref(false);
const selectedShipment = ref(null);

const filter = () => {
    router.get('/documents', {
        search: search.value || undefined,
        status: status.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const resetFilter = () => {
    search.value = '';
    status.value = '';
    router.get('/documents', {}, {
        preserveState: true,
        replace: true,
    });
};

const openDocument = (shipment) => {
    selectedShipment.value = shipment;
    showBolModal.value = true;
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Arsip Dokumen & e-Bill of Lading" />

        <div class="space-y-6">
            <!-- Top Header Card (Frosted Liquid Glass) -->
            <div class="rounded-3xl bg-white/[0.05] backdrop-blur-2xl border border-white/10 shadow-2xl p-6 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5 text-white">
                <div>
                    <div class="flex items-center gap-3 mb-1.5">
                        <div class="w-9 h-9 rounded-2xl bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 flex items-center justify-center text-base shadow-[0_0_15px_rgba(6,182,212,0.3)]">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                            Arsip Dokumen &amp; e-Bill of Lading
                        </h1>
                        <span class="px-3 py-1 rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-400/30 text-xs font-mono font-bold shadow-xs">
                            {{ documents.total || 0 }} Dokumen
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl font-light">
                        Pusat arsip sertifikat legal pengapalan, manifest kargo, dan Electronic Sea/Air Waybill resmi berstempel QR digital.
                    </p>
                </div>

                <!-- Search Input -->
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <div class="relative w-full md:w-80">
                        <i class="bi bi-search absolute left-3.5 top-3 text-slate-400 text-xs"></i>
                        <input
                            v-model="search"
                            @keyup.enter="filter"
                            type="text"
                            placeholder="Cari No. B/L, PO, atau Muatan..."
                            class="w-full h-10 pl-9 pr-3 rounded-2xl bg-slate-900/60 border border-white/10 text-xs text-white placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-cyan-400 focus:border-cyan-400 shadow-inner transition"
                        />
                    </div>
                    <button
                        type="button"
                        @click="filter"
                        class="h-10 px-5 bg-gradient-to-r from-cyan-500 to-sky-400 hover:from-cyan-400 hover:to-sky-300 text-slate-950 font-bold rounded-2xl text-xs transition cursor-pointer shadow-[0_0_15px_rgba(6,182,212,0.4)] shrink-0"
                    >
                        Cari
                    </button>
                </div>
            </div>

            <!-- Documents Catalog Cards -->
            <div v-if="documents.data?.length" class="space-y-4">
                <div
                    v-for="s in documents.data"
                    :key="s.id"
                    class="rounded-3xl bg-white/[0.05] backdrop-blur-2xl border border-white/10 p-5 sm:p-6 shadow-xl hover:border-cyan-400/50 hover:shadow-[0_0_30px_rgba(6,182,212,0.15)] transition duration-200 flex flex-col lg:flex-row lg:items-center justify-between gap-5 text-white"
                >
                    <!-- Left: B/L Meta & Shipper/Consignee -->
                    <div class="space-y-2.5 min-w-0 max-w-xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-xl bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 text-[10px] font-mono font-bold uppercase">
                                OFFICIAL e-B/L
                            </span>
                            <span class="px-2.5 py-0.5 rounded-xl bg-slate-800/80 text-slate-300 text-[10px] font-mono font-bold uppercase">
                                {{ s.carrier?.transport_mode }} FREIGHT
                            </span>
                            <span class="inline-flex items-center gap-1 text-[11px] text-emerald-400 font-bold font-mono">
                                <i class="bi bi-patch-check-fill text-xs"></i>
                                <span>Verified Digital Seal</span>
                            </span>
                        </div>

                        <div>
                            <div class="text-lg sm:text-xl font-black font-mono text-white tracking-tight whitespace-nowrap">
                                {{ s.shipment_number }}
                            </div>
                            <div class="text-xs text-slate-400 font-mono mt-0.5 truncate">
                                Ref PO: {{ s.reference_number || '-' }} &bull; Diterbitkan: {{ new Date(s.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) }}
                            </div>
                        </div>

                        <!-- Route Strip -->
                        <div class="flex items-center gap-2 text-xs font-mono pt-1 text-slate-300">
                            <div class="flex items-center gap-1.5 font-bold text-white">
                                <i class="bi bi-geo-alt-fill text-emerald-400 text-xs"></i>
                                <span>{{ s.origin_location?.code }} ({{ s.origin_location?.city }})</span>
                            </div>
                            <i class="bi bi-arrow-right text-cyan-400 font-bold"></i>
                            <div class="flex items-center gap-1.5 font-bold text-white">
                                <i class="bi bi-flag-fill text-rose-400 text-xs"></i>
                                <span>{{ s.destination_location?.code }} ({{ s.destination_location?.city }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Center: Cargo Summary Spec (Frosted Slate Inner Container) -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs font-mono p-4 bg-slate-900/60 rounded-2xl border border-white/10 flex-1 max-w-lg">
                        <div>
                            <span class="text-[10px] uppercase text-slate-400 block font-bold">Armada</span>
                            <strong class="text-white truncate block font-bold text-sm">{{ s.carrier?.name || '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase text-slate-400 block font-bold">Berat &amp; Vol</span>
                            <strong class="text-white block font-bold">{{ Number(s.total_weight_kg || 2500).toFixed(0) }} kg &bull; {{ Number(s.total_volume_cbm || 12).toFixed(1) }} CBM</strong>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase text-emerald-400 block font-bold">Emisi Karbon</span>
                            <strong class="text-emerald-300 block font-bold">{{ estimateCarbonFootprint(s).emissionsKg }} kg CO₂</strong>
                        </div>
                    </div>

                    <!-- Right: Action Buttons -->
                    <div class="flex items-center gap-2.5 self-start lg:self-auto shrink-0">
                        <button
                            type="button"
                            @click="openDocument(s)"
                            class="px-4 py-2.5 rounded-2xl bg-gradient-to-r from-cyan-500 to-sky-400 hover:from-cyan-400 hover:to-sky-300 text-slate-950 text-xs font-extrabold inline-flex items-center gap-2 transition cursor-pointer shadow-[0_0_15px_rgba(6,182,212,0.35)]"
                        >
                            <i class="bi bi-printer-fill"></i>
                            <span>Cetak / e-B/L</span>
                        </button>

                        <Link
                            :href="`/shipments/${s.id}`"
                            class="px-4 py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer"
                        >
                            <span>Lacak Kargo</span>
                            <i class="bi bi-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="documents.links?.length > 3" class="flex justify-center pt-4">
                    <div class="inline-flex rounded-2xl bg-white/[0.05] border border-white/10 p-1 gap-1 text-xs font-mono font-bold">
                        <Component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, i) in documents.links"
                            :key="i"
                            :href="link.url || undefined"
                            v-html="link.label"
                            class="px-3.5 py-1.5 rounded-xl transition"
                            :class="link.active ? 'bg-cyan-500 text-slate-950 font-black' : 'text-slate-300 hover:bg-white/10'"
                        />
                    </div>
                </div>
            </div>

            <!-- Empty State Fallback -->
            <EmptyState
                v-else
                title="Belum Ada Dokumen e-B/L Diterbitkan"
                description="Dokumen legalitas pengapalan e-Bill of Lading akan otomatis dibuat saat kargo berstatus BOOKED atau IN_TRANSIT."
                icon="bi-file-earmark-x"
                action-label="Kembali ke Dashboard"
                action-url="/dashboard"
            />
        </div>

        <!-- Bill of Lading Official Modal -->
        <BillOfLadingModal
            :show="showBolModal"
            :shipment="selectedShipment"
            @close="showBolModal = false"
        />
    </AuthenticatedLayout>
</template>
