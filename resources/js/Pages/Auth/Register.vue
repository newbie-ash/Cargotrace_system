<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Registrasi Akun Customer - Delixie CargoTrace" />

        <div class="w-full max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-16 items-center relative z-10">
            <!-- Left Column: Brand & Editorial Headline -->
            <div class="lg:col-span-6 flex flex-col justify-center space-y-10 py-2 lg:py-12">
                <div class="flex items-center justify-between">
                    <Link href="/" class="inline-flex items-center gap-2 hover:opacity-90 transition group">
                        <DelixieLogo
                            size-class="w-9 h-9"
                            wordmark-class="font-extrabold text-2xl sm:text-3xl tracking-tight text-[#F0F5F7]"
                            wordmark-text="Delixie"
                        />
                    </Link>

                    <Link
                        href="/"
                        class="inline-flex items-center gap-2 text-xs font-medium text-[#B8D0DE] hover:text-[#F0F5F7] transition-colors"
                    >
                        <i class="bi bi-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Kembali ke Beranda</span>
                    </Link>
                </div>

                <div class="space-y-6 max-w-xl">
                    <span class="inline-flex items-center gap-2 text-xs font-medium tracking-wide text-[#B8D0DE]">
                        <span class="w-2 h-2 rounded-full bg-[#F43F5E]"></span>
                        PORTAL REGISTRASI CUSTOMER
                    </span>

                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-semibold tracking-tight leading-[1.1] text-[#F0F5F7]">
                        Pantau kargo Anda
                        <span class="block text-[#B8D0DE]">dengan visibilitas penuh.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#B8D0DE] font-normal leading-relaxed">
                        Daftarkan akun pelanggan Anda sekarang untuk memantau pergerakan kontainer maritim, rute logistik, estimasi tiba akurat, dan unduh e-Bill of Lading resmi.
                    </p>
                </div>
            </div>

            <!-- Registration form -->
            <div class="lg:col-span-6 relative">
                <div class="app-glass relative rounded-2xl p-6 sm:p-8 text-[#F0F5F7]">

                    <!-- Header -->
                    <div class="mb-6">
                        <h2 class="text-2xl font-semibold tracking-tight text-white">
                            Buat Akun Customer
                        </h2>
                        <p class="text-xs font-semibold text-[#B8D0DE] mt-1.5 leading-relaxed">
                            Akses mandiri pelacakan kargo Anda 24/7 di seluruh rute global.
                        </p>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="space-y-4">
                        <!-- Name Input -->
                        <div>
                            <label for="reg-name" class="block text-xs font-bold text-[#F0F5F7] mb-1.5">
                                Nama Lengkap / Perusahaan
                            </label>
                            <div class="relative">
                                <i class="bi bi-person absolute left-4 top-3 text-[#B8D0DE]/60 text-base" aria-hidden="true"></i>
                                <input
                                    id="reg-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    autofocus
                                    autocomplete="name"
                                    class="w-full h-11 pl-11 pr-4 bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-xl text-sm placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] transition-colors duration-200"
                                    placeholder="Contoh: Alexander Wright"
                                />
                            </div>
                            <div v-if="form.errors.name" class="text-xs text-rose-400 mt-1 font-semibold flex items-center gap-1">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                <span>{{ form.errors.name }}</span>
                            </div>
                        </div>

                        <!-- Email Input -->
                        <div>
                            <label for="reg-email" class="block text-xs font-bold text-[#F0F5F7] mb-1.5">
                                Alamat Email
                            </label>
                            <div class="relative">
                                <i class="bi bi-envelope absolute left-4 top-3 text-[#B8D0DE]/60 text-base" aria-hidden="true"></i>
                                <input
                                    id="reg-email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autocomplete="username"
                                    class="w-full h-11 pl-11 pr-4 bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-xl text-sm placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] transition-colors duration-200"
                                    placeholder="email@perusahaan.com"
                                />
                            </div>
                            <div v-if="form.errors.email" class="text-xs text-rose-400 mt-1 font-semibold flex items-center gap-1">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                <span>{{ form.errors.email }}</span>
                            </div>
                        </div>

                        <!-- Password Input -->
                        <div>
                            <label for="reg-password" class="block text-xs font-bold text-[#F0F5F7] mb-1.5">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <i class="bi bi-lock absolute left-4 top-3 text-[#B8D0DE]/60 text-base" aria-hidden="true"></i>
                                <input
                                    id="reg-password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    class="w-full h-11 pl-11 pr-11 bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-xl text-sm placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] transition-colors duration-200"
                                    placeholder="Minimal 6 karakter"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-4 top-3 text-[#B8D0DE]/60 hover:text-white transition cursor-pointer"
                                    aria-label="Toggle password visibility"
                                >
                                    <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" class="text-base" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div v-if="form.errors.password" class="text-xs text-rose-400 mt-1 font-semibold flex items-center gap-1">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                <span>{{ form.errors.password }}</span>
                            </div>
                        </div>

                        <!-- Password Confirmation Input -->
                        <div>
                            <label for="reg-password-confirm" class="block text-xs font-bold text-[#F0F5F7] mb-1.5">
                                Konfirmasi Kata Sandi
                            </label>
                            <div class="relative">
                                <i class="bi bi-shield-lock absolute left-4 top-3 text-[#B8D0DE]/60 text-base" aria-hidden="true"></i>
                                <input
                                    id="reg-password-confirm"
                                    v-model="form.password_confirmation"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    class="w-full h-11 pl-11 pr-4 bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-xl text-sm placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] transition-colors duration-200"
                                    placeholder="Ulangi kata sandi"
                                />
                            </div>
                        </div>

                        <!-- Submit CTA -->
                        <div class="pt-3">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full h-12 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-semibold text-sm rounded-xl transition-colors duration-200 flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
                            >
                                <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                                <span v-else class="flex items-center gap-2">
                                    <span>Daftar Akun Customer</span>
                                    <i class="bi bi-arrow-right text-xs" aria-hidden="true"></i>
                                </span>
                            </button>
                        </div>

                        <!-- Login Link -->
                        <div class="text-center pt-2">
                            <p class="text-xs text-[#B8D0DE]">
                                Sudah memiliki akun?
                                <Link href="/login" class="text-[#F43F5E] font-bold hover:underline ml-1">
                                    Masuk ke Portal
                                </Link>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
