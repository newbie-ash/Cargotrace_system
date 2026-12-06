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

    <main class="delixie-landing relative isolate grid min-h-dvh items-center overflow-hidden !bg-[#131017] px-6 py-10 !text-[#f8f7f4] sm:px-12 lg:px-20">
        <img
            class="pointer-events-none absolute inset-0 -z-20 size-full object-cover object-[64%_center]"
            src="/images/delixie-hero/auth-harbor.webp"
            alt=""
            width="1599"
            height="900"
            fetchpriority="high"
            decoding="async"
        />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 -z-10"
            style="background: linear-gradient(90deg, rgb(19 16 23 / 0.94) 0%, rgb(19 16 23 / 0.80) 46%, rgb(19 16 23 / 0.26) 100%), linear-gradient(0deg, rgb(19 16 23 / 0.45), transparent 50%);"
        ></div>

        <section class="mx-auto w-full max-w-6xl" aria-labelledby="error-heading">
            <div class="flex max-w-xl flex-col items-start gap-6">
                <DelixieLogo accent size-class="size-9 rounded-xl bg-white/10 p-1.5 ring-1 ring-white/15" wordmark-class="font-bold text-lg text-[#f8f7f4]" />

                <div>
                    <p class="font-mono text-[clamp(4.5rem,11vw,8.5rem)] font-black leading-[0.9] tracking-[-0.05em] tabular-nums text-[#ff6eb4] drop-shadow-[0_12px_32px_rgba(230,0,122,0.28)]">
                        {{ status }}
                    </p>
                    <h1 id="error-heading" class="delixie-section-title mt-3 !text-[clamp(2.15rem,5vw,3.85rem)] !text-[#f8f7f4] text-balance">
                        {{ details.title }}
                    </h1>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-[#eee5ea] sm:text-base">
                        {{ details.description }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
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
                        class="landing-action !border-white/25 bg-white/10 !text-[#f8f7f4] backdrop-blur-sm hover:bg-white/20 disabled:cursor-wait"
                        :disabled="logout.processing"
                        @click="logout.post('/logout', { replace: true })"
                    >
                        <ArrowLeft :size="16" aria-hidden="true" />
                        {{ logout.processing ? 'Menutup sesi…' : 'Keluar ke Beranda' }}
                    </button>
                    <Link
                        v-else-if="status !== 419"
                        href="/"
                        class="landing-action landing-action-primary"
                    >
                        <ArrowLeft :size="16" aria-hidden="true" /> Kembali ke Beranda
                    </Link>
                </div>
            </div>
        </section>
    </main>
</template>
