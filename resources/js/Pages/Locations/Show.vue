<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    location: { type: Object, required: true },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Lokasi ${location.name}`" />

        <div class="max-w-2xl mx-auto space-y-5">
            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-semibold tracking-tight">{{ location.name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-lg font-mono text-xs bg-workspace-subtle border border-workspace-line text-workspace-muted">
                            {{ location.code }}
                        </span>
                    </div>
                    <p class="text-xs text-workspace-muted mt-0.5">{{ location.city }}, {{ location.country }}</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/locations" class="px-3.5 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </Link>
                    <Link v-if="isAdmin" :href="`/locations/${location.id}/edit`" class="px-4 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium rounded-xl transition-colors inline-flex items-center gap-1.5">
                        <i class="bi bi-pencil"></i>
                        <span>Edit</span>
                    </Link>
                </div>
            </div>

            <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line text-workspace-ink p-5 sm:p-6 space-y-3 text-xs">
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Tipe Fasilitas</span>
                    <span class="font-mono">{{ location.type }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Wilayah</span>
                    <span>{{ location.city }}, {{ location.country }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Koordinat GPS</span>
                    <span class="font-mono tabular-nums">{{ location.latitude }}, {{ location.longitude }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-workspace-line">
                    <span class="text-workspace-muted">Pengiriman Asal</span>
                    <span class="font-mono tabular-nums">{{ location.origin_shipments_count || 0 }} kargo</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-workspace-muted">Pengiriman Tujuan</span>
                    <span class="font-mono tabular-nums">{{ location.destination_shipments_count || 0 }} kargo</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
