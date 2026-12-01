<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    carriers: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const search = ref(props.filters.search || '');
const mode = ref(props.filters.mode || '');
const carrierToDelete = ref(null);
const deleting = ref(false);

const filter = () => {
    router.get('/carriers', {
        search: search.value || undefined,
        mode: mode.value || undefined,
    }, { preserveState: true, replace: true });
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

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#F0F5F7]">Carrier &amp; Armada</h1>
                <p class="text-xs text-[#B8D0DE]/70 mt-1">Operator pelayaran, udara, darat, dan multimoda</p>
            </div>
            <Link v-if="isAdmin" href="/carriers/create" class="self-start sm:self-auto px-4 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Carrier</span>
            </Link>
        </div>

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-4 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs"></i>
                <input
                    v-model="search"
                    @keyup.enter="filter"
                    type="text"
                    placeholder="Cari kode atau nama carrier"
                    class="w-full h-9 pl-8 pr-3 bg-white/[0.05] border border-white/10 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/45 focus:outline-none focus:border-[#F43F5E] transition-colors"
                />
            </div>
            <select v-model="mode" @change="filter" class="h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7] sm:w-48">
                <option value="">Semua Moda</option>
                <option value="SEA">SEA (Laut)</option>
                <option value="AIR">AIR (Udara)</option>
                <option value="LAND">LAND (Darat)</option>
                <option value="MULTIMODAL">MULTIMODAL</option>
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
                            <th class="py-3 px-4">Kode</th>
                            <th class="py-3 px-4">Nama Carrier</th>
                            <th class="py-3 px-4">Moda</th>
                            <th class="py-3 px-4">Kontak</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Shipments</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <tr v-for="carrier in carriers.data" :key="carrier.id" class="hover:bg-white/[0.03] transition-colors">
                            <td class="py-3 px-4 font-mono font-medium text-[#F43F5E]">{{ carrier.code }}</td>
                            <td class="py-3 px-4 font-medium text-[#F0F5F7]">{{ carrier.name }}</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-[#B8D0DE]">{{ carrier.transport_mode }}</td>
                            <td class="py-3 px-4 text-[#B8D0DE]/80">
                                <div>{{ carrier.contact_email || '-' }}</div>
                                <div v-if="carrier.contact_phone" class="text-[11px] font-mono text-[#B8D0DE]/60">{{ carrier.contact_phone }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span v-if="carrier.is_active" class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 border border-emerald-400/25 text-[11px]">Aktif</span>
                                <span v-else class="px-2.5 py-0.5 rounded-md bg-white/[0.06] text-[#B8D0DE]/70 border border-white/10 text-[11px]">Nonaktif</span>
                            </td>
                            <td class="py-3 px-4 font-mono tabular-nums text-[#F0F5F7]">{{ carrier.shipments_count }}</td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/carriers/${carrier.id}`" class="p-1.5 rounded-lg border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-[#F0F5F7] transition-colors" aria-label="Detail Carrier">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link v-if="isAdmin" :href="`/carriers/${carrier.id}/edit`" class="p-1.5 rounded-lg border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-[#F0F5F7] transition-colors" aria-label="Edit Carrier">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button v-if="isAdmin" @click="carrierToDelete = carrier" class="p-1.5 rounded-lg border border-rose-400/25 bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 transition-colors cursor-pointer" aria-label="Hapus Carrier">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!carriers.data?.length">
                            <td colspan="7" class="p-0">
                                <EmptyState icon="bi-truck" title="Tidak Ada Carrier" description="Sesuaikan pencarian atau filter moda." />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="carriers.links?.length > 3" class="p-4 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#B8D0DE]">
                <div class="tabular-nums">{{ carriers.from || 0 }} - {{ carriers.to || 0 }} dari {{ carriers.total }} carrier</div>
                <div class="flex gap-1 flex-wrap justify-center">
                    <Link
                        v-for="(link, i) in carriers.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition-colors', link.active ? 'bg-[#F43F5E] text-white border-[#F43F5E]' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08] text-[#F0F5F7]', !link.url ? 'opacity-30 pointer-events-none' : '']"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="!!carrierToDelete"
            title="Hapus Data Carrier?"
            message="Carrier beserta tarif dan relasi operasional terkait akan dihapus."
            :item-name="carrierToDelete ? `${carrierToDelete.code} - ${carrierToDelete.name}` : ''"
            confirm-text="Hapus"
            :loading="deleting"
            @close="carrierToDelete = null"
            @confirm="executeDeleteCarrier"
        />
    </AuthenticatedLayout>
</template>
