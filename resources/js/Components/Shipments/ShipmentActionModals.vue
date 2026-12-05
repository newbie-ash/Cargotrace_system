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
        <div class="p-5 sm:p-6 bg-workspace-panel text-workspace-ink rounded-2xl border border-workspace-line shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-workspace-line">
                <h3 class="text-sm font-medium text-workspace-ink">Catat Checkpoint Baru</h3>
                <button @click="emit('closeCheckpoint')" aria-label="Tutup Modal" class="text-workspace-muted hover:text-workspace-ink cursor-pointer p-1">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form @submit.prevent="emit('submitCheckpoint')" class="space-y-4 text-xs">
                <div>
                    <label class="block text-workspace-muted mb-1">Lokasi Checkpoint</label>
                    <select v-model="checkpointForm.location_id" @change="emit('locationSelect')" class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                        <option value="">Titik Lepas Pantai / Koordinat Langsung</option>
                        <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                            {{ loc.code }} &middot; {{ loc.name }} ({{ loc.country }})
                        </option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-workspace-muted mb-1">Status *</label>
                        <select v-model="checkpointForm.status" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                            <option v-for="st in ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED']" :key="st" :value="st">{{ st }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-workspace-muted mb-1">Tipe Event *</label>
                        <select v-model="checkpointForm.event_type" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                            <option value="NORMAL">NORMAL</option>
                            <option value="EXCEPTION">EXCEPTION</option>
                            <option value="SYSTEM">SYSTEM</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-workspace-muted mb-1">Latitude</label>
                        <input v-model="checkpointForm.latitude" type="number" step="0.0000001" placeholder="1.290270" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl font-mono text-workspace-ink" />
                    </div>
                    <div>
                        <label class="block text-workspace-muted mb-1">Longitude</label>
                        <input v-model="checkpointForm.longitude" type="number" step="0.0000001" placeholder="103.851959" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl font-mono text-workspace-ink" />
                    </div>
                </div>

                <div>
                    <label class="block text-workspace-muted mb-1">Waktu Kejadian *</label>
                    <input v-model="checkpointForm.occurred_at" type="datetime-local" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink" />
                </div>

                <div>
                    <label class="block text-workspace-muted mb-1">Deskripsi *</label>
                    <textarea v-model="checkpointForm.description" rows="2" placeholder="Catatan aktivitas kargo" required class="w-full p-2.5 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink"></textarea>
                </div>

                <div class="pt-3 border-t border-workspace-line flex justify-end gap-2">
                    <button type="button" @click="emit('closeCheckpoint')" class="px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover rounded-xl text-workspace-ink cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="checkpointForm.processing" class="px-5 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl disabled:opacity-60 cursor-pointer">
                        Simpan Checkpoint
                    </button>
                </div>
            </form>
        </div>
    </Modal>

    <Modal :show="showTransitionModal" max-width="md" @close="emit('closeTransition')">
        <div class="p-5 sm:p-6 bg-workspace-panel text-workspace-ink rounded-2xl border border-workspace-line shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-workspace-line">
                <h3 class="text-sm font-medium text-workspace-ink">Ubah Status Pengiriman</h3>
                <button @click="emit('closeTransition')" aria-label="Tutup Modal" class="text-workspace-muted hover:text-workspace-ink cursor-pointer p-1">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form @submit.prevent="emit('submitTransition')" class="space-y-4 text-xs">
                <p class="text-workspace-muted">Status saat ini: <span class="text-workspace-ink font-mono">{{ currentStatus }}</span></p>

                <div>
                    <label class="block text-workspace-muted mb-1">Status Baru *</label>
                    <select v-model="transitionForm.status" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                        <option value="">Pilih status baru</option>
                        <option v-for="st in ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED']" :key="st" :value="st">{{ st }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-workspace-muted mb-1">Alasan Perubahan</label>
                    <textarea v-model="transitionForm.reason" rows="2" placeholder="Catatan log audit" class="w-full p-2.5 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink"></textarea>
                </div>

                <div class="pt-3 border-t border-workspace-line flex justify-end gap-2">
                    <button type="button" @click="emit('closeTransition')" class="px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover rounded-xl text-workspace-ink cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" :disabled="transitionForm.processing" class="px-5 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl disabled:opacity-60 cursor-pointer">
                        Perbarui Status
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
