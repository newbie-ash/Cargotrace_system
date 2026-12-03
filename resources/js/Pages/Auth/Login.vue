<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk ke Akun Delixie" />

        <div class="relative mx-auto grid w-full max-w-[30rem] gap-4">
            <!-- Left Column: Brand & Editorial Headline -->
            <div>
                <div class="flex items-center justify-between gap-2">
                    <Link href="/" class="inline-flex items-center gap-2 hover:opacity-90 transition group">
                        <DelixieLogo
                            size-class="w-9 h-9"
                            wordmark-class="font-extrabold text-2xl sm:text-3xl tracking-tight text-[#F0F5F7]"
                            wordmark-text="Delixie"
                        />
                    </Link>

                    <Link
                        href="/"
                        class="inline-flex min-h-11 items-center gap-2 text-xs font-medium text-[#B8D0DE] hover:text-[#F0F5F7]"
                    >
                        <i class="bi bi-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Kembali ke Beranda</span>
                    </Link>
                </div>

            </div>

            <!-- Sign-in form -->
            <div>
                <div class="app-glass relative rounded-2xl p-4 sm:p-6 text-[#F0F5F7]">

                    <!-- Header -->
                    <div class="mb-7">
                        <h1 class="text-2xl font-semibold tracking-tight text-white">
                            Masuk akun
                        </h1>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="space-y-4">
                        <!-- Email Input -->
                        <div>
                            <label for="login-email" class="block text-xs font-bold text-[#F0F5F7] mb-2">
                                Email address
                            </label>
                            <div class="relative">
                                <i class="bi bi-envelope absolute left-4 top-3.5 text-[#B8D0DE]/60 text-base" aria-hidden="true"></i>
                                <input
                                    id="login-email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    class="w-full h-12 pl-11 pr-4 bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-xl text-sm placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] transition-colors duration-200"
                                    placeholder="Enter your email"
                                />
                            </div>
                            <div v-if="form.errors.email" class="text-xs text-rose-400 mt-1 font-semibold flex items-center gap-1">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                <span>{{ form.errors.email }}</span>
                            </div>
                        </div>

                        <!-- Password Input -->
                        <div>
                            <label for="login-password" class="block text-xs font-bold text-[#F0F5F7] mb-2">
                                Password
                            </label>
                            <div class="relative">
                                <i class="bi bi-lock absolute left-4 top-3.5 text-[#B8D0DE]/60 text-base" aria-hidden="true"></i>
                                <input
                                    id="login-password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    class="w-full h-12 pl-11 pr-11 bg-[#101820] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-xl text-sm placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30 focus:border-[#F43F5E] transition-colors duration-200"
                                    placeholder="Enter your password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-4 top-3.5 text-[#B8D0DE]/60 hover:text-white transition cursor-pointer"
                                    :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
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

                        <!-- Remember Me & Forgot Password -->
                        <div class="flex items-center justify-between pt-1">
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-[#B8D0DE] hover:text-white transition">
                                <input
                                    v-model="form.remember"
                                    type="checkbox"
                                    class="w-4 h-4 rounded-md border-[#B8D0DE]/30 bg-[#101820] text-[#F43F5E] focus:ring-[#F43F5E]"
                                />
                                <span>Remember me</span>
                            </label>

                            <Link
                                href="/forgot-password"
                                class="text-xs font-bold text-[#F43F5E] hover:underline"
                            >
                                Forgot password?
                            </Link>
                        </div>

                        <!-- Submit CTA -->
                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full h-12 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-semibold text-sm rounded-xl transition-colors duration-200 flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
                            >
                                <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                                <span v-else class="flex items-center gap-2">
                                    <span>Log in</span>
                                    <i class="bi bi-arrow-right text-xs" aria-hidden="true"></i>
                                </span>
                            </button>
                        </div>

                        <!-- Customer Registration Link -->
                        <div class="text-center pt-2">
                            <p class="text-xs text-[#B8D0DE]">
                                Belum memiliki akun customer?
                                <Link href="/register" class="text-[#F43F5E] font-bold hover:underline ml-1">
                                    Daftar sekarang
                                </Link>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
