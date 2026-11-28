<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    shipment: {
        type: Object,
        default: null,
    },
    shipmentsList: {
        type: Array,
        default: () => [],
    },
    locationsCatalog: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close']);

const getNowLocalDateTime = () => {
    const now = new Date();
    const offset = now.getTimezoneOffset() * 60000;
    return new Date(now.getTime() - offset).toISOString().slice(0, 16);
};

const form = useForm({
    shipment_id: '',
    location_id: '',
    status: 'IN_TRANSIT',
    event_type: 'NORMAL',
    occurred_at: getNowLocalDateTime(),
    latitude: '',
    longitude: '',
    description: '',
});

watch(() => props.show, (isOpen) => {
    if (isOpen) {
        form.shipment_id = props.shipment?.id || (props.shipmentsList[0]?.id ?? '');
        form.status = props.shipment?.current_status || 'IN_TRANSIT';
        form.occurred_at = getNowLocalDateTime();
        form.description = 'Kapal/armada kargo tiba di titik pos pemeriksaan dan melanjutkan pelayaran.';
    }
});

watch(() => props.shipment, (newShipment) => {
    if (newShipment) {
        form.shipment_id = newShipment.id;
        form.status = newShipment.current_status;
    }
});

const onLocationChange = () => {
    const selectedLoc = props.locationsCatalog.find(l => l.id === Number(form.location_id));
    if (selectedLoc) {
        form.latitude = selectedLoc.latitude;
        form.longitude = selectedLoc.longitude;
        form.description = `Kargo tiba di ${selectedLoc.name} (${selectedLoc.code}), ${selectedLoc.city}.`;
    }
};

const submitCheckpoint = () => {
    const targetShipmentId = form.shipment_id;
    if (!targetShipmentId) return;

    form.post(`/shipments/${targetShipmentId}/tracking`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
            form.reset();
        },
    });
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="emit('close')">
        <div class="p-6 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl text-[#F0F5F7] shadow-xl">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] flex items-center justify-center text-sm shadow-2xs">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#F0F5F7]">
                            Quick Checkpoint Logger (Posisi Lapangan)
                        </h3>
                        <p class="text-[11px] font-semibold text-[#B8D0DE]">
                            Catat telemetri pos baru secara instan tanpa berpindah halaman
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-8 h-8 flex items-center justify-center rounded-xl bg-[#354B60] text-[#F0F5F7] hover:bg-[#101820] hover:text-[#F0F5F7] border border-[#B8D0DE]/18 transition cursor-pointer"
                    aria-label="Tutup modal"
                >
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <!-- Form -->
            <form @submit.prevent="submitCheckpoint" class="space-y-3.5">
                <!-- Target Shipment Selection -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#F0F5F7] mb-1">
                        Pilih Kargo (Shipment)
                    </label>
                    <select
                        v-model="form.shipment_id"
                        required
                        class="w-full text-xs font-semibold rounded-xl border border-[#B8D0DE]/18 bg-[#101820] p-2.5 text-[#F0F5F7] focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent outline-none transition"
                    >
                        <option value="" disabled>-- Pilih Pengiriman Kargo --</option>
                        <option v-for="s in shipmentsList" :key="s.id" :value="s.id">
                            {{ s.shipment_number }} &bull; {{ s.carrier?.name || 'Armada' }} ({{ s.current_status }})
                        </option>
                    </select>
                </div>

                <!-- Location & Status in 2-Columns -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-[#F0F5F7] mb-1">
                            Titik Hub / Lokasi
                        </label>
                        <select
                            v-model="form.location_id"
                            @change="onLocationChange"
                            required
                            class="w-full text-xs font-semibold rounded-xl border border-[#B8D0DE]/18 bg-[#101820] p-2.5 text-[#F0F5F7] focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent outline-none transition"
                        >
                            <option value="" disabled>-- Pilih Pos Pelabuhan / Transit --</option>
                            <option v-for="loc in locationsCatalog" :key="loc.id" :value="loc.id">
                                {{ loc.name }} ({{ loc.code }}) - {{ loc.city }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-[#F0F5F7] mb-1">
                            Status Progresi Kargo
                        </label>
                        <select
                            v-model="form.status"
                            required
                            class="w-full text-xs font-semibold rounded-xl border border-[#B8D0DE]/18 bg-[#101820] p-2.5 text-[#F0F5F7] focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent outline-none transition"
                        >
                            <option value="CREATED">CREATED</option>
                            <option value="BOOKED">BOOKED</option>
                            <option value="PICKED_UP">PICKED_UP</option>
                            <option value="IN_TRANSIT">IN_TRANSIT</option>
                            <option value="DELIVERED">DELIVERED</option>
                            <option value="CANCELLED">CANCELLED</option>
                        </select>
                    </div>
                </div>

                <!-- Event Type & Timestamp -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-[#F0F5F7] mb-1">
                            Klasifikasi Event
                        </label>
                        <select
                            v-model="form.event_type"
                            required
                            class="w-full text-xs font-semibold rounded-xl border border-[#B8D0DE]/18 bg-[#101820] p-2.5 text-[#F0F5F7] focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent outline-none transition"
                        >
                            <option value="NORMAL">NORMAL (Perjalanan Rutin)</option>
                            <option value="EXCEPTION">EXCEPTION (Kendala/Deviasi)</option>
                            <option value="SYSTEM">SYSTEM (Automated Ping)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-[#F0F5F7] mb-1">
                            Waktu Kejadian (Occurred At)
                        </label>
                        <input
                            type="datetime-local"
                            v-model="form.occurred_at"
                            required
                            class="w-full text-xs font-semibold rounded-xl border border-[#B8D0DE]/18 bg-[#101820] p-2.5 text-[#F0F5F7] focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent outline-none transition"
                        />
                    </div>
                </div>

                <!-- Description Notes -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#F0F5F7] mb-1">
                        Deskripsi Checkpoint &amp; Observasi Lapangan
                    </label>
                    <textarea
                        v-model="form.description"
                        rows="2"
                        required
                        class="w-full text-xs font-medium rounded-xl border border-[#B8D0DE]/18 bg-[#101820] p-2.5 text-[#F0F5F7] focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent outline-none transition placeholder-[#B8D0DE]/50"
                        placeholder="Contoh: Kapal telah merapat di Dermaga 4, siap proses pembongkaran..."
                    ></textarea>
                    <span v-if="form.errors.description" class="text-[10px] font-bold text-rose-600 block mt-1">
                        {{ form.errors.description }}
                    </span>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#B8D0DE]/18">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="min-h-[44px] px-4 py-2 text-xs font-bold text-[#F0F5F7] bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl hover:bg-[#101820]/40 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="min-h-[44px] px-5 py-2 text-xs font-bold text-white bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 rounded-xl transition inline-flex items-center gap-2 shadow-md cursor-pointer disabled:opacity-50"
                    >
                        <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin"></i>
                        <i v-else class="bi bi-check-lg"></i>
                        <span>Simpan Checkpoint</span>
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
