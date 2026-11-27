<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    location: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Lokasi ${location.name}`" />

        <div class="max-w-2xl mx-auto">
            <div class="bg-white border border-slate-200 rounded-2xl text-[#1D1D1F] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl font-extrabold tracking-tight text-[#1D1D1F]">{{ location.name }}</h1>
                        <span class="px-2.5 py-0.5 rounded font-mono font-bold text-xs bg-[#1D1D1F] text-[#1D1D1F]">
                            {{ location.code }}
                        </span>
                    </div>
                    <p class="text-xs font-normal text-[#6E6E73] mt-0.5">{{ location.city }}, {{ location.country }}</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/locations" class="px-3.5 py-1.5 border border-[#0A3D32]/20 bg-white hover:bg-white text-xs font-semibold rounded-full text-[#1D1D1F] transition inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link v-if="isAdmin" :href="`/locations/${location.id}/edit`" class="px-4 py-1.5 bg-[#BE2388] hover:bg-[#A61D75] text-white shadow-xs text-xs font-semibold rounded-full transition inline-flex items-center gap-1.5 shadow-md shadow-[#012B23]/15">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl text-[#1D1D1F] p-6 shadow-xs space-y-4 text-xs">
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#6E6E73]">Tipe Fasilitas:</span>
                    <span class="font-mono font-bold text-[#1D1D1F]">{{ location.type }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#6E6E73]">Wilayah Geografis:</span>
                    <span class="font-semibold text-[#1D1D1F]">{{ location.city }}, {{ location.country }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#6E6E73]">Koordinat GPS:</span>
                    <span class="font-mono font-semibold text-[#1D1D1F]">{{ location.latitude }}, {{ location.longitude }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#6E6E73]">Shipments Asal (Origin):</span>
                    <span class="font-mono font-bold text-[#6E6E73]">{{ location.origin_shipments_count || 0 }} kargo</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-[#6E6E73]">Shipments Tujuan (Destination):</span>
                    <span class="font-mono font-bold text-[#6E6E73]">{{ location.destination_shipments_count || 0 }} kargo</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>