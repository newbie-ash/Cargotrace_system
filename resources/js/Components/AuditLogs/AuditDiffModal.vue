<script setup>
import Modal from '@/Components/Modal.vue';

defineProps({
    show: Boolean,
    selectedLog: { type: Object, default: null },
});

const emit = defineEmits(['close']);
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="emit('close')">
        <div v-if="selectedLog" class="p-5 sm:p-6 bg-workspace-panel text-workspace-ink rounded-2xl border border-workspace-line shadow-2xl">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-workspace-line">
                <h3 class="text-sm font-medium text-workspace-ink">
                    Payload Audit: {{ selectedLog.action }}
                </h3>
                <button @click="emit('close')" aria-label="Tutup Modal" class="text-workspace-muted hover:text-workspace-ink cursor-pointer p-1">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="space-y-4 text-xs font-mono">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pb-3 border-b border-workspace-line text-[11px]">
                    <div>
                        <span class="font-sans text-workspace-muted block">Log ID</span>
                        <span>#{{ selectedLog.id }}</span>
                    </div>
                    <div>
                        <span class="font-sans text-workspace-muted block">Aktor</span>
                        <span class="font-sans">{{ selectedLog.user?.name || 'System' }}</span>
                    </div>
                    <div>
                        <span class="font-sans text-workspace-muted block">Target</span>
                        <span>{{ selectedLog.auditable_type?.split('\\').pop() }} #{{ selectedLog.auditable_id }}</span>
                    </div>
                    <div>
                        <span class="font-sans text-workspace-muted block">Waktu</span>
                        <span class="tabular-nums">{{ new Date(selectedLog.created_at).toLocaleTimeString('id-ID') }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="text-[11px] font-sans text-workspace-ink mb-1.5">Sebelum</div>
                        <pre class="p-3 bg-workspace-subtle border border-workspace-line text-workspace-ink rounded-xl text-[11px] overflow-x-auto max-h-64">{{ selectedLog.old_values ? JSON.stringify(selectedLog.old_values, null, 2) : 'null' }}</pre>
                    </div>
                    <div>
                        <div class="text-[11px] font-sans text-workspace-ink mb-1.5">Sesudah</div>
                        <pre class="p-3 bg-workspace-subtle border border-workspace-line text-workspace-ink rounded-xl text-[11px] overflow-x-auto max-h-64">{{ selectedLog.new_values ? JSON.stringify(selectedLog.new_values, null, 2) : 'null' }}</pre>
                    </div>
                </div>

                <div class="pt-3 border-t border-workspace-line flex justify-end">
                    <button type="button" @click="emit('close')" class="px-4 py-2 bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line text-workspace-ink font-sans font-medium rounded-xl transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </Modal>
</template>
