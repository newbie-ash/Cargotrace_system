<script setup>
import Modal from '@/Components/Modal.vue';

defineProps({
    showCheckpointModal: Boolean,
    showTransitionModal: Boolean,
    checkpointForm: { type: Object, required: true },
    transitionForm: { type: Object, required: true },
    currentStatus: String,
    locations: { type: Array, default: () => [] },
});

const emit = defineEmits([
    'closeCheckpoint',
    'closeTransition',
    'locationSelect',
    'submitCheckpoint',
    'submitTransition',
]);
</script>

<template>
    <Modal :show="showCheckpointModal" max-width="lg" @close="emit('closeCheckpoint')">
        <div class="p-5 sm:p-6 bg-[#101820]/95 backdrop-blur-2xl text-[#F0F5F7] rounded-2xl border border-white/15 shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
                <h3 class="text-sm font-medium text-[#F0F5F7]">Catat Checkpoint Baru</h3>
                <button @click="emit('closeCheckpoint')" aria-label="Tutup Modal" class="text-[#B8D0DE]/70 hover:text-white cursor-pointer p-1">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form @submit.prevent="emit('submitCheckpoint')" class="space-y-4 text-xs">
                <div>
                    <label class="block text-[#B8D0DE] mb-1">Lokasi Checkpoint</label>
                    <select v-model="checkpointForm.location_id" @change="emit('locationSelect')" class="w-full h-10 px-3 bg-[#101820] border border-white/10 rounded-xl text-[#F0F5F7]">
                        <option value="">Titik Lepas Pantai / Koordinat Langsung</option>
                        <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                            {{ loc.code }} &middot; {{ loc.name }} ({{ loc.country }})
                        </option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#B8D0DE] mb-1">Status *</label>
                        <select v-model="checkpointForm.status" required class="w-full h-10 px-3 bg-[#101820] border border-white/10 rounded-xl text-[#F0F5F7]">
                            <option v-for="st in ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED']" :key="st" :value="st">{{ st }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[#B8D0DE] mb-1">Tipe Event *</label>
                        <select v-model="checkpointForm.event_type" required class="w-full h-10 px-3 bg-[#101820] border border-white/10 rounded-xl text-[#F0F5F7]">
                            <option value="NORMAL">NORMAL</option>
                            <option value="EXCEPTION">EXCEPTION</option>
                            <option value="SYSTEM">SYSTEM</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#B8D0DE] mb-1">Latitude</label>
                        <input v-model="checkpointForm.latitude" type="number" step="0.0000001" placeholder="1.290270" class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono text-[#F0F5F7]" />
                    </div>
                    <div>
                        <label class="block text-[#B8D0DE] mb-1">Longitude</label>
                        <input v-model="checkpointForm.longitude" type="number" step="0.0000001" placeholder="103.851959" class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono text-[#F0F5F7]" />
                    </div>
                </div>

                <div>
                    <label class="block text-[#B8D0DE] mb-1">Waktu Kejadian *</label>
                    <input v-model="checkpointForm.occurred_at" type="datetime-local" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7]" />
                </div>

                <div>
                    <label class="block text-[#B8D0DE] mb-1">Deskripsi *</label>
                    <textarea v-model="checkpointForm.description" rows="2" placeholder="Catatan aktivitas kargo" required class="w-full p-2.5 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7]"></textarea>
                </div>

                <div class="pt-3 border-t border-white/10 flex justify-end gap-2">
                    <button type="button" @click="emit('closeCheckpoint')" class="px-4 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] rounded-xl text-[#F0F5F7] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="checkpointForm.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl disabled:opacity-60 cursor-pointer">
                        Simpan Checkpoint
                    </button>
                </div>
            </form>
        </div>
    </Modal>

    <Modal :show="showTransitionModal" max-width="md" @close="emit('closeTransition')">
        <div class="p-5 sm:p-6 bg-[#101820]/95 backdrop-blur-2xl text-[#F0F5F7] rounded-2xl border border-white/15 shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
                <h3 class="text-sm font-medium text-[#F0F5F7]">Ubah Status Pengiriman</h3>
                <button @click="emit('closeTransition')" aria-label="Tutup Modal" class="text-[#B8D0DE]/70 hover:text-white cursor-pointer p-1">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form @submit.prevent="emit('submitTransition')" class="space-y-4 text-xs">
                <p class="text-[#B8D0DE]/80">Status saat ini: <span class="text-[#F0F5F7] font-mono">{{ currentStatus }}</span></p>

                <div>
                    <label class="block text-[#B8D0DE] mb-1">Status Baru *</label>
                    <select v-model="transitionForm.status" required class="w-full h-10 px-3 bg-[#101820] border border-white/10 rounded-xl text-[#F0F5F7]">
                        <option value="">Pilih status baru</option>
                        <option v-for="st in ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED']" :key="st" :value="st">{{ st }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[#B8D0DE] mb-1">Alasan Perubahan</label>
                    <textarea v-model="transitionForm.reason" rows="2" placeholder="Catatan log audit" class="w-full p-2.5 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7]"></textarea>
                </div>

                <div class="pt-3 border-t border-white/10 flex justify-end gap-2">
                    <button type="button" @click="emit('closeTransition')" class="px-4 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] rounded-xl text-[#F0F5F7] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="transitionForm.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl disabled:opacity-60 cursor-pointer">
                        Perbarui Status
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
