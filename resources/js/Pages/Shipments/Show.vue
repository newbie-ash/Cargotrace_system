<script setup>
import { ref, computed, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ShipmentShowCockpit from '@/Components/Shipments/ShipmentShowCockpit.vue';
import ShipmentTimelineCard from '@/Components/Shipments/ShipmentTimelineCard.vue';
import ShipmentManifestCard from '@/Components/Shipments/ShipmentManifestCard.vue';
import ShipmentActionModals from '@/Components/Shipments/ShipmentActionModals.vue';
import { estimateCarbonFootprint } from '@/Utils/carbonCalculator';

const ShipmentRouteMap = defineAsyncComponent(() => import('@/Components/ShipmentRouteMap.vue'));
const BillOfLadingModal = defineAsyncComponent(() => import('@/Components/BillOfLadingModal.vue'));

const props = defineProps({
    shipment: { type: Object, required: true },
    locations: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isAdmin = computed(() => user.value.role === 'admin');
const isOperator = computed(() => user.value.role === 'operator');

const showCheckpointModal = ref(false);
const showTransitionModal = ref(false);
const showBolModal = ref(false);
const copiedLink = ref(false);
const routeMapRef = ref(null);
const activeEventId = ref(null);
const isAutoSync = ref(true);
const isSyncing = ref(false);
let pollTimer = null;

const syncLive = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;
    router.reload({
        only: ['shipment'],
        preserveState: true,
        preserveScroll: true,
        onFinish: () => { isSyncing.value = false; },
    });
};

const startPolling = () => {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(() => {
        if (isAutoSync.value && typeof document !== 'undefined' && !document.hidden) syncLive();
    }, 20000);
};

onMounted(startPolling);
onUnmounted(() => { if (pollTimer) clearInterval(pollTimer); });

const sortedEvents = computed(() => {
    return (props.shipment.tracking_events || [])
        .slice()
        .sort((a, b) => new Date(a.occurred_at) - new Date(b.occurred_at));
});

const getDeltaHours = (idx) => {
    if (idx === 0) return null;
    const prev = sortedEvents.value[idx - 1];
    const curr = sortedEvents.value[idx];
    if (!prev || !curr) return null;
    const hours = Math.round(((new Date(curr.occurred_at) - new Date(prev.occurred_at)) / 3600000) * 10) / 10;
    return hours > 0 ? `+${hours}j` : null;
};

const onSelectCheckpoint = (event) => {
    activeEventId.value = event.id;
    const lat = event.latitude ? parseFloat(event.latitude) : (event.location?.latitude ? parseFloat(event.location.latitude) : null);
    const lng = event.longitude ? parseFloat(event.longitude) : (event.location?.longitude ? parseFloat(event.location.longitude) : null);
    if (lat !== null && lng !== null && routeMapRef.value) routeMapRef.value.focusCoordinate(lat, lng, 8);
};

const carbon = computed(() => estimateCarbonFootprint(props.shipment));

const copyPublicTrackingLink = () => {
    const url = `${window.location.origin}/?track=${encodeURIComponent(props.shipment.shipment_number)}`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            copiedLink.value = true;
            setTimeout(() => { copiedLink.value = false; }, 2500);
        });
    }
};

const checkpointForm = useForm({
    location_id: '',
    status: props.shipment.current_status,
    event_type: 'NORMAL',
    latitude: '',
    longitude: '',
    occurred_at: new Date().toISOString().slice(0, 16),
    description: '',
});

const onLocationSelect = () => {
    const loc = props.locations.find((l) => l.id === Number(checkpointForm.location_id));
    if (loc) {
        checkpointForm.latitude = loc.latitude;
        checkpointForm.longitude = loc.longitude;
    }
};

const submitCheckpoint = () => {
    checkpointForm.post(`/shipments/${props.shipment.id}/tracking`, {
        onSuccess: () => {
            showCheckpointModal.value = false;
            checkpointForm.reset('description', 'latitude', 'longitude');
        },
    });
};

const transitionForm = useForm({ status: '', reason: '' });
const submitTransition = () => {
    transitionForm.post(`/shipments/${props.shipment.id}/transition`, {
        onSuccess: () => {
            showTransitionModal.value = false;
            transitionForm.reset();
        },
    });
};

const statusBadgeClass = (st) => {
    switch (st) {
        case 'CREATED': return 'bg-workspace-subtle text-workspace-muted border-workspace-line';
        case 'BOOKED':
        case 'PICKED_UP': return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
        case 'IN_TRANSIT': return 'bg-workspace-hover text-workspace-ink border-workspace-taupe';
        case 'DELIVERED': return 'bg-workspace-subtle text-workspace-ink border-workspace-taupe';
        case 'CANCELLED': return 'bg-workspace-greige text-workspace-ink border-workspace-action/42';
        default: return 'bg-workspace-subtle text-workspace-muted border-workspace-line';
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Shipment ${shipment.shipment_number}`" />

        <!-- Minimal Header -->
        <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 mb-5 text-workspace-ink flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <h1 class="text-xl sm:text-2xl font-semibold font-mono tracking-tight text-workspace-ink">
                        {{ shipment.shipment_number }}
                    </h1>
                    <span :class="['px-2.5 py-0.5 rounded-lg border font-mono text-xs', statusBadgeClass(shipment.current_status)]">
                        {{ shipment.current_status }}
                    </span>
                    <span v-if="shipment.is_delayed" class="px-2.5 py-0.5 rounded-lg bg-workspace-greige border border-workspace-action/42 text-workspace-ink text-xs font-mono tabular-nums">
                        +{{ shipment.delay_duration_hours }}j Delay
                    </span>
                    <button
                        type="button"
                        @click="isAutoSync = !isAutoSync"
                        class="px-2.5 py-0.5 rounded-lg bg-workspace-subtle border border-workspace-line text-[11px] font-mono text-workspace-muted inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="w-1.5 h-1.5 rounded-full" :class="isAutoSync ? 'bg-workspace-subtle' : 'bg-workspace-subtle'"></span>
                        <span>{{ isAutoSync ? 'Sync 20s' : 'Paused' }}</span>
                    </button>
                </div>
                <p class="text-xs text-workspace-muted">
                    {{ shipment.customer?.name || 'Customer' }} &middot; {{ shipment.customer?.company_name || 'Client' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link href="/shipments" class="px-3.5 py-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium rounded-xl text-workspace-ink transition-colors inline-flex items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </Link>
                <button type="button" @click="copyPublicTrackingLink" class="px-3.5 py-2 rounded-xl border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium text-workspace-ink transition-colors cursor-pointer">
                    {{ copiedLink ? 'Tersalin' : 'Bagikan' }}
                </button>
                <button type="button" @click="showBolModal = true" class="px-3.5 py-2 rounded-xl border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-xs font-medium text-workspace-ink transition-colors cursor-pointer">
                    e-B/L
                </button>

                <template v-if="isAdmin || isOperator">
                    <button type="button" @click="showCheckpointModal = true" class="px-4 py-2 bg-workspace-action hover:bg-workspace-action-hover text-workspace-paper text-xs font-medium rounded-xl transition-colors cursor-pointer">
                        Catat Checkpoint
                    </button>
                    <button type="button" @click="showTransitionModal = true" class="px-3.5 py-2 bg-workspace-subtle hover:bg-workspace-hover border border-workspace-line text-xs font-medium rounded-xl text-workspace-ink transition-colors cursor-pointer">
                        Ubah Status
                    </button>
                    <Link :href="`/shipments/${shipment.id}/edit`" class="p-2 border border-workspace-line bg-workspace-subtle hover:bg-workspace-hover text-workspace-ink rounded-xl text-xs transition-colors" aria-label="Edit Metadata">
                        <i class="bi bi-pencil"></i>
                    </Link>
                </template>
            </div>
        </div>

        <ShipmentShowCockpit :shipment="shipment" :carbon="carbon" />

        <!-- Map + Timeline -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7 rounded-2xl overflow-hidden border border-workspace-line">
                <ShipmentRouteMap ref="routeMapRef" :shipment="shipment" height="420px" :live-mode="true" />
            </div>
            <div class="lg:col-span-5">
                <ShipmentTimelineCard
                    :events="sortedEvents"
                    :active-event-id="activeEventId"
                    :status-badge-class="statusBadgeClass"
                    :get-delta-hours="getDeltaHours"
                    @select-checkpoint="onSelectCheckpoint"
                />
            </div>
        </div>

        <ShipmentManifestCard :shipment="shipment" :carbon="carbon" @open-bol="showBolModal = true" />

        <ShipmentActionModals
            :show-checkpoint-modal="showCheckpointModal"
            :show-transition-modal="showTransitionModal"
            :checkpoint-form="checkpointForm"
            :transition-form="transitionForm"
            :current-status="shipment.current_status"
            :locations="locations"
            @close-checkpoint="showCheckpointModal = false"
            @close-transition="showTransitionModal = false"
            @location-select="onLocationSelect"
            @submit-checkpoint="submitCheckpoint"
            @submit-transition="submitTransition"
        />

        <BillOfLadingModal :show="showBolModal" :shipment="shipment" @close="showBolModal = false" />

        <div class="h-14 sm:hidden"></div>
    </AuthenticatedLayout>
</template>
