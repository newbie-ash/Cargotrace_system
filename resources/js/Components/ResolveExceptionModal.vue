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

watch(() => [props.show, props.exception?.id], () => {
    form.reset();
    form.clearErrors();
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
        <div v-if="exception" class="p-6 bg-workspace-panel border border-workspace-line shadow-lg rounded-2xl text-workspace-ink shadow-xl">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-workspace-line">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-workspace-panel border border-workspace-line shadow-lg text-workspace-ink flex items-center justify-center text-sm shadow-2xs">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-workspace-ink">
                            Selesaikan Kendala (Resolve Incident)
                        </h3>
                        <p class="text-[11px] font-semibold text-workspace-muted">
                            {{ exception.shipment?.shipment_number }} &bull; {{ exception.exception_type }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-8 h-8 flex items-center justify-center rounded-xl bg-workspace-subtle text-workspace-ink hover:bg-workspace-panel hover:text-workspace-ink border border-workspace-line transition cursor-pointer"
                    aria-label="Tutup modal"
                >
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <!-- Exception Context Overview -->
            <div class="p-3 bg-workspace-panel rounded-2xl border border-workspace-line mb-4 text-xs">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-workspace-greige text-workspace-ink border border-workspace-action">
                        {{ exception.severity }} SEVERITY
                    </span>
                    <span class="font-mono text-[10px] text-workspace-muted font-semibold">
                        Terdeteksi: {{ new Date(exception.detected_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}
                    </span>
                </div>
                <p class="font-semibold text-workspace-ink text-[11px] leading-relaxed">
                    {{ exception.description }}
                </p>
            </div>

            <!-- Resolution Form -->
            <form @submit.prevent="submitResolve" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-workspace-ink mb-1.5">
                        Catatan Penyelesaian &amp; Berita Acara (Resolution Notes)
                    </label>
                    <textarea
                        v-model="form.resolution_notes"
                        rows="3"
                        required
                        class="w-full text-xs font-medium rounded-xl border border-workspace-line bg-workspace-panel p-3 text-workspace-ink focus:ring-2 focus:ring-workspace-action focus:border-transparent outline-none transition placeholder-workspace-muted"
                        placeholder="Tuliskan catatan otorisasi pelepasan kargo atau solusi teknis..."
                    ></textarea>
                    <span v-if="form.errors.resolution_notes" class="text-[10px] font-bold text-workspace-ink block mt-1">
                        {{ form.errors.resolution_notes }}
                    </span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-workspace-line">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="min-h-[44px] px-4 py-2 text-xs font-bold text-workspace-ink bg-workspace-panel border border-workspace-line shadow-lg rounded-xl hover:bg-workspace-panel transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="min-h-[44px] px-5 py-2 text-xs font-bold text-workspace-paper bg-workspace-action hover:bg-workspace-action-hover hover:brightness-110 rounded-xl transition inline-flex items-center gap-2 shadow-md shadow-sm cursor-pointer disabled:opacity-50"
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
