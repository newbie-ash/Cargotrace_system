<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`User ${user.name}`" />

        <div class="max-w-2xl mx-auto">
            <div class="bg-[#FAEFDB] border border-[#012B23]/15 rounded-2xl text-[#012B23] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl font-extrabold tracking-tight text-[#012B23]">{{ user.name }}</h1>
                        <span
                            :class="[
                                'px-2.5 py-0.5 rounded-md font-mono font-bold text-xs border uppercase',
                                user.role === 'admin'
                                    ? 'bg-[#012B23] text-[#FAEFDB] border-[#012B23]'
                                    : user.role === 'operator'
                                      ? 'bg-[#BE2388]/25 text-[#012B23] border-[#0A3D32]/25'
                                      : 'bg-emerald-500/15 text-emerald-900 border-emerald-600/30',
                            ]"
                        >
                            {{ user.role }}
                        </span>
                    </div>
                    <p class="text-xs font-normal text-[#0A3D32] mt-0.5 font-mono">{{ user.email }}</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/users" class="px-3.5 py-1.5 border border-[#0A3D32]/20 bg-white hover:bg-white text-xs font-semibold rounded-full text-[#012B23] transition inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link :href="`/users/${user.id}/edit`" class="px-4 py-1.5 bg-[#BE2388] hover:bg-[#A61D75] text-white shadow-xs text-xs font-semibold rounded-full transition inline-flex items-center gap-1.5 shadow-md shadow-[#012B23]/15">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="bg-[#FAEFDB] border border-[#012B23]/15 rounded-2xl text-[#012B23] p-6 shadow-xs space-y-4 text-xs">
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Email:</span>
                    <span class="font-mono font-semibold text-[#012B23]">{{ user.email }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Peran Sistem (RBAC):</span>
                    <span class="font-mono font-bold uppercase text-[#012B23]">{{ user.role }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Perusahaan:</span>
                    <span class="font-semibold text-[#012B23]">{{ user.company_name || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#0A3D32]/10">
                    <span class="text-[#0A3D32]">Telepon:</span>
                    <span class="font-mono font-semibold text-[#012B23]">{{ user.phone || '-' }}</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-[#0A3D32]">Total Shipments Terkait:</span>
                    <span class="font-mono font-bold text-[#0A3D32]">{{ user.shipments_count || 0 }} kargo</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>