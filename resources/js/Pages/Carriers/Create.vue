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
            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Tambah Carrier</h1>
                    <p class="text-xs text-workspace-muted mt-0.5">Daftarkan operator armada kargo baru</p>
                </div>
                <Link href="/carriers" class="self-start sm:self-auto px-3.5 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6">
                <form @submit.prevent="submit" class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Kode Carrier *</label>
                            <input v-model="form.code" type="text" placeholder="MAERSK" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl font-mono uppercase text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.code" class="text-workspace-ink mt-1">{{ form.errors.code }}</div>
                        </div>
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Moda Transportasi *</label>
                            <select v-model="form.transport_mode" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action">
                                <option value="SEA">SEA (Laut)</option>
                                <option value="AIR">AIR (Udara)</option>
                                <option value="LAND">LAND (Darat)</option>
                                <option value="MULTIMODAL">MULTIMODAL</option>
                            </select>
                            <div v-if="form.errors.transport_mode" class="text-workspace-ink mt-1">{{ form.errors.transport_mode }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-workspace-muted font-medium mb-1">Nama Carrier *</label>
                        <input v-model="form.name" type="text" placeholder="A.P. Moller - Maersk Line" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                        <div v-if="form.errors.name" class="text-workspace-ink mt-1">{{ form.errors.name }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Email Kontak</label>
                            <input v-model="form.contact_email" type="email" placeholder="support@carrier.com" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.contact_email" class="text-workspace-ink mt-1">{{ form.errors.contact_email }}</div>
                        </div>
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1">Telepon Kontak</label>
                            <input v-model="form.contact_phone" type="text" placeholder="+62 21 0000 0000" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink focus:outline-none focus:border-workspace-action" />
                            <div v-if="form.errors.contact_phone" class="text-workspace-ink mt-1">{{ form.errors.contact_phone }}</div>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 pt-1 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-workspace-line bg-workspace-hover text-workspace-ink focus:ring-workspace-action" />
                        <span class="text-workspace-ink">Carrier aktif beroperasi</span>
                    </label>

                    <div class="pt-4 border-t border-workspace-line flex justify-end gap-2">
                        <Link href="/carriers" class="px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover font-medium rounded-xl text-workspace-ink transition-colors">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl transition-colors disabled:opacity-60 cursor-pointer">
                            Simpan Carrier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
