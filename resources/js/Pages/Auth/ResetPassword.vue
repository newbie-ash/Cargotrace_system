<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});
const showPassword = ref(false);

const submit = () => form.post('/reset-password', {
    onFinish: () => form.reset('password', 'password_confirmation'),
});
</script>

<template>
    <GuestLayout>
        <Head title="Atur Ulang Kata Sandi" />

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
                    <h1 class="text-2xl font-semibold tracking-tight text-white">Atur Ulang Kata Sandi</h1>
                    <p class="mt-1.5 text-xs font-semibold leading-relaxed text-[#B8D0DE]">Gunakan minimal 6 karakter untuk kata sandi baru.</p>

                    <form class="mt-6 space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="reset-email" class="mb-2 block text-xs font-bold">Alamat Email</label>
                            <input id="reset-email" v-model="form.email" type="email" required autocomplete="email"
                                class="h-12 w-full rounded-xl border border-[#B8D0DE]/20 bg-[#101820] px-4 text-sm text-[#F0F5F7] focus:border-[#F43F5E] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30" />
                            <p v-if="form.errors.email" class="mt-1 text-xs font-semibold text-rose-400">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label for="reset-password" class="mb-2 block text-xs font-bold">Kata Sandi Baru</label>
                            <div class="relative">
                                <input id="reset-password" v-model="form.password" :type="showPassword ? 'text' : 'password'" required minlength="6" autocomplete="new-password"
                                    class="h-12 w-full rounded-xl border border-[#B8D0DE]/20 bg-[#101820] px-4 pr-12 text-sm text-[#F0F5F7] focus:border-[#F43F5E] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30" />
                                <button type="button" :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" class="absolute right-4 top-3.5 text-[#B8D0DE]" @click="showPassword = !showPassword">
                                    <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-1 text-xs font-semibold text-rose-400">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label for="reset-confirm" class="mb-2 block text-xs font-bold">Konfirmasi Kata Sandi</label>
                            <input id="reset-confirm" v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" required minlength="6" autocomplete="new-password"
                                class="h-12 w-full rounded-xl border border-[#B8D0DE]/20 bg-[#101820] px-4 text-sm text-[#F0F5F7] focus:border-[#F43F5E] focus:outline-none focus:ring-2 focus:ring-[#F43F5E]/30" />
                        </div>
                        <button type="submit" :disabled="form.processing"
                            class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#F43F5E] text-sm font-semibold text-white transition-colors hover:bg-[#E11D48] disabled:opacity-60">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Kata Sandi Baru' }}
                            <i v-if="!form.processing" class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                        <p class="text-center text-xs text-[#B8D0DE]">Tautan kedaluwarsa? <Link href="/forgot-password" class="font-bold text-[#F43F5E] hover:underline">Minta tautan baru</Link></p>
                    </form>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>
