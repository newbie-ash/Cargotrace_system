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
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6 shadow-md text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#F0F5F7]">Daftar Carrier &amp; Armada Logistik</h1>
                <p class="text-xs font-semibold text-[#B8D0DE] mt-0.5">Penyedia jasa transportasi kargo laut, udara, darat, dan multimodal.</p>
            </div>
            <Link v-if="isAdmin" href="/carriers/create" class="px-5 py-2.5 bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center gap-2 shadow-md shadow-sm cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Carrier</span>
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
                    placeholder="Cari kode atau nama carrier..."
                    class="w-full h-10 pl-9 pr-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-2xs"
                />
            </div>
            <select v-model="mode" @change="filter" class="h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-2xs sm:w-48">
                <option value="">Semua Moda</option>
                <option value="SEA">SEA (Laut)</option>
                <option value="AIR">AIR (Udara)</option>
                <option value="LAND">LAND (Darat)</option>
                <option value="MULTIMODAL">MULTIMODAL</option>
            </select>
            <button @click="filter" class="h-10 px-6 bg-[#101820] hover:bg-[#101820] rounded-full text-xs font-bold text-[#F0F5F7] transition cursor-pointer shadow-xs">
                Filter
            </button>
        </div>

        <!-- Carriers Table -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl sm:rounded-3xl overflow-hidden shadow-md text-[#F0F5F7]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#354B60] border-b border-[#B8D0DE]/18 text-[#F0F5F7] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">Kode</th>
                            <th class="py-3.5 px-4">Nama Carrier</th>
                            <th class="py-3.5 px-4">Moda</th>
                            <th class="py-3.5 px-4">Kontak</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Shipments</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#B8D0DE]/15">
                        <tr v-for="carrier in carriers.data" :key="carrier.id" class="hover:bg-[#101820]/50 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#F43F5E]">{{ carrier.code }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#F0F5F7]">{{ carrier.name }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-md bg-[#101820] text-[#F0F5F7] font-mono text-[10px] font-bold">
                                    {{ carrier.transport_mode }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#F0F5F7]">
                                <div>{{ carrier.contact_email || '-' }}</div>
                                <div class="text-[10px] text-[#B8D0DE] font-mono font-semibold">{{ carrier.contact_phone || '' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span v-if="carrier.is_active" class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-600/30 font-bold text-[10px]">
                                    Aktif
                                </span>
                                <span v-else class="px-2.5 py-0.5 rounded-full bg-[#354B60] text-[#B8D0DE] border border-[#B8D0DE]/18 font-bold text-[10px]">
                                    Nonaktif
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#F0F5F7]">{{ carrier.shipments_count }} items</td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/carriers/${carrier.id}`" class="p-1.5 rounded-lg border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] transition shadow-2xs" title="Detail" aria-label="Detail Carrier">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link v-if="isAdmin" :href="`/carriers/${carrier.id}/edit`" class="p-1.5 rounded-lg border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] transition shadow-2xs" title="Edit" aria-label="Edit Carrier">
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
            <div v-if="carriers.links?.length > 3" class="p-4 border-t border-[#B8D0DE]/18 flex items-center justify-between text-xs text-[#B8D0DE]">
                <div>Menampilkan <strong class="text-[#F0F5F7]">{{ carriers.from || 0 }}</strong> - <strong class="text-[#F0F5F7]">{{ carriers.to || 0 }}</strong> dari <strong class="text-[#F0F5F7]">{{ carriers.total }}</strong> carrier</div>
                <div class="flex gap-1">
                    <Link
                        v-for="(link, i) in carriers.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#101820] text-[#F0F5F7] font-bold border-[#B8D0DE]/20 shadow-xs' : 'border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50/40 text-[#F0F5F7]', !link.url ? 'opacity-30 pointer-events-none' : '']"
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
