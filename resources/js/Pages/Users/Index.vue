<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref(props.filters.search || '');
const role = ref(props.filters.role || '');

const filter = () => {
    router.get('/users', {
        search: search.value || undefined,
        role: role.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const userToDelete = ref(null);
const deleting = ref(false);

const deleteUser = (user) => {
    userToDelete.value = user;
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
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Users & RBAC Management" />

        <!-- Header -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6 shadow-md text-[#012B23] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#012B23]">Manajemen Pengguna &amp; Akses RBAC</h1>
                <p class="text-xs font-semibold text-[#0A3D32] mt-0.5">Kelola akun administrator, operator logistik, dan customer terdaftar.</p>
            </div>
            <Link href="/users/create" class="px-5 py-2.5 bg-gradient-to-r from-[#BE2388] to-[#D42B8A] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center gap-2 shadow-md shadow-[#BE2388]/25 cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Pengguna</span>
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
                    placeholder="Cari nama, email, atau perusahaan..."
                    class="w-full h-10 pl-9 pr-3 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] placeholder-[#0A3D32]/50 focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent transition shadow-2xs"
                />
            </div>
            <select v-model="role" @change="filter" class="h-10 px-3 bg-white border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] focus:outline-none focus:ring-2 focus:ring-[#BE2388] focus:border-transparent transition shadow-2xs sm:w-48">
                <option value="">Semua Peran (Role)</option>
                <option value="admin">Administrator</option>
                <option value="operator">Logistics Operator</option>
                <option value="customer">Customer</option>
            </select>
            <button @click="filter" class="h-10 px-6 bg-[#012B23] hover:bg-[#0A3D32] rounded-full text-xs font-bold text-[#FAEFDB] transition cursor-pointer shadow-xs">
                Filter
            </button>
        </div>

        <!-- Users Table -->
        <div class="bg-[#FAEFDB] border border-white/80 rounded-2xl sm:rounded-3xl overflow-hidden shadow-md text-[#012B23]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-white/70 border-b border-[#012B23]/15 text-[#012B23] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">Nama Lengkap</th>
                            <th class="py-3.5 px-4">Email</th>
                            <th class="py-3.5 px-4">Peran (Role)</th>
                            <th class="py-3.5 px-4">Perusahaan / Telepon</th>
                            <th class="py-3.5 px-4">Shipments</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#012B23]/10">
                        <tr v-for="user in users.data" :key="user.id" class="hover:bg-white/50 transition">
                            <td class="py-3.5 px-4 font-bold text-[#012B23]">{{ user.name }}</td>
                            <td class="py-3.5 px-4 font-mono text-[#0A3D32] text-[11px] font-semibold">{{ user.email }}</td>
                            <td class="py-3.5 px-4">
                                <span v-if="user.role === 'admin'" class="px-2.5 py-0.5 rounded-md bg-[#012B23] text-[#FAEFDB] font-mono font-bold text-[10px] uppercase">
                                    Admin
                                </span>
                                <span v-else-if="user.role === 'operator'" class="px-2.5 py-0.5 rounded-md bg-amber-500/15 text-amber-900 border border-amber-600/25 font-mono font-bold text-[10px] uppercase">
                                    Operator
                                </span>
                                <span v-else class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-900 border border-emerald-600/30 font-mono font-bold text-[10px] uppercase">
                                    Customer
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#012B23]">
                                <div>{{ user.company_name || '-' }}</div>
                                <div class="text-[10px] text-[#0A3D32] font-mono">{{ user.phone || '' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#012B23]">{{ user.shipments_count }} items</td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/users/${user.id}`" class="p-1.5 rounded-lg border border-[#012B23]/20 bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] text-[#012B23] transition shadow-2xs" title="Detail" aria-label="Detail Pengguna">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link :href="`/users/${user.id}/edit`" class="p-1.5 rounded-lg border border-[#012B23]/20 bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] text-[#012B23] transition shadow-2xs" title="Edit" aria-label="Edit Pengguna">
                                        <i class="bi bi-pencil"></i>
                                    </Link>
                                    <button @click="deleteUser(user)" class="p-1.5 rounded-lg border border-rose-600/25 bg-rose-500/15 hover:bg-rose-500/25 text-rose-800 transition cursor-pointer shadow-2xs" title="Hapus" aria-label="Hapus Pengguna">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!users.data?.length">
                            <td colspan="6" class="p-0">
                                <EmptyState
                                    icon="bi-people"
                                    title="Tidak Ada Pengguna Ditemukan"
                                    description="Tidak ada akun administrator, operator, atau customer yang sesuai pencarian."
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="users.links?.length > 3" class="p-4 border-t border-[#265D7A]/15 flex items-center justify-between text-xs text-[#265D7A]">
                <div>Menampilkan <strong class="text-[#13293D]">{{ users.from || 0 }}</strong> - <strong class="text-[#13293D]">{{ users.to || 0 }}</strong> dari <strong class="text-[#13293D]">{{ users.total }}</strong> pengguna</div>
                <div class="flex gap-1">
                    <Link
                        v-for="(link, i) in users.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#13293D] text-[#A7E4DB] font-bold border-[#13293D] shadow-sm' : 'border-[#265D7A]/20 bg-white/80 hover:bg-white text-[#13293D]', !link.url ? 'opacity-30 pointer-events-none' : '']"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>

        <!-- Confirm Delete User Modal -->
        <ConfirmDialog
            :show="!!userToDelete"
            title="Hapus Akun Pengguna?"
            message="Akun ini tidak lagi dapat mengakses portal Delixie setelah dihapus."
            :item-name="userToDelete ? `${userToDelete.name} (${userToDelete.email})` : ''"
            confirm-text="Ya, Hapus Akun"
            :loading="deleting"
            @close="userToDelete = null"
            @confirm="executeDeleteUser"
        />
    </AuthenticatedLayout>
</template>