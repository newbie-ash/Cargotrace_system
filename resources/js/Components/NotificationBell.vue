<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';

const props = defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const notifications = computed(() => page.props.notifications || { unread_count: 0, recent: [] });
const canViewAudit = computed(() => page.props.auth?.user?.role === 'admin');

const isOpen = ref(false);
const dropdownRef = ref(null);

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
};

const closeDropdown = (e) => {
    if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
        isOpen.value = false;
    }
};

const markAllRead = () => {
    router.post('/notifications/read-all', {}, {
        preserveScroll: true,
        onSuccess: () => {
            isOpen.value = false;
        },
    });
};

const openNotification = (notif) => {
    if (!notif.read) {
        router.post(`/notifications/${notif.id}/read`, {}, { preserveScroll: true });
    }
    isOpen.value = false;
    if (notif.data?.shipment_id) {
        router.visit(`/shipments/${notif.data.shipment_id}`);
    }
};

onMounted(() => {
    window.addEventListener('click', closeDropdown);
});

onUnmounted(() => {
    window.removeEventListener('click', closeDropdown);
});
</script>

<template>
    <div class="relative" ref="dropdownRef">
        <!-- Bell Trigger Button with Ambient Glow -->
        <button
            @click.stop="toggleDropdown"
            type="button"
            :class="[
                'relative grid place-items-center rounded-full border border-workspace-line bg-workspace-subtle text-workspace-muted transition-colors hover:bg-workspace-hover hover:text-workspace-ink cursor-pointer',
                compact ? 'size-8' : 'size-10'
            ]"
            title="Notifikasi Kargo & Operasional"
            aria-label="Notifikasi Kargo"
            :aria-expanded="isOpen"
        >
            <i :class="['bi bi-bell', compact ? 'text-xs' : 'text-sm']"></i>
            <span
                v-if="notifications.unread_count > 0"
                class="absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full bg-workspace-action text-workspace-paper font-mono text-[9px] font-extrabold"
            >
                {{ notifications.unread_count > 9 ? '9+' : notifications.unread_count }}
            </span>
        </button>

        <!-- Floating Liquid Glass Dropdown -->
        <div
            v-if="isOpen"
            role="region"
            aria-label="Notifikasi Kargo"
            class="fixed left-3 right-3 top-[calc(var(--workspace-pill-inset,0.75rem)+var(--workspace-pill-height,3.5rem)+0.5rem)] sm:absolute sm:inset-auto sm:right-0 sm:top-full sm:mt-3 sm:w-96 rounded-3xl bg-workspace-panel border border-workspace-line shadow-sm z-50 overflow-hidden font-sans text-workspace-ink animate-in fade-in slide-in-from-top-2 duration-200"
        >
            <!-- Dropdown Glass Header -->
            <div class="p-4 bg-workspace-subtle border-b border-workspace-line flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl bg-workspace-action/12 text-workspace-ink border border-workspace-action/42 flex items-center justify-center text-xs shadow-xs">
                        <i class="bi bi-bell-fill"></i>
                    </div>
                    <div>
                        <span class="font-bold text-xs text-workspace-ink tracking-wider uppercase block">Notifikasi Kargo</span>
                        <span class="text-[10px] text-workspace-muted">Pusat telemetri dan log peristiwa</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span v-if="notifications.unread_count > 0" class="px-2 py-0.5 rounded-full bg-workspace-action text-workspace-paper text-[10px] font-bold font-mono shadow-xs">
                        {{ notifications.unread_count }} baru
                    </span>
                    <button
                        v-if="notifications.unread_count > 0"
                        @click="markAllRead"
                        type="button"
                        class="text-[10px] font-bold text-workspace-ink hover:underline cursor-pointer"
                    >
                        Tandai Dibaca
                    </button>
                </div>
            </div>

            <!-- Notification Items List -->
            <div class="max-h-80 overflow-y-auto divide-y divide-workspace-line text-xs">
                <div
                    v-for="item in notifications.recent"
                    :key="item.id"
                    @click="openNotification(item)"
                    :class="['p-4 hover:bg-workspace-subtle cursor-pointer transition flex items-start gap-3', !item.read ? 'bg-workspace-action/12' : 'bg-transparent']"
                >
                    <div class="mt-1 shrink-0">
                        <span v-if="!item.read" class="shrink-0 text-[10px] font-semibold text-workspace-ink">Baru</span>
                        <span v-else class="w-2.5 h-2.5 rounded-full bg-workspace-taupe block"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-workspace-ink text-xs truncate">
                            {{ item.data?.title || 'Pemberitahuan Pengiriman' }}
                        </div>
                        <p class="text-[11px] font-normal text-workspace-muted line-clamp-2 mt-0.5 leading-relaxed">
                            {{ item.data?.message || '-' }}
                        </p>
                        <div class="mt-1.5 flex items-center gap-2 text-[10px] text-workspace-muted font-mono">
                            <span>{{ item.created_at }}</span>
                            <span v-if="item.data?.shipment_number" class="text-workspace-ink font-bold">
                                &bull; {{ item.data.shipment_number }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Clean Empty State (All Cargo Safe) -->
                <div v-if="!notifications.recent?.length" class="p-8 text-center text-workspace-muted">
                    <div class="w-14 h-14 rounded-full bg-workspace-subtle border border-workspace-line flex items-center justify-center text-workspace-ink text-2xl mx-auto mb-3 shadow-sm">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <p class="text-xs font-bold text-workspace-ink">Semua Kargo Terpantau Lancar</p>
                    <p class="text-[11px] text-workspace-muted mt-1 max-w-[220px] mx-auto">
                        Tidak ada insiden atau keterlambatan rute yang membutuhkan tindakan saat ini.
                    </p>
                </div>
            </div>

            <!-- Dropdown Footer -->
            <div class="p-3 bg-workspace-subtle border-t border-workspace-line text-center">
                <Link
                    :href="canViewAudit ? '/audit-logs' : '/shipments'"
                    @click="isOpen = false"
                    class="text-[11px] font-semibold text-workspace-muted hover:text-workspace-ink inline-flex items-center gap-1.5 transition"
                >
                    <span>{{ canViewAudit ? 'Buka Log Aktivitas & Audit' : 'Buka Daftar Kargo' }}</span>
                    <i class="bi bi-arrow-right text-[10px]"></i>
                </Link>
            </div>
        </div>
    </div>
</template>
