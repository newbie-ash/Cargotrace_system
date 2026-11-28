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

        <div class="w-full max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center relative z-10">
            <!-- KOLOM KIRI: Brand, Massive Editorial Headline & Narrative (Clean & Minimalist like Sprout) -->
            <div class="lg:col-span-7 flex flex-col justify-center space-y-8 py-6 lg:py-16">
                <!-- Top Brand Row with Back Link -->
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
                        class="inline-flex items-center gap-2 text-xs font-mono font-bold text-[#F0F5F7]/80 hover:text-[#F0F5F7] transition px-4 py-2 rounded-full bg-[#101820] hover:bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] hover:border-[#F43F5E] backdrop-blur-md shadow-xs"
                    >
                        <i class="bi bi-arrow-left text-xs" aria-hidden="true"></i>
                        <span>Kembali ke Beranda</span>
                    </Link>
                </div>

                <!-- Massive Editorial Headline & Narrative -->
                <div class="space-y-6 max-w-xl">
                    <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold tracking-tight leading-[1.06] text-[#F0F5F7]">
                        Every global journey
                        <span class="block text-transparent bg-clip-text bg-gradient-to-r from-[#F0F5F7] via-[#B8D0DE] to-[#F43F5E]">starts with a single shipment.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#F0F5F7]/80 font-normal leading-relaxed">
                        Masuk ke portal operasional untuk memantau pergerakan kontainer maritim, status armada antar-benua, dan resolusi kendala rute secara real-time.
                    </p>
                </div>
            </div>

            <!-- KOLOM KANAN: Elevated Pure Card -->
            <div class="lg:col-span-5">
                <div class="bg-[#354B60] text-[#F0F5F7] border border-[#B8D0DE]/20 rounded-[32px] p-7 sm:p-9 shadow-xl border border-[#B8D0DE]/20/12 relative overflow-hidden backdrop-blur-md">
                    <!-- Top Card Header -->
                    <div class="mb-7">
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#F0F5F7]">
                            Log in to your account
                        </h2>
                        <p class="text-xs font-semibold text-[#B8D0DE] mt-1.5 leading-relaxed">
                            Akses dashboard kendali dan pantau logistik Anda.
                        </p>
                    </div>

                    <!-- Form Login -->
                    <form @submit.prevent="submit" class="space-y-4">
                        <!-- Email Input with Mail Icon inside -->
                        <div>
                            <label for="login-email" class="block text-xs font-bold text-[#F0F5F7] mb-2">
                                Email address
                            </label>
                            <div class="relative">
                                <i class="bi bi-envelope absolute left-4 top-3.5 text-[#F0F5F7]/75 text-base" aria-hidden="true"></i>
                                <input
                                    id="login-email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    class="w-full h-12 pl-11 pr-4 bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-sm font-semibold text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-xs"
                                    placeholder="Enter your email"
                                />
                            </div>
                            <div v-if="form.errors.email" class="text-xs text-rose-700 mt-1 font-semibold flex items-center gap-1">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                <span>{{ form.errors.email }}</span>
                            </div>
                        </div>

                        <!-- Password Input with Lock Icon & Eye Toggle inside -->
                        <div>
                            <label for="login-password" class="block text-xs font-bold text-[#F0F5F7] mb-2">
                                Password
                            </label>
                            <div class="relative">
                                <i class="bi bi-lock absolute left-4 top-3.5 text-[#F0F5F7]/75 text-base" aria-hidden="true"></i>
                                <input
                                    id="login-password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    class="w-full h-12 pl-11 pr-11 bg-[#354B60] border border-[#B8D0DE]/20 text-[#F0F5F7] rounded-2xl text-sm font-semibold text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-xs"
                                    placeholder="Enter your password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-4 top-3.5 text-[#F0F5F7]/75 hover:text-[#F0F5F7] transition cursor-pointer"
                                    :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    aria-label="Toggle password visibility"
                                >
                                    <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" text-base aria-hidden="true"></i>
                                </button>
                            </div>
                            <div v-if="form.errors.password" class="text-xs text-rose-700 mt-1 font-semibold flex items-center gap-1">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                <span>{{ form.errors.password }}</span>
                            </div>
                        </div>

                        <!-- Remember Me & Forgot Password Helper Row -->
                        <div class="flex items-center justify-between pt-1">
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-[#F0F5F7] hover:text-black">
                                <input
                                    v-model="form.remember"
                                    type="checkbox"
                                    class="w-4 h-4 rounded-md border-[#B8D0DE]/20/35 bg-[#101820] text-[#F43F5E] focus:ring-[#F43F5E]"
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

                        <!-- Primary CTA Button (High Impact Magenta Gradient Pill) -->
                        <div class="pt-2">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full h-12 bg-gradient-to-r from-[#F43F5E] to-[#E11D48] hover:brightness-110 text-white font-bold text-sm rounded-2xl transition-all duration-300 shadow-lg shadow-sm hover:-translate-y-0.5 flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
                            >
                                <span v-if="form.processing" class="inline-block w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin"></span>
                                <span v-else class="flex items-center gap-2">
                                    <span>Log in</span>
                                    <i class="bi bi-arrow-right text-xs" aria-hidden="true"></i>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
