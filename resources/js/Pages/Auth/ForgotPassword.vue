<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';

defineProps({
    status: { type: String, default: null },
    demoResetUrl: { type: String, default: null },
});

const form = useForm({ email: '' });

const submit = () => form.post('/forgot-password');
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <div class="relative mx-auto grid w-full max-w-[30rem] gap-4">
            <div>
                <div class="flex items-center justify-between gap-4">
                    <Link href="/" aria-label="Delixie, kembali ke beranda">
                        <DelixieLogo size-class="w-9 h-9" wordmark-class="font-extrabold text-2xl sm:text-3xl tracking-tight text-[#F0F5F7]" wordmark-text="Delixie" />
                    </Link>
                    <Link href="/login" class="inline-flex min-h-11 items-center gap-1 text-xs font-medium text-[#B8D0DE] hover:text-white">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Login
                    </Link>
                </div>
            </div>

            <div>
                <div class="app-glass rounded-2xl p-4 text-[#F0F5F7] sm:p-6">
                    <h1 class="text-2xl font-semibold tracking-tight text-white">Lupa Kata Sandi?</h1>
                    <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#B8D0DE]">Kami akan menyiapkan tautan reset untuk akun Anda.</p>

                    <div v-if="status" role="status" class="mt-6 rounded-xl border border-emerald-400/30 bg-emerald-400/10 p-4 text-sm text-emerald-200">
                        {{ status }}
                    </div>
                    <div v-if="demoResetUrl" class="mt-4 rounded-xl border border-[#B8D0DE]/20 bg-[#101820] p-4 text-sm">
                        <p class="mb-2 text-[#B8D0DE]">Mode lokal: buka tautan demo tanpa konfigurasi email.</p>
                        <Link :href="demoResetUrl" class="font-semibold text-[#F43F5E] underline underline-offset-2">Atur ulang kata sandi</Link>
                    </div>

                    <form class="mt-6 space-y-5" @submit.prevent="submit">
                        <div>
                            <label for="reset-email" class="mb-2 block text-xs font-bold">Alamat Email</label>
                            <div class="relative">
                                <i class="bi bi-envelope absolute left-4 top-3.5 text-base text-[#B8D0DE]/60" aria-hidden="true"></i>
                                <input id="reset-email" v-model="form.email" type="email" required autofocus autocomplete="email"
                                    class="h-12 w-full rounded-xl border border-[#B8D0DE]/20 bg-[#101820] pl-11 pr-4 text-sm text-[#F0F5F7] placeholder-[#B8D0DE]/50 transition-colors focus:border-[#F43F5E] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30"
                                    placeholder="email@perusahaan.com" />
                            </div>
                            <p v-if="form.errors.email" class="mt-1 text-xs font-semibold text-rose-400">{{ form.errors.email }}</p>
                        </div>
                        <button type="submit" :disabled="form.processing"
                            class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#F43F5E] text-sm font-semibold text-white transition-colors hover:bg-[#E11D48] disabled:opacity-60">
                            {{ form.processing ? 'Memproses...' : 'Kirim Tautan Reset' }}
                            <i v-if="!form.processing" class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                        <p class="text-center text-xs text-[#B8D0DE]">Sudah ingat kata sandinya? <Link href="/login" class="font-bold text-[#F43F5E] hover:underline">Masuk ke Portal</Link></p>
                    </form>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
