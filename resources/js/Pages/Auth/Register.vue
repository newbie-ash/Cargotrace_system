<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineProps({ passwordMinLength: { type: Number, required: true } });

const form = useForm({
    name: '',
    email: '',
    phone: '',
    company_name: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout editorial class="register-stage">
        <Head title="Daftar Akun Delixie" />
        <h1 class="auth-heading">Buat akun pelanggan</h1>
        <div class="@container">
            <form class="register-form grid grid-cols-1 gap-x-3 gap-y-3 @min-[22rem]:grid-cols-2" @submit.prevent="submit">
                <div class="col-span-full">
                    <label for="reg-name" class="mb-1.5 block text-sm font-semibold">Nama lengkap</label>
                    <input
                        id="reg-name" v-model="form.name" type="text" required autocomplete="name" class="auth-input"
                        :aria-invalid="!!form.errors.name" :aria-describedby="form.errors.name ? 'reg-name-error' : undefined"
                    />
                    <p v-if="form.errors.name" id="reg-name-error" class="auth-error" role="alert">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label for="reg-email" class="mb-1.5 block text-sm font-semibold">Alamat email</label>
                    <input
                        id="reg-email" v-model="form.email" type="email" required autocomplete="username"
                        class="auth-input" placeholder="nama@email.com"
                        :aria-invalid="!!form.errors.email" :aria-describedby="form.errors.email ? 'reg-email-error' : undefined"
                    />
                    <p v-if="form.errors.email" id="reg-email-error" class="auth-error" role="alert">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label for="reg-phone" class="mb-1.5 block text-sm font-semibold">Nomor telepon</label>
                    <input
                        id="reg-phone" v-model="form.phone" type="tel" required autocomplete="tel" maxlength="30"
                        class="auth-input" placeholder="+62 812 3456 7890"
                        :aria-invalid="!!form.errors.phone" :aria-describedby="form.errors.phone ? 'reg-phone-error' : undefined"
                    />
                    <p v-if="form.errors.phone" id="reg-phone-error" class="auth-error" role="alert">{{ form.errors.phone }}</p>
                </div>
                <div class="col-span-full">
                    <label for="reg-company" class="mb-1.5 block text-sm font-semibold">
                        Nama PT / organisasi <span class="font-normal text-[#5e5260] dark:text-[#BEB0EA]">(opsional)</span>
                    </label>
                    <input
                        id="reg-company" v-model="form.company_name" type="text" autocomplete="organization" maxlength="150"
                        class="auth-input" placeholder="Contoh: PT Delixie Logistik"
                        :aria-invalid="!!form.errors.company_name" :aria-describedby="form.errors.company_name ? 'reg-company-error' : undefined"
                    />
                    <p v-if="form.errors.company_name" id="reg-company-error" class="auth-error" role="alert">{{ form.errors.company_name }}</p>
                </div>
                <div>
                    <label for="reg-password" class="mb-1.5 block text-sm font-semibold">Kata sandi</label>
                    <div class="relative">
                        <input
                            id="reg-password" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                            required :minlength="passwordMinLength" autocomplete="new-password" class="auth-input auth-input--password"
                            :placeholder="`Minimal ${passwordMinLength} karakter`"
                            :aria-invalid="!!form.errors.password"
                            :aria-describedby="form.errors.password ? 'reg-password-hint reg-password-error' : 'reg-password-hint'"
                        />
                        <button
                            type="button" class="absolute inset-y-0 right-1 grid w-11 place-items-center rounded-lg text-[#665968] hover:text-[#9a0054]"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            @click="showPassword = !showPassword"
                        >
                            <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p id="reg-password-hint" class="sr-only">Minimal {{ passwordMinLength }} karakter.</p>
                    <p v-if="form.errors.password" id="reg-password-error" class="auth-error" role="alert">{{ form.errors.password }}</p>
                </div>
                <div>
                    <label for="reg-password-confirm" class="mb-1.5 block text-sm font-semibold">Konfirmasi kata sandi</label>
                    <div class="relative">
                        <input
                            id="reg-password-confirm" v-model="form.password_confirmation" :type="showPasswordConfirmation ? 'text' : 'password'"
                            required :minlength="passwordMinLength" autocomplete="new-password" class="auth-input auth-input--password"
                            placeholder="Ulangi kata sandi"
                            :aria-invalid="!!form.errors.password_confirmation"
                            :aria-describedby="form.errors.password_confirmation ? 'reg-confirm-error' : undefined"
                        />
                        <button
                            type="button" class="absolute inset-y-0 right-1 grid w-11 place-items-center rounded-lg text-[#665968] hover:text-[#9a0054]"
                            :aria-label="showPasswordConfirmation ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                            @click="showPasswordConfirmation = !showPasswordConfirmation"
                        >
                            <i :class="showPasswordConfirmation ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p v-if="form.errors.password_confirmation" id="reg-confirm-error" class="auth-error" role="alert">{{ form.errors.password_confirmation }}</p>
                </div>
                <button type="submit" :disabled="form.processing" class="auth-submit col-span-full">
                    {{ form.processing ? 'Sedang mendaftar…' : 'Daftar akun' }}
                    <i v-if="!form.processing" class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
            </form>
        </div>
        <p class="mt-3 text-center text-sm text-[#5e5260] dark:text-[#BEB0EA]">
            Sudah punya akun? <Link href="/login" class="auth-text-link">Masuk</Link>
        </p>
    </GuestLayout>
</template>

<style scoped>
.register-stage.auth-stage { padding-block: clamp(.75rem, 2vh, 1.5rem); }
.register-stage :deep(.auth-panel) { padding-block: clamp(.85rem, 3vh, 1.75rem); }
.register-stage :deep(.auth-back) { margin-bottom: .4rem; }

.register-stage .auth-heading {
    margin-bottom: 1rem;
    font-size: clamp(2rem, 3.6vw, 2.55rem);
    line-height: 1.06;
}

.register-form label { margin-bottom: .25rem; font-size: .8125rem; }
.register-form .auth-input { min-height: 2.75rem; padding-block: .45rem; }
.register-form .auth-submit { min-height: 2.75rem; }

@media (min-width: 48rem) {
    .register-stage :deep(.auth-art) { min-height: min(36rem, 76svh); }
    .register-form .auth-input { font-size: .9375rem; }
}
</style>
