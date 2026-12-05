<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    shipment: { type: Object, required: true },
    carriers: { type: Array, required: true },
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

        <div class="max-w-4xl mx-auto space-y-5">
            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold font-mono tracking-tight text-workspace-ink">
                        Edit {{ shipment.shipment_number }}
                    </h1>
                    <p class="text-xs text-workspace-muted mt-0.5">Perbarui armada, estimasi tiba, dan catatan operasional</p>
                </div>
                <Link
                    :href="`/shipments/${shipment.id}`"
                    class="self-start sm:self-auto px-3.5 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5"
                >
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6">
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-workspace-muted mb-1">Carrier Pelayaran *</label>
                                <select v-model="form.carrier_id" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-xs text-workspace-ink focus:outline-none focus:border-workspace-action">
                                    <option v-for="c in carriers" :key="c.id" :value="c.id">
                                        {{ c.name }} ({{ c.code }})
                                    </option>
                                </select>
                                <div v-if="form.errors.carrier_id" class="text-xs text-workspace-ink mt-1">{{ form.errors.carrier_id }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-workspace-muted mb-1">No. Referensi PO</label>
                                <input v-model="form.reference_number" type="text" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-workspace-ink focus:outline-none focus:border-workspace-action" />
                                <div v-if="form.errors.reference_number" class="text-xs text-workspace-ink mt-1">{{ form.errors.reference_number }}</div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-workspace-muted mb-1">Estimasi Kedatangan (ETA) *</label>
                            <input v-model="form.expected_arrival" type="datetime-local" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.expected_arrival" class="text-xs text-workspace-ink mt-1">{{ form.errors.expected_arrival }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-workspace-muted mb-1">Catatan Operasional</label>
                            <textarea v-model="form.notes" rows="4" class="w-full p-3 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-workspace-ink focus:outline-none focus:border-workspace-action"></textarea>
                        </div>

                        <div class="pt-4 border-t border-workspace-line flex justify-end gap-2">
                            <Link :href="`/shipments/${shipment.id}`" class="px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors">
                                Batal
                            </Link>
                            <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium rounded-xl transition-colors disabled:opacity-60 cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6 space-y-3 text-xs">
                    <h2 class="text-sm font-medium text-workspace-ink pb-2 border-b border-workspace-line">Atribut Terkunci</h2>

                    <div class="flex justify-between py-1.5 border-b border-workspace-line">
                        <span class="text-workspace-muted">No. Resi</span>
                        <span class="font-mono text-workspace-ink">{{ shipment.shipment_number }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-workspace-line">
                        <span class="text-workspace-muted">Asal</span>
                        <span class="font-mono text-workspace-ink">{{ shipment.origin_location?.code }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-workspace-line">
                        <span class="text-workspace-muted">Tujuan</span>
                        <span class="font-mono text-workspace-ink">{{ shipment.destination_location?.code }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-workspace-line">
                        <span class="text-workspace-muted">Customer</span>
                        <span class="text-workspace-ink">{{ shipment.customer?.name }}</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-workspace-muted">Status</span>
                        <span class="font-mono text-workspace-ink">{{ shipment.current_status }}</span>
                    </div>

                    <p class="pt-3 border-t border-workspace-line text-[11px] text-workspace-muted leading-relaxed">
                        Rute dan akun customer dikunci untuk menjaga integritas logistik.
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
