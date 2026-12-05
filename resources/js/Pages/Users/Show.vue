<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    user: { type: Object, required: true },
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`User ${user.name}`" />

        <div class="max-w-2xl mx-auto space-y-5">
            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-semibold tracking-tight">{{ user.name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-lg font-mono text-xs border border-workspace-line bg-workspace-subtle text-workspace-muted uppercase">
                            {{ user.role }}
                        </span>
                    </div>
                    <p class="text-xs text-workspace-muted mt-0.5 font-mono">{{ user.email }}</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/users" class="px-3.5 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link :href="`/users/${user.id}/edit`" class="px-4 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-1.5">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6 space-y-3 text-xs">
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Email</span>
                    <span class="font-mono">{{ user.email }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Peran</span>
                    <span class="font-mono uppercase">{{ user.role }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Perusahaan</span>
                    <span>{{ user.company_name || '-' }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Telepon</span>
                    <span class="font-mono">{{ user.phone || '-' }}</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-workspace-muted">Total Shipments</span>
                    <span class="font-mono tabular-nums">{{ user.shipments_count || 0 }} kargo</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
