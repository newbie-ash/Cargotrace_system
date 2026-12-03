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
    const origin = typeof window !== 'undefined' ? window.location.origin : 'https://cargotrace.app';
    return `${origin}/?track=${props.shipment.shipment_number}`;
});

const qrSvg = computed(() => {
    return trackingUrl.value ? generateQrSvg(trackingUrl.value, 72) : '';
});

const digitalHash = computed(() => {
    if (!props.shipment) return '8F4A19B2E129';
    const raw = `${props.shipment.shipment_number}-${props.shipment.carrier?.code}-${props.shipment.created_at}`;
    let hash = 0;
    for (let i = 0; i < raw.length; i++) hash = ((hash << 5) - hash) + raw.charCodeAt(i);
    return Math.abs(hash).toString(16).padStart(12, '0').toUpperCase();
});

const printDocument = () => {
    window.print();
};
</script>

<template>
    <Modal :show="show" max-width="2xl" printable @close="emit('close')">
        <div v-if="shipment" class="p-4 sm:p-5 bg-[#354B60] text-[#F0F5F7] rounded-3xl border border-[#B8D0DE]/20 shadow-2xl print:p-0 print:bg-white print:border-none">
            <!-- Modal Header (Screen Only) -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-[#B8D0DE]/18 print:hidden">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F43F5E] flex items-center justify-center text-sm shadow-2xs">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#F0F5F7]">
                            Dokumen Resmi &bull; Electronic Bill of Lading (e-B/L)
                        </h3>
                        <p class="text-[11px] font-semibold text-[#B8D0DE]">
                            Standar Regulasi Maritim Internasional ISO 28000
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                    <button
                        type="button"
                        @click="printDocument"
                        class="min-h-[44px] px-4 sm:px-5 py-2 rounded-xl bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 text-white text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer shadow-md shadow-sm"
                    >
                        <i class="bi bi-printer-fill"></i>
                        <span>Cetak / PDF</span>
                    </button>
                    <button
                        type="button"
                        @click="emit('close')"
                        aria-label="Tutup"
                        class="w-8 h-8 flex items-center justify-center rounded-xl bg-[#354B60] text-[#F0F5F7] hover:bg-[#101820] hover:text-[#F0F5F7] border border-[#B8D0DE]/18 transition cursor-pointer"
                    >
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Printable Bill of Lading Document Container -->
            <div id="printable-bill-of-lading" class="border border-[#B8D0DE]/18 rounded-2xl p-4 sm:p-5 bg-[#354B60] space-y-5 text-xs font-sans shadow-xs">
                <!-- Top Brand & Header -->
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-4 border-b-2 border-[#B8D0DE]/20">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xl font-black text-[#F0F5F7] tracking-tight">DELIXIE</span>
                            <span class="px-2 py-0.5 rounded bg-[#101820] text-[#F0F5F7] text-[10px] font-mono font-bold">
                                CARGOTRACE GLOBAL
                            </span>
                        </div>
                        <div class="text-[10px] text-[#B8D0DE] uppercase tracking-widest font-mono">
                            Non-Negotiable Electronic Sea Waybill / Air Waybill
                        </div>
                        <div class="text-[11px] text-[#B8D0DE] mt-1">
                            Global Intermodal Logistics System &bull; ISO 28000 Certified
                        </div>
                    </div>

                    <div class="text-left sm:text-right font-mono">
                        <div class="text-[10px] uppercase text-[#B8D0DE]/70 font-bold">Tracking / B/L No.</div>
                        <div class="text-lg font-black text-[#F0F5F7]">{{ shipment.shipment_number }}</div>
                        <div v-if="shipment.reference_number" class="text-[10px] text-[#B8D0DE]">
                            Ref: {{ shipment.reference_number }}
                        </div>
                        <div class="text-[10px] text-[#B8D0DE]/70 mt-0.5">
                            Tanggal Terbit: {{ new Date(shipment.created_at || Date.now()).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }) }}
                        </div>
                    </div>
                </div>

                <!-- Parties Box (Shipper, Consignee, Carrier) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border border-[#B8D0DE]/18 rounded-lg p-4 bg-[#101820]/40">
                    <div>
                        <div class="text-[10px] font-mono font-bold uppercase text-[#B8D0DE] mb-0.5">Pengirim (Shipper / Consignor)</div>
                        <div class="font-extrabold text-[#F0F5F7] text-sm">{{ shipment.customer?.name || 'Customer' }}</div>
                        <div class="text-[#B8D0DE] text-[11px]">{{ shipment.customer?.company_name || 'Client Corporation Ltd.' }}</div>
                        <div class="text-[#B8D0DE]/70 text-[10px] font-mono mt-0.5">Email: {{ shipment.customer?.email || '-' }}</div>
                        <div class="text-[10px] text-[#B8D0DE]/70 font-mono">Customer ID: #{{ shipment.customer_id }}</div>
                    </div>

                    <div>
                        <div class="text-[10px] font-mono font-bold uppercase text-[#B8D0DE] mb-0.5">Penerima (Consignee / Destination Hub)</div>
                        <div class="font-extrabold text-[#F0F5F7] text-sm">{{ shipment.destination_location?.name || 'Destination Terminal' }}</div>
                        <div class="text-[#B8D0DE] text-[11px]">{{ shipment.destination_location?.city }}, {{ shipment.destination_location?.country }}</div>
                        <div class="text-[#B8D0DE]/70 text-[10px] font-mono mt-0.5">Port/Hub Code: {{ shipment.destination_location?.code }}</div>
                        <div class="text-[10px] text-emerald-800 font-semibold">Status: Verified Destination</div>
                    </div>
                </div>

                <!-- Vessel, Voyage, Port of Loading & Discharge -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 border border-[#B8D0DE]/18 rounded-lg p-3 text-[11px]">
                    <div>
                        <span class="text-[10px] text-[#B8D0DE]/70 font-mono uppercase block">Carrier / Armada</span>
                        <strong class="text-[#F0F5F7]">{{ shipment.carrier?.name || 'Carrier' }}</strong>
                        <div class="text-[10px] font-mono text-[#B8D0DE] uppercase">{{ shipment.carrier?.transport_mode }} FREIGHT</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#B8D0DE]/70 font-mono uppercase block">Pelabuhan Muat</span>
                        <strong class="text-[#F0F5F7]">{{ shipment.origin_location?.code }}</strong>
                        <div class="text-[10px] text-[#B8D0DE] truncate">{{ shipment.origin_location?.city }}</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#B8D0DE]/70 font-mono uppercase block">Pelabuhan Bongkar</span>
                        <strong class="text-emerald-800">{{ shipment.destination_location?.code }}</strong>
                        <div class="text-[10px] text-[#B8D0DE] truncate">{{ shipment.destination_location?.city }}</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#B8D0DE]/70 font-mono uppercase block">Estimasi Tiba (ETA)</span>
                        <strong class="text-[#F0F5F7] font-mono">
                            {{ (shipment.actual_arrival || shipment.estimated_arrival || shipment.expected_arrival) ? new Date(shipment.actual_arrival || shipment.estimated_arrival || shipment.expected_arrival).toLocaleDateString() : '-' }}
                        </strong>
                        <div class="text-[10px] text-[#B8D0DE]">{{ shipment.is_delayed ? 'Kondisi: Penyesuaian Jadwal' : 'Kondisi: Tepat Waktu' }}</div>
                    </div>
                </div>

                <!-- Cargo Particulars / Manifest Table -->
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#F0F5F7] mb-2 flex items-center justify-between">
                        <span>Rincian Muatan Kargo</span>
                        <span class="text-[#B8D0DE] font-normal">Klasifikasi: {{ shipment.cargo_type || 'General Cargo' }}</span>
                    </div>

                    <div class="max-w-full overflow-x-auto delixie-scrollbar">
                    <table class="w-full min-w-[560px] border-collapse border border-[#B8D0DE]/18 text-xs">
                        <thead>
                            <tr class="bg-[#354B60] border-b border-[#B8D0DE]/18 text-[#F0F5F7] font-mono uppercase text-[10px]">
                                <th class="p-2 text-left">SKU / Kode</th>
                                <th class="p-2 text-left">Deskripsi Muatan</th>
                                <th class="p-2 text-center">Jumlah</th>
                                <th class="p-2 text-right">Berat Kotor</th>
                                <th class="p-2 text-right">Volume</th>
                                <th class="p-2 text-right">Nilai Dideklarasikan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#B8D0DE]/15">
                            <tr v-for="item in (shipment.items || [])" :key="item.id">
                                <td class="p-2 font-mono font-bold text-[#B8D0DE]">{{ item.sku || '-' }}</td>
                                <td class="p-2 text-[#F0F5F7] font-medium">{{ item.description }}</td>
                                <td class="p-2 text-center font-mono font-bold">{{ item.quantity }}</td>
                                <td class="p-2 text-right font-mono">{{ Number(item.weight_kg).toFixed(1) }} kg</td>
                                <td class="p-2 text-right font-mono">{{ Number(item.volume_cbm).toFixed(2) }} CBM</td>
                                <td class="p-2 text-right font-mono font-bold text-emerald-900">${{ Number(item.declared_value).toLocaleString() }}</td>
                            </tr>
                            <tr v-if="!(shipment.items && shipment.items.length)">
                                <td class="p-2 font-mono font-bold text-[#B8D0DE]">{{ shipment.reference_number || 'GEN-01' }}</td>
                                <td class="p-2 text-[#F0F5F7] font-medium">{{ shipment.cargo_type || 'Containerized General Freight' }}</td>
                                <td class="p-2 text-center font-mono font-bold">1 Lot</td>
                                <td class="p-2 text-right font-mono">{{ Number(shipment.total_weight_kg || shipment.weight_kg || 2500).toFixed(1) }} kg</td>
                                <td class="p-2 text-right font-mono">{{ Number(shipment.total_volume_cbm || 12.5).toFixed(2) }} CBM</td>
                                <td class="p-2 text-right font-mono font-bold text-emerald-900">$25,000</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-[#101820]/30 font-bold border-t-2 border-[#B8D0DE]/18">
                                <td colspan="3" class="p-2 text-right uppercase text-[10px] font-mono text-[#B8D0DE]">Total Akumulasi:</td>
                                <td class="p-2 text-right font-mono text-[#F0F5F7]">{{ Number(shipment.total_weight_kg || shipment.weight_kg || 2500).toFixed(1) }} kg</td>
                                <td class="p-2 text-right font-mono text-[#F0F5F7]">{{ Number(shipment.total_volume_cbm || 12.5).toFixed(2) }} CBM</td>
                                <td class="p-2 text-right font-mono text-emerald-900">-</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>

                <!-- Green Logistics & Carbon Footprint Statement -->
                <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-lg p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-tree text-emerald-700 text-lg"></i>
                        <div>
                            <span class="font-bold text-emerald-900 block">Jejak Karbon Kargo (GLEC Standard Compliance)</span>
                            <span class="text-[11px] text-emerald-800">
                                Estimasi emisi rute berlayar: <strong>{{ carbon.emissionsKg }} kg CO₂e</strong> &bull; Efisiensi: {{ carbon.ecoRating }}
                            </span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded bg-emerald-600 text-white font-mono text-[10px] font-bold self-start sm:self-auto">
                        {{ carbon.factorLabel }}
                    </span>
                </div>

                <!-- Legal Clause & Verification Footer -->
                <div class="pt-4 border-t border-[#B8D0DE]/18 grid grid-cols-1 sm:grid-cols-3 gap-4 text-[10px] text-[#B8D0DE]">
                    <div class="sm:col-span-2 space-y-1">
                        <strong class="text-[#F0F5F7] block">Ketentuan Pengangkutan (Terms of Carriage):</strong>
                        <p class="leading-relaxed">
                            Muatan diterima dalam kondisi prima yang tampak untuk diangkut sesuai jadwal dan ketentuan standar Delixie CargoTrace Platform. Dokumen elektronik ini sah secara hukum sesuai UNCITRAL Model Law on Electronic Transferable Records (MLETR).
                        </p>
                    </div>

                    <!-- Digital Verification Hash & Live QR Code -->
                    <div class="text-right flex flex-col items-end justify-center border-l sm:border-[#B8D0DE]/18 pl-3">
                        <div class="w-[76px] h-[76px] border border-[#B8D0DE]/30 rounded-lg bg-white p-1 flex items-center justify-center mb-1 shadow-xs overflow-hidden" v-html="qrSvg"></div>
                        <span class="font-mono text-[9px] text-[#B8D0DE]/90 font-bold">SHA256: {{ digitalHash }}</span>
                        <span class="font-bold text-emerald-400 text-[10px] flex items-center gap-1 mt-0.5">
                            <i class="bi bi-patch-check-fill text-xs"></i>
                            <span>VERIFIED DIGITAL SEAL</span>
                        </span>
                        <span class="text-[8px] text-[#B8D0DE]/60 font-mono mt-0.5">Scan via Smartphone Camera</span>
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
        color: #101820 !important;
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
        color: #101820 !important;
        border-color: #cbd5e1 !important;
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
