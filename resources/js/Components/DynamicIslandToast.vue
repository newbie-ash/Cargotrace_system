<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const visible = ref(false);
const currentToast = ref({
    type: 'success', // success | error | warning | info
    message: '',
});

let timer = null;
const duration = 4000;

const toastConfig = computed(() => {
    switch (currentToast.value.type) {
        case 'error':
            return {
                icon: 'bi-x-circle-fill',
                iconColor: 'text-[#D70015] workspace:text-workspace-ink',
                badge: 'Error',
                badgeBg: 'bg-rose-950/70 workspace:bg-workspace-greige text-rose-300 workspace:text-workspace-ink border-rose-500/30 workspace:border-workspace-action/42',
            };
        case 'warning':
            return {
                icon: 'bi-exclamation-triangle-fill',
                iconColor: 'text-[#B9770E] workspace:text-workspace-ink',
                badge: 'Peringatan',
                badgeBg: 'bg-amber-950/70 workspace:bg-workspace-hover text-amber-300 workspace:text-workspace-ink border-amber-500/30 workspace:border-workspace-taupe',
            };
        case 'info':
            return {
                icon: 'bi-info-circle-fill',
                iconColor: 'text-[#F43F5E] workspace:text-workspace-ink',
                badge: 'Info',
                badgeBg: 'bg-blue-50 workspace:bg-workspace-subtle text-[#F43F5E] workspace:text-workspace-ink border-blue-200 workspace:border-workspace-taupe',
            };
        case 'success':
        default:
            return {
                icon: 'bi-check-circle-fill',
                iconColor: 'text-[#1D8348] workspace:text-workspace-ink',
                badge: 'Berhasil',
                badgeBg: 'bg-emerald-950/70 workspace:bg-workspace-subtle text-emerald-300 workspace:text-workspace-ink border-emerald-500/30 workspace:border-workspace-taupe',
            };
    }
});

const showToast = (type, message) => {
    if (!message) return;
    currentToast.value = { type, message };
    visible.value = true;
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => {
        dismiss();
    }, duration);
};

const dismiss = () => {
    visible.value = false;
    if (timer) {
        clearTimeout(timer);
        timer = null;
    }
};

// Watch for Inertia Flash Messages
watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        if (flash.success) {
            showToast('success', flash.success);
        } else if (flash.error) {
            showToast('error', flash.error);
        } else if (flash.warning) {
            showToast('warning', flash.warning);
        } else if (flash.info) {
            showToast('info', flash.info);
        }
    },
    { deep: true, immediate: true }
);

// Event listener for client-side programmatic triggers
const handleCustomToast = (e) => {
    if (e.detail?.message) {
        showToast(e.detail.type || 'info', e.detail.message);
    }
};

onMounted(() => {
    window.addEventListener('delixie-toast', handleCustomToast);
});

onUnmounted(() => {
    if (timer) clearTimeout(timer);
    window.removeEventListener('delixie-toast', handleCustomToast);
});
</script>

<template>
    <div
        class="fixed top-5 right-5 z-[70] pointer-events-none select-none max-w-sm w-full px-4"
        aria-live="polite"
    >
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 translate-y-2 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 translate-y-2 scale-95"
        >
            <div
                v-if="visible"
                class="pointer-events-auto ml-auto w-full bg-[#354B60] workspace:bg-workspace-subtle border border-[#B8D0DE]/20 workspace:border-workspace-line text-[#F0F5F7]/90 workspace:text-workspace-ink rounded-2xl shadow-lg p-3.5 flex items-center justify-between gap-3 text-[#F0F5F7]"
            >
                <!-- Left: Status Icon & Message -->
                <div class="flex items-center gap-3 min-w-0">
                    <i :class="['bi text-lg shrink-0', toastConfig.icon, toastConfig.iconColor]" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 mb-0.5">
                            <span :class="['text-[10px] font-semibold uppercase tracking-wider px-2 py-0.2 rounded-full border', toastConfig.badgeBg]">
                                {{ toastConfig.badge }}
                            </span>
                        </div>
                        <p class="text-xs font-medium text-[#F0F5F7] workspace:text-workspace-ink line-clamp-2 leading-snug">
                            {{ currentToast.message }}
                        </p>
                    </div>
                </div>

                <!-- Right: Close Button -->
                <button
                    type="button"
                    @click="dismiss"
                    class="shrink-0 w-7 h-7 rounded-lg text-[#B8D0DE]/70 workspace:text-workspace-muted hover:text-[#F0F5F7] workspace:hover:text-workspace-ink hover:bg-[#101820] workspace:hover:bg-workspace-panel flex items-center justify-center transition cursor-pointer"
                    title="Tutup Notifikasi"
                    aria-label="Tutup Notifikasi"
                >
                    <i class="bi bi-x text-base leading-none"></i>
                </button>
            </div>
        </Transition>
    </div>
</template>
