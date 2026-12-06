<script setup>
import { Head, router } from '@inertiajs/vue3';
import { RotateCw } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const props = defineProps({
    maintenanceActive: { type: Boolean, default: false },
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

const loopSeconds = 60 * 60 + 59 * 60 + 49;
const cycleMs = 10 * 60 * 1000;
const cycleStorageKey = 'delixie-maintenance-cycle-start';
const deadline = computed(() => Date.parse(props.estimatedEndAt ?? ''));
const hasEstimate = computed(() => Number.isFinite(deadline.value));
const localPreview = ref(false);
const previewing = computed(() => localPreview.value && !props.maintenanceActive && !hasEstimate.value);
const showingMaintenance = computed(() => props.maintenanceActive || previewing.value);
const showCountdown = computed(() => showingMaintenance.value || hasEstimate.value);
const timeAtResponse = computed(() => props.serverTime ?? Date.now());
const initialRemaining = computed(() => hasEstimate.value ? Math.max(0, deadline.value - timeAtResponse.value) : 0);
const remaining = ref(props.maintenanceActive ? loopSeconds : Math.ceil(initialRemaining.value / 1000));
const formatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});
const countdown = computed(() => [
    { label: 'JAM', value: Math.floor(remaining.value / 3600) },
    { label: 'MENIT', value: Math.floor(remaining.value / 60) % 60 },
    { label: 'DETIK', value: remaining.value % 60 },
]);
let timer;

function savedLoopAge(serverTime) {
    try {
        if (!props.maintenanceActive) {
            sessionStorage.removeItem(cycleStorageKey);
            return 0;
        }

        const start = Number(sessionStorage.getItem(cycleStorageKey));
        if (start > 0 && start <= serverTime) return serverTime - start;
        sessionStorage.setItem(cycleStorageKey, String(serverTime));
    } catch {
        // The countdown can still work when browser storage is unavailable.
    }
    return 0;
}

function syncCountdown() {
    clearInterval(timer);
    if (props.maintenanceActive) localPreview.value = false;
    const startedAt = performance.now();
    const loopAge = savedLoopAge(timeAtResponse.value);

    if (showingMaintenance.value) {
        let completedCycles = Math.floor(loopAge / cycleMs);
        function updateLoop() {
            const elapsed = loopAge + performance.now() - startedAt;
            const cycles = Math.floor(elapsed / cycleMs);
            remaining.value = loopSeconds - Math.floor((elapsed % cycleMs) / 1000);

            if (props.maintenanceActive && cycles > completedCycles) {
                completedCycles = cycles;
                router.reload({ only: ['maintenanceActive', 'serverTime'] });
            }
        }

        updateLoop();
        timer = setInterval(updateLoop, 1000);
        return;
    }

    const duration = initialRemaining.value;

    function updateCountdown() {
        remaining.value = Math.max(0, Math.ceil((duration - (performance.now() - startedAt)) / 1000));
        if (!remaining.value) clearInterval(timer);
    }

    updateCountdown();
    if (remaining.value) timer = setInterval(updateCountdown, 1000);
}

onMounted(() => {
    localPreview.value = !props.maintenanceActive
        && ['localhost', '127.0.0.1', '[::1]'].includes(window.location.hostname);
    watch([() => props.maintenanceActive, deadline, timeAtResponse], syncCountdown, { immediate: true });
});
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
                <div class="maintenance-message">
                    <h1 v-if="showingMaintenance" id="maintenance-heading">Lagi maintenance <em>BOSS</em></h1>
                    <h1 v-else id="maintenance-heading">Status layanan <em>Delixie</em></h1>
                    <p v-if="showingMaintenance" class="maintenance-description">
                        Kami sedang melakukan pembaruan rutin pada infrastruktur dan server untuk meningkatkan kecepatan serta keandalan pelacakan kargo. Layanan akan segera kembali beroperasi. Ditunggu yaaa.
                    </p>
                    <p v-else class="maintenance-description">Mode pemeliharaan sedang tidak aktif.</p>
                </div>

                <section class="maintenance-estimate" aria-labelledby="estimate-heading">
                    <h2 id="estimate-heading">MUNGKIN SELESAINYA SIH</h2>

                    <div
                        class="maintenance-countdown"
                        :role="showCountdown ? 'timer' : undefined"
                        :aria-hidden="!showCountdown"
                        aria-live="off"
                    >
                        <div v-for="unit in countdown" :key="unit.label">
                            <strong>{{ showCountdown ? String(unit.value).padStart(2, '0') : '-' }}</strong>
                            <span>{{ unit.label }}</span>
                        </div>
                    </div>

                    <template v-if="!showingMaintenance">
                        <template v-if="hasEstimate">
                            <p v-if="!remaining" class="maintenance-note" role="status">
                                Perkiraan waktu telah berlalu. Cek status layanan untuk memastikan Delixie sudah tersedia.
                            </p>
                            <time class="maintenance-date" :datetime="estimatedEndAt">{{ formatter.format(deadline) }} WIB</time>
                        </template>
                        <p v-else class="maintenance-note">Waktu selesai belum diumumkan. Silakan cek kembali secara berkala.</p>
                    </template>
                </section>
            </section>

            <footer class="maintenance-contact" aria-labelledby="contact-heading">
                <h2 id="contact-heading">Butuh bantuan operasional atau info teknis mendesak?</h2>
                <ul>
                    <li v-for="contact in contacts" :key="contact.label">
                        <a :href="contact.href" target="_blank" rel="noopener noreferrer">
                            <i :class="['bi', contact.icon]" aria-hidden="true"></i>
                            {{ contact.label }}
                        </a>
                    </li>
                </ul>
                <a href="/" class="maintenance-action">
                    <RotateCw :size="16" aria-hidden="true" /> {{ maintenanceActive ? 'Cek status layanan' : 'Kembali ke Beranda' }}
                </a>
            </footer>
        </div>
    </main>
</template>

<style scoped>
.maintenance-page {
    --section-gap: clamp(.85rem, 2.6svh, 1.65rem);
    --text-gap: clamp(.55rem, 1.7svh, 1rem);
    --page-inset: clamp(.85rem, 3.5vw, 3.5rem);
    position: relative;
    isolation: isolate;
    display: grid;
    align-items: center;
    box-sizing: border-box;
    min-block-size: 100vh;
    min-block-size: 100dvh;
    padding-block:
        max(var(--section-gap), env(safe-area-inset-top))
        max(var(--section-gap), env(safe-area-inset-bottom));
    padding-inline:
        max(var(--page-inset), env(safe-area-inset-left))
        max(var(--page-inset), env(safe-area-inset-right));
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
    width: min(100%, 90rem);
    min-inline-size: 0;
    margin-inline: auto;
}

.maintenance-brand { margin-bottom: var(--section-gap); }
.maintenance-copy {
    display: grid;
    gap: var(--section-gap);
    max-inline-size: 38rem;
}
.maintenance-contact { max-inline-size: 38rem; }

.maintenance-copy h1 {
    max-width: 19ch;
    font: 400 clamp(1.85rem, min(6.5vw, 8svh), 4.15rem)/1.02 Georgia, serif;
    letter-spacing: -.055em;
    overflow-wrap: anywhere;
    text-wrap: balance;
}

.maintenance-copy h1 em { color: #ffb3d6; }

.maintenance-description {
    max-width: 53ch;
    margin-top: var(--text-gap);
    color: #eee5ea;
    font-size: clamp(.9rem, min(2.8vw, 2.25svh), 1.05rem);
    line-height: 1.5;
}

.maintenance-estimate {
    min-inline-size: 0;
    max-inline-size: 30rem;
    padding: clamp(.6rem, 1.9svh, 1.15rem);
    border: 1px solid rgb(255 255 255 / .25);
    border-radius: 1.15rem;
    background: rgb(27 23 32 / .88);
}

.maintenance-estimate h2 {
    text-align: center;
    font: 700 .85rem/1.3 ui-monospace, monospace;
    letter-spacing: .065em;
}

.maintenance-countdown {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: clamp(.45rem, 1.5vw, .75rem);
    margin-top: var(--text-gap);
}

.maintenance-countdown > div {
    display: grid;
    justify-items: center;
    gap: .2rem;
    min-inline-size: 0;
    padding: clamp(.5rem, 1.55svh, .9rem) .15rem;
    border: 1px solid rgb(255 255 255 / .16);
    border-radius: .95rem;
    background: rgb(15 16 23 / .5);
}

.maintenance-countdown strong {
    font-size: clamp(1.45rem, min(5.5vw, 5.8svh), 2.65rem);
    line-height: 1;
    overflow-wrap: anywhere;
    font-variant-numeric: tabular-nums;
}

.maintenance-countdown > div:last-child strong { color: #ff9ec9; }

.maintenance-countdown span { color: #e5dce2; font-size: clamp(.68rem, 2.5vw, .85rem); }

.maintenance-date,
.maintenance-note { color: #e5dce2; font-size: .85rem; }

.maintenance-date { display: block; margin-top: .6rem; }
.maintenance-note { margin-top: .5rem; line-height: 1.55; }

.maintenance-contact a {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    gap: .55rem;
    border-radius: 999px;
}

.maintenance-contact {
    margin-top: var(--section-gap);
    padding-top: var(--text-gap);
    border-top: 1px solid rgb(255 255 255 / .24);
}

.maintenance-contact h2 { margin-bottom: .5rem; color: #eee5ea; font-size: .9rem; font-weight: 650; }
.maintenance-contact ul { display: flex; flex-wrap: wrap; gap: .35rem; }

.maintenance-contact li a {
    padding-inline: clamp(.5rem, 2.15vw, .8rem);
    border: 1px solid rgb(255 255 255 / .34);
    background: rgb(19 16 23 / .43);
    font-size: clamp(.78rem, 2.5vw, .85rem);
}

.maintenance-contact li a:hover { background: rgb(255 255 255 / .14); }

.maintenance-contact .maintenance-action {
    margin-top: .3rem;
    color: #e5dce2;
    font-size: .9rem;
}

.maintenance-action:hover { text-decoration: underline; }

.maintenance-page a:focus-visible {
    outline: 2px solid #ffc6e0;
    outline-offset: 3px;
}

@media (max-width: 48rem) {
    .maintenance-page::after {
        background: linear-gradient(110deg, rgb(19 16 23 / .95), rgb(19 16 23 / .72));
    }
}

@media (min-width: 42rem) and (max-height: 39rem) {
    .maintenance-copy {
        grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
        align-items: center;
        gap: clamp(1rem, 4vw, 3rem);
        max-inline-size: 62rem;
    }
}
</style>
