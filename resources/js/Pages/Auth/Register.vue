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

        <div class="w-full max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center relative z-10">
            <!-- Left Column: Brand & Editorial Headline -->
            <div class="lg:col-span-6 flex flex-col justify-center space-y-8 py-6 lg:py-16">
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
                        class="inline-flex items-center gap-2 text-xs font-mono font-bold text-[#F0F5F7]/80 hover:text-[#F0F5F7] transition px-4 py-2 rounded-full bg-[#101820]/80 hover:bg-[#354B60]/50 border border-[#B8D0DE]/20 hover:border-[#F43F5E] backdrop-blur-md shadow-xs"
                    >
                        <i class="bi bi-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Kembali ke Beranda</span>
                    </Link>
                </div>

                <div class="space-y-6 max-w-xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-mono font-bold bg-[#F43F5E]/15 text-[#F43F5E] border border-[#F43F5E]/30">
                        <span class="w-2 h-2 rounded-full bg-[#F43F5E] animate-ping"></span>
                        PORTAL REGISTRASI CUSTOMER
                    </span>

                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.08] text-[#F0F5F7]">
                        Pantau kargo Anda
                        <span class="block text-transparent bg-clip-text bg-gradient-to-r from-[#F0F5F7] via-[#B8D0DE] to-[#F43F5E]">dengan visibilitas penuh.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#B8D0DE] font-normal leading-relaxed">
                        Daftarkan akun pelanggan Anda sekarang untuk memantau pergerakan kontainer maritim, rute logistik, estimasi tiba akurat, dan unduh e-Bill of Lading resmi.
                    </p>
                </div>
            </div>

            <!-- Right Column: Liquid Glassmorphic Register Card -->
            <div class="lg:col-span-6 relative">
                <!-- Ambient Liquid Backlight Orbs -->
                <div class="absolute -top-16 -right-16 w-72 h-72 rounded-full bg-[#F43F5E]/20 blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-16 -left-16 w-72 h-72 rounded-full bg-sky-500/15 blur-3xl pointer-events-none"></div>

                <!-- Card Body -->
                <div class="relative rounded-[36px] bg-gradient-to-b from-white/[0.08] to-white/[0.02] bg-[#101820]/45 backdrop-blur-2xl border border-white/15 p-8 sm:p-10 shadow-[0_30px_80px_rgba(0,0,0,0.6),0_0_40px_rgba(244,63,94,0.15)] overflow-hidden text-[#F0F5F7]">
                    <!-- Specular Glass Refraction Highlight -->
                    <div class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-white/30 to-transparent"></div>

                    <!-- Header -->
                    <div class="mb-6">
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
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
                                    class="w-full h-11 pl-11 pr-4 bg-white/5 backdrop-blur-md border border-white/15 text-[#F0F5F7] rounded-2xl text-xs sm:text-sm font-semibold placeholder-[#B8D0DE]/40 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] shadow-inner transition duration-200"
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
                                    class="w-full h-11 pl-11 pr-4 bg-white/5 backdrop-blur-md border border-white/15 text-[#F0F5F7] rounded-2xl text-xs sm:text-sm font-semibold placeholder-[#B8D0DE]/40 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] shadow-inner transition duration-200"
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
                                    class="w-full h-11 pl-11 pr-11 bg-white/5 backdrop-blur-md border border-white/15 text-[#F0F5F7] rounded-2xl text-xs sm:text-sm font-semibold placeholder-[#B8D0DE]/40 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] shadow-inner transition duration-200"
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
                                    class="w-full h-11 pl-11 pr-4 bg-white/5 backdrop-blur-md border border-white/15 text-[#F0F5F7] rounded-2xl text-xs sm:text-sm font-semibold placeholder-[#B8D0DE]/40 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] shadow-inner transition duration-200"
                                    placeholder="Ulangi kata sandi"
                                />
                            </div>
                        </div>

                        <!-- Submit CTA -->
                        <div class="pt-3">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full h-12 bg-gradient-to-r from-[#F43F5E] to-[#E11D48] hover:from-[#E11D48] hover:to-[#BE123C] text-white font-bold text-sm rounded-2xl transition-all duration-300 shadow-[0_0_25px_rgba(244,63,94,0.45)] hover:shadow-[0_0_35px_rgba(244,63,94,0.7)] hover:-translate-y-0.5 flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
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
