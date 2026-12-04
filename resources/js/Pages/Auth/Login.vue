<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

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
    <GuestLayout editorial class="login-backdrop" style="--login-scene: url('/images/delixie-hero/auth-harbor.webp')">
        <Head title="Masuk ke Akun Delixie" />
        <h1 class="auth-heading">Masuk ke Delixie</h1>
        <form class="grid gap-4" @submit.prevent="submit">
            <div>
                <label for="login-email" class="mb-1.5 block text-sm font-semibold">Alamat email</label>
                <input
                    id="login-email" v-model="form.email" type="email" required autocomplete="username"
                    class="auth-input" placeholder="nama@perusahaan.com"
                    :aria-invalid="!!form.errors.email" :aria-describedby="form.errors.email ? 'login-email-error' : undefined"
                />
                <p v-if="form.errors.email" id="login-email-error" class="auth-error" role="alert">{{ form.errors.email }}</p>
            </div>
            <div>
                <label for="login-password" class="mb-1.5 block text-sm font-semibold">Kata sandi</label>
                <div class="relative">
                    <input
                        id="login-password" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                        required autocomplete="current-password" class="auth-input auth-input--password"
                        :aria-invalid="!!form.errors.password" :aria-describedby="form.errors.password ? 'login-password-error' : undefined"
                    />
                    <button
                        type="button" class="absolute inset-y-0 right-1 grid w-11 place-items-center rounded-lg text-[#665968] hover:text-[#9a0054]"
                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showPassword = !showPassword"
                    >
                        <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
                    </button>
                </div>
                <p v-if="form.errors.password" id="login-password-error" class="auth-error" role="alert">{{ form.errors.password }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-x-3 text-sm">
                <label class="flex min-h-10 cursor-pointer items-center gap-2">
                    <input v-model="form.remember" type="checkbox" class="size-4 accent-[#b40062]" />
                    Ingat saya
                </label>
                <Link href="/forgot-password" class="auth-text-link inline-flex min-h-10 items-center">Lupa kata sandi?</Link>
            </div>
            <button type="submit" :disabled="form.processing" class="auth-submit">
                {{ form.processing ? 'Sedang masuk…' : 'Masuk' }}
                <i v-if="!form.processing" class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>
        <p class="mt-5 text-center text-sm text-[#5e5260]">
            Belum punya akun? <Link href="/register" class="auth-text-link">Daftar sekarang</Link>
        </p>
    </GuestLayout>
</template>

<style scoped>
.login-backdrop.auth-stage {
    background:
        linear-gradient(120deg, #100b2094, #10152553 55%, #090b19b3),
        var(--login-scene) center 54% / cover no-repeat #121620;
}
</style>
