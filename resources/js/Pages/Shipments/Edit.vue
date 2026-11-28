<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    shipment: {
        type: Object,
        required: true,
    },
    carriers: {
        type: Array,
        required: true,
    },
});

const defaultArrival = props.shipment.expected_arrival
    ? new Date(props.shipment.expected_arrival).toISOString().slice(0, 16)
    : '';

const form = useForm({
    carrier_id: props.shipment.carrier_id,
    expected_arrival: defaultArrival,
    reference_number: props.shipment.reference_number || '',
    notes: props.shipment.notes || '',
});

const submit = () => {
    form.put(`/shipments/${props.shipment.id}`);
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Edit Metadata ${shipment.shipment_number}`" />

        <div class="max-w-4xl mx-auto">
            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-extrabold font-mono tracking-tight text-[#F0F5F7]">Edit Metadata: {{ shipment.shipment_number }}</h1>
                    <p class="text-xs font-normal text-[#B8D0DE] mt-0.5">Perbarui carrier, jadwal kedatangan yang diharapkan, dan catatan operasional.</p>
                </div>
                <Link :href="`/shipments/${shipment.id}`" class="px-3.5 py-1.5 border border-[#B8D0DE]/20 bg-[#101820] hover:bg-[#354B60] text-xs font-semibold rounded-full text-[#F0F5F7] transition inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Form -->
                <div class="lg:col-span-2 bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 shadow-xs">
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Carrier Pelayaran <span class="text-rose-600">*</span></label>
                                <select v-model="form.carrier_id" required class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20">
                                    <option v-for="c in carriers" :key="c.id" :value="c.id">
                                        {{ c.name }} ({{ c.code }})
                                    </option>
                                </select>
                                <div v-if="form.errors.carrier_id" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.carrier_id }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-[#F0F5F7] mb-1">No. Referensi PO Customer</label>
                                <input v-model="form.reference_number" type="text" class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                                <div v-if="form.errors.reference_number" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.reference_number }}</div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Estimasi Kedatangan (ETA) <span class="text-rose-600">*</span></label>
                            <input v-model="form.expected_arrival" type="datetime-local" required class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                            <div v-if="form.errors.expected_arrival" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.expected_arrival }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Catatan Khusus / Instruksi Operasional</label>
                            <textarea v-model="form.notes" rows="4" class="w-full p-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20"></textarea>
                        </div>

                        <div class="pt-4 border-t border-[#B8D0DE]/20 flex justify-end gap-2">
                            <Link :href="`/shipments/${shipment.id}`" class="px-4 py-2 border border-[#B8D0DE]/20 bg-[#101820] hover:bg-[#354B60] text-xs font-semibold rounded-full text-[#F0F5F7] transition">
                                Batal
                            </Link>
                            <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] shadow-xs text-xs font-semibold rounded-full transition shadow-md shadow-sm disabled:opacity-60 cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Right: Immutable Parameters -->
                <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 shadow-xs space-y-3 text-xs">
                    <h2 class="text-sm font-bold text-[#F0F5F7] pb-2 border-b border-[#B8D0DE]/20">Atribut Terproteksi (Immutable)</h2>

                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/20">
                        <span class="text-[#B8D0DE]">Nomor Shipment:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ shipment.shipment_number }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/20">
                        <span class="text-[#B8D0DE]">Pelabuhan Asal:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ shipment.origin_location?.code }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/20">
                        <span class="text-[#B8D0DE]">Pelabuhan Tujuan:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ shipment.destination_location?.code }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-[#B8D0DE]/20">
                        <span class="text-[#B8D0DE]">Customer Akun:</span>
                        <span class="text-[#F0F5F7] font-bold">{{ shipment.customer?.name }}</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-[#B8D0DE]">Status Terkini:</span>
                        <span class="font-mono font-bold text-[#F0F5F7]">{{ shipment.current_status }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-amber-500/15 border border-amber-600/30 text-amber-950 font-medium text-[11px] leading-relaxed mt-4">
                        <i class="bi bi-shield-lock me-1 text-amber-800"></i>
                        Rute asal, tujuan, dan customer terkunci permanen untuk menjaga integritas data logistik.
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
