<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    carrier: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Carrier ${carrier.name}`" />

        <div class="max-w-2xl mx-auto">
            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl font-extrabold tracking-tight text-[#F0F5F7]">{{ carrier.name }}</h1>
                        <span class="px-2.5 py-0.5 rounded font-mono font-bold text-xs bg-[#101820] text-[#F0F5F7]">
                            {{ carrier.code }}
                        </span>
                    </div>
                    <p class="text-xs font-normal text-[#B8D0DE] mt-0.5">Detail profil operator logistik.</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/carriers" class="px-3.5 py-1.5 border border-[#B8D0DE]/20 bg-[#101820] hover:bg-[#354B60] text-xs font-semibold rounded-full text-[#F0F5F7] transition inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link v-if="isAdmin" :href="`/carriers/${carrier.id}/edit`" class="px-4 py-1.5 bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] shadow-xs text-xs font-semibold rounded-full transition inline-flex items-center gap-1.5 shadow-md shadow-sm">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 shadow-xs space-y-4 text-xs">
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Moda Transportasi:</span>
                    <span class="font-mono font-bold text-[#F0F5F7]">{{ carrier.transport_mode }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Email Kontak:</span>
                    <span class="font-semibold text-[#F0F5F7]">{{ carrier.contact_email || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Telepon:</span>
                    <span class="font-mono font-semibold text-[#F0F5F7]">{{ carrier.contact_phone || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Status Operasional:</span>
                    <span v-if="carrier.is_active" class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-600/30 font-bold text-[10px]">
                        Aktif
                    </span>
                    <span v-else class="px-2.5 py-0.5 rounded-full bg-[#101820] text-[#B8D0DE] border border-[#B8D0DE]/20 font-bold text-[10px]">
                        Nonaktif
                    </span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-[#B8D0DE]">Total Shipments Terkait:</span>
                    <span class="font-bold font-mono text-[#B8D0DE]">{{ carrier.shipments_count || 0 }} pengiriman</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
