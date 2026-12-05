<script setup>
import { Link } from '@inertiajs/vue3';
import EmptyState from '@/Components/EmptyState.vue';

defineProps({
    shipments: { type: Array, default: () => [] },
    isCustomer: Boolean,
    isAdmin: Boolean,
    isOperator: Boolean,
    isLoading: Boolean,
    sortBy: String,
    sortDirection: String,
    statusBadgeClass: { type: Function, required: true },
});

const emit = defineEmits(['toggleSort', 'openBol', 'delete', 'reset']);
</script>

<template>
    <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line overflow-hidden text-workspace-ink">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-muted font-medium">
                        <th @click="emit('toggleSort', 'shipment_number')" class="py-3 px-4 cursor-pointer hover:text-workspace-ink transition-colors">
                            <span class="inline-flex items-center gap-1">
                                No. Shipment
                                <i v-if="sortBy === 'shipment_number'" :class="sortDirection === 'asc' ? 'bi bi-arrow-up' : 'bi bi-arrow-down'"></i>
                            </span>
                        </th>
                        <th class="py-3 px-4">Carrier</th>
                        <th class="py-3 px-4">Rute</th>
                        <th v-if="!isCustomer" class="py-3 px-4">Customer</th>
                        <th @click="emit('toggleSort', 'current_status')" class="py-3 px-4 cursor-pointer hover:text-workspace-ink transition-colors">
                            <span class="inline-flex items-center gap-1">
                                Status
                                <i v-if="sortBy === 'current_status'" :class="sortDirection === 'asc' ? 'bi bi-arrow-up' : 'bi bi-arrow-down'"></i>
                            </span>
                        </th>
                        <th @click="emit('toggleSort', 'expected_arrival')" class="py-3 px-4 cursor-pointer hover:text-workspace-ink transition-colors">
                            <span class="inline-flex items-center gap-1">
                                ETA
                                <i v-if="sortBy === 'expected_arrival'" :class="sortDirection === 'asc' ? 'bi bi-arrow-up' : 'bi bi-arrow-down'"></i>
                            </span>
                        </th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody v-if="isLoading" class="divide-y divide-workspace-line" aria-busy="true">
                    <tr v-for="i in 5" :key="`skel-${i}`">
                        <td class="py-3.5 px-4"><div class="h-4 w-28 bg-workspace-hover rounded"></div></td>
                        <td class="py-3.5 px-4"><div class="h-4 w-24 bg-workspace-hover rounded"></div></td>
                        <td class="py-3.5 px-4"><div class="h-4 w-28 bg-workspace-hover rounded"></div></td>
                        <td v-if="!isCustomer" class="py-3.5 px-4"><div class="h-4 w-24 bg-workspace-hover rounded"></div></td>
                        <td class="py-3.5 px-4"><div class="h-5 w-20 bg-workspace-hover rounded"></div></td>
                        <td class="py-3.5 px-4"><div class="h-4 w-20 bg-workspace-hover rounded"></div></td>
                        <td class="py-3.5 px-4 text-right"><div class="h-6 w-14 bg-workspace-hover rounded ml-auto"></div></td>
                    </tr>
                </tbody>

                <tbody v-else class="divide-y divide-workspace-line">
                    <tr v-for="s in shipments" :key="s.id" class="hover:bg-workspace-subtle transition-colors">
                        <td class="py-3 px-4 font-mono">
                            <Link :href="`/shipments/${s.id}`" class="font-medium text-workspace-ink hover:text-workspace-ink transition-colors">
                                {{ s.shipment_number }}
                            </Link>
                            <div v-if="s.reference_number" class="text-[11px] text-workspace-muted">
                                {{ s.reference_number }}
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-workspace-ink">{{ s.carrier?.name || '-' }}</div>
                            <span class="text-[11px] font-mono text-workspace-muted">{{ s.carrier?.transport_mode }}</span>
                        </td>
                        <td class="py-3 px-4 font-mono">
                            <div class="text-workspace-ink">{{ s.origin_location?.code }} &rarr; {{ s.destination_location?.code }}</div>
                            <div class="text-[11px] font-sans text-workspace-muted">{{ s.origin_location?.city }} &rarr; {{ s.destination_location?.city }}</div>
                        </td>
                        <td v-if="!isCustomer" class="py-3 px-4">
                            <div class="text-workspace-ink">{{ s.customer?.name }}</div>
                            <div class="text-[11px] text-workspace-muted">{{ s.customer?.company_name || 'Individual' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <span :class="['px-2.5 py-0.5 rounded-md border font-mono text-[10px]', statusBadgeClass(s.current_status)]">
                                {{ s.current_status }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-mono tabular-nums">
                            <div class="text-workspace-ink">{{ new Date(s.actual_arrival || s.estimated_arrival || s.expected_arrival).toLocaleDateString('id-ID') }}</div>
                            <span v-if="s.is_delayed" class="text-[10px] text-workspace-ink">+{{ s.delay_duration_hours }}j Delay</span>
                            <span v-else class="text-[10px] text-workspace-ink">On-Time</span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button
                                    type="button"
                                    @click="emit('openBol', s)"
                                    class="px-2.5 py-1 text-xs border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink rounded-lg transition-colors cursor-pointer"
                                    title="e-B/L"
                                >
                                    <i class="bi bi-file-earmark-text"></i>
                                </button>
                                <Link :href="`/shipments/${s.id}`" class="px-2.5 py-1 text-xs border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink rounded-lg transition-colors">
                                    Detail
                                </Link>
                                <Link v-if="isAdmin || isOperator" :href="`/shipments/${s.id}/edit`" class="px-2.5 py-1 text-xs border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink rounded-lg transition-colors">
                                    Edit
                                </Link>
                                <button v-if="isAdmin" @click="emit('delete', s)" aria-label="Hapus Shipment" class="px-2 py-1 text-xs text-workspace-ink bg-workspace-greige hover:bg-workspace-greige border border-workspace-action/42 rounded-lg transition-colors cursor-pointer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!shipments.length">
                        <td :colspan="isCustomer ? 6 : 7" class="p-0">
                            <EmptyState
                                icon="bi-box-seam"
                                title="Tidak Ada Kargo Ditemukan"
                                description="Ubah kata kunci pencarian atau sesuaikan filter."
                            >
                                <template #action>
                                    <button type="button" @click="emit('reset')" class="px-4 py-1.5 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium rounded-xl transition-colors cursor-pointer">
                                        Reset Filter
                                    </button>
                                </template>
                            </EmptyState>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
