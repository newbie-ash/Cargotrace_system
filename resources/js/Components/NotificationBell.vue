<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';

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
        <!-- Bell Trigger Button -->
        <button
            @click.stop="toggleDropdown"
            type="button"
            class="relative p-2 rounded-xl border border-[#B8D0DE]/15 bg-[#101820]/60 hover:bg-[#354B60]/50 text-[#B8D0DE] hover:text-[#F0F5F7] transition cursor-pointer"
            title="Notifikasi Pengiriman"
            aria-label="Notifikasi Pengiriman"
        >
            <i class="bi bi-bell text-sm"></i>
            <span
                v-if="notifications.unread_count > 0"
                class="absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full bg-[#101820] text-[#F0F5F7] font-mono text-[9px] font-extrabold shadow-sm"
            >
                {{ notifications.unread_count > 9 ? '9+' : notifications.unread_count }}
            </span>
        </button>

        <!-- Dropdown Card (Liquid Glass Opsi 1) -->
        <div
            v-if="isOpen"
            class="absolute right-0 mt-2 w-80 sm:w-96 bg-[#101820]/85 backdrop-blur-[16px] rounded-2xl border border-[#B8D0DE]/20 shadow-2xl z-50 overflow-hidden font-sans"
        >
            <!-- Dropdown Header -->
            <div class="p-3.5 bg-[#101820] border-b border-[#B8D0DE]/20 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-xs text-[#F0F5F7] uppercase tracking-wider">Notifikasi Kargo</span>
                    <span v-if="notifications.unread_count > 0" class="px-2 py-0.5 rounded-full bg-[#101820] text-[#F0F5F7] text-[10px] font-bold font-mono">
                        {{ notifications.unread_count }} baru
                    </span>
                </div>
                <button
                    v-if="notifications.unread_count > 0"
                    @click="markAllRead"
                    type="button"
                    class="text-[11px] font-bold text-[#B8D0DE] hover:text-[#F0F5F7] cursor-pointer"
                >
                    Tandai Semua Dibaca
                </button>
            </div>

            <!-- Notification Items List -->
            <div class="max-h-80 overflow-y-auto divide-y divide-[#B8D0DE]/15 text-xs">
                <div
                    v-for="item in notifications.recent"
                    :key="item.id"
                    @click="openNotification(item)"
                    :class="['p-3.5 hover:bg-[#101820]/70 cursor-pointer transition flex items-start gap-3', !item.read ? 'bg-white/25' : 'bg-transparent']"
                >
                    <div class="mt-1">
                        <span v-if="!item.read" class="w-2 h-2 rounded-full bg-[#101820] block"></span>
                        <span v-else class="w-2 h-2 rounded-full bg-[#F43F5E]/50 block"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-[#F0F5F7] text-xs truncate">
                            {{ item.data?.title || 'Pemberitahuan Pengiriman' }}
                        </div>
                        <p class="text-[11px] font-normal text-[#B8D0DE] line-clamp-2 mt-0.5 leading-relaxed">
                            {{ item.data?.message || '-' }}
                        </p>
                        <div class="mt-1.5 flex items-center gap-2 text-[10px] text-[#B8D0DE] font-mono">
                            <span>{{ item.created_at }}</span>
                            <span v-if="item.data?.shipment_number" class="text-[#F0F5F7] font-bold">
                                &bull; {{ item.data.shipment_number }}
                            </span>
                        </div>
                    </div>
                </div>

                <div v-if="!notifications.recent?.length" class="p-8 text-center text-[#B8D0DE] text-xs">
                    <i class="bi bi-bell-slash text-2xl text-[#F43F5E] mb-2 block"></i>
                    Belum ada notifikasi terkini.
                </div>
            </div>
        </div>
    </div>
</template>
