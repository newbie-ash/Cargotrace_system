<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    locations: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const search = ref(props.filters.search || '');
const type = ref(props.filters.type || '');
const locationToDelete = ref(null);
const deleting = ref(false);

const filter = () => {
    router.get('/locations', {
        search: search.value || undefined,
        type: type.value || undefined,
    }, { preserveState: true, replace: true });
};

const executeDeleteLocation = () => {
    if (!locationToDelete.value) return;
    deleting.value = true;
    router.delete(`/locations/${locationToDelete.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            locationToDelete.value = null;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Master Data Locations" />

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#F0F5F7]">Hub &amp; Pelabuhan</h1>
                <p class="text-xs text-[#B8D0DE]/70 mt-1">Simpul rute pelabuhan, bandara kargo, dan gudang</p>
            </div>
            <Link v-if="isAdmin" href="/locations/create" class="self-start sm:self-auto px-4 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Lokasi</span>
            </Link>
        </div>

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-4 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs"></i>
                <input
                    v-model="search"
                    @keyup.enter="filter"
                    type="text"
                    placeholder="Cari kode, nama, kota, atau negara"
                    class="w-full h-9 pl-8 pr-3 bg-white/[0.05] border border-white/10 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/45 focus:outline-none focus:border-[#F43F5E] transition-colors"
                />
            </div>
            <select v-model="type" @change="filter" class="h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7] sm:w-48">
                <option value="">Semua Fasilitas</option>
                <option value="PORT">PORT (Pelabuhan Laut)</option>
                <option value="AIRPORT">AIRPORT (Bandara)</option>
                <option value="WAREHOUSE">WAREHOUSE (Gudang)</option>
                <option value="HUB">HUB (Distribusi)</option>
            </select>
            <button @click="filter" class="h-9 px-5 bg-white/[0.06] hover:bg-white/[0.1] border border-white/10 rounded-xl text-xs font-medium text-[#F0F5F7] transition-colors cursor-pointer">
                Filter
            </button>
        </div>

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 overflow-hidden text-[#F0F5F7]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-white/[0.05] border-b border-white/10 text-[#B8D0DE] font-medium">
                            <th class="py-3 px-4">UN/LOCODE</th>
                            <th class="py-3 px-4">Fasilitas</th>
                            <th class="py-3 px-4">Kota &amp; Negara</th>
                            <th class="py-3 px-4">Tipe</th>
                            <th class="py-3 px-4">Koordinat</th>
                            <th class="py-3 px-4">Rute</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <tr v-for="location in locations.data" :key="location.id" class="hover:bg-white/[0.03] transition-colors">
                            <td class="py-3 px-4 font-mono font-medium text-[#F43F5E]">{{ location.code }}</td>
                            <td class="py-3 px-4 font-medium text-[#F0F5F7]">{{ location.name }}</td>
                            <td class="py-3 px-4">
                                <div class="text-[#F0F5F7]">{{ location.city }}</div>
                                <div class="text-[11px] text-[#B8D0DE]/65">{{ location.country }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-[#B8D0DE]">{{ location.type }}</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-[#B8D0DE]/80 tabular-nums">
                                {{ Number(location.latitude).toFixed(4) }}, {{ Number(location.longitude).toFixed(4) }}
                            </td>
                            <td class="py-3 px-4 font-mono tabular-nums text-[#F0F5F7]">
                                {{ (location.origin_shipments_count || 0) + (location.destination_shipments_count || 0) }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/locations/${location.id}`" class="p-1.5 rounded-lg border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-[#F0F5F7] transition-colors" aria-label="Detail Lokasi">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link v-if="isAdmin" :href="`/locations/${location.id}/edit`" class="p-1.5 rounded-lg border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-[#F0F5F7] transition-colors" aria-label="Edit Lokasi">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button v-if="isAdmin" @click="locationToDelete = location" class="p-1.5 rounded-lg border border-rose-400/25 bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 transition-colors cursor-pointer" aria-label="Hapus Lokasi">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!locations.data?.length">
                            <td colspan="7" class="p-0">
                                <EmptyState icon="bi-geo-alt" title="Tidak Ada Lokasi" description="Sesuaikan pencarian atau filter fasilitas." />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="locations.links?.length > 3" class="p-4 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#B8D0DE]">
                <div class="tabular-nums">{{ locations.from || 0 }} - {{ locations.to || 0 }} dari {{ locations.total }} lokasi</div>
                <div class="flex gap-1 flex-wrap justify-center">
                    <Link
                        v-for="(link, i) in locations.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition-colors', link.active ? 'bg-[#F43F5E] text-white border-[#F43F5E]' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08] text-[#F0F5F7]', !link.url ? 'opacity-30 pointer-events-none' : '']"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="!!locationToDelete"
            title="Hapus Data Lokasi?"
            message="Simpul pelabuhan atau bandara ini akan dihapus dari master data global."
            :item-name="locationToDelete ? `${locationToDelete.code} - ${locationToDelete.name}` : ''"
            confirm-text="Hapus"
            :loading="deleting"
            @close="locationToDelete = null"
            @confirm="executeDeleteLocation"
        />
    </AuthenticatedLayout>
</template>
