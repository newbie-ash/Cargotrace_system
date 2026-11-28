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
            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl font-extrabold tracking-tight text-[#F0F5F7]">{{ user.name }}</h1>
                        <span
                            :class="[
                                'px-2.5 py-0.5 rounded-md font-mono font-bold text-xs border uppercase',
                                user.role === 'admin'
                                    ? 'bg-[#101820] text-[#F0F5F7] border-[#B8D0DE]/20'
                                    : user.role === 'operator'
                                      ? 'bg-[#F43F5E]/25 text-[#F0F5F7] border-[#B8D0DE]/20'
                                      : 'bg-emerald-500/15 text-emerald-400 border-emerald-600/30',
                            ]"
                        >
                            {{ user.role }}
                        </span>
                    </div>
                    <p class="text-xs font-normal text-[#B8D0DE] mt-0.5 font-mono">{{ user.email }}</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/users" class="px-3.5 py-1.5 border border-[#B8D0DE]/20 bg-[#101820] hover:bg-[#354B60] text-xs font-semibold rounded-full text-[#F0F5F7] transition inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link :href="`/users/${user.id}/edit`" class="px-4 py-1.5 bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] shadow-xs text-xs font-semibold rounded-full transition inline-flex items-center gap-1.5 shadow-md shadow-sm">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 shadow-xs space-y-4 text-xs">
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Email:</span>
                    <span class="font-mono font-semibold text-[#F0F5F7]">{{ user.email }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Peran Sistem (RBAC):</span>
                    <span class="font-mono font-bold uppercase text-[#F0F5F7]">{{ user.role }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Perusahaan:</span>
                    <span class="font-semibold text-[#F0F5F7]">{{ user.company_name || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-[#B8D0DE]/20">
                    <span class="text-[#B8D0DE]">Telepon:</span>
                    <span class="font-mono font-semibold text-[#F0F5F7]">{{ user.phone || '-' }}</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-[#B8D0DE]">Total Shipments Terkait:</span>
                    <span class="font-mono font-bold text-[#B8D0DE]">{{ user.shipments_count || 0 }} kargo</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>