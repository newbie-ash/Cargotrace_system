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
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6 shadow-md text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#F0F5F7]">Daftar Hub &amp; Pelabuhan Global</h1>
                <p class="text-xs font-semibold text-[#B8D0DE] mt-0.5">Master data simpul rute logistik maritim, bandara, dan gudang distribusi.</p>
            </div>
            <Link v-if="isAdmin" href="/locations/create" class="px-5 py-2.5 bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center gap-2 shadow-md shadow-sm cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Lokasi</span>
            </Link>
        </div>

        <!-- Filter Bar -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl p-4 mb-5 sm:mb-6 shadow-xs text-[#F0F5F7] flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="bi bi-search absolute left-3.5 top-3 text-[#B8D0DE]/60"></i>
                <input
                    v-model="search"
                    @keyup.enter="filter"
                    type="text"
                    placeholder="Cari kode, nama, kota, atau negara..."
                    class="w-full h-10 pl-9 pr-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-2xs"
                />
            </div>
            <select v-model="type" @change="filter" class="h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-2xs sm:w-48">
                <option value="">Semua Fasilitas</option>
                <option value="PORT">PORT (Pelabuhan Laut)</option>
                <option value="AIRPORT">AIRPORT (Bandara Kargo)</option>
                <option value="WAREHOUSE">WAREHOUSE (Gudang)</option>
                <option value="HUB">HUB (Distribusi)</option>
            </select>
            <button @click="filter" class="h-10 px-6 bg-[#101820] hover:bg-[#101820] rounded-full text-xs font-bold text-[#F0F5F7] transition cursor-pointer shadow-xs">
                Filter
            </button>
        </div>

        <!-- Locations Table -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl sm:rounded-3xl overflow-hidden shadow-md text-[#F0F5F7]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#354B60] border-b border-[#B8D0DE]/18 text-[#F0F5F7] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">UN/LOCODE</th>
                            <th class="py-3.5 px-4">Fasilitas / Hub</th>
                            <th class="py-3.5 px-4">Kota &amp; Negara</th>
                            <th class="py-3.5 px-4">Tipe</th>
                            <th class="py-3.5 px-4">Koordinat GPS</th>
                            <th class="py-3.5 px-4">Shipments</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#B8D0DE]/15">
                        <tr v-for="location in locations.data" :key="location.id" class="hover:bg-[#101820]/50 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#F43F5E]">{{ location.code }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#F0F5F7]">{{ location.name }}</td>
                            <td class="py-3.5 px-4 text-[#F0F5F7]">
                                <div>{{ location.city }}</div>
                                <div class="text-[10px] font-semibold uppercase text-[#B8D0DE]">{{ location.country }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-md bg-[#101820] text-[#F0F5F7] font-mono text-[10px] font-bold">
                                    {{ location.type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[#B8D0DE] text-[11px] font-semibold">
                                {{ Number(location.latitude).toFixed(4) }}, {{ Number(location.longitude).toFixed(4) }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#F0F5F7]">
                                <span>{{ (location.origin_shipments_count || 0) + (location.destination_shipments_count || 0) }} rute</span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/locations/${location.id}`" class="p-1.5 rounded-lg border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] transition shadow-2xs" title="Detail" aria-label="Detail Lokasi">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link v-if="isAdmin" :href="`/locations/${location.id}/edit`" class="p-1.5 rounded-lg border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] transition shadow-2xs" title="Edit" aria-label="Edit Lokasi">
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
            <div v-if="locations.links?.length > 3" class="p-4 border-t border-[#B8D0DE]/20 flex items-center justify-between text-xs text-[#B8D0DE]">
                <div>Menampilkan <strong class="text-[#F0F5F7]">{{ locations.from || 0 }}</strong> - <strong class="text-[#F0F5F7]">{{ locations.to || 0 }}</strong> dari <strong class="text-[#F0F5F7]">{{ locations.total }}</strong> lokasi</div>
                <div class="flex gap-1">
                    <Link
                        v-for="(link, i) in locations.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#101820] text-[#B8D0DE] font-bold border-[#101820] shadow-sm' : 'border-[#B8D0DE]/20 bg-[#354B60] hover:bg-[#3E576F] text-[#F0F5F7]', !link.url ? 'opacity-30 pointer-events-none' : '']"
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