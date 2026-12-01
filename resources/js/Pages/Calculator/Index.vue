<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CalculatorResultCard from '@/Components/Calculator/CalculatorResultCard.vue';

const props = defineProps({
    locations: { type: Array, default: () => [] },
    tariffs: { type: Array, default: () => [] },
});

const form = ref({
    origin_id: props.locations[0]?.id || '',
    destination_id: props.locations[1]?.id || '',
    transport_mode: 'SEA',
    weight_kg: 2500,
});

const isCalculating = ref(false);
const result = ref(null);
const errorMessage = ref('');
const copiedEstimate = ref(false);

const emissionFactor = computed(() => {
    switch (form.value.transport_mode) {
        case 'AIR': return 0.500;
        case 'LAND': return 0.095;
        default: return 0.015;
    }
});

const calculate = async () => {
    if (!form.value.origin_id || !form.value.destination_id) {
        errorMessage.value = 'Pilih pelabuhan asal dan tujuan';
        return;
    }
    if (form.value.origin_id === form.value.destination_id) {
        errorMessage.value = 'Pelabuhan asal dan tujuan tidak boleh sama';
        return;
    }

    errorMessage.value = '';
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
            const dist = data.data.distance_km || 1500;
            const weightTonnes = Math.max(0.1, Number(form.value.weight_kg) / 1000);
            const carbonKg = Math.round(dist * weightTonnes * emissionFactor.value * 10) / 10;

            result.value = {
                ...data.data,
                carbon_kg: carbonKg,
                carbon_rating: form.value.transport_mode === 'AIR' ? 'Express Air' : (carbonKg < 300 ? 'GLEC Eco-Efficient' : 'Standard Maritime'),
            };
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
    const summary = `DELIXIE ESTIMASI:\nModa: ${result.value.transport_mode}\nRute: ${result.value.origin.code} -> ${result.value.destination.code}\nJarak: ${result.value.distance_km} km\nBerat: ${form.value.weight_kg} kg\nTransit: ${result.value.estimated_transit_days} hari\nBiaya: $${result.value.total_cost_usd} (Rp ${result.value.total_cost_idr?.toLocaleString()})\nEmisi: ${result.value.carbon_kg} kg CO2e`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(summary).then(() => {
            copiedEstimate.value = true;
            setTimeout(() => { copiedEstimate.value = false; }, 2500);
        });
    }
};

calculate();
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Kalkulator Tarif & Emisi Karbon" />

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#F0F5F7]">Kalkulator Tarif &amp; Karbon</h1>
                <p class="text-xs text-[#B8D0DE]/70 mt-1">Simulasi biaya kirim, durasi transit, dan estimasi emisi CO₂</p>
            </div>

            <Link href="/shipments" class="self-start sm:self-auto px-4 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] text-xs font-medium rounded-xl text-[#F0F5F7] transition-colors inline-flex items-center gap-1.5">
                <i class="bi bi-box-seam"></i>
                <span>Kargo Aktif</span>
            </Link>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-5 rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 text-[#F0F5F7] p-5 sm:p-6 flex flex-col">
                <h2 class="text-xs font-medium text-[#B8D0DE] pb-3 border-b border-white/10 mb-4 shrink-0">Parameter Pengiriman</h2>

                <div v-if="errorMessage" class="p-3 mb-4 rounded-xl bg-rose-500/15 border border-rose-400/25 text-rose-300 text-xs shrink-0">
                    {{ errorMessage }}
                </div>

                <form @submit.prevent="calculate" class="flex-1 flex flex-col gap-4 text-xs">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1.5">Moda Pengangkutan</label>
                            <div class="grid grid-cols-3 gap-2">
                                <button
                                    v-for="m in [{ id: 'SEA', icon: 'bi-water', label: 'Laut' }, { id: 'AIR', icon: 'bi-airplane', label: 'Udara' }, { id: 'LAND', icon: 'bi-truck', label: 'Darat' }]"
                                    :key="m.id"
                                    type="button"
                                    @click="form.transport_mode = m.id; calculate();"
                                    :class="[
                                        'p-3 rounded-xl border text-center transition-colors cursor-pointer flex flex-col items-center gap-1',
                                        form.transport_mode === m.id
                                            ? 'bg-[#F43F5E]/15 text-[#F43F5E] border-[#F43F5E]/50 font-medium'
                                            : 'bg-white/[0.04] hover:bg-white/[0.08] border-white/10 text-[#F0F5F7]'
                                    ]"
                                >
                                    <i :class="['bi text-base', m.icon]"></i>
                                    <span>{{ m.label }}</span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Pelabuhan Asal</label>
                            <select v-model="form.origin_id" @change="calculate" required class="w-full h-10 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-[#F0F5F7]">
                                <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Pelabuhan Tujuan</label>
                            <select v-model="form.destination_id" @change="calculate" required class="w-full h-10 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-[#F0F5F7]">
                                <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.code }} &middot; {{ l.name }}</option>
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-medium text-[#B8D0DE]">Berat Muatan (kg)</label>
                                <span class="font-mono text-[#F0F5F7] tabular-nums">{{ Number(form.weight_kg).toLocaleString() }} kg</span>
                            </div>
                            <input
                                v-model.number="form.weight_kg"
                                @input="calculate"
                                type="number"
                                min="1"
                                max="500000"
                                step="50"
                                required
                                class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono text-[#F0F5F7] tabular-nums"
                            />
                            <div class="flex gap-2 mt-2">
                                <button
                                    v-for="w in [500, 1500, 2500, 10000]"
                                    :key="w"
                                    type="button"
                                    @click="form.weight_kg = w; calculate();"
                                    class="flex-1 py-1.5 rounded-lg bg-white/[0.04] hover:bg-white/[0.09] border border-white/10 text-[#B8D0DE] text-[11px] font-mono tabular-nums transition-colors cursor-pointer"
                                >
                                    {{ w >= 1000 ? `${w/1000}t` : `${w}kg` }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto pt-4 border-t border-white/10 space-y-3">
                        <div class="flex items-center justify-between text-[11px] font-mono text-[#B8D0DE]/75 tabular-nums">
                            <span>Faktor GLEC ({{ form.transport_mode }})</span>
                            <span class="text-emerald-300">{{ emissionFactor }} kg CO₂/t·km</span>
                        </div>
                        <button
                            type="submit"
                            :disabled="isCalculating"
                            class="w-full h-10 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                        >
                            <i :class="['bi', isCalculating ? 'bi-arrow-clockwise animate-spin' : 'bi-calculator']"></i>
                            <span>{{ isCalculating ? 'Menghitung...' : 'Hitung Estimasi' }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-7 flex flex-col">
                <CalculatorResultCard
                    :transport-mode="form.transport_mode"
                    :result="result"
                    :copied-estimate="copiedEstimate"
                    @copy-estimate="copyEstimate"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
