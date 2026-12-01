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
    if (r === 'admin') return 'bg-[#F43F5E]/15 text-[#F43F5E] border-[#F43F5E]/25';
    if (r === 'operator') return 'bg-amber-500/15 text-amber-300 border-amber-400/25';
    return 'bg-emerald-500/15 text-emerald-300 border-emerald-400/25';
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Users & RBAC" />

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-[#F0F5F7]">Pengguna &amp; Akses RBAC</h1>
                <p class="text-xs text-[#B8D0DE]/70 mt-1">Kelola akun administrator, operator, dan customer</p>
            </div>
            <Link href="/users/create" class="self-start sm:self-auto px-4 py-2 bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Pengguna</span>
            </Link>
        </div>

        <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-4 mb-5 text-[#F0F5F7] flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="bi bi-search absolute left-3 top-2.5 text-[#B8D0DE]/60 text-xs"></i>
                <input
                    v-model="search"
                    @keyup.enter="filter"
                    type="text"
                    placeholder="Cari nama, email, atau perusahaan"
                    class="w-full h-9 pl-8 pr-3 bg-white/[0.05] border border-white/10 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/45 focus:outline-none focus:border-[#F43F5E] transition-colors"
                />
            </div>
            <select v-model="role" @change="filter" class="h-9 px-3 bg-[#101820]/80 border border-white/10 rounded-xl text-xs text-[#F0F5F7] sm:w-48">
                <option value="">Semua Peran</option>
                <option value="admin">Administrator</option>
                <option value="operator">Logistics Operator</option>
                <option value="customer">Customer</option>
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
                            <th class="py-3 px-4">Nama</th>
                            <th class="py-3 px-4">Email</th>
                            <th class="py-3 px-4">Peran</th>
                            <th class="py-3 px-4">Perusahaan</th>
                            <th class="py-3 px-4">Shipments</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <tr v-for="user in users.data" :key="user.id" class="hover:bg-white/[0.03] transition-colors">
                            <td class="py-3 px-4 font-medium text-[#F0F5F7]">{{ user.name }}</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-[#B8D0DE]">{{ user.email }}</td>
                            <td class="py-3 px-4">
                                <span :class="['px-2.5 py-0.5 rounded-md border font-mono text-[10px] uppercase', roleBadge(user.role)]">
                                    {{ user.role }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="text-[#F0F5F7]">{{ user.company_name || '-' }}</div>
                                <div v-if="user.phone" class="text-[11px] font-mono text-[#B8D0DE]/65">{{ user.phone }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono tabular-nums text-[#F0F5F7]">{{ user.shipments_count }}</td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/users/${user.id}`" class="p-1.5 rounded-lg border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-[#F0F5F7] transition-colors" aria-label="Detail Pengguna">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link :href="`/users/${user.id}/edit`" class="p-1.5 rounded-lg border border-white/10 bg-white/[0.04] hover:bg-white/[0.09] text-[#F0F5F7] transition-colors" aria-label="Edit Pengguna">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button @click="userToDelete = user" class="p-1.5 rounded-lg border border-rose-400/25 bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 transition-colors cursor-pointer" aria-label="Hapus Pengguna">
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

            <div v-if="users.links?.length > 3" class="p-4 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#B8D0DE]">
                <div class="tabular-nums">{{ users.from || 0 }} - {{ users.to || 0 }} dari {{ users.total }} pengguna</div>
                <div class="flex gap-1 flex-wrap justify-center">
                    <Link
                        v-for="(link, i) in users.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition-colors', link.active ? 'bg-[#F43F5E] text-white border-[#F43F5E]' : 'border-white/10 bg-white/[0.04] hover:bg-white/[0.08] text-[#F0F5F7]', !link.url ? 'opacity-30 pointer-events-none' : '']"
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
