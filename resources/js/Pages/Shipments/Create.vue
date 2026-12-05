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

        <div class="max-w-5xl mx-auto space-y-6 text-workspace-ink">
            <!-- Top Banner (Liquid Glass) -->
            <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-6 shadow-xl flex items-center justify-between">
                <div>
                    <h1 class="text-xl sm:text-2xl font-black tracking-tight text-workspace-ink">Registrasi Order Pengiriman Kargo</h1>
                    <p class="text-xs text-workspace-muted mt-0.5">Input rute asal, tujuan, operator logistik, dan rincian manifest barang.</p>
                </div>
                <Link href="/shipments" class="px-4 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-semibold rounded-full text-workspace-ink transition inline-flex items-center gap-1.5 shadow-xs">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Left: Logistics Routing -->
                    <div class="lg:col-span-2 rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-6 sm:p-7 shadow-xl space-y-4">
                        <h2 class="text-sm font-bold text-workspace-ink pb-2 border-b border-workspace-line">1. Parameter Rute &amp; Mitra Logistik</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Customer Akun <span class="text-workspace-ink">*</span></label>
                                <select v-model="form.customer_id" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Customer...</option>
                                    <option v-for="c in customers" :key="c.id" :value="c.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ c.name }} ({{ c.company_name || c.email }})
                                    </option>
                                </select>
                                <div v-if="form.errors.customer_id" class="text-xs text-workspace-ink font-semibold mt-1">{{ form.errors.customer_id }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Carrier Pelayaran <span class="text-workspace-ink">*</span></label>
                                <select v-model="form.carrier_id" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Carrier...</option>
                                    <option v-for="car in carriers" :key="car.id" :value="car.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ car.name }} ({{ car.code }} &bull; {{ car.transport_mode }})
                                    </option>
                                </select>
                                <div v-if="form.errors.carrier_id" class="text-xs text-workspace-ink font-semibold mt-1">{{ form.errors.carrier_id }}</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Pelabuhan Asal <span class="text-workspace-ink">*</span></label>
                                <select v-model="form.origin_location_id" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Lokasi Asal...</option>
                                    <option v-for="loc in locations" :key="loc.id" :value="loc.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ loc.code }} &bull; {{ loc.name }} ({{ loc.city }})
                                    </option>
                                </select>
                                <div v-if="form.errors.origin_location_id" class="text-xs text-workspace-ink font-semibold mt-1">{{ form.errors.origin_location_id }}</div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Pelabuhan Tujuan <span class="text-workspace-ink">*</span></label>
                                <select v-model="form.destination_location_id" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="" class="bg-workspace-panel text-workspace-muted">Pilih Lokasi Tujuan...</option>
                                    <option v-for="loc in locations" :key="loc.id" :value="loc.id" class="bg-workspace-panel text-workspace-ink">
                                        {{ loc.code }} &bull; {{ loc.name }} ({{ loc.city }})
                                    </option>
                                </select>
                                <div v-if="form.errors.destination_location_id" class="text-xs text-workspace-ink font-semibold mt-1">{{ form.errors.destination_location_id }}</div>
                            </div>
                        </div>

                        <div v-if="landBlocked" class="p-3 rounded-2xl bg-workspace-greige border border-workspace-action/42 text-workspace-ink text-xs flex items-start gap-2">
                            <i class="bi bi-exclamation-triangle-fill text-workspace-ink mt-0.5"></i>
                            <span>Rute ini terpisah lautan/antarbenua sehingga tidak bisa dilalui Truk Darat (LAND). Pilih armada Laut (SEA) atau Udara (AIR).</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Klasifikasi Kargo <span class="text-workspace-ink">*</span></label>
                                <select v-model="form.cargo_type" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition">
                                    <option value="Container FCL" class="bg-workspace-panel">Container FCL (Full Load)</option>
                                    <option value="Container LCL" class="bg-workspace-panel">Container LCL (Less Container)</option>
                                    <option value="Electronics & Tech" class="bg-workspace-panel">Electronics &amp; Tech</option>
                                    <option value="Perishable / Reefer" class="bg-workspace-panel">Perishable / Reefer</option>
                                    <option value="Hazardous Material" class="bg-workspace-panel">Hazardous Material</option>
                                    <option value="Dry Bulk" class="bg-workspace-panel">Dry Bulk</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">No. Referensi PO Customer</label>
                                <input v-model="form.reference_number" type="text" placeholder="PO-2026-9001" class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink placeholder-workspace-muted focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Keberangkatan (ETD) <span class="text-workspace-ink">*</span></label>
                                <input v-model="form.expected_departure" type="datetime-local" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition" />
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-workspace-ink mb-1">Kedatangan (ETA) <span class="text-workspace-ink">*</span></label>
                                <input v-model="form.expected_arrival" type="datetime-local" required class="w-full h-10 px-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-workspace-ink mb-1">Catatan Operasional / Penanganan Khusus</label>
                            <textarea v-model="form.notes" rows="2" placeholder="Instruksi stowage, penanganan suhu, atau nomor container..." class="w-full p-3 bg-workspace-subtle border border-workspace-line rounded-2xl text-xs text-workspace-ink placeholder-workspace-muted focus:outline-none focus:ring-1 focus:ring-workspace-action focus:border-workspace-action transition"></textarea>
                        </div>
                    </div>

                    <!-- Right: Live Manifest Metrics -->
                    <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-6 sm:p-7 shadow-xl flex flex-col justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-workspace-ink pb-2 border-b border-workspace-line mb-4">Ringkasan Muatan</h2>

                            <div class="grid grid-cols-2 gap-3 text-center mb-4">
                                <div class="p-3.5 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                    <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Total Berat</div>
                                    <div class="text-lg font-mono font-black text-workspace-ink mt-0.5">{{ totalWeight.toFixed(2) }} <span class="text-xs font-normal text-workspace-muted">kg</span></div>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                    <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Total Volume</div>
                                    <div class="text-lg font-mono font-black text-workspace-ink mt-0.5">{{ totalVolume.toFixed(2) }} <span class="text-xs font-normal text-workspace-muted">CBM</span></div>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                    <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Total Item</div>
                                    <div class="text-lg font-mono font-black text-workspace-muted mt-0.5">{{ totalQuantity }} <span class="text-xs font-normal">unit</span></div>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-workspace-subtle border border-workspace-line">
                                    <div class="text-[10px] font-mono font-bold text-workspace-muted uppercase">Declared Value</div>
                                    <div class="text-lg font-mono font-black text-workspace-ink mt-0.5">${{ totalDeclaredValue.toLocaleString() }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-workspace-subtle border border-workspace-line text-workspace-muted text-[11px] leading-relaxed">
                            <i class="bi bi-info-circle me-1 text-workspace-ink"></i>
                            Nomor shipment unik (<code class="font-mono text-workspace-ink font-bold">CT-YYYY-XXXXXX</code>) dan checkpoint pelacakan awal di lokasi asal dibuat otomatis saat shipment didaftarkan.
                        </div>
                    </div>
                </div>

                <!-- Dynamic Line Items Manifest Builder -->
                <div class="rounded-3xl workspace-panel bg-workspace-panel border border-workspace-line p-6 sm:p-7 shadow-xl">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-workspace-line">
                        <div>
                            <h2 class="text-sm font-bold text-workspace-ink">2. Manifest Barang Kargo (Line Items)</h2>
                            <p class="text-xs text-workspace-muted">Rincian item muatan yang dikemas dalam pengiriman ini.</p>
                        </div>
                        <button type="button" @click="addItem" class="px-4 py-1.5 bg-workspace-action/12 hover:bg-workspace-action/12 text-workspace-ink border border-workspace-action/42 rounded-full text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="bi bi-plus-circle"></i>
                            <span>Tambah Item</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-muted font-mono font-bold uppercase tracking-wider text-[10px]">
                                    <th class="py-2.5 px-3">SKU</th>
                                    <th class="py-2.5 px-3">Deskripsi Barang <span class="text-workspace-ink">*</span></th>
                                    <th class="py-2.5 px-3 w-20">Qty <span class="text-workspace-ink">*</span></th>
                                    <th class="py-2.5 px-3 w-28">Berat (kg)</th>
                                    <th class="py-2.5 px-3 w-28">Volume (CBM)</th>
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

                <!-- Submit Bar -->
                <div class="flex justify-end gap-3 pt-2">
                    <Link href="/shipments" class="px-5 py-2.5 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-semibold rounded-full text-workspace-ink transition">
                        Batal
                    </Link>
                    <button type="submit" :disabled="form.processing || landBlocked" class="px-6 py-2.5 bg-gradient-to-r from-workspace-action to-workspace-action-hover hover:from-workspace-action-hover text-workspace-paper text-xs font-bold rounded-full transition shadow-sm disabled:opacity-60 flex items-center gap-2 cursor-pointer">
                        <span v-if="form.processing" class="inline-block w-3.5 h-3.5 border-2 border-workspace-line border-t-workspace-line rounded-full animate-spin"></span>
                        <i v-else class="bi bi-check2-circle"></i>
                        <span>Registrasikan Shipment</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
