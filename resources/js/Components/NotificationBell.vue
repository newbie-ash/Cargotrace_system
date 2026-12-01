<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { usePage, router, Link } from '@inertiajs/vue3';

const page = usePage();
const notifications = computed(() => page.props.notifications || { unread_count: 0, recent: [] });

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
            class="relative p-2 rounded-2xl border border-[#B8D0DE]/20 bg-[#354B60]/30 hover:bg-[#354B60]/60 text-[#B8D0DE] hover:text-[#F0F5F7] transition cursor-pointer shadow-xs focus:outline-none"
            title="Notifikasi Kargo & Operasional"
            aria-label="Notifikasi Kargo"
        >
            <i class="bi bi-bell text-sm"></i>
            <span
                v-if="notifications.unread_count > 0"
                class="absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full bg-[#F43F5E] text-white font-mono text-[9px] font-extrabold shadow-[0_0_8px_rgba(244,63,94,0.7)] animate-pulse"
            >
                {{ notifications.unread_count > 9 ? '9+' : notifications.unread_count }}
            </span>
        </button>

        <!-- Floating Liquid Glass Dropdown -->
        <div
            v-if="isOpen"
            class="fixed left-3 right-3 top-[76px] sm:absolute sm:inset-auto sm:right-0 sm:top-full sm:mt-3 sm:w-96 rounded-3xl bg-[#101820]/95 backdrop-blur-2xl border border-[#B8D0DE]/20 shadow-[0_25px_60px_rgba(0,0,0,0.7),0_0_25px_rgba(244,63,94,0.15)] z-50 overflow-hidden font-sans text-[#F0F5F7] animate-in fade-in slide-in-from-top-2 duration-200"
        >
            <!-- Dropdown Glass Header -->
            <div class="p-4 bg-white/[0.04] border-b border-[#B8D0DE]/15 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-xl bg-[#F43F5E]/20 text-[#F43F5E] border border-[#F43F5E]/30 flex items-center justify-center text-xs shadow-xs">
                        <i class="bi bi-bell-fill"></i>
                    </div>
                    <div>
                        <span class="font-bold text-xs text-[#F0F5F7] tracking-wider uppercase block">Notifikasi Kargo</span>
                        <span class="text-[10px] text-[#B8D0DE]/70">Pusat telemetri dan log peristiwa</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span v-if="notifications.unread_count > 0" class="px-2 py-0.5 rounded-full bg-[#F43F5E] text-white text-[10px] font-bold font-mono shadow-xs">
                        {{ notifications.unread_count }} baru
                    </span>
                    <button
                        v-if="notifications.unread_count > 0"
                        @click="markAllRead"
                        type="button"
                        class="text-[10px] font-bold text-[#F43F5E] hover:underline cursor-pointer"
                    >
                        Tandai Dibaca
                    </button>
                </div>
            </div>

            <!-- Notification Items List -->
            <div class="max-h-80 overflow-y-auto divide-y divide-[#B8D0DE]/10 text-xs">
                <div
                    v-for="item in notifications.recent"
                    :key="item.id"
                    @click="openNotification(item)"
                    :class="['p-4 hover:bg-white/[0.04] cursor-pointer transition flex items-start gap-3', !item.read ? 'bg-[#F43F5E]/5' : 'bg-transparent']"
                >
                    <div class="mt-1 shrink-0">
                        <span v-if="!item.read" class="w-2.5 h-2.5 rounded-full bg-[#F43F5E] block shadow-[0_0_6px_rgba(244,63,94,0.6)]"></span>
                        <span v-else class="w-2.5 h-2.5 rounded-full bg-[#B8D0DE]/30 block"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-[#F0F5F7] text-xs truncate">
                            {{ item.data?.title || 'Pemberitahuan Pengiriman' }}
                        </div>
                        <p class="text-[11px] font-normal text-[#B8D0DE] line-clamp-2 mt-0.5 leading-relaxed">
                            {{ item.data?.message || '-' }}
                        </p>
                        <div class="mt-1.5 flex items-center gap-2 text-[10px] text-[#B8D0DE]/70 font-mono">
                            <span>{{ item.created_at }}</span>
                            <span v-if="item.data?.shipment_number" class="text-[#F43F5E] font-bold">
                                &bull; {{ item.data.shipment_number }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Clean Empty State (All Cargo Safe) -->
                <div v-if="!notifications.recent?.length" class="p-8 text-center text-[#B8D0DE]">
                    <div class="w-14 h-14 rounded-full bg-[#354B60]/30 border border-[#B8D0DE]/20 flex items-center justify-center text-[#F43F5E] text-2xl mx-auto mb-3 shadow-[0_0_20px_rgba(244,63,94,0.2)]">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <p class="text-xs font-bold text-[#F0F5F7]">Semua Kargo Terpantau Lancar</p>
                    <p class="text-[11px] text-[#B8D0DE]/70 mt-1 max-w-[220px] mx-auto">
                        Tidak ada insiden atau keterlambatan rute yang membutuhkan tindakan saat ini.
                    </p>
                </div>
            </div>

            <!-- Dropdown Footer -->
            <div class="p-3 bg-white/[0.02] border-t border-[#B8D0DE]/15 text-center">
                <Link
                    href="/audit-logs"
                    @click="isOpen = false"
                    class="text-[11px] font-semibold text-[#B8D0DE] hover:text-[#F0F5F7] inline-flex items-center gap-1.5 transition"
                >
                    <span>Buka Log Aktivitas &amp; Audit</span>
                    <i class="bi bi-arrow-right text-[10px]"></i>
                </Link>
            </div>
        </div>
    </div>
</template>
