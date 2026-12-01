<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'operator',
    phone: '',
    company_name: '',
});

const submit = () => form.post('/users');
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Tambah Pengguna" />

        <div class="max-w-2xl mx-auto space-y-5">
            <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Tambah Pengguna</h1>
                    <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Daftarkan akun admin, operator, atau customer baru</p>
                </div>
                <Link href="/users" class="self-start sm:self-auto px-3.5 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] text-xs font-medium rounded-xl text-[#F0F5F7] transition-colors inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 text-[#F0F5F7] p-5 sm:p-6">
                <form @submit.prevent="submit" class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Nama Lengkap *</label>
                            <input v-model="form.name" type="text" placeholder="Budi Santoso" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.name" class="text-rose-400 mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Email *</label>
                            <input v-model="form.email" type="email" placeholder="budi@perusahaan.com" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.email" class="text-rose-400 mt-1">{{ form.errors.email }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Password *</label>
                            <input v-model="form.password" type="password" placeholder="Minimal 8 karakter" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.password" class="text-rose-400 mt-1">{{ form.errors.password }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Konfirmasi Password *</label>
                            <input v-model="form.password_confirmation" type="password" placeholder="Ulangi password" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Peran *</label>
                            <select v-model="form.role" required class="w-full h-10 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]">
                                <option value="admin">Administrator</option>
                                <option value="operator">Logistics Operator</option>
                                <option value="customer">Customer</option>
                            </select>
                            <div v-if="form.errors.role" class="text-rose-400 mt-1">{{ form.errors.role }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Perusahaan</label>
                            <input v-model="form.company_name" type="text" placeholder="PT Logistik Global" class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.company_name" class="text-rose-400 mt-1">{{ form.errors.company_name }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Telepon</label>
                            <input v-model="form.phone" type="text" placeholder="+62 812 0000 0000" class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.phone" class="text-rose-400 mt-1">{{ form.errors.phone }}</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-white/10 flex justify-end gap-2">
                        <Link href="/users" class="px-4 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] font-medium rounded-xl text-[#F0F5F7] transition-colors">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl transition-colors disabled:opacity-60 cursor-pointer">
                            Simpan Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
