<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';
import { generateQrSvg } from '@/Utils/qrCodeSvg';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    shipment: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const carbon = computed(() => {
    return estimateCarbonFootprint(props.shipment);
});

const trackingUrl = computed(() => {
    if (!props.shipment?.shipment_number) return '';
    if (typeof window === 'undefined') return '';
    const origin = window.location.origin;
    return `${origin}/?track=${encodeURIComponent(props.shipment.shipment_number)}`;
});

const qrSvg = computed(() => {
    return trackingUrl.value ? generateQrSvg(trackingUrl.value, 72) : '';
});

const amount = (value, decimals, unit) =>
    value == null || value === '' ? '—' : Number(value).toFixed(decimals) + ' ' + unit;

const printDocument = () => {
    window.print();
};
</script>

<template>
    <Modal :show="show" max-width="2xl" printable @close="emit('close')">
        <div v-if="shipment" class="p-4 sm:p-5 bg-workspace-subtle text-workspace-ink rounded-3xl border border-workspace-line shadow-2xl print:p-0 print:bg-white print:border-none">
            <!-- Modal Header (Screen Only) -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-workspace-line print:hidden">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-workspace-panel border border-workspace-line shadow-lg text-workspace-ink flex items-center justify-center text-sm shadow-2xs">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-workspace-ink">
                            Electronic Bill of Lading (e-B/L)
                        </h3>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                    <button
                        type="button"
                        @click="printDocument"
                        class="min-h-[44px] px-4 sm:px-5 py-2 rounded-xl bg-workspace-action hover:bg-workspace-action-hover hover:brightness-110 text-workspace-paper text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer shadow-md shadow-sm"
                    >
                        <i class="bi bi-printer-fill"></i>
                        <span>Cetak / PDF</span>
                    </button>
                    <button
                        type="button"
                        @click="emit('close')"
                        aria-label="Tutup"
                        class="size-11 flex items-center justify-center rounded-xl bg-workspace-subtle text-workspace-ink hover:bg-workspace-panel hover:text-workspace-ink border border-workspace-line transition cursor-pointer"
                    >
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Printable Bill of Lading Document Container -->
            <div id="printable-bill-of-lading" class="border border-workspace-line rounded-2xl p-4 sm:p-5 bg-workspace-subtle space-y-5 text-xs font-sans shadow-xs">
                <!-- Top Brand & Header -->
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-4 border-b-2 border-workspace-line">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xl font-black text-workspace-ink tracking-tight">DELIXIE</span>
                            <span class="px-2 py-0.5 rounded bg-workspace-panel text-workspace-ink text-[10px] font-mono font-bold">
                                CARGOTRACE GLOBAL
                            </span>
                        </div>
                        <div class="text-[10px] text-workspace-muted uppercase tracking-widest font-mono">
                            Non-Negotiable Electronic Sea Waybill / Air Waybill
                        </div>
                    </div>

                    <div class="text-left sm:text-right font-mono">
                        <div class="text-[10px] uppercase text-workspace-muted font-bold">Tracking / B/L No.</div>
                        <div class="text-lg font-black text-workspace-ink">{{ shipment.shipment_number }}</div>
                        <div v-if="shipment.reference_number" class="text-[10px] text-workspace-muted">
                            Ref: {{ shipment.reference_number }}
                        </div>
                        <div v-if="shipment.created_at" class="text-[10px] text-workspace-muted mt-0.5">
                            Tanggal pencatatan: {{ new Date(shipment.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }) }}
                        </div>
                    </div>
                </div>

                <!-- Parties Box (Shipper, Consignee, Carrier) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border border-workspace-line rounded-lg p-4 bg-workspace-panel">
                    <div>
                        <div class="text-[10px] font-mono font-bold uppercase text-workspace-muted mb-0.5">Pengirim (Shipper / Consignor)</div>
                        <div class="font-extrabold text-workspace-ink text-sm">{{ shipment.customer?.name || '—' }}</div>
                        <div v-if="shipment.customer?.company_name" class="text-workspace-muted text-[11px]">{{ shipment.customer.company_name }}</div>
                        <div class="text-workspace-muted text-[10px] font-mono mt-0.5">Email: {{ shipment.customer?.email || '-' }}</div>
                        <div class="text-[10px] text-workspace-muted font-mono">Customer ID: #{{ shipment.customer_id }}</div>
                    </div>

                    <div>
                        <div class="text-[10px] font-mono font-bold uppercase text-workspace-muted mb-0.5">Hub tujuan</div>
                        <div class="font-extrabold text-workspace-ink text-sm">{{ shipment.destination_location?.name || '—' }}</div>
                        <div class="text-workspace-muted text-[11px]">{{ shipment.destination_location?.city }}, {{ shipment.destination_location?.country }}</div>
                        <div class="text-workspace-muted text-[10px] font-mono mt-0.5">Port/Hub Code: {{ shipment.destination_location?.code }}</div>
                    </div>
                </div>

                <!-- Vessel, Voyage, Port of Loading & Discharge -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 border border-workspace-line rounded-lg p-3 text-[11px]">
                    <div>
                        <span class="text-[10px] text-workspace-muted font-mono uppercase block">Carrier / Armada</span>
                        <strong class="text-workspace-ink">{{ shipment.carrier?.name || '—' }}</strong>
                        <div class="text-[10px] font-mono text-workspace-muted uppercase">{{ shipment.carrier?.transport_mode }} FREIGHT</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-workspace-muted font-mono uppercase block">Pelabuhan Muat</span>
                        <strong class="text-workspace-ink">{{ shipment.origin_location?.code }}</strong>
                        <div class="text-[10px] text-workspace-muted truncate">{{ shipment.origin_location?.city }}</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-workspace-muted font-mono uppercase block">Pelabuhan Bongkar</span>
                        <strong class="text-workspace-ink">{{ shipment.destination_location?.code }}</strong>
                        <div class="text-[10px] text-workspace-muted truncate">{{ shipment.destination_location?.city }}</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-workspace-muted font-mono uppercase block">{{ shipment.actual_arrival ? 'Tiba' : 'Estimasi tiba (ETA)' }}</span>
                        <strong class="text-workspace-ink font-mono">
                            {{ (shipment.actual_arrival || shipment.estimated_arrival || shipment.expected_arrival) ? new Date(shipment.actual_arrival || shipment.estimated_arrival || shipment.expected_arrival).toLocaleDateString() : '-' }}
                        </strong>
                        <div class="text-[10px] text-workspace-muted">{{ shipment.is_delayed ? 'Keterlambatan tercatat' : 'Tidak ada keterlambatan tercatat' }}</div>
                    </div>
                </div>

                <!-- Cargo Particulars / Manifest Table -->
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-workspace-ink mb-2 flex items-center justify-between">
                        <span>Rincian Muatan Kargo</span>
                        <span class="text-workspace-muted font-normal">Klasifikasi: {{ shipment.cargo_type || '—' }}</span>
                    </div>

                    <div class="max-w-full overflow-x-auto delixie-scrollbar">
                    <table class="w-full min-w-[560px] border-collapse border border-workspace-line text-xs">
                        <thead>
                            <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-ink font-mono uppercase text-[10px]">
                                <th class="p-2 text-left">SKU / Kode</th>
                                <th class="p-2 text-left">Deskripsi Muatan</th>
                                <th class="p-2 text-center">Jumlah</th>
                                <th class="p-2 text-right">Berat Kotor</th>
                                <th class="p-2 text-right">Volume</th>
                                <th class="p-2 text-right">Nilai Dideklarasikan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-workspace-line">
                            <tr v-for="item in (shipment.items || [])" :key="item.id">
                                <td class="p-2 font-mono font-bold text-workspace-muted">{{ item.sku || '-' }}</td>
                                <td class="p-2 text-workspace-ink font-medium">{{ item.description }}</td>
                                <td class="p-2 text-center font-mono font-bold">{{ item.quantity }}</td>
                                <td class="p-2 text-right font-mono">{{ amount(item.weight_kg, 1, 'kg') }}</td>
                                <td class="p-2 text-right font-mono">{{ amount(item.volume_cbm, 2, 'CBM') }}</td>
                                <td class="p-2 text-right font-mono font-bold text-workspace-ink">{{ item.declared_value == null ? '—' : '$' + Number(item.declared_value).toLocaleString() }}</td>
                            </tr>
                            <tr v-if="!shipment.items?.length">
                                <td colspan="6" class="p-2 text-workspace-muted">Belum ada rincian barang.</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-workspace-subtle font-bold border-t-2 border-workspace-line">
                                <td colspan="3" class="p-2 text-right uppercase text-[10px] font-mono text-workspace-muted">Total Akumulasi:</td>
                                <td class="p-2 text-right font-mono text-workspace-ink">{{ amount(shipment.total_weight_kg ?? shipment.weight_kg, 1, 'kg') }}</td>
                                <td class="p-2 text-right font-mono text-workspace-ink">{{ amount(shipment.total_volume_cbm, 2, 'CBM') }}</td>
                                <td class="p-2 text-right font-mono text-workspace-ink">-</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>

                <div class="flex flex-wrap items-start justify-between gap-4 border-t border-workspace-line pt-4">
                    <div v-if="carbon" class="space-y-1">
                        <p class="font-semibold">Estimasi emisi</p>
                        <p>{{ carbon.emissionsKg }} kg CO₂e · {{ carbon.factorLabel }}</p>
                    </div>
                    <div v-if="qrSvg" class="flex items-center gap-2 text-workspace-muted">
                        <div class="size-[76px] shrink-0 rounded-lg bg-workspace-panel p-1" v-html="qrSvg"></div>
                        <span>Pindai untuk melacak pengiriman</span>
                    </div>
                </div>
            </div>
        </div>
    </Modal>
</template>

<style>
@page {
    size: A4 portrait;
    margin: 12mm;
}

@media print {
    body:has(#printable-bill-of-lading) {
        background: white !important;
        color: #4a4640 !important;
    }

    body:has(#printable-bill-of-lading) > *:not(.printable-modal-overlay) {
        display: none !important;
    }

    body:has(#printable-bill-of-lading) .printable-modal-overlay,
    body:has(#printable-bill-of-lading) .printable-modal-panel {
        position: static !important;
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 0 !important;
        margin: 0 !important;
        border: 0 !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
        transform: none !important;
        background: white !important;
    }

    body:has(#printable-bill-of-lading) .printable-modal-overlay > div:first-child,
    body:has(#printable-bill-of-lading) .printable-modal-panel > div:first-child {
        display: none !important;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading {
        width: 100% !important;
        break-inside: auto;
        padding: 0 !important;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading,
    body:has(#printable-bill-of-lading) #printable-bill-of-lading * {
        background: transparent !important;
        color: #4a4640 !important;
        border-color: #cfc8be !important;
        box-shadow: none !important;
        text-shadow: none !important;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading .overflow-x-auto {
        overflow: visible !important;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading table {
        width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading th,
    body:has(#printable-bill-of-lading) #printable-bill-of-lading td {
        padding: 5px 3px !important;
        font-size: 9px !important;
        overflow-wrap: anywhere;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading thead {
        display: table-header-group;
    }

    body:has(#printable-bill-of-lading) #printable-bill-of-lading tr {
        break-inside: avoid;
    }
}
</style>
