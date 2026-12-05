<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const role = ref(props.filters.role || '');
const userToDelete = ref(null);
const deleting = ref(false);

const filter = () => {
    router.get('/users', {
        search: search.value || undefined,
        role: role.value || undefined,
    }, { preserveState: true, replace: true });
};

const executeDeleteUser = () => {
    if (!userToDelete.value) return;
    deleting.value = true;
    router.delete(`/users/${userToDelete.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            userToDelete.value = null;
        },
    });
};

const roleBadge = (r) => {
    if (r === 'admin') return 'bg-workspace-action/12 text-workspace-ink border-workspace-action/42';
    if (r === 'operator') return 'bg-workspace-hover text-workspace-ink border-workspace-taupe';
    return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Users & RBAC" />

        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 mb-5 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-workspace-ink">Pengguna &amp; Akses RBAC</h1>
                <p class="text-xs text-workspace-muted mt-1">Kelola akun administrator, operator, dan customer</p>
            </div>
            <Link href="/users/create" class="self-start sm:self-auto px-4 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Pengguna</span>
            </Link>
        </div>

        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-4 mb-5 text-workspace-ink flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="bi bi-search absolute left-3 top-2.5 text-workspace-muted text-xs"></i>
                <input
                    v-model="search"
                    @keyup.enter="filter"
                    type="text"
                    placeholder="Cari nama, email, atau perusahaan"
                    class="w-full h-9 pl-8 pr-3 bg-workspace-subtle border border-workspace-line rounded-xl text-xs text-workspace-ink placeholder-workspace-muted focus:outline-none focus:border-workspace-action transition-colors"
                />
            </div>
            <select v-model="role" @change="filter" class="h-9 px-3 bg-workspace-panel border border-workspace-line rounded-xl text-xs text-workspace-ink sm:w-48">
                <option value="">Semua Peran</option>
                <option value="admin">Administrator</option>
                <option value="operator">Logistics Operator</option>
                <option value="customer">Customer</option>
            </select>
            <button @click="filter" class="h-9 px-5 bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line rounded-xl text-xs font-medium text-workspace-ink transition-colors cursor-pointer">
                Filter
            </button>
        </div>

        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line overflow-hidden text-workspace-ink">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-workspace-subtle border-b border-workspace-line text-workspace-muted font-medium">
                            <th class="py-3 px-4">Nama</th>
                            <th class="py-3 px-4">Email</th>
                            <th class="py-3 px-4">Peran</th>
                            <th class="py-3 px-4">Perusahaan</th>
                            <th class="py-3 px-4">Shipments</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-workspace-line">
                        <tr v-for="user in users.data" :key="user.id" class="hover:bg-workspace-subtle transition-colors">
                            <td class="py-3 px-4 font-medium text-workspace-ink">{{ user.name }}</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-workspace-muted">{{ user.email }}</td>
                            <td class="py-3 px-4">
                                <span :class="['px-2.5 py-0.5 rounded-md border font-mono text-[10px] uppercase', roleBadge(user.role)]">
                                    {{ user.role }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="text-workspace-ink">{{ user.company_name || '-' }}</div>
                                <div v-if="user.phone" class="text-[11px] font-mono text-workspace-muted">{{ user.phone }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono tabular-nums text-workspace-ink">{{ user.shipments_count }}</td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/users/${user.id}`" class="p-1.5 rounded-lg border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink transition-colors" aria-label="Detail Pengguna">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link :href="`/users/${user.id}/edit`" class="p-1.5 rounded-lg border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink transition-colors" aria-label="Edit Pengguna">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button @click="userToDelete = user" class="p-1.5 rounded-lg border border-workspace-action/42 bg-workspace-greige hover:bg-workspace-greige text-workspace-ink transition-colors cursor-pointer" aria-label="Hapus Pengguna">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!users.data?.length">
                            <td colspan="6" class="p-0">
                                <EmptyState icon="bi-people" title="Tidak Ada Pengguna" description="Sesuaikan kata kunci pencarian atau peran." />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="users.links?.length > 3" class="p-4 border-t border-workspace-line flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-workspace-muted">
                <div class="tabular-nums">{{ users.from || 0 }} - {{ users.to || 0 }} dari {{ users.total }} pengguna</div>
                <div class="flex gap-1 flex-wrap justify-center">
                    <Link
                        v-for="(link, i) in users.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition-colors', link.active ? 'bg-workspace-action text-workspace-paper border-workspace-action' : 'border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink', !link.url ? 'opacity-30 pointer-events-none' : '']"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <ConfirmDialog
            :show="!!userToDelete"
            title="Hapus Akun Pengguna?"
            message="Akun ini tidak lagi dapat mengakses portal setelah dihapus."
            :item-name="userToDelete ? `${userToDelete.name} (${userToDelete.email})` : ''"
            confirm-text="Hapus"
            :loading="deleting"
            @close="userToDelete = null"
            @confirm="executeDeleteUser"
        />
    </AuthenticatedLayout>
</template>
