<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const props = defineProps({
    user: { type: Object, required: true },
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

const submit = () => form.put(`/users/${props.user.id}`);
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Edit User ${user.name}`" />

        <div class="max-w-2xl mx-auto space-y-5">
            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Edit {{ user.name }}</h1>
                    <p class="text-xs text-workspace-muted mt-0.5">Perbarui profil atau hak akses pengguna</p>
                </div>
                <Link href="/users" class="self-start sm:self-auto px-3.5 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6">
                <form @submit.prevent="submit" class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Nama Lengkap *</label>
                            <input v-model="form.name" type="text" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.name" class="text-workspace-ink mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Email *</label>
                            <input v-model="form.email" type="email" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.email" class="text-workspace-ink mt-1">{{ form.errors.email }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Password Baru (Opsional)</label>
                            <PasswordInput v-model="form.password" placeholder="Kosongkan jika tetap" autocomplete="new-password" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.password" class="text-workspace-ink mt-1">{{ form.errors.password }}</div>
                        </div>
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Konfirmasi Password Baru</label>
                            <PasswordInput v-model="form.password_confirmation" placeholder="Ulangi password baru" autocomplete="new-password" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Peran *</label>
                            <select v-model="form.role" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action">
                                <option value="admin">Administrator</option>
                                <option value="operator">Logistics Operator</option>
                                <option value="customer">Customer</option>
                            </select>
                            <div v-if="form.errors.role" class="text-workspace-ink mt-1">{{ form.errors.role }}</div>
                        </div>
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Perusahaan</label>
                            <input v-model="form.company_name" type="text" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.company_name" class="text-workspace-ink mt-1">{{ form.errors.company_name }}</div>
                        </div>
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Telepon</label>
                            <input v-model="form.phone" type="text" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.phone" class="text-workspace-ink mt-1">{{ form.errors.phone }}</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-workspace-line flex justify-end gap-2">
                        <Link href="/users" class="px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover font-medium rounded-xl text-workspace-ink transition-colors">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl transition-colors disabled:opacity-60 cursor-pointer">
                            Perbarui Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
