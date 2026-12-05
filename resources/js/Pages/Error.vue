<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight, RotateCw } from 'lucide-vue-next';
import DelixieLogo from '@/Components/DelixieLogo.vue';
import '../../css/delixie-landing.css';

const props = defineProps({
    status: { type: Number, default: 404 },
    sessionActive: Boolean,
});

const errors = {
    403: {
        title: 'Akses dibatasi',
        description: 'Akun Anda tidak memiliki izin untuk membuka halaman ini.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description: 'Periksa kembali alamat yang Anda buka atau lanjutkan dari beranda Delixie.',
    },
    419: {
        title: 'Sesi halaman kedaluwarsa',
        description: 'Buka ulang halaman sebelum mencoba kembali.',
    },
    500: {
        title: 'Terjadi kendala teknis',
        description: 'Permintaan Anda belum bisa diproses. Silakan coba lagi beberapa saat.',
    },
    503: {
        title: 'Layanan sementara tidak tersedia',
        description: 'Cek status layanan untuk mengetahui kapan Delixie bisa diakses kembali.',
    },
};

const details = computed(() => errors[props.status] ?? errors[500]);
const logout = useForm({});
</script>

<template>
    <Head :title="'Delixie · ' + status + ' ' + details.title" />

    <main class="delixie-landing grid min-h-dvh place-items-center px-4 py-8 sm:px-8">
        <section class="grid w-full max-w-6xl overflow-hidden rounded-3xl border border-[var(--landing-border)] bg-[var(--landing-panel)] md:grid-cols-2" aria-labelledby="error-heading">
            <div class="relative order-last min-h-44 md:order-first md:min-h-[32rem]">
                <img class="absolute inset-0 size-full object-cover" src="/images/delixie-hero/auth-harbor.webp" alt="" />
            </div>

            <div class="flex flex-col justify-center gap-6 p-6 sm:p-10 lg:p-14">
                <DelixieLogo size-class="size-8 rounded-full bg-[#1c1c1e] p-1" wordmark-class="font-bold text-lg text-[var(--landing-ink)]" />

                <div>
                    <p class="mb-2 font-mono text-sm font-semibold text-[#a60057]">{{ status }}</p>
                    <h1 id="error-heading" class="delixie-section-title !text-[clamp(2.25rem,5vw,4.25rem)] text-balance">
                        {{ details.title }}
                    </h1>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-[var(--landing-muted)] sm:text-base">
                        {{ details.description }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <Link v-if="status === 503" href="/maintenance" class="landing-action landing-action-primary">
                        Cek status layanan <RotateCw :size="16" aria-hidden="true" />
                    </Link>
                    <a v-else-if="status === 419" href="/" class="landing-action landing-action-primary">
                        Buka ulang Delixie <RotateCw :size="16" aria-hidden="true" />
                    </a>
                    <Link v-else-if="sessionActive" href="/dashboard" class="landing-action landing-action-primary">
                        Buka Dashboard <ArrowUpRight :size="16" aria-hidden="true" />
                    </Link>

                    <button
                        v-if="sessionActive"
                        type="button"
                        class="landing-action !border-[var(--landing-border)] hover:bg-[var(--landing-paper)] disabled:cursor-wait"
                        :disabled="logout.processing"
                        @click="logout.post('/logout', { replace: true })"
                    >
                        <ArrowLeft :size="16" aria-hidden="true" />
                        {{ logout.processing ? 'Menutup sesi…' : 'Keluar ke Beranda' }}
                    </button>
                    <Link v-else-if="status !== 419" href="/" class="landing-action !border-[var(--landing-border)] hover:bg-[var(--landing-paper)]">
                        <ArrowLeft :size="16" aria-hidden="true" /> Kembali ke Beranda
                    </Link>
                </div>
            </div>
        </section>
    </main>
</template>
