<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { isLandRouteFeasible } from '@/Utils/nauticalCorridors';

const props = defineProps({
    carriers: { type: Array, required: true },
    locations: { type: Array, required: true },
    customers: { type: Array, required: true },
});

const emptyItem = () => ({ sku: '', description: '', quantity: 1, weight_kg: '', volume_cbm: '', declared_value: '' });

const form = useForm({
    customer_id: '',
    carrier_id: '',
    origin_location_id: '',
    destination_location_id: '',
    cargo_type: '',
    expected_departure: '',
    expected_arrival: '',
    reference_number: '',
    notes: '',
    items: [emptyItem()],
});

const addItem = () => form.items.push(emptyItem());
const removeItem = (index) => { if (form.items.length > 1) form.items.splice(index, 1); };

const totalWeight = computed(() => form.items.reduce((sum, item) => sum + (Number(item.weight_kg) || 0) * (Number(item.quantity) || 0), 0));
const totalVolume = computed(() => form.items.reduce((sum, item) => sum + (Number(item.volume_cbm) || 0) * (Number(item.quantity) || 0), 0));

const totalQuantity = computed(() => form.items.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0));
const totalDeclaredValue = computed(() => form.items.reduce((sum, item) => sum + (Number(item.declared_value) || 0) * (Number(item.quantity) || 0), 0));

const landBlocked = computed(() => {
    const car = props.carriers.find((c) => c.id == form.carrier_id);
    if (!car || car.transport_mode !== 'LAND') return false;
    const orig = props.locations.find((l) => l.id == form.origin_location_id);
    const dest = props.locations.find((l) => l.id == form.destination_location_id);
    return orig && dest && orig.id !== dest.id && !isLandRouteFeasible(orig, dest);
});

const submit = () => {
    if (landBlocked.value) return;
    form.post('/shipments');
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Buat Pengiriman Baru" />

        <div class="max-w-6xl mx-auto space-y-5 sm:space-y-6 text-workspace-ink">
            <!-- Top Banner -->
            <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl sm:text-2xl font-black tracking-tight text-workspace-ink">Registrasi Order Pengiriman Kargo</h1>
                    <p class="text-xs text-workspace-muted mt-0.5">Input rute asal, tujuan, operator logistik, dan rincian manifest barang.</p>
                </div>
                <Link href="/shipments" class="self-start sm:self-auto shrink-0 px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-semibold rounded-full text-workspace-ink transition inline-flex items-center gap-1.5 shadow-xs">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
                <!-- Left / Main Column: Route Params & Manifest Items -->
                <div class="lg:col-span-8 space-y-5 sm:space-y-6 min-w-0">
                    <!-- Section 1: Logistics Routing -->
                    <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 shadow-xl space-y-4">
                        <h2 class="text-sm font-bold text-workspace-ink pb-2 border-b border-workspace-line">1. Parameter Rute &amp; Mitra Logistik</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Customer Akun <span>*</span></label>
                                <select v-model="form.customer_id" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Customer...</option>
                                    <option v-for="c in customers" :key="c.id" :value="c.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ c.name }} ({{ c.company_name || c.email }})
                                    </option>
                                </select>
                                <div v-if="form.errors.customer_id" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.customer_id }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Carrier Pelayaran <span>*</span></label>
                                <select v-model="form.carrier_id" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Carrier...</option>
                                    <option v-for="car in carriers" :key="car.id" :value="car.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ car.name }} ({{ car.code }} &bull; {{ car.transport_mode }})
                                    </option>
                                </select>
                                <div v-if="form.errors.carrier_id" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.carrier_id }}</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Pelabuhan Asal <span>*</span></label>
                                <select v-model="form.origin_location_id" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Lokasi Asal...</option>
                                    <option v-for="loc in locations" :key="loc.id" :value="loc.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ loc.code }} &bull; {{ loc.name }} ({{ loc.city }})
                                    </option>
                                </select>
                                <div v-if="form.errors.origin_location_id" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.origin_location_id }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Pelabuhan Tujuan <span>*</span></label>
                                <select v-model="form.destination_location_id" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Lokasi Tujuan...</option>
                                    <option v-for="loc in locations" :key="loc.id" :value="loc.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ loc.code }} &bull; {{ loc.name }} ({{ loc.city }})
                                    </option>
                                </select>
                                <div v-if="form.errors.destination_location_id" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.destination_location_id }}</div>
                            </div>
                        </div>

                        <div v-if="landBlocked" class="p-3 rounded-2xl bg-workspace-greige border border-workspace-action/42 text-workspace-ink text-xs flex items-start gap-2">
                            <i class="bi bi-exclamation-triangle-fill text-workspace-ink mt-0.5"></i>
                            <span>Rute ini terpisah lautan/antarbenua sehingga tidak bisa dilalui Truk Darat (LAND). Pilih armada Laut (SEA) atau Udara (AIR).</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Klasifikasi Kargo <span>*</span></label>
                                <select v-model="form.cargo_type" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Klasifikasi Kargo...</option>
                                    <option value="Container FCL" class="bg-workspace-panel">Container FCL (Full Load)</option>
                                    <option value="Container LCL" class="bg-workspace-panel">Container LCL (Less Container)</option>
                                    <option value="Electronics & Tech" class="bg-workspace-panel">Electronics &amp; Tech</option>
                                    <option value="Perishable / Reefer" class="bg-workspace-panel">Perishable / Reefer</option>
                                    <option value="Hazardous Material" class="bg-workspace-panel">Hazardous Material</option>
                                    <option value="Dry Bulk" class="bg-workspace-panel">Dry Bulk</option>
                                </select>
                                <div v-if="form.errors.cargo_type" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.cargo_type }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">No. Referensi PO Customer</label>
                                <input v-model="form.reference_number" type="text" placeholder="PO-2026-9001" class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink placeholder-workspace-muted focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition" />
                                <div v-if="form.errors.reference_number" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.reference_number }}</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Keberangkatan (ETD) <span>*</span></label>
                                <input v-model="form.expected_departure" type="datetime-local" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition" />
                                <div v-if="form.errors.expected_departure" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.expected_departure }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1.5">Kedatangan (ETA) <span>*</span></label>
                                <input v-model="form.expected_arrival" type="datetime-local" required class="w-full h-11 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition" />
                                <div v-if="form.errors.expected_arrival" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.expected_arrival }}</div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-workspace-ink mb-1.5">Catatan Operasional / Penanganan Khusus</label>
                            <textarea v-model="form.notes" rows="2" placeholder="Instruksi stowage, penanganan suhu, atau nomor container..." class="w-full p-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-sm text-workspace-ink placeholder-workspace-muted focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition"></textarea>
                            <div v-if="form.errors.notes" class="text-xs text-rose-700 font-medium mt-1">{{ form.errors.notes }}</div>
                        </div>
                    </div>

                    <!-- Section 2: Dynamic Line Items Manifest Builder -->
                    <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 shadow-xl">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 mb-4 border-b border-workspace-line">
                            <div>
                                <h2 class="text-sm font-bold text-workspace-ink">2. Manifest Barang Kargo (Line Items)</h2>
                                <p class="text-xs text-workspace-muted">Rincian item muatan yang dikemas dalam pengiriman ini.</p>
                            </div>
                            <button type="button" @click="addItem" class="shrink-0 self-start sm:self-auto whitespace-nowrap px-4 py-2 bg-workspace-action/12 hover:bg-workspace-hover text-workspace-ink border border-workspace-action/42 rounded-full text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                                <i class="bi bi-plus-circle"></i>
                                <span>Tambah Item</span>
                            </button>
                        </div>

                        <div v-if="form.errors.items" class="text-xs text-rose-700 font-medium mb-3">{{ form.errors.items }}</div>

                        <!-- Mobile Card Stack (< md) -->
                        <div class="md:hidden space-y-3">
                            <div v-for="(item, idx) in form.items" :key="`mobile-${idx}`" class="rounded-2xl border border-workspace-line bg-workspace-subtle/60 p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b border-workspace-line">
                                    <span class="text-xs font-mono font-bold uppercase tracking-wider text-workspace-muted">Item #{{ idx + 1 }}</span>
                                    <button type="button" @click="removeItem(idx)" :disabled="form.items.length <= 1" aria-label="Hapus Item" class="px-2.5 py-1 text-xs font-semibold text-workspace-ink hover:bg-workspace-greige rounded-xl transition inline-flex items-center gap-1 disabled:opacity-30 cursor-pointer">
                                        <i class="bi bi-trash"></i>
                                        <span>Hapus</span>
                                    </button>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-workspace-muted mb-1">Deskripsi Barang *</label>
                                    <input v-model="item.description" type="text" placeholder="Nama komoditas" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-sm text-workspace-ink" />
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-workspace-muted mb-1">SKU</label>
                                        <input v-model="item.sku" type="text" placeholder="SKU-001" class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl font-mono text-sm text-workspace-ink" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-workspace-muted mb-1">Qty *</label>
                                        <input v-model.number="item.quantity" type="number" min="1" required class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-sm text-center font-mono text-workspace-ink" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-workspace-muted mb-1">Berat (kg)</label>
                                        <input v-model.number="item.weight_kg" type="number" step="0.01" min="0" placeholder="0.00" class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-sm text-right font-mono text-workspace-ink" />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-workspace-muted mb-1">Volume (CBM)</label>
                                        <input v-model.number="item.volume_cbm" type="number" step="0.01" min="0" placeholder="0.00" class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-sm text-right font-mono text-workspace-ink" />
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="block text-[11px] font-semibold text-workspace-muted mb-1">Nilai ($)</label>
                                        <input v-model.number="item.declared_value" type="number" step="0.01" min="0" placeholder="0.00" class="w-full h-10 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-sm text-right font-mono text-workspace-ink" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Desktop Table (>= md) -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full min-w-[660px] text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-muted font-mono font-bold uppercase tracking-wider text-[10px]">
                                        <th class="py-2.5 px-3 w-28">SKU</th>
                                        <th class="py-2.5 px-3">Deskripsi Barang <span class="text-workspace-ink">*</span></th>
                                        <th class="py-2.5 px-3 w-20">Qty <span class="text-workspace-ink">*</span></th>
                                        <th class="py-2.5 px-3 w-24">Berat (kg)</th>
                                        <th class="py-2.5 px-3 w-24">Volume (CBM)</th>
                                        <th class="py-2.5 px-3 w-28">Nilai ($)</th>
                                        <th class="py-2.5 px-3 w-12 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-workspace-line">
                                    <tr v-for="(item, idx) in form.items" :key="idx">
                                        <td class="py-2 px-2">
                                            <input v-model="item.sku" type="text" placeholder="SKU-001" class="w-full h-9 px-2 bg-workspace-subtle border border-workspace-line rounded-xl font-mono text-xs text-workspace-ink" />
                                        </td>
                                        <td class="py-2 px-2">
                                            <input v-model="item.description" type="text" placeholder="Nama komoditas" required class="w-full h-9 px-2 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-workspace-ink" />
                                        </td>
                                        <td class="py-2 px-2">
                                            <input v-model.number="item.quantity" type="number" min="1" required class="w-full h-9 px-2 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-center font-mono text-workspace-ink" />
                                        </td>
                                        <td class="py-2 px-2">
                                            <input v-model.number="item.weight_kg" type="number" step="0.01" min="0" placeholder="0.00" class="w-full h-9 px-2 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-right font-mono text-workspace-ink" />
                                        </td>
                                        <td class="py-2 px-2">
                                            <input v-model.number="item.volume_cbm" type="number" step="0.01" min="0" placeholder="0.00" class="w-full h-9 px-2 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-right font-mono text-workspace-ink" />
                                        </td>
                                        <td class="py-2 px-2">
                                            <input v-model.number="item.declared_value" type="number" step="0.01" min="0" placeholder="0.00" class="w-full h-9 px-2 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-right font-mono text-workspace-ink" />
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <button type="button" @click="removeItem(idx)" :disabled="form.items.length <= 1" aria-label="Hapus Item" class="p-1.5 text-workspace-ink hover:bg-workspace-greige rounded-xl transition disabled:opacity-30 cursor-pointer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Right Sticky Column: Summary & Submit Actions -->
                <div class="lg:col-span-4 lg:sticky lg:top-24 space-y-5 min-w-0">
                    <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 shadow-xl space-y-4">
                        <h2 class="text-sm font-bold text-workspace-ink pb-2 border-b border-workspace-line">Ringkasan Muatan</h2>

                        <div class="grid grid-cols-2 gap-3 text-center">
                            <div class="p-3 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Total Berat</div>
                                <div class="text-base font-mono font-bold text-workspace-ink mt-0.5 tabular-nums break-words">{{ totalWeight.toFixed(2) }} <span class="text-xs font-normal text-workspace-muted">kg</span></div>
                            </div>
                            <div class="p-3 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Total Volume</div>
                                <div class="text-base font-mono font-bold text-workspace-ink mt-0.5 tabular-nums break-words">{{ totalVolume.toFixed(2) }} <span class="text-xs font-normal text-workspace-muted">CBM</span></div>
                            </div>
                            <div class="p-3 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Total Item</div>
                                <div class="text-base font-mono font-bold text-workspace-ink mt-0.5 tabular-nums break-words">{{ totalQuantity }} <span class="text-xs font-normal text-workspace-muted">unit</span></div>
                            </div>
                            <div class="p-3 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Declared Value</div>
                                <div class="text-base font-mono font-bold text-workspace-ink mt-0.5 tabular-nums break-words">${{ totalDeclaredValue.toLocaleString() }}</div>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-workspace-subtle border border-workspace-line text-workspace-muted text-[11px] leading-relaxed">
                            <i class="bi bi-info-circle me-1 text-workspace-ink"></i>
                            Nomor shipment unik (<code class="font-mono text-workspace-ink font-bold">CT-YYYY-XXXXXX</code>) dan checkpoint pelacakan awal di lokasi asal dibuat otomatis saat shipment didaftarkan.
                        </div>
                    </div>

                    <!-- Action Bar -->
                    <div class="flex flex-col-reverse sm:flex-row lg:flex-col gap-3">
                        <Link href="/shipments" class="min-h-11 inline-flex items-center justify-center rounded-xl border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover px-5 py-2.5 text-xs font-semibold text-workspace-ink transition">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing || landBlocked" class="min-h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper px-6 py-2.5 text-xs font-bold transition shadow-sm disabled:opacity-60 cursor-pointer">
                            <span v-if="form.processing" class="inline-block w-3.5 h-3.5 border-2 border-workspace-paper/30 border-t-workspace-paper rounded-full animate-spin"></span>
                            <i v-else class="bi bi-check2-circle"></i>
                            <span>Registrasikan Shipment</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
