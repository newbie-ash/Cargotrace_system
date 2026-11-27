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
                iconColor: 'text-[#D70015]',
                badge: 'Error',
                badgeBg: 'bg-rose-50 text-[#D70015] border-rose-200',
            };
        case 'warning':
            return {
                icon: 'bi-exclamation-triangle-fill',
                iconColor: 'text-[#B9770E]',
                badge: 'Peringatan',
                badgeBg: 'bg-amber-50 text-[#B9770E] border-amber-200',
            };
        case 'info':
            return {
                icon: 'bi-info-circle-fill',
                iconColor: 'text-[#0071E3]',
                badge: 'Info',
                badgeBg: 'bg-blue-50 text-[#0071E3] border-blue-200',
            };
        case 'success':
        default:
            return {
                icon: 'bi-check-circle-fill',
                iconColor: 'text-[#1D8348]',
                badge: 'Berhasil',
                badgeBg: 'bg-emerald-50 text-[#1D8348] border-emerald-200',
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
                class="pointer-events-auto ml-auto w-full bg-white border border-slate-200/90 rounded-2xl shadow-lg p-3.5 flex items-center justify-between gap-3 text-[#1D1D1F]"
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
                        <p class="text-xs font-medium text-[#1D1D1F] line-clamp-2 leading-snug">
                            {{ currentToast.message }}
                        </p>
                    </div>
                </div>

                <!-- Right: Close Button -->
                <button
                    type="button"
                    @click="dismiss"
                    class="shrink-0 w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer"
                    title="Tutup Notifikasi"
                    aria-label="Tutup Notifikasi"
                >
                    <i class="bi bi-x text-base leading-none"></i>
                </button>
            </div>
        </Transition>
    </div>
</template>
