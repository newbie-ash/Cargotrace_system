<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    carriers: {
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
const mode = ref(props.filters.mode || '');

const filter = () => {
    router.get('/carriers', {
        search: search.value || undefined,
        mode: mode.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const carrierToDelete = ref(null);
const deleting = ref(false);

const deleteCarrier = (carrier) => {
    carrierToDelete.value = carrier;
};

const executeDeleteCarrier = () => {
    if (!carrierToDelete.value) return;
    deleting.value = true;
    router.delete(`/carriers/${carrierToDelete.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            carrierToDelete.value = null;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Master Data Carriers" />

        <!-- Header -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6 shadow-md text-[#012B23] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#012B23]">Daftar Carrier &amp; Armada Logistik</h1>
                <p class="text-xs font-semibold text-[#0A3D32] mt-0.5">Penyedia jasa transportasi kargo laut, udara, darat, dan multimodal.</p>
            </div>
            <Link v-if="isAdmin" href="/carriers/create" class="px-5 py-2.5 bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center gap-2 shadow-md shadow-[#BE2388]/25 cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Carrier</span>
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
                    placeholder="Cari kode atau nama carrier..."
                    class="w-full h-10 pl-9 pr-3 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] placeholder-[#0A3D32]/50 focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent transition shadow-2xs"
                />
            </div>
            <select v-model="mode" @change="filter" class="h-10 px-3 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent transition shadow-2xs sm:w-48">
                <option value="">Semua Moda</option>
                <option value="SEA">SEA (Laut)</option>
                <option value="AIR">AIR (Udara)</option>
                <option value="LAND">LAND (Darat)</option>
                <option value="MULTIMODAL">MULTIMODAL</option>
            </select>
            <button @click="filter" class="h-10 px-6 bg-[#012B23] hover:bg-[#0A3D32] rounded-full text-xs font-bold text-[#FAEFDB] transition cursor-pointer shadow-xs">
                Filter
            </button>
        </div>

        <!-- Carriers Table -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl overflow-hidden shadow-md text-[#012B23]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-white/70 border-b border-[#012B23]/15 text-[#012B23] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">Kode</th>
                            <th class="py-3.5 px-4">Nama Carrier</th>
                            <th class="py-3.5 px-4">Moda</th>
                            <th class="py-3.5 px-4">Kontak</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Shipments</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#012B23]/10">
                        <tr v-for="carrier in carriers.data" :key="carrier.id" class="hover:bg-white/50 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#BE2388]">{{ carrier.code }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#012B23]">{{ carrier.name }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-md bg-[#012B23] text-[#FAEFDB] font-mono text-[10px] font-bold">
                                    {{ carrier.transport_mode }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#012B23]">
                                <div>{{ carrier.contact_email || '-' }}</div>
                                <div class="text-[10px] text-[#0A3D32] font-mono font-semibold">{{ carrier.contact_phone || '' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span v-if="carrier.is_active" class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-900 border border-emerald-600/30 font-bold text-[10px]">
                                    Aktif
                                </span>
                                <span v-else class="px-2.5 py-0.5 rounded-full bg-white text-[#0A3D32] border border-[#012B23]/20 font-bold text-[10px]">
                                    Nonaktif
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#012B23]">{{ carrier.shipments_count }} items</td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/carriers/${carrier.id}`" class="p-1.5 rounded-lg border border-[#012B23]/20 bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] text-[#012B23] transition shadow-2xs" title="Detail" aria-label="Detail Carrier">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link v-if="isAdmin" :href="`/carriers/${carrier.id}/edit`" class="p-1.5 rounded-lg border border-[#012B23]/20 bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] text-[#012B23] transition shadow-2xs" title="Edit" aria-label="Edit Carrier">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button v-if="isAdmin" @click="deleteCarrier(carrier)" class="p-1.5 rounded-lg border border-rose-600/25 bg-rose-500/15 hover:bg-rose-500/25 text-rose-800 transition cursor-pointer shadow-2xs" title="Hapus" aria-label="Hapus Carrier">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!carriers.data?.length">
                            <td colspan="7" class="p-0">
                                <EmptyState
                                    icon="bi-truck"
                                    title="Tidak Ada Carrier Ditemukan"
                                    description="Tidak ada data carrier yang cocok dengan pencarian atau filter moda yang dipilih."
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="carriers.links?.length > 3" class="p-4 border-t border-[#012B23]/15 flex items-center justify-between text-xs text-[#0A3D32]">
                <div>Menampilkan <strong class="text-[#012B23]">{{ carriers.from || 0 }}</strong> - <strong class="text-[#012B23]">{{ carriers.to || 0 }}</strong> dari <strong class="text-[#012B23]">{{ carriers.total }}</strong> carrier</div>
                <div class="flex gap-1">
                    <Link
                        v-for="(link, i) in carriers.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#012B23] text-[#FAEFDB] font-bold border-[#012B23] shadow-xs' : 'border-[#012B23]/20 bg-white hover:bg-slate-50 text-[#012B23]', !link.url ? 'opacity-30 pointer-events-none' : '']"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <!-- Confirm Delete Carrier Modal -->
        <ConfirmDialog
            :show="!!carrierToDelete"
            title="Hapus Data Carrier?"
            message="Carrier beserta tarif dan relasi operasional terkait akan dihapus. Pastikan tidak ada kargo aktif yang tertaut."
            :item-name="carrierToDelete ? `${carrierToDelete.code} - ${carrierToDelete.name}` : ''"
            confirm-text="Ya, Hapus Carrier"
            :loading="deleting"
            @close="carrierToDelete = null"
            @confirm="executeDeleteCarrier"
        />
    </AuthenticatedLayout>
</template>
