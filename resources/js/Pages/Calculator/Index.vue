<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CalculatorResultCard from '@/Components/Calculator/CalculatorResultCard.vue';

defineProps({
    locations: { type: Array, default: () => [] },
    tariffs: { type: Array, default: () => [] },
});

const transportModes = {
    SEA: { icon: 'bi-water', label: 'Laut', image: 'ship', vehicle: 'Kapal kargo' },
    AIR: { icon: 'bi-airplane', label: 'Udara', image: 'plane', vehicle: 'Pesawat kargo' },
    LAND: { icon: 'bi-truck', label: 'Darat', image: 'truck', vehicle: 'Truk kontainer' },
};

const form = ref({
    origin_id: '',
    destination_id: '',
    transport_mode: 'SEA',
    weight_kg: '',
});

const isCalculating = ref(false);
const result = ref(null);
const errorMessage = ref('');
const copiedEstimate = ref(false);
const previewVehicle = computed(() =>
    transportModes[result.value?.transport_mode] ?? transportModes[form.value.transport_mode]
);

const calculate = async () => {
    if (!form.value.origin_id || !form.value.destination_id) {
        errorMessage.value = 'Pilih pelabuhan asal dan tujuan';
        return;
    }
    if (form.value.origin_id === form.value.destination_id) {
        errorMessage.value = 'Pelabuhan asal dan tujuan tidak boleh sama';
        return;
    }

    if (!Number.isFinite(Number(form.value.weight_kg)) || Number(form.value.weight_kg) < 1) {
        errorMessage.value = 'Masukkan berat minimal 1 kg';
        return;
    }

    errorMessage.value = '';
    result.value = null;
    isCalculating.value = true;

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch('/calculator/estimate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify(form.value),
        });
        const data = await response.json();

        if (response.ok && data.success) {
            result.value = data.data;
        } else {
            errorMessage.value = data.message || 'Gagal menghitung tarif';
        }
    } catch {
        errorMessage.value = 'Terjadi kesalahan koneksi server';
    } finally {
        isCalculating.value = false;
    }
};

const copyEstimate = () => {
    if (!result.value) return;
    const summary = `DELIXIE ESTIMASI:\nModa: ${result.value.transport_mode}\nRute: ${result.value.origin.code} -> ${result.value.destination.code}\nJarak: ${result.value.distance_km} km\nBerat: ${result.value.input_weight_kg} kg\nTransit: ${result.value.estimated_transit_days} hari\nBiaya: $${result.value.total_cost_usd} (Rp ${result.value.total_cost_idr?.toLocaleString()})\nEmisi: ${result.value.carbon ? result.value.carbon.emissions_kg + ' kg CO2e' : 'Belum tersedia'}`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(summary).then(() => {
            copiedEstimate.value = true;
            setTimeout(() => { copiedEstimate.value = false; }, 2500);
        });
    }
};

</script>

<template>
    <AuthenticatedLayout>
        <Head title="Kalkulator Tarif & Emisi Karbon" />

        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 mb-5 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-workspace-ink">Kalkulator Tarif &amp; Karbon</h1>
                <p class="text-xs text-workspace-muted mt-1">Simulasi biaya kirim, durasi transit, dan estimasi emisi CO₂</p>
            </div>

            <Link href="/shipments" class="self-start sm:self-auto px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5">
                <i class="bi bi-box-seam"></i>
                <span>Kargo Aktif</span>
            </Link>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-5 rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6 flex flex-col">
                <h2 class="text-xs font-medium text-workspace-muted pb-3 border-b border-workspace-line mb-4 shrink-0">Parameter Pengiriman</h2>

                <div v-if="errorMessage" class="p-3 mb-4 rounded-xl bg-workspace-greige border border-workspace-action/42 text-workspace-ink text-xs shrink-0">
                    {{ errorMessage }}
                </div>

                <form @submit.prevent="calculate" class="flex-1 flex flex-col gap-4 text-xs">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-workspace-muted font-medium mb-1.5">Moda Pengangkutan</label>
                            <div class="grid grid-cols-3 gap-2">
                                <button
                                    v-for="(mode, id) in transportModes"
                                    :key="id"
                                    type="button"
                                    @click="form.transport_mode = id"
                                    :aria-pressed="form.transport_mode === id"
                                    :class="[
                                        'p-3 rounded-xl border text-center transition-colors cursor-pointer flex flex-col items-center gap-1',
                                        form.transport_mode === id
                                            ? 'bg-workspace-action/12 text-workspace-ink border-workspace-action/42 font-medium'
                                            : 'bg-workspace-subtle hover:bg-workspace-hover border-workspace-line text-workspace-ink'
                                    ]"
                                >
                                    <i :class="['bi text-base', mode.icon]" aria-hidden="true"></i>
                                    <span>{{ mode.label }}</span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="origin" class="block text-workspace-muted font-medium mb-1">Lokasi asal</label>
                            <select id="origin" v-model="form.origin_id" required class="w-full min-h-11 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                                <option value="" disabled>Pilih lokasi</option>
                                <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="destination" class="block text-workspace-muted font-medium mb-1">Lokasi tujuan</label>
                            <select id="destination" v-model="form.destination_id" required class="w-full min-h-11 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                                <option value="" disabled>Pilih lokasi</option>
                                <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="weight" class="mb-1 block font-medium text-workspace-muted">Berat muatan (kg)</label>
                            <input
                                id="weight"
                                v-model.number="form.weight_kg"
                                type="number"
                                min="1"
                                max="500000"
                                step="any"
                                required
                                class="w-full min-h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-xl font-mono text-workspace-ink tabular-nums"
                            />
                        </div>
                    </div>

                    <div class="mt-auto pt-4 border-t border-workspace-line space-y-3">
                        <button
                            type="submit"
                            :disabled="isCalculating"
                            class="w-full min-h-11 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                        >
                            <i :class="['bi', isCalculating ? 'bi-arrow-clockwise animate-spin' : 'bi-calculator']"></i>
                            <span>{{ isCalculating ? 'Menghitung...' : 'Hitung Estimasi' }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <div
                class="lg:col-span-7 workspace-panel flex min-w-0 flex-col rounded-2xl border border-workspace-line bg-workspace-panel p-5 sm:p-8"
                :class="result ? 'gap-4' : 'justify-center'"
            >
                <figure class="flex flex-col items-center text-center">
                    <div
                        class="w-full bg-[radial-gradient(ellipse_at_center,var(--color-workspace-greige),transparent_69%)] motion-safe:transition-[max-width] motion-safe:duration-300"
                        :class="result ? 'max-w-44 sm:max-w-60' : 'max-w-xl'"
                    >
                        <img
                            :src="'/images/delixie-fleet/' + previewVehicle.image + '.png'"
                            :alt="previewVehicle.vehicle + ' Delixie'"
                            class="block h-auto max-h-80 w-full object-contain"
                            width="1200"
                            height="800"
                            decoding="async"
                        />
                    </div>
                    <figcaption v-if="!result" class="mt-2 text-sm text-workspace-muted" aria-live="polite">
                        {{ isCalculating ? 'Sedang menghitung estimasi…' : 'Isi asal, tujuan, dan berat muatan untuk melihat estimasi.' }}
                    </figcaption>
                </figure>
                <CalculatorResultCard
                    v-if="result"
                    :result="result"
                    :copied-estimate="copiedEstimate"
                    @copy-estimate="copyEstimate"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
