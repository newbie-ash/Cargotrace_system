<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    stats: {
        type: Object,
        default: () => ({
            total_logs: 0,
            total_mutations_today: 0,
            unique_actors_count: 0,
            critical_exceptions_count: 0,
        }),
    },
});

const search = ref(props.filters.search || '');
const action = ref(props.filters.action || '');
const entity = ref(props.filters.entity || '');
const fromDate = ref(props.filters.from_date || '');
const toDate = ref(props.filters.to_date || '');

const selectedLog = ref(null);
const showDiffModal = ref(false);

const applyFilter = () => {
    router.get('/audit-logs', {
        search: search.value || undefined,
        action: action.value || undefined,
        entity: entity.value || undefined,
        from_date: fromDate.value || undefined,
        to_date: toDate.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const resetFilter = () => {
    search.value = '';
    action.value = '';
    entity.value = '';
    fromDate.value = '';
    toDate.value = '';
    router.get('/audit-logs', {}, {
        preserveState: true,
        replace: true,
    });
};

const openDiff = (log) => {
    selectedLog.value = log;
    showDiffModal.value = true;
};

const actionBadgeClass = (act) => {
    if (!act) return 'bg-slate-500/15 text-[#F0F5F7] border-[#B8D0DE]/25';
    if (act.includes('create') || act.includes('CREATED')) {
        return 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30';
    }
    if (act.includes('delete') || act.includes('DESTROY') || act.includes('CANCEL')) {
        return 'bg-rose-500/15 text-rose-300 border border-rose-500/30';
    }
    if (act.includes('transition') || act.includes('STATUS')) {
        return 'bg-[#101820] text-[#F0F5F7] border-[#B8D0DE]/20';
    }
    if (act.includes('exception') || act.includes('EXCEPTION')) {
        return 'bg-amber-500/15 text-amber-300 border border-amber-500/30';
    }
    return 'bg-[#354B60] text-[#F0F5F7] border-[#B8D0DE]/18';
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Audit Trail & Rekam Jejak Sistem" />

        <!-- Header Banner (Clean Minimalist Solid Warm Bone 30%) -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-5 sm:p-6 mb-5 shadow-xs text-[#F0F5F7] flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 mb-1">
                    <h1 class="text-xl sm:text-2xl font-black text-[#F0F5F7] tracking-tight">
                        Audit Trail &amp; Rekam Jejak Sistem
                    </h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#101820] text-[#F0F5F7] text-[10px] font-mono font-bold tracking-wider">
                        <i class="bi bi-shield-check text-emerald-400"></i>
                        <span>IMMUTABLE AUDIT LOG</span>
                    </span>
                </div>
                <p class="text-xs text-[#B8D0DE]">
                    Buku besar catatan mutasi data kargo, transisi status, perubahan hak akses RBAC, dan alamat IP aktor secara permanen.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="text-xs font-mono font-bold text-[#B8D0DE]">
                    Total Log: <strong class="text-[#F0F5F7]">{{ stats.total_logs }}</strong>
                </span>
            </div>
        </div>

        <!-- 4 KPI Metrics in Warm Bone Solid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-4 shadow-xs text-[#F0F5F7]">
                <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-2">
                    <span>Total Rekaman</span>
                    <div class="w-8 h-8 rounded-xl bg-[#354B60] text-[#F0F5F7] border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-journal-text"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-[#F0F5F7] font-mono">{{ stats.total_logs }}</div>
                <div class="text-[11px] text-[#B8D0DE] mt-0.5 font-medium">Rekam jejak mutasi</div>
            </div>

            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-4 shadow-xs text-[#F0F5F7]">
                <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-2">
                    <span>Mutasi Hari Ini</span>
                    <div class="w-8 h-8 rounded-xl bg-[#101820] text-emerald-400 border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-emerald-400 font-mono">{{ stats.total_mutations_today }}</div>
                <div class="text-[11px] text-[#B8D0DE] mt-0.5 font-medium">Aktivitas 24 jam terakhir</div>
            </div>

            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-4 shadow-xs text-[#F0F5F7]">
                <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-2">
                    <span>Aktor Pengguna</span>
                    <div class="w-8 h-8 rounded-xl bg-[#101820] text-[#F43F5E] border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-[#F0F5F7] font-mono">{{ stats.unique_actors_count }}</div>
                <div class="text-[11px] text-[#B8D0DE] mt-0.5 font-medium">Admin &amp; operator aktif</div>
            </div>

            <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-4 shadow-xs text-[#F0F5F7]">
                <div class="flex items-center justify-between text-[#B8D0DE] text-[11px] font-mono font-bold uppercase tracking-wider mb-2">
                    <span>Insiden &amp; Exception</span>
                    <div class="w-8 h-8 rounded-xl bg-[#101820] text-amber-400 border border-[#B8D0DE]/18 flex items-center justify-center text-xs shadow-2xs">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-amber-400 font-mono">{{ stats.critical_exceptions_count }}</div>
                <div class="text-[11px] text-[#B8D0DE] mt-0.5 font-medium">Audit resolusi operasional</div>
            </div>
        </div>

        <!-- Filter & Search Panel -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl p-4 mb-5 shadow-xs text-[#F0F5F7]">
            <form @submit.prevent="applyFilter" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs items-end">
                <div class="lg:col-span-2">
                    <label class="block font-bold text-[#F0F5F7] mb-1">Cari Aktor / IP / ID</label>
                    <div class="relative">
                        <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/50 text-xs"></i>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Nama, email, IP address, atau ID..."
                            class="w-full h-9 pl-8 pr-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-1 focus:ring-[#F43F5E] shadow-2xs"
                        />
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-[#F0F5F7] mb-1">Tipe Aksi</label>
                    <select v-model="action" class="w-full h-9 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] shadow-2xs">
                        <option value="">Semua Aksi</option>
                        <option value="create">Penciptaan (CREATE)</option>
                        <option value="transition">Transisi Status (TRANSITION)</option>
                        <option value="tracking">Checkpoint Tracking</option>
                        <option value="exception">Insiden &amp; Exception</option>
                        <option value="update">Pembaruan (UPDATE)</option>
                        <option value="delete">Penghapusan (DELETE)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-[#F0F5F7] mb-1">Entitas Target</label>
                    <select v-model="entity" class="w-full h-9 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] shadow-2xs">
                        <option value="">Semua Entitas</option>
                        <option value="Shipment">Shipment (Kargo)</option>
                        <option value="TrackingEvent">Tracking Event</option>
                        <option value="ShipmentException">Shipment Exception</option>
                        <option value="Carrier">Carrier (Armada)</option>
                        <option value="Location">Location (Hub/Port)</option>
                        <option value="User">User Account</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-[#F0F5F7] mb-1">Dari Tanggal</label>
                    <input v-model="fromDate" type="date" class="w-full h-9 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] shadow-2xs" />
                </div>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="flex-1 h-9 bg-[#101820] hover:bg-[#101820] text-[#F0F5F7] font-bold rounded-xl transition cursor-pointer shadow-xs inline-flex items-center justify-center gap-1.5"
                    >
                        <i class="bi bi-funnel"></i>
                        <span>Filter</span>
                    </button>
                    <button
                        type="button"
                        @click="resetFilter"
                        class="px-3 h-9 bg-[#101820] hover:bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] text-[#F0F5F7] font-semibold rounded-xl transition cursor-pointer shadow-2xs"
                        title="Reset Filter"
                    >
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Audit Logs Table -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-2xl shadow-xs overflow-hidden text-[#F0F5F7]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#354B60] border-b border-[#B8D0DE]/18 text-[#F0F5F7] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4">Waktu (WIB)</th>
                            <th class="py-3 px-4">Aktor / Pengguna</th>
                            <th class="py-3 px-4">Aksi Audit</th>
                            <th class="py-3 px-4">Entitas Target</th>
                            <th class="py-3 px-4">IP Address &amp; Klien</th>
                            <th class="py-3 px-4 text-right">Inspeksi Diff</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#B8D0DE]/15">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-[#101820]/50 transition">
                            <td class="py-3 px-4 font-mono text-[11px] text-[#B8D0DE] whitespace-nowrap">
                                <div class="font-bold text-[#F0F5F7]">{{ new Date(log.created_at).toLocaleDateString([], { day: '2-digit', month: 'short', year: 'numeric' }) }}</div>
                                <div class="text-[10px] text-[#B8D0DE]/70">{{ new Date(log.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }) }}</div>
                            </td>

                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-[#101820] text-[#F0F5F7] flex items-center justify-center font-mono font-bold text-xs shrink-0 shadow-2xs">
                                        {{ (log.user?.name || 'S').slice(0, 1).toUpperCase() }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-[#F0F5F7] leading-tight">{{ log.user?.name || 'System Engine' }}</div>
                                        <div class="text-[10px] font-mono text-[#B8D0DE] leading-tight">
                                            <span class="uppercase font-bold text-[#F43F5E]">{{ log.user?.role || 'AUTO' }}</span> &bull; {{ log.user?.email || 'internal@cargotrace' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                <span :class="['px-2.5 py-1 rounded-md text-[10px] font-mono font-bold border inline-block', actionBadgeClass(log.action)]">
                                    {{ log.action }}
                                </span>
                            </td>

                            <td class="py-3 px-4 font-mono text-[11px]">
                                <div class="font-bold text-[#F0F5F7]">
                                    {{ log.auditable_type ? log.auditable_type.split('\\').pop() : 'System' }}
                                </div>
                                <div class="text-[10px] text-[#B8D0DE]/70">
                                    ID: #{{ log.auditable_id || '-' }}
                                </div>
                            </td>

                            <td class="py-3 px-4 font-mono text-[11px] text-[#B8D0DE]">
                                <div class="font-bold text-[#F0F5F7]">{{ log.ip_address || '127.0.0.1' }}</div>
                                <div class="text-[10px] text-[#B8D0DE]/60 truncate max-w-[180px]" :title="log.user_agent">
                                    {{ log.user_agent || 'Standard Client' }}
                                </div>
                            </td>

                            <td class="py-3 px-4 text-right">
                                <button
                                    type="button"
                                    @click="openDiff(log)"
                                    class="px-3 py-1.5 rounded-xl bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] border border-[#B8D0DE]/18 text-[#F0F5F7] font-semibold text-xs transition cursor-pointer shadow-2xs inline-flex items-center gap-1.5"
                                >
                                    <i class="bi bi-braces"></i>
                                    <span>Diff JSON</span>
                                </button>
                            </td>
                        </tr>

                        <tr v-if="!logs.data?.length">
                            <td colspan="6" class="p-8 text-center">
                                <EmptyState
                                    icon="bi-shield-check"
                                    title="Tidak Ada Rekaman Audit"
                                    description="Belum ada catatan mutasi sistem yang cocok dengan kriteria filter saat ini."
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <div v-if="logs.links?.length > 3" class="p-4 border-t border-[#B8D0DE]/18 bg-[#101820]/40 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#B8D0DE]">
                <div>
                    Menampilkan <strong class="text-[#F0F5F7]">{{ logs.from || 0 }}</strong> - <strong class="text-[#F0F5F7]">{{ logs.to || 0 }}</strong> dari <strong class="text-[#F0F5F7]">{{ logs.total }}</strong> rekaman
                </div>
                <div class="flex gap-1 flex-wrap">
                    <template v-for="(link, i) in logs.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#F43F5E] text-[#F0F5F7] font-bold border-[#F43F5E] shadow-xs' : 'border-[#B8D0DE]/18 bg-[#101820] hover:bg-[#354B60] text-[#F0F5F7]']"
                            v-html="link.label"
                            preserve-state
                        />
                        <span v-else class="px-3 py-1 rounded-lg border border-transparent text-[#B8D0DE]/50 font-mono text-xs" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>

        <!-- JSON Diff Inspector Modal -->
        <Modal :show="showDiffModal" max-width="2xl" @close="showDiffModal = false">
            <div v-if="selectedLog" class="p-5 sm:p-6 bg-[#354B60] text-[#F0F5F7] rounded-3xl border border-[#B8D0DE]/18 shadow-xl">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-[#B8D0DE]/18">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span>
                        <h3 class="text-sm font-bold text-[#F0F5F7]">
                            Inspeksi Payload Audit: {{ selectedLog.action }}
                        </h3>
                    </div>
                    <button @click="showDiffModal = false" aria-label="Tutup Modal" class="text-[#F0F5F7]/70 hover:text-[#F0F5F7] cursor-pointer p-1">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="space-y-4 text-xs font-mono">
                    <!-- Meta Header -->
                    <div class="p-3 bg-[#354B60] rounded-xl border border-[#B8D0DE]/18 grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] shadow-2xs">
                        <div>
                            <span class="text-[9px] text-[#B8D0DE]/70 uppercase block font-bold">Log ID</span>
                            <strong class="text-[#F0F5F7]">#{{ selectedLog.id }}</strong>
                        </div>
                        <div>
                            <span class="text-[9px] text-[#B8D0DE]/70 uppercase block font-bold">Aktor</span>
                            <strong class="text-[#F0F5F7]">{{ selectedLog.user?.name || 'System' }}</strong>
                        </div>
                        <div>
                            <span class="text-[9px] text-[#B8D0DE]/70 uppercase block font-bold">Target</span>
                            <strong class="text-[#F0F5F7]">{{ selectedLog.auditable_type?.split('\\').pop() }} #{{ selectedLog.auditable_id }}</strong>
                        </div>
                        <div>
                            <span class="text-[9px] text-[#B8D0DE]/70 uppercase block font-bold">Waktu</span>
                            <strong class="text-[#F0F5F7]">{{ new Date(selectedLog.created_at).toLocaleTimeString() }}</strong>
                        </div>
                    </div>

                    <!-- Split Diff JSON -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Old Values -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5 text-[10px] font-bold uppercase tracking-wider text-rose-400">
                                <span>Nilai Sebelum (Old Payload)</span>
                                <span class="px-1.5 py-0.2 rounded bg-rose-500/15 border border-rose-500/30 text-rose-300">PRE-MUTATION</span>
                            </div>
                            <pre class="p-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[10px] text-[#F0F5F7] overflow-x-auto max-h-64 shadow-2xs">{{ selectedLog.old_values ? JSON.stringify(selectedLog.old_values, null, 2) : 'null (Penciptaan Data Baru)' }}</pre>
                        </div>

                        <!-- New Values -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-400">
                                <span>Nilai Sesudah (New Payload)</span>
                                <span class="px-1.5 py-0.2 rounded bg-emerald-500/15 border border-emerald-500/30 text-emerald-300">POST-MUTATION</span>
                            </div>
                            <pre class="p-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-[10px] text-[#F0F5F7] overflow-x-auto max-h-64 shadow-2xs">{{ selectedLog.new_values ? JSON.stringify(selectedLog.new_values, null, 2) : 'null (Data Dihapus)' }}</pre>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#B8D0DE]/18 flex justify-end">
                        <button
                            type="button"
                            @click="showDiffModal = false"
                            class="px-4 py-2 bg-[#101820] hover:bg-[#101820] text-[#F0F5F7] font-semibold rounded-xl transition cursor-pointer shadow-xs"
                        >
                            Tutup Inspeksi
                        </button>
                    </div>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
