<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    exception: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const form = useForm({
    resolution_notes: '',
});

watch(() => props.exception, (newEx) => {
    if (newEx) {
        form.resolution_notes = `Verifikasi dokumen dan inspeksi telah tuntas. Kargo ${newEx.shipment?.shipment_number || ''} diizinkan melanjutkan pelayaran.`;
    }
});

const submitResolve = () => {
    if (!props.exception) return;
    form.post(`/exceptions/${props.exception.id}/resolve`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
            form.reset();
        },
    });
};
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <div v-if="exception" class="p-6 bg-white border border-white/80 rounded-3xl text-[#1D1D1F] shadow-xl">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-[#BE2388] flex items-center justify-center text-sm shadow-2xs">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#1D1D1F]">
                            Selesaikan Kendala (Resolve Incident)
                        </h3>
                        <p class="text-[11px] font-semibold text-[#6E6E73]">
                            {{ exception.shipment?.shipment_number }} &bull; {{ exception.exception_type }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-8 h-8 flex items-center justify-center rounded-xl bg-white text-[#1D1D1F] hover:bg-[#1D1D1F] hover:text-[#1D1D1F] border border-slate-200 transition cursor-pointer"
                    aria-label="Tutup modal"
                >
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <!-- Exception Context Overview -->
            <div class="p-3 bg-white/70 rounded-2xl border border-slate-200 mb-4 text-xs">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-rose-100 text-rose-900 border border-rose-300">
                        {{ exception.severity }} SEVERITY
                    </span>
                    <span class="font-mono text-[10px] text-[#6E6E73] font-semibold">
                        Terdeteksi: {{ new Date(exception.detected_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}
                    </span>
                </div>
                <p class="font-semibold text-[#1D1D1F] text-[11px] leading-relaxed">
                    {{ exception.description }}
                </p>
            </div>

            <!-- Resolution Form -->
            <form @submit.prevent="submitResolve" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#1D1D1F] mb-1.5">
                        Catatan Penyelesaian &amp; Berita Acara (Resolution Notes)
                    </label>
                    <textarea
                        v-model="form.resolution_notes"
                        rows="3"
                        required
                        class="w-full text-xs font-medium rounded-xl border border-slate-200 bg-white p-3 text-[#1D1D1F] focus:ring-2 focus:ring-[#BE2388] focus:border-transparent outline-none transition placeholder-[#012B23]/40"
                        placeholder="Tuliskan catatan otorisasi pelepasan kargo atau solusi teknis..."
                    ></textarea>
                    <span v-if="form.errors.resolution_notes" class="text-[10px] font-bold text-rose-600 block mt-1">
                        {{ form.errors.resolution_notes }}
                    </span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="min-h-[44px] px-4 py-2 text-xs font-bold text-[#1D1D1F] bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="min-h-[44px] px-5 py-2 text-xs font-bold text-white bg-gradient-to-r from-[#1D1D1F] to-[#2D2D2F] hover:brightness-110 rounded-xl transition inline-flex items-center gap-2 shadow-md shadow-[#BE2388]/25 cursor-pointer disabled:opacity-50"
                    >
                        <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin"></i>
                        <i v-else class="bi bi-check2-circle"></i>
                        <span>Otorisasi &amp; Selesaikan</span>
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
