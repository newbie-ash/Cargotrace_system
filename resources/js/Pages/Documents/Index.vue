<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BillOfLadingModal from '@/Components/BillOfLadingModal.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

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
        <div class="space-y-6 text-[#F0F5F7]">
            <!-- Header Banner (Dark Midnight Glass) -->
            <div class="rounded-3xl bg-[#101820]/75 backdrop-blur-[14px] border border-[#B8D0DE]/15 p-6 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-1.5">
                        <div class="w-8 h-8 rounded-xl bg-[#F43F5E]/20 text-[#F43F5E] flex items-center justify-center text-sm shadow-xs border border-[#F43F5E]/30">
                            <i class="bi bi-file-earmark-check-fill"></i>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-[#F0F5F7] tracking-tight">
                            Arsip Dokumen &amp; e-Bill of Lading
                        </h1>
                        <span class="px-3 py-1 rounded-full bg-[#F43F5E]/15 text-[#F43F5E] border border-[#F43F5E]/30 text-xs font-mono font-bold shadow-xs">
                            {{ documents.total || 0 }} Dokumen
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-[#B8D0DE] max-w-2xl font-light">
                        Pusat arsip sertifikat legal pengapalan, manifest kargo, dan Electronic Sea/Air Waybill resmi berstempel QR digital.
                    </p>
                </div>

                <!-- Search Input -->
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <div class="relative w-full md:w-80">
                        <i class="bi bi-search absolute left-3.5 top-3 text-[#B8D0DE]/50 text-xs"></i>
                        <input
                            v-model="search"
                            @keyup.enter="filter"
                            type="text"
                            placeholder="Cari No. B/L, PO, atau Muatan..."
                            class="w-full h-10 pl-9 pr-3 rounded-2xl bg-[#354B60]/30 border border-[#B8D0DE]/20 text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-1 focus:ring-[#F43F5E] focus:border-[#F43F5E] shadow-inner transition"
                        />
                    </div>
                    <button
                        type="button"
                        @click="filter"
                        class="h-10 px-5 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-bold rounded-2xl text-xs transition cursor-pointer shadow-[0_0_15px_rgba(244,63,94,0.4)] shrink-0"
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
                    class="rounded-3xl bg-[#101820]/75 backdrop-blur-[14px] border border-[#B8D0DE]/15 p-5 sm:p-6 shadow-xl hover:border-[#F43F5E]/40 hover:shadow-[0_0_25px_rgba(244,63,94,0.15)] transition duration-200 flex flex-col lg:flex-row lg:items-center justify-between gap-5 text-[#F0F5F7]"
                >
                    <!-- Left: B/L Meta & Shipper/Consignee -->
                    <div class="space-y-2.5 min-w-0 max-w-xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-xl bg-[#F43F5E]/15 border border-[#F43F5E]/30 text-[#F43F5E] text-[10px] font-mono font-bold uppercase">
                                OFFICIAL e-B/L
                            </span>
                            <span class="px-2.5 py-0.5 rounded-xl bg-[#354B60]/40 text-[#B8D0DE] text-[10px] font-mono font-bold uppercase border border-[#B8D0DE]/15">
                                {{ s.carrier?.transport_mode }} FREIGHT
                            </span>
                            <span class="inline-flex items-center gap-1 text-[11px] text-emerald-400 font-bold font-mono">
                                <i class="bi bi-patch-check-fill text-xs"></i>
                                <span>Verified Digital Seal</span>
                            </span>
                        </div>

                        <div>
                            <div class="text-lg sm:text-xl font-black font-mono text-[#F0F5F7] tracking-tight whitespace-nowrap">
                                {{ s.shipment_number }}
                            </div>
                            <div class="text-xs text-[#B8D0DE]/70 font-mono mt-0.5 truncate">
                                Ref PO: {{ s.reference_number || '-' }} &bull; Diterbitkan: {{ new Date(s.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) }}
                            </div>
                        </div>

                        <!-- Route Strip -->
                        <div class="flex items-center gap-2 text-xs font-mono pt-1 text-[#B8D0DE]">
                            <div class="flex items-center gap-1.5 font-bold text-[#F0F5F7]">
                                <i class="bi bi-geo-alt-fill text-emerald-400 text-xs"></i>
                                <span>{{ s.origin_location?.code }} ({{ s.origin_location?.city }})</span>
                            </div>
                            <i class="bi bi-arrow-right text-[#F43F5E] font-bold"></i>
                            <div class="flex items-center gap-1.5 font-bold text-[#F0F5F7]">
                                <i class="bi bi-flag-fill text-rose-400 text-xs"></i>
                                <span>{{ s.destination_location?.code }} ({{ s.destination_location?.city }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Center: Cargo Summary Spec -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs font-mono p-4 bg-[#354B60]/30 rounded-2xl border border-[#B8D0DE]/15 flex-1 max-w-lg">
                        <div>
                            <span class="text-[10px] uppercase text-[#B8D0DE]/70 block font-bold">Armada</span>
                            <strong class="text-[#F0F5F7] truncate block font-bold text-sm">{{ s.carrier?.name || '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase text-[#B8D0DE]/70 block font-bold">Berat &amp; Vol</span>
                            <strong class="text-[#F0F5F7] block font-bold">{{ Number(s.total_weight_kg || 2500).toFixed(0) }} kg &bull; {{ Number(s.total_volume_cbm || 12).toFixed(1) }} CBM</strong>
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
                            class="px-4 py-2.5 rounded-2xl bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-extrabold inline-flex items-center gap-2 transition cursor-pointer shadow-[0_0_15px_rgba(244,63,94,0.35)]"
                        >
                            <i class="bi bi-printer-fill"></i>
                            <span>Cetak / e-B/L</span>
                        </button>

                        <Link
                            :href="`/shipments/${s.id}`"
                            class="px-4 py-2.5 rounded-2xl bg-[#354B60]/40 hover:bg-[#354B60]/70 text-[#F0F5F7] text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer border border-[#B8D0DE]/20"
                        >
                            <span>Lacak Kargo</span>
                            <i class="bi bi-arrow-right"></i>
                        </Link>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="documents.links?.length > 3" class="flex justify-center pt-4">
                    <div class="flex items-center gap-1 bg-[#101820]/75 border border-[#B8D0DE]/15 p-1 rounded-2xl shadow-xs">
                        <Component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, idx) in documents.links"
                            :key="idx"
                            :href="link.url"
                            v-html="link.label"
                            :class="[
                                'px-3 py-1.5 rounded-xl text-xs font-semibold transition',
                                link.active ? 'bg-[#F43F5E] text-white font-bold' : 'text-[#B8D0DE] hover:bg-[#354B60]/40',
                                !link.url ? 'opacity-40 cursor-not-allowed' : ''
                            ]"
                        />
                    </div>
                </div>
            </div>

            <div v-else class="text-center py-16 bg-[#101820]/75 rounded-3xl border border-[#B8D0DE]/15">
                <i class="bi bi-folder-x text-3xl text-[#B8D0DE]/40"></i>
                <p class="text-sm font-semibold text-[#B8D0DE] mt-2">Tidak ada dokumen ditemukan.</p>
            </div>
        </div>

        <BillOfLadingModal
            :show="showBolModal"
            :shipment="activeShipment"
            @close="showBolModal = false"
        />
    </AuthenticatedLayout>
</template>
