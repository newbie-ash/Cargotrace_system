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

        <div class="relative z-10 mx-auto grid w-full max-w-5xl grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-16">
            <div class="flex flex-col justify-center gap-10 py-2 lg:col-span-7 lg:py-12">
                <div class="flex items-center justify-between gap-4">
                    <Link href="/" aria-label="Delixie, kembali ke beranda">
                        <DelixieLogo size-class="w-9 h-9" wordmark-class="font-extrabold text-2xl sm:text-3xl tracking-tight text-[#F0F5F7]" wordmark-text="Delixie" />
                    </Link>
                    <Link href="/login" class="text-xs font-medium text-[#B8D0DE] transition-colors hover:text-white">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Login
                    </Link>
                </div>
                <div class="max-w-xl space-y-6">
                    <span class="inline-flex items-center gap-2 text-xs font-medium tracking-wide text-[#B8D0DE]">
                        <span class="h-2 w-2 rounded-full bg-[#F43F5E]"></span> PEMULIHAN AKUN
                    </span>
                    <h1 class="text-4xl font-semibold leading-[1.1] tracking-tight text-[#F0F5F7] sm:text-5xl lg:text-6xl">
                        Kembali memantau <span class="block text-[#B8D0DE]">perjalanan kargo Anda.</span>
                    </h1>
                    <p class="text-base leading-relaxed text-[#B8D0DE] sm:text-lg">
                        Masukkan alamat email akun Anda untuk mendapatkan tautan pengaturan ulang kata sandi.
                    </p>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="app-glass rounded-2xl p-6 text-[#F0F5F7] sm:p-8">
                    <h2 class="text-2xl font-semibold tracking-tight text-white">Lupa Kata Sandi?</h2>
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
