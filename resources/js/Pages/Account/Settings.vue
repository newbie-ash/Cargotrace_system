<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const props = defineProps({
    profile: { type: Object, required: true },
});

const roleLabel = computed(() => ({ admin: 'Administrator', operator: 'Staff Operasional', customer: 'Customer' })[props.profile.role] || props.profile.role);

const profileForm = useForm({
    name: props.profile.name || '',
    email: props.profile.email || '',
    current_password: '',
    phone: props.profile.phone || '',
    company_name: props.profile.company_name || '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const saveProfile = () => profileForm.put('/account/profile', {
    preserveScroll: true,
    onSuccess: () => profileForm.reset('current_password'),
});
const savePassword = () => passwordForm.put('/account/password', {
    preserveScroll: true,
    onSuccess: () => passwordForm.reset(),
    onFinish: () => passwordForm.reset('current_password', 'password', 'password_confirmation'),
});
const logout = () => router.post('/logout');
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Pengaturan Akun" />

        <div class="max-w-4xl mx-auto space-y-6 text-workspace-ink">
            <header class="space-y-1">
                <p class="text-xs font-medium uppercase tracking-widest text-workspace-muted">Akun pribadi</p>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight">Pengaturan Akun</h1>
                <p class="text-sm text-workspace-muted">Kelola informasi dan keamanan akun Anda.</p>
            </header>

            <section aria-labelledby="profile-heading" class="app-glass rounded-2xl p-5 sm:p-7">
                <div class="mb-6">
                    <h2 id="profile-heading" class="text-lg font-semibold">Profil</h2>
                    <p class="text-xs text-workspace-muted mt-1">Informasi ini digunakan untuk mengenali akun Anda.</p>
                </div>

                <form @submit.prevent="saveProfile" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="account-name" class="block text-xs font-medium mb-1.5">Nama lengkap</label>
                            <input id="account-name" v-model="profileForm.name" type="text" required autocomplete="name" class="dark-input w-full h-11 px-3 text-sm" />
                            <p v-if="profileForm.errors.name" class="text-xs text-rose-700 font-medium mt-1">{{ profileForm.errors.name }}</p>
                        </div>
                        <div>
                            <label for="account-email" class="block text-xs font-medium mb-1.5">Email</label>
                            <input id="account-email" v-model="profileForm.email" type="email" required autocomplete="email" class="dark-input w-full h-11 px-3 text-sm" />
                            <p v-if="profileForm.errors.email" class="text-xs text-rose-700 font-medium mt-1">{{ profileForm.errors.email }}</p>
                        </div>
                        <div>
                            <label for="account-phone" class="block text-xs font-medium mb-1.5">Nomor telepon</label>
                            <input id="account-phone" v-model="profileForm.phone" type="tel" autocomplete="tel" class="dark-input w-full h-11 px-3 text-sm" />
                            <p v-if="profileForm.errors.phone" class="text-xs text-rose-700 font-medium mt-1">{{ profileForm.errors.phone }}</p>
                        </div>
                        <div>
                            <label for="account-company" class="block text-xs font-medium mb-1.5">Perusahaan</label>
                            <input id="account-company" v-model="profileForm.company_name" type="text" autocomplete="organization" class="dark-input w-full h-11 px-3 text-sm" />
                            <p v-if="profileForm.errors.company_name" class="text-xs text-rose-700 font-medium mt-1">{{ profileForm.errors.company_name }}</p>
                        </div>
                    </div>

                    <div v-if="profileForm.email.toLowerCase() !== profile.email.toLowerCase()">
                        <label for="email-current-password" class="block text-xs font-medium mb-1.5">Kata sandi saat ini untuk mengganti email</label>
                        <PasswordInput id="email-current-password" v-model="profileForm.current_password" required autocomplete="current-password" class="dark-input w-full h-11 px-3 text-sm" />
                        <p v-if="profileForm.errors.current_password" class="text-xs text-rose-700 font-medium mt-1">{{ profileForm.errors.current_password }}</p>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-workspace-line">
                        <p class="text-xs text-workspace-muted">Peran: <span class="text-workspace-ink font-medium">{{ roleLabel }}</span> <span class="ml-1">(hanya admin yang mengelola peran dari menu Users)</span></p>
                        <button type="submit" :disabled="profileForm.processing" class="shrink-0 rounded-xl bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper px-5 py-2.5 text-xs font-semibold transition-colors disabled:opacity-60 cursor-pointer">Simpan profil</button>
                    </div>
                </form>
            </section>

            <section aria-labelledby="password-heading" class="app-glass rounded-2xl p-5 sm:p-7">
                <div class="mb-6">
                    <h2 id="password-heading" class="text-lg font-semibold">Keamanan</h2>
                    <p class="text-xs text-workspace-muted mt-1">Gunakan kata sandi baru minimal 8 karakter.</p>
                </div>

                <form @submit.prevent="savePassword" class="space-y-4">
                    <div>
                        <label for="current-password" class="block text-xs font-medium mb-1.5">Kata sandi saat ini</label>
                        <PasswordInput id="current-password" v-model="passwordForm.current_password" required autocomplete="current-password" class="dark-input w-full h-11 px-3 text-sm" />
                        <p v-if="passwordForm.errors.current_password" class="text-xs text-rose-700 font-medium mt-1">{{ passwordForm.errors.current_password }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="new-password" class="block text-xs font-medium mb-1.5">Kata sandi baru</label>
                            <PasswordInput id="new-password" v-model="passwordForm.password" required minlength="8" autocomplete="new-password" class="dark-input w-full h-11 px-3 text-sm" />
                            <p v-if="passwordForm.errors.password" class="text-xs text-rose-700 font-medium mt-1">{{ passwordForm.errors.password }}</p>
                        </div>
                        <div>
                            <label for="confirm-password" class="block text-xs font-medium mb-1.5">Konfirmasi kata sandi baru</label>
                            <PasswordInput id="confirm-password" v-model="passwordForm.password_confirmation" required minlength="8" autocomplete="new-password" class="dark-input w-full h-11 px-3 text-sm" />
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:justify-end pt-3 border-t border-workspace-line">
                        <button type="submit" :disabled="passwordForm.processing" class="rounded-xl bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper px-5 py-2.5 text-xs font-semibold transition-colors disabled:opacity-60 cursor-pointer">Ganti kata sandi</button>
                    </div>
                </form>
            </section>

            <section aria-labelledby="session-heading" class="app-glass rounded-2xl p-5 sm:p-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 id="session-heading" class="text-lg font-semibold">Sesi Akun</h2>
                    <p class="text-xs text-workspace-muted mt-1">Akhiri sesi login Anda pada perangkat ini.</p>
                </div>
                <button type="button" @click="logout" class="shrink-0 inline-flex items-center justify-center gap-2 rounded-xl border border-rose-700/30 bg-rose-700/10 hover:bg-rose-700 hover:text-white text-rose-800 px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    <span>Keluar</span>
                </button>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
