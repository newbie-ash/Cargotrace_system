<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AuditStatsGrid from '@/Components/AuditLogs/AuditStatsGrid.vue';
import AuditDiffModal from '@/Components/AuditLogs/AuditDiffModal.vue';

const props = defineProps({
    logs: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    stats: {
        type: Object,
        default: () => ({ total_logs: 0, total_mutations_today: 0, unique_actors_count: 0, critical_exceptions_count: 0 }),
    },
});

const search = ref(props.filters.search || '');
const action = ref(props.filters.action || '');
const entity = ref(props.filters.entity || '');
const fromDate = ref(props.filters.from_date || '');
const selectedLog = ref(null);
const showDiffModal = ref(false);

const applyFilter = () => {
    router.get('/audit-logs', {
        search: search.value || undefined,
        action: action.value || undefined,
        entity: entity.value || undefined,
        from_date: fromDate.value || undefined,
    }, { preserveState: true, replace: true });
};

const resetFilter = () => {
    search.value = '';
    action.value = '';
    entity.value = '';
    fromDate.value = '';
    router.get('/audit-logs', {}, { preserveState: true, replace: true });
};

const actionBadgeClass = (act) => {
    if (!act) return 'bg-workspace-subtle text-workspace-muted border-workspace-line';
    if (act.includes('create') || act.includes('CREATED')) return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
    if (act.includes('delete') || act.includes('DESTROY') || act.includes('CANCEL')) return 'bg-workspace-greige text-workspace-ink border-workspace-action/42';
    if (act.includes('exception') || act.includes('EXCEPTION')) return 'bg-workspace-hover text-workspace-ink border-workspace-taupe';
    return 'bg-workspace-subtle text-workspace-muted border-workspace-line';
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Audit Trail" />

        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 mb-5 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-workspace-ink">Audit Trail Sistem</h1>
                <p class="text-xs text-workspace-muted mt-1">Catatan mutasi data kargo, transisi status, dan akses pengguna</p>
            </div>
            <span class="text-xs font-mono text-workspace-muted tabular-nums">{{ stats.total_logs }} log</span>
        </div>

        <AuditStatsGrid :stats="stats" />

        <!-- Filter Panel -->
        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-4 mb-5 text-workspace-ink">
            <form @submit.prevent="applyFilter" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs items-end">
                <div class="lg:col-span-2">
                    <label class="block text-workspace-muted font-medium mb-1">Cari Aktor / IP / ID</label>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Nama, email, atau IP"
                        class="w-full h-9 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink placeholder-workspace-muted focus:outline-none focus:border-workspace-action"
                    />
                </div>

                <div>
                    <label class="block text-workspace-muted font-medium mb-1">Aksi</label>
                    <select v-model="action" class="w-full h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                        <option value="">Semua Aksi</option>
                        <option value="create">CREATE</option>
                        <option value="transition">TRANSITION</option>
                        <option value="tracking">Tracking</option>
                        <option value="exception">Exception</option>
                        <option value="update">UPDATE</option>
                        <option value="delete">DELETE</option>
                    </select>
                </div>

                <div>
                    <label class="block text-workspace-muted font-medium mb-1">Entitas</label>
                    <select v-model="entity" class="w-full h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-workspace-ink">
                        <option value="">Semua Entitas</option>
                        <option value="Shipment">Shipment</option>
                        <option value="TrackingEvent">TrackingEvent</option>
                        <option value="ShipmentException">ShipmentException</option>
                        <option value="Carrier">Carrier</option>
                        <option value="Location">Location</option>
                        <option value="User">User</option>
                    </select>
                </div>

                <div>
                    <label class="block text-workspace-muted font-medium mb-1">Dari Tanggal</label>
                    <input v-model="fromDate" type="date" class="w-full h-9 px-3 bg-workspace-subtle border border-workspace-line rounded-xl text-workspace-ink" />
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 h-9 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper font-medium rounded-xl transition-colors cursor-pointer">
                        Filter
                    </button>
                    <button type="button" @click="resetFilter" class="px-3 h-9 bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line text-workspace-muted rounded-xl transition-colors cursor-pointer" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Audit Logs Table -->
        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line overflow-hidden text-workspace-ink">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-muted font-medium">
                            <th class="py-3 px-4">Waktu</th>
                            <th class="py-3 px-4">Aktor</th>
                            <th class="py-3 px-4">Aksi</th>
                            <th class="py-3 px-4">Target</th>
                            <th class="py-3 px-4">IP</th>
                            <th class="py-3 px-4 text-right">Payload</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-workspace-line">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-workspace-subtle transition-colors">
                            <td class="py-3 px-4 font-mono text-[11px] text-workspace-muted whitespace-nowrap tabular-nums">
                                <div class="text-workspace-ink">{{ new Date(log.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }}</div>
                                <div class="text-workspace-muted">{{ new Date(log.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-workspace-ink">{{ log.user?.name || 'System' }}</div>
                                <div class="text-[11px] font-mono text-workspace-muted">{{ log.user?.role || 'auto' }} &middot; {{ log.user?.email || 'internal' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span :class="['px-2.5 py-0.5 rounded-md text-[10px] font-mono border inline-block', actionBadgeClass(log.action)]">
                                    {{ log.action }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px]">
                                <span class="text-workspace-ink">{{ log.auditable_type ? log.auditable_type.split('\\').pop() : 'System' }}</span>
                                <span class="text-workspace-muted ml-1">#{{ log.auditable_id || '-' }}</span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-workspace-muted">{{ log.ip_address || '127.0.0.1' }}</td>
                            <td class="py-3 px-4 text-right">
                                <button
                                    type="button"
                                    @click="selectedLog = log; showDiffModal = true"
                                    class="px-3 py-1.5 rounded-xl bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line text-workspace-ink text-xs transition-colors cursor-pointer"
                                >
                                    Diff JSON
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!logs.data?.length">
                            <td colspan="6" class="p-8 text-center">
                                <EmptyState icon="bi-shield-check" title="Tidak Ada Rekaman Audit" description="Belum ada mutasi sistem yang sesuai filter." />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="logs.links?.length > 3" class="p-4 border-t border-workspace-line flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-workspace-muted">
                <div class="tabular-nums">{{ logs.from || 0 }} - {{ logs.to || 0 }} dari {{ logs.total }} rekaman</div>
                <div class="flex gap-1 flex-wrap justify-center">
                    <template v-for="(link, i) in logs.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            :class="['px-3 py-1 rounded-lg border font-mono text-xs transition-colors', link.active ? 'bg-workspace-action text-workspace-paper border-workspace-action' : 'border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink']"
                            v-html="link.label"
                            preserve-state
                        />
                        <span v-else class="px-3 py-1 rounded-lg text-workspace-muted font-mono text-xs" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>

        <AuditDiffModal :show="showDiffModal" :selected-log="selectedLog" @close="showDiffModal = false" />
    </AuthenticatedLayout>
</template>
