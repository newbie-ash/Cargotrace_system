<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.user.role,
    phone: props.user.phone || '',
    company_name: props.user.company_name || '',
});

const submit = () => {
    form.put(`/users/${props.user.id}`);
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Edit User ${user.name}`" />

        <div class="max-w-2xl mx-auto">
            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 mb-6 shadow-xs flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-[#F0F5F7]">Edit Pengguna: {{ user.name }}</h1>
                    <p class="text-xs font-normal text-[#B8D0DE] mt-0.5">Perbarui profil atau hak akses peran pengguna.</p>
                </div>
                <Link href="/users" class="px-3.5 py-1.5 border border-[#B8D0DE]/20 bg-[#101820] hover:bg-[#354B60] text-xs font-semibold rounded-full text-[#F0F5F7] transition inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-[#F0F5F7] p-6 shadow-xs">
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Nama Lengkap <span class="text-rose-600">*</span></label>
                            <input v-model="form.name" type="text" required class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                            <div v-if="form.errors.name" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Email Akun <span class="text-rose-600">*</span></label>
                            <input v-model="form.email" type="email" required class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                            <div v-if="form.errors.email" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.email }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Password Baru (Opsional)</label>
                            <input v-model="form.password" type="password" placeholder="Kosongkan jika tidak diubah" class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                            <div v-if="form.errors.password" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.password }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Konfirmasi Password Baru</label>
                            <input v-model="form.password_confirmation" type="password" placeholder="Ulangi password baru" class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Peran Akses (Role) <span class="text-rose-600">*</span></label>
                            <select v-model="form.role" required class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20">
                                <option value="admin">Administrator</option>
                                <option value="operator">Logistics Operator</option>
                                <option value="customer">Customer</option>
                            </select>
                            <div v-if="form.errors.role" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.role }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Nama Perusahaan</label>
                            <input v-model="form.company_name" type="text" class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                            <div v-if="form.errors.company_name" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.company_name }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#F0F5F7] mb-1">Nomor Telepon</label>
                            <input v-model="form.phone" type="text" class="w-full h-10 px-3 bg-[#101820] border border-[#B8D0DE]/20 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/45 focus:border-[#B8D0DE]/20" />
                            <div v-if="form.errors.phone" class="text-xs text-rose-700 font-semibold mt-1">{{ form.errors.phone }}</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#B8D0DE]/20 flex justify-end gap-2">
                        <Link href="/users" class="px-4 py-2 border border-[#B8D0DE]/20 bg-[#101820] hover:bg-[#354B60] text-xs font-semibold rounded-full text-[#F0F5F7] transition">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] shadow-xs text-xs font-semibold rounded-full transition shadow-md shadow-sm disabled:opacity-60 cursor-pointer">
                            Perbarui Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>