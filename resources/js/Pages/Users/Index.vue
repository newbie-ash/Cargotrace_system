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
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6 shadow-md text-[#F0F5F7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#F0F5F7]">Manajemen Pengguna &amp; Akses RBAC</h1>
                <p class="text-xs font-semibold text-[#B8D0DE] mt-0.5">Kelola akun administrator, operator logistik, dan customer terdaftar.</p>
            </div>
            <Link href="/users/create" class="px-5 py-2.5 bg-[#F43F5E] hover:bg-[#E11D48] hover:brightness-110 text-white text-xs font-bold rounded-full transition inline-flex items-center gap-2 shadow-md shadow-sm cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Pengguna</span>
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
                    placeholder="Cari nama, email, atau perusahaan..."
                    class="w-full h-10 pl-9 pr-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-2xs"
                />
            </div>
            <select v-model="role" @change="filter" class="h-10 px-3 bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg text-[#F0F5F7] rounded-xl text-xs text-[#F0F5F7] focus:outline-none focus:ring-2 focus:ring-[#F43F5E] focus:border-transparent transition shadow-2xs sm:w-48">
                <option value="">Semua Peran (Role)</option>
                <option value="admin">Administrator</option>
                <option value="operator">Logistics Operator</option>
                <option value="customer">Customer</option>
            </select>
            <button @click="filter" class="h-10 px-6 bg-[#101820] hover:bg-[#101820] rounded-full text-xs font-bold text-[#F0F5F7] transition cursor-pointer shadow-xs">
                Filter
            </button>
        </div>

        <!-- Users Table -->
        <div class="bg-[#101820]/65 backdrop-blur-[12px] border border-[#B8D0DE]/15 shadow-lg rounded-2xl sm:rounded-3xl overflow-hidden shadow-md text-[#F0F5F7]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#354B60] border-b border-[#B8D0DE]/18 text-[#F0F5F7] font-mono font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3.5 px-4">Nama Lengkap</th>
                            <th class="py-3.5 px-4">Email</th>
                            <th class="py-3.5 px-4">Peran (Role)</th>
                            <th class="py-3.5 px-4">Perusahaan / Telepon</th>
                            <th class="py-3.5 px-4">Shipments</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#B8D0DE]/15">
                        <tr v-for="user in users.data" :key="user.id" class="hover:bg-[#101820]/50 transition">
                            <td class="py-3.5 px-4 font-bold text-[#F0F5F7]">{{ user.name }}</td>
                            <td class="py-3.5 px-4 font-mono text-[#B8D0DE] text-[11px] font-semibold">{{ user.email }}</td>
                            <td class="py-3.5 px-4">
                                <span v-if="user.role === 'admin'" class="px-2.5 py-0.5 rounded-md bg-[#101820] text-[#F0F5F7] font-mono font-bold text-[10px] uppercase">
                                    Admin
                                </span>
                                <span v-else-if="user.role === 'operator'" class="px-2.5 py-0.5 rounded-md bg-amber-500/15 text-amber-400 border border-amber-600/25 font-mono font-bold text-[10px] uppercase">
                                    Operator
                                </span>
                                <span v-else class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-400 border border-emerald-600/30 font-mono font-bold text-[10px] uppercase">
                                    Customer
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#F0F5F7]">
                                <div>{{ user.company_name || '-' }}</div>
                                <div class="text-[10px] text-[#B8D0DE] font-mono">{{ user.phone || '' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-[#F0F5F7]">{{ user.shipments_count }} items</td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link :href="`/users/${user.id}`" class="p-1.5 rounded-lg border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] transition shadow-2xs" title="Detail" aria-label="Detail Pengguna">
                                        <i class="bi bi-eye"></i>
                                    </Link>
                                    <Link :href="`/users/${user.id}/edit`" class="p-1.5 rounded-lg border border-[#B8D0DE]/18 bg-[#101820]/70 hover:bg-[#354B60]/50 hover:text-[#F0F5F7] text-[#F0F5F7] transition shadow-2xs" title="Edit" aria-label="Edit Pengguna">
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
            <div v-if="users.links?.length > 3" class="p-4 border-t border-[#B8D0DE]/20 flex items-center justify-between text-xs text-[#B8D0DE]">
                <div>Menampilkan <strong class="text-[#F0F5F7]">{{ users.from || 0 }}</strong> - <strong class="text-[#F0F5F7]">{{ users.to || 0 }}</strong> dari <strong class="text-[#F0F5F7]">{{ users.total }}</strong> pengguna</div>
                <div class="flex gap-1">
                    <Link
                        v-for="(link, i) in users.links"
                        :key="i"
                        :href="link.url || '#'"
                        :class="['px-3 py-1 rounded-lg border font-mono text-xs transition', link.active ? 'bg-[#101820] text-[#B8D0DE] font-bold border-[#101820] shadow-sm' : 'border-[#B8D0DE]/20 bg-[#354B60] hover:bg-[#3E576F] text-[#F0F5F7]', !link.url ? 'opacity-30 pointer-events-none' : '']"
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