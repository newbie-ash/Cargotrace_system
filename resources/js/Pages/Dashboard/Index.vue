<script setup>
import { ref, computed, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

import AdminHeaderGreeting from '@/Components/Dashboard/AdminHeaderGreeting.vue';
import AdminAnalyticsRow from '@/Components/Dashboard/AdminAnalyticsRow.vue';
import AdminBentoKpiGrid from '@/Components/Dashboard/AdminBentoKpiGrid.vue';
import AdminActionQueue from '@/Components/Dashboard/AdminActionQueue.vue';
import AdminCarrierScorecard from '@/Components/Dashboard/AdminCarrierScorecard.vue';
import CustomerDashboardView from '@/Components/Dashboard/CustomerDashboardView.vue';

const BillOfLadingModal = defineAsyncComponent(() => import('@/Components/BillOfLadingModal.vue'));
const QuickCheckpointModal = defineAsyncComponent(() => import('@/Components/QuickCheckpointModal.vue'));
const ResolveExceptionModal = defineAsyncComponent(() => import('@/Components/ResolveExceptionModal.vue'));

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isCustomer = computed(() => user.value.role === 'customer');

// Modals State
const showBolModal = ref(false);
const selectedBolShipment = ref(null);
const showQuickCheckpointModal = ref(false);
const quickCheckpointTargetShipment = ref(null);
const showResolveModal = ref(false);
const activeExceptionToResolve = ref(null);

const openBol = (shipment) => {
    selectedBolShipment.value = shipment;
    showBolModal.value = true;
};

const openQuickCheckpoint = (shipment = null) => {
    quickCheckpointTargetShipment.value = shipment;
    showQuickCheckpointModal.value = true;
};

const openResolveModal = (exc) => {
    activeExceptionToResolve.value = exc;
    showResolveModal.value = true;
};

// Auto Sync
const isSyncing = ref(false);
let pollTimer = null;

const syncLive = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;
    router.reload({
        only: ['stats'],
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            isSyncing.value = false;
        },
    });
};

onMounted(() => {
    pollTimer = setInterval(() => {
        if (typeof document !== 'undefined' && !document.hidden) {
            syncLive();
        }
    }, 30000);
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <Head :title="isCustomer ? 'Customer Cargo Tracking' : 'Operational Command Dashboard'" />

    <AuthenticatedLayout>
        <!-- Customer View -->
        <CustomerDashboardView
            v-if="isCustomer"
            :stats="stats"
            :user="user"
            :is-syncing="isSyncing"
            @sync-live="syncLive"
            @open-bol-modal="openBol"
        />

        <!-- Admin & Operator Executive View -->
        <div v-else class="space-y-6">
            <AdminHeaderGreeting
                :user="user"
                :attention-count="stats.open_exceptions || 0"
            />

            <!-- Bento 8 KPI Stat Cards -->
            <AdminBentoKpiGrid :stats="stats" />

            <!-- Mission Control Queue & Audit Trail -->
            <AdminActionQueue
                :exceptions="stats.pending_exceptions || []"
                :audits="stats.recent_audits || []"
                @resolve-exception="openResolveModal"
                @open-quick-checkpoint="openQuickCheckpoint"
            />

            <!-- Analytics Row: Status Distribution Bar Chart & Carrier Donut Chart -->
            <AdminAnalyticsRow
                :status-distribution="stats.status_distribution || {}"
                :carrier-distribution="stats.carrier_distribution || {}"
            />

            <!-- Carrier SLA & Reliability Scorecard -->
            <AdminCarrierScorecard :scorecards="stats.carrier_scorecard || []" />
        </div>

        <!-- Electronic Bill of Lading (e-B/L) Modal -->
        <BillOfLadingModal
            :show="showBolModal"
            :shipment="selectedBolShipment"
            @close="showBolModal = false"
        />

        <!-- Quick Checkpoint Logger Modal -->
        <QuickCheckpointModal
            :show="showQuickCheckpointModal"
            :shipment="quickCheckpointTargetShipment"
            :shipments-list="stats.recent_shipments || []"
            :locations-catalog="stats.locations_catalog || []"
            @close="showQuickCheckpointModal = false"
        />

        <!-- Resolve Exception Modal -->
        <ResolveExceptionModal
            :show="showResolveModal"
            :exception="activeExceptionToResolve"
            @close="showResolveModal = false"
        />
    </AuthenticatedLayout>
</template>
