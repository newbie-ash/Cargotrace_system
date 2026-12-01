<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    location: { type: Object, required: true },
});

const form = useForm({
    code: props.location.code,
    name: props.location.name,
    city: props.location.city,
    country: props.location.country,
    type: props.location.type,
    latitude: props.location.latitude,
    longitude: props.location.longitude,
});

const isSearching = ref(false);
const searchFeedback = ref('');

const lookupCoordinates = async () => {
    if (!form.name.trim()) {
        searchFeedback.value = 'Isi nama fasilitas terlebih dahulu';
        return;
    }

    isSearching.value = true;
    searchFeedback.value = '';

    try {
        const query = `${form.name} ${form.city} ${form.country}`.trim();
        const res = await fetch(`/locations/lookup-coordinates?query=${encodeURIComponent(query)}`);
        const json = await res.json();

        if (json.status === 'success' && json.data) {
            form.latitude = json.data.latitude;
            form.longitude = json.data.longitude;
            searchFeedback.value = `Ditemukan: ${json.data.display_name}`;
        } else {
            searchFeedback.value = json.message || 'Koordinat tidak ditemukan';
        }
    } catch {
        searchFeedback.value = 'Gagal menghubungi layanan geocoding';
    } finally {
        isSearching.value = false;
    }
};

const submit = () => form.put(`/locations/${props.location.id}`);
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Edit Lokasi ${location.name}`" />

        <div class="max-w-2xl mx-auto space-y-5">
            <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Edit {{ location.name }}</h1>
                    <p class="text-xs text-[#B8D0DE]/70 mt-0.5">Perbarui koordinat geografis atau metadata hub</p>
                </div>
                <Link href="/locations" class="self-start sm:self-auto px-3.5 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] text-xs font-medium rounded-xl text-[#F0F5F7] transition-colors inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
            </div>

            <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 text-[#F0F5F7] p-5 sm:p-6">
                <form @submit.prevent="submit" class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">UN/LOCODE *</label>
                            <input v-model="form.code" type="text" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono uppercase text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.code" class="text-rose-400 mt-1">{{ form.errors.code }}</div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-[#B8D0DE] font-medium mb-1">Nama Fasilitas *</label>
                            <div class="flex gap-2">
                                <input v-model="form.name" type="text" required class="flex-1 h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                                <button type="button" @click="lookupCoordinates" :disabled="isSearching" class="px-3.5 h-10 bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 rounded-xl text-[#F0F5F7] transition-colors inline-flex items-center gap-1.5 shrink-0 cursor-pointer disabled:opacity-60">
                                    <span v-if="isSearching" class="inline-block w-3 h-3 border-2 border-white/20 border-t-[#F43F5E] rounded-full animate-spin"></span>
                                    <i v-else class="bi bi-geo-alt"></i>
                                    <span>Cari GPS</span>
                                </button>
                            </div>
                            <div v-if="searchFeedback" class="text-[11px] text-emerald-300 mt-1">{{ searchFeedback }}</div>
                            <div v-if="form.errors.name" class="text-rose-400 mt-1">{{ form.errors.name }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Kota *</label>
                            <input v-model="form.city" type="text" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.city" class="text-rose-400 mt-1">{{ form.errors.city }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Negara *</label>
                            <input v-model="form.country" type="text" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.country" class="text-rose-400 mt-1">{{ form.errors.country }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Tipe *</label>
                            <select v-model="form.type" required class="w-full h-10 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]">
                                <option value="PORT">PORT</option>
                                <option value="AIRPORT">AIRPORT</option>
                                <option value="WAREHOUSE">WAREHOUSE</option>
                                <option value="HUB">HUB</option>
                            </select>
                            <div v-if="form.errors.type" class="text-rose-400 mt-1">{{ form.errors.type }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Latitude *</label>
                            <input v-model="form.latitude" type="number" step="0.0000001" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.latitude" class="text-rose-400 mt-1">{{ form.errors.latitude }}</div>
                        </div>
                        <div>
                            <label class="block text-[#B8D0DE] font-medium mb-1">Longitude *</label>
                            <input v-model="form.longitude" type="number" step="0.0000001" required class="w-full h-10 px-3 bg-white/[0.05] border border-white/10 rounded-xl font-mono text-[#F0F5F7] focus:outline-none focus:border-[#F43F5E]" />
                            <div v-if="form.errors.longitude" class="text-rose-400 mt-1">{{ form.errors.longitude }}</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-white/10 flex justify-end gap-2">
                        <Link href="/locations" class="px-4 py-2 border border-white/10 bg-white/[0.05] hover:bg-white/[0.09] font-medium rounded-xl text-[#F0F5F7] transition-colors">
                            Batal
                        </Link>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white font-medium rounded-xl transition-colors disabled:opacity-60 cursor-pointer">
                            Perbarui Lokasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
