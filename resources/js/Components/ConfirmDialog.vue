<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Konfirmasi Penghapusan',
    },
    message: {
        type: String,
        default: 'Tindakan ini bersifat permanen dan tidak dapat dibatalkan. Lanjutkan?',
    },
    itemName: {
        type: String,
        default: '',
    },
    confirmText: {
        type: String,
        default: 'Ya, Hapus Data',
    },
    cancelText: {
        type: String,
        default: 'Batal',
    },
    type: {
        type: String,
        default: 'danger', // danger | warning | info
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['confirm', 'close']);

const config = computed(() => {
    switch (props.type) {
        case 'warning':
            return {
                icon: 'bi-exclamation-triangle-fill',
                iconColor: 'text-workspace-ink',
                btnBg: 'bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper',
                badgeBg: 'bg-workspace-hover text-workspace-ink border-workspace-taupe',
            };
        case 'info':
            return {
                icon: 'bi-info-circle-fill',
                iconColor: 'text-workspace-muted',
                btnBg: 'bg-workspace-panel hover:bg-workspace-panel text-workspace-ink shadow-sm',
                badgeBg: 'bg-workspace-panel text-workspace-ink border-workspace-line',
            };
        case 'danger':
        default:
            return {
                icon: 'bi-trash3-fill',
                iconColor: 'text-workspace-ink',
                btnBg: 'bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper',
                badgeBg: 'bg-workspace-greige text-workspace-ink border-workspace-action/42',
            };
    }
});
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <div class="text-center flex flex-col items-center">
            <div class="relative flex items-center justify-center mb-4">
                <div class="relative w-12 h-12 rounded-2xl bg-workspace-panel border border-workspace-line flex items-center justify-center shadow-sm">
                    <i :class="['bi text-xl', config.icon, config.iconColor]" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Title & Message -->
            <h3 class="text-base sm:text-lg font-bold text-workspace-ink tracking-tight">
                {{ title }}
            </h3>

            <p class="text-xs text-workspace-muted mt-1.5 leading-relaxed max-w-sm">
                {{ message }}
            </p>

            <!-- Highlighted Item Name (If any) -->
            <div v-if="itemName" class="mt-3 px-3 py-1.5 rounded-xl border font-mono text-xs font-bold truncate max-w-full" :class="config.badgeBg">
                {{ itemName }}
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5 w-full">
                <button
                    type="button"
                    @click="emit('close')"
                    :disabled="loading"
                    class="px-5 py-2 rounded-full border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-semibold text-workspace-ink transition cursor-pointer disabled:opacity-60"
                >
                    {{ cancelText }}
                </button>

                <button
                    type="button"
                    @click="emit('confirm')"
                    :disabled="loading"
                    :class="['px-6 py-2 rounded-full text-xs font-semibold transition inline-flex items-center gap-2 shadow-md cursor-pointer disabled:opacity-60', config.btnBg]"
                >
                    <i v-if="loading" class="bi bi-arrow-repeat animate-spin text-xs"></i>
                    <span>{{ confirmText }}</span>
                </button>
            </div>
        </div>
    </Modal>
</template>
