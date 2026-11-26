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
            <div class="bg-[#FAEFDB] border border-[#012B23]/15 rounded-2xl text-[#012B23] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl font-extrabold tracking-tight text-[#012B23]">{{ carrier.name }}</h1>
                        <span class="px-2.5 py-0.5 rounded font-mono font-bold text-xs bg-[#012B23] text-[#FAEFDB]">
                            {{ carrier.code }}
                        </span>
                    </div>
                    <p class="text-xs font-normal text-[#0A3D32] mt-0.5">Detail profil operator logistik.</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/carriers" class="px-3.5 py-1.5 border border-[#0A3D32]/20 bg-white hover:bg-white text-xs font-semibold rounded-full text-[#012B23] transition inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link v-if="isAdmin" :href="`/carriers/${carrier.id}/edit`" class="px-4 py-1.5 bg-[#BE2388] hover:bg-[#A61D75] text-white shadow-xs text-xs font-semibold rounded-full transition inline-flex items-center gap-1.5 shadow-md shadow-[#012B23]/15">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="bg-[#FAEFDB] border border-[#012B23]/15 rounded-2xl text-[#012B23] p-6 shadow-xs space-y-4 text-xs">
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Moda Transportasi:</span>
                    <span class="font-mono font-bold text-[#012B23]">{{ carrier.transport_mode }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Email Kontak:</span>
                    <span class="font-semibold text-[#012B23]">{{ carrier.contact_email || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Telepon:</span>
                    <span class="font-mono font-semibold text-[#012B23]">{{ carrier.contact_phone || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Status Operasional:</span>
                    <span v-if="carrier.is_active" class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-900 border border-emerald-600/30 font-bold text-[10px]">
                        Aktif
                    </span>
                    <span v-else class="px-2.5 py-0.5 rounded-full bg-[#EAF6F4] text-[#0A3D32] border border-[#0A3D32]/20 font-bold text-[10px]">
                        Nonaktif
                    </span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-[#0A3D32]">Total Shipments Terkait:</span>
                    <span class="font-bold font-mono text-[#0A3D32]">{{ carrier.shipments_count || 0 }} pengiriman</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
