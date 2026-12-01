<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const form = useForm({
    code: '',
    name: '',
    transport_mode: 'SEA',
    contact_email: '',
    contact_phone: '',
    is_active: true,
});

const submit = () => form.post('/carriers');
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Tambah Carrier" />

        <div class="max-w-2xl mx-auto space-y-5">
            <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Tambah Carrier</h1>
                    <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Daftarkan operator armada kargo baru</p>
                </div>
                <Link href="/carriers" class="self-start sm:self-auto px-3.5 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] text-xs font-medium rounded-xl text-[#F0F5F7] transition-colors inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 text-[#F0F5F7] p-5 sm:p-6">
                <form @submit.prevent="submit" class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Kode Carrier *</label>
                            <input v-model="form.code" type="text" placeholder="MAERSK" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono uppercase text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.code" class="text-rose-400 mt-1">{{ form.errors.code }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Moda Transportasi *</label>
                            <select v-model="form.transport_mode" required class="w-full h-10 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]">
                                <option value="SEA">SEA (Laut)</option>
                                <option value="AIR">AIR (Udara)</option>
                                <option value="LAND">LAND (Darat)</option>
                                <option value="MULTIMODAL">MULTIMODAL</option>
                            </select>
                            <div v-if="form.errors.transport_mode" class="text-rose-400 mt-1">{{ form.errors.transport_mode }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[#B8D0DE] font-medium mb-1">Nama Carrier *</label>
                        <input v-model="form.name" type="text" placeholder="A.P. Moller - Maersk Line" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                        <div v-if="form.errors.name" class="text-rose-400 mt-1">{{ form.errors.name }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Email Kontak</label>
                            <input v-model="form.contact_email" type="email" placeholder="support@carrier.com" class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.contact_email" class="text-rose-400 mt-1">{{ form.errors.contact_email }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Telepon Kontak</label>
                            <input v-model="form.contact_phone" type="text" placeholder="+62 21 0000 0000" class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.contact_phone" class="text-rose-400 mt-1">{{ form.errors.contact_phone }}</div>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-white/20 bg-white/10 text-[#F43F5E] focus:ring-[#F43F5E]" />
                        <span class="text-[#F0F5F7]">Carrier aktif beroperasi</span>
                    </label>

                    <div class="pt-4 border-t border-white/10 flex justify-end gap-2">
                        <Link href="/carriers" class="px-4 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] font-medium rounded-xl text-[#F0F5F7] transition-colors">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl transition-colors disabled:opacity-60 cursor-pointer">
                            Simpan Carrier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
