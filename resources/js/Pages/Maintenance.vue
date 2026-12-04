<script setup>
import { Head } from '@inertiajs/vue3';
import { ArrowUpRight, Clock3 } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const props = defineProps({
    estimatedEndAt: { type: String, default: null },
    serverTime: { type: Number, default: null },
});

const contacts = [
    {
        label: 'WhatsApp',
        icon: 'bi-whatsapp',
        href: 'https://wa.me/62895601322323?text=Halo%20Dev%20CargoTrace%2C%20saya%20ingin%20menanyakan%20status%20pemeliharaan%20sistem.',
    },
    { label: 'Telegram', icon: 'bi-telegram', href: 'https://t.me/Fikri_DiGebukAI' },
    { label: 'Instagram', icon: 'bi-instagram', href: 'https://www.instagram.com/fkrisinulingga?hvrq=MThza2prMnIwcDlsOQ==' },
];

const deadline = computed(() => Date.parse(props.estimatedEndAt ?? ''));
const hasEstimate = computed(() => Number.isFinite(deadline.value));
const timeAtResponse = computed(() => props.serverTime ?? Date.now());
const initialRemaining = computed(() => hasEstimate.value ? Math.max(0, deadline.value - timeAtResponse.value) : 0);
const remaining = ref(Math.ceil(initialRemaining.value / 1000));
const formatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});
const countdown = computed(() => [
    { label: 'Hari', value: Math.floor(remaining.value / 86400) },
    { label: 'Jam', value: Math.floor(remaining.value / 3600) % 24 },
    { label: 'Menit', value: Math.floor(remaining.value / 60) % 60 },
    { label: 'Detik', value: remaining.value % 60 },
]);
let timer;

function syncCountdown() {
    clearInterval(timer);
    const startedAt = performance.now();
    const duration = initialRemaining.value;

    function updateCountdown() {
        remaining.value = Math.max(0, Math.ceil((duration - (performance.now() - startedAt)) / 1000));
        if (!remaining.value) clearInterval(timer);
    }

    updateCountdown();
    if (remaining.value) timer = setInterval(updateCountdown, 1000);
}

onMounted(() => watch([deadline, timeAtResponse], syncCountdown, { immediate: true }));
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <Head title="Pemeliharaan - Delixie" />

    <main class="maintenance-page">
        <img
            class="maintenance-image"
            src="/images/delixie-hero/sunset-port.webp"
            alt=""
            width="1599"
            height="900"
            fetchpriority="high"
            decoding="async"
        />

        <div class="maintenance-frame">
            <header class="maintenance-brand">
                <DelixieLogo size-class="size-8" wordmark-class="text-lg font-bold" />
            </header>

            <section class="maintenance-copy" aria-labelledby="maintenance-heading">
                <h1 id="maintenance-heading">Delixie sedang dalam <em>pemeliharaan</em></h1>
                <p class="maintenance-description">
                    Pelacakan dan layanan pengiriman Delixie sementara tidak tersedia. Tim kami sedang menyiapkan sistem agar bisa digunakan kembali.
                </p>

                <section class="maintenance-estimate" aria-labelledby="estimate-heading">
                    <h2 id="estimate-heading">
                        <Clock3 :size="18" aria-hidden="true" />
                        {{ hasEstimate ? 'Perkiraan selesai' : 'Status pemeliharaan' }}
                    </h2>

                    <template v-if="hasEstimate">
                        <div v-if="remaining" class="maintenance-countdown" role="timer" aria-live="off">
                            <div v-for="unit in countdown" :key="unit.label">
                                <strong>{{ String(unit.value).padStart(2, '0') }}</strong>
                                <span>{{ unit.label }}</span>
                            </div>
                        </div>
                        <p v-else class="maintenance-note" role="status">
                            Perkiraan waktu telah berlalu. Cek status layanan untuk memastikan Delixie sudah tersedia.
                        </p>
                        <time class="maintenance-date" :datetime="estimatedEndAt">{{ formatter.format(deadline) }} WIB</time>
                    </template>
                    <p v-else class="maintenance-note">Waktu selesai belum diumumkan. Silakan cek kembali secara berkala.</p>
                </section>

                <a href="/" class="maintenance-action">
                    Cek status layanan <ArrowUpRight :size="17" aria-hidden="true" />
                </a>
            </section>

            <footer class="maintenance-contact" aria-labelledby="contact-heading">
                <h2 id="contact-heading">Hubungi pengembang</h2>
                <ul>
                    <li v-for="contact in contacts" :key="contact.label">
                        <a :href="contact.href" target="_blank" rel="noopener noreferrer">
                            <i :class="['bi', contact.icon]" aria-hidden="true"></i>
                            {{ contact.label }}
                        </a>
                    </li>
                </ul>
            </footer>
        </div>
    </main>
</template>

<style scoped>
.maintenance-page {
    position: relative;
    isolation: isolate;
    display: grid;
    align-items: center;
    min-height: 100vh;
    min-height: 100svh;
    padding-block: clamp(1.5rem, 4vw, 3.5rem);
    background: #1c1c1e;
    color: #f8f7f4;
}

.maintenance-image {
    position: absolute;
    z-index: -2;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 63% center;
}

.maintenance-page::after {
    content: "";
    position: absolute;
    z-index: -1;
    inset: 0;
    background:
        linear-gradient(90deg, rgb(19 16 23 / .96), rgb(19 16 23 / .86) 42%, rgb(19 16 23 / .26) 100%),
        linear-gradient(0deg, rgb(19 16 23 / .42), transparent 50%);
}

.maintenance-frame {
    width: min(100% - clamp(2rem, 10vw, 9rem), 90rem);
    margin-inline: auto;
}

.maintenance-brand { margin-bottom: clamp(1.35rem, 3vw, 2.7rem); }
.maintenance-copy,
.maintenance-contact { max-width: 36rem; }

.maintenance-copy h1 {
    max-width: 13ch;
    font: 400 clamp(2.7rem, 6.3vw, 6rem)/.98 Georgia, serif;
    letter-spacing: -.055em;
    overflow-wrap: anywhere;
}

.maintenance-copy h1 em { color: #ffb3d6; }

.maintenance-description {
    max-width: 43ch;
    margin-top: 1.15rem;
    color: #eee5ea;
    font-size: clamp(.98rem, 1.5vw, 1.1rem);
    line-height: 1.6;
}

.maintenance-estimate {
    max-width: 28rem;
    margin-top: 1.4rem;
    padding: clamp(.85rem, 2vw, 1.3rem);
    border: 1px solid rgb(255 255 255 / .25);
    border-radius: 1.15rem;
    background: rgb(27 23 32 / .88);
}

.maintenance-estimate h2 {
    display: flex;
    align-items: center;
    gap: .55rem;
    font-weight: 650;
}

.maintenance-estimate h2 svg { flex-shrink: 0; color: #ff9ec9; }

.maintenance-countdown {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: clamp(.3rem, 1vw, .6rem);
    margin-block: .8rem;
}

.maintenance-countdown > div {
    display: grid;
    justify-items: center;
    gap: .2rem;
    padding: .65rem .15rem;
    border-radius: .7rem;
    background: rgb(255 255 255 / .09);
}

.maintenance-countdown strong {
    font-size: clamp(1.2rem, 3.3vw, 2.1rem);
    line-height: 1;
    font-variant-numeric: tabular-nums;
}

.maintenance-countdown span,
.maintenance-date,
.maintenance-note { color: #e5dce2; font-size: .85rem; }

.maintenance-date { display: block; margin-top: .6rem; }
.maintenance-note { margin-top: .5rem; line-height: 1.55; }

.maintenance-action,
.maintenance-contact a {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    gap: .55rem;
    border-radius: 999px;
}

.maintenance-action {
    margin-top: 1.3rem;
    padding-inline: 1.25rem;
    background: #cc006b;
    color: #fff;
    font-weight: 700;
}

.maintenance-action:hover { background: #a90059; }

.maintenance-contact {
    margin-top: clamp(1.4rem, 3vw, 2.1rem);
    padding-top: 1rem;
    border-top: 1px solid rgb(255 255 255 / .24);
}

.maintenance-contact h2 { margin-bottom: .55rem; color: #eee5ea; font-size: .92rem; font-weight: 650; }
.maintenance-contact ul { display: flex; flex-wrap: wrap; gap: .45rem; }

.maintenance-contact a {
    padding-inline: .8rem;
    border: 1px solid rgb(255 255 255 / .34);
    background: rgb(19 16 23 / .43);
    font-size: .85rem;
}

.maintenance-contact a:hover { background: rgb(255 255 255 / .14); }

.maintenance-page a:focus-visible {
    outline: 2px solid #ffc6e0;
    outline-offset: 3px;
}

@media (max-width: 48rem) {
    .maintenance-page::after {
        background: linear-gradient(110deg, rgb(19 16 23 / .95), rgb(19 16 23 / .72));
    }
}
</style>
