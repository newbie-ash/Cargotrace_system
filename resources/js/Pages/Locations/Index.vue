<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    locations: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const search = ref(props.filters.search || '');
const type = ref(props.filters.type || '');

const filter = () => {
    router.get('/locations', {
        search: search.value || undefined,
        type: type.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const locationToDelete = ref(null);
const deleting = ref(false);

const deleteLocation = (location) => {
    locationToDelete.value = location;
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

        <!-- Header -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6 shadow-md text-[#012B23] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#012B23]">Daftar Hub &amp; Pelabuhan Global</h1>
                <p class="text-xs font-semibold text-[#0A3D32] mt-0.5">Master data simpul rute logistik maritim, bandara, dan gudang distribusi.</p>
            </div>
            <Link v-if="isAdmin" href="/locations/create" class="px-5 py-2.5 bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center gap-2 shadow-md shadow-[#BE2388]/25 cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Lokasi</span>
            </Link>
        </div>

        <!-- Filter Bar -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl p-4 mb-5 sm:mb-6 shadow-xs text-[#012B23] flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="bi bi-search absolute left-3.5 top-3 text-[#0A3D32]/60"></i>
                <input
                    v-model="search"
                    @keyup.enter="filter"
                    type="text"
                    placeholder="Cari kode, nama, kota, atau negara..."
                    class="w-full h-10 pl-9 pr-3 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] placeholder-[#0A3D32]/50 focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent transition shadow-2xs"
                />
            </div>
            <select v-model="type" @change="filter" class="h-10 px-3 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent transition shadow-2xs sm:w-48">
                <option value="">Semua Fasilitas</option>
                <option value="PORT">PORT (Pelabuhan Laut)</option>
                <option value="AIRPORT">AIRPORT (Bandara Kargo)</option>
                <option value="WAREHOUSE">WAREHOUSE (Gudang)</option>
                <option value="HUB">HUB (Distribusi)</option>
            </select>
            <button @click="filter" class="h-10 px-6 bg-[#012B23] hover:bg-[#0A3D32] rounded-full text-xs font-bold text-[#FAEFDB] transition cursor-pointer shadow-xs">
                Filter
            </button>
        </div>

        <!-- Locations Table -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl overflow-hidden shadow-md text-[#012B23]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-white/70 border-b border-[#012B23]/15 text-[#012B23] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">UN/LOCODE</th>
                            <th class="py-3.5 px-4">Fasilitas / Hub</th>
                            <th class="py-3.5 px-4">Kota &amp; Negara</th>
                            <th class="py-3.5 px-4">Tipe</th>
                            <th class="py-3.5 px-4">Koordinat GPS</th>
                            <th class="py-3.5 px-4">Shipments</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#012B23]/10">
                        <tr v-for="location in locations.data" :key="location.id" class="hover:bg-white/50 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#BE2388]">{{ location.code }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#012B23]">{{ location.name }}</td>
                            <td class="py-3.5 px-4 text-[#012B23]">
                                <div>{{ location.city }}</div>
                                <div class="text-[10px] font-semibold uppercase text-[#0A3D32]">{{ location.country }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-md bg-[#012B23] text-[#FAEFDB] font-mono text-[10px] font-bold">
                                    {{ location.type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[#0A3D32] text-[11px] font-semibold">
                                {{ Number(location.latitude).toFixed(4) }}, {{ Number(location.longitude).toFixed(4) }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#012B23]">
                                <span>{{ (location.origin_shipments_count || 0) + (location.destination_shipments_count || 0) }} rute</span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/locations/${location.id}`" class="p-1.5 rounded-lg border border-[#012B23]/20 bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] text-[#012B23] transition shadow-2xs" title="Detail" aria-label="Detail Lokasi">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link v-if="isAdmin" :href="`/locations/${location.id}/edit`" class="p-1.5 rounded-lg border border-[#012B23]/20 bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] text-[#012B23] transition shadow-2xs" title="Edit" aria-label="Edit Lokasi">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button v-if="isAdmin" @click="deleteLocation(location)" class="p-1.5 rounded-lg border border-rose-600/25 bg-rose-500/15 hover:bg-rose-500/25 text-rose-800 transition cursor-pointer shadow-2xs" title="Hapus" aria-label="Hapus Lokasi">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!locations.data?.length">
                            <td colspan="7" class="p-0">
                                <EmptyState
                                    icon="bi-geo-alt"
                                    title="Tidak Ada Lokasi / Hub Ditemukan"
                                    description="Tidak ada fasilitas pelabuhan atau bandara yang cocok dengan parameter filter."
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="locations.links?.length > 3" class="p-4 border-t border-[#265D7A]/15 flex items-center justify-between text-xs text-[#265D7A]">
                <div>Menampilkan <strong class="text-[#13293D]">{{ locations.from || 0 }}</strong> - <strong class="text-[#13293D]">{{ locations.to || 0 }}</strong> dari <strong class="text-[#13293D]">{{ locations.total }}</strong> lokasi</div>
                <div class="flex gap-1">
                    <Link
                        v-for="(link, i) in locations.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#13293D] text-[#A7E4DB] font-bold border-[#13293D] shadow-sm' : 'border-[#265D7A]/20 bg-white/80 hover:bg-white text-[#13293D]', !link.url ? 'opacity-30 pointer-events-none' : '']"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <!-- Confirm Delete Location Modal -->
        <ConfirmDialog
            :show="!!locationToDelete"
            title="Hapus Data Lokasi / Hub?"
            message="Simpul pelabuhan atau bandara ini akan dihapus dari master data global."
            :item-name="locationToDelete ? `${locationToDelete.code} - ${locationToDelete.name}` : ''"
            confirm-text="Ya, Hapus Lokasi"
            :loading="deleting"
            @close="locationToDelete = null"
            @confirm="executeDeleteLocation"
        />
    </AuthenticatedLayout>
</template>