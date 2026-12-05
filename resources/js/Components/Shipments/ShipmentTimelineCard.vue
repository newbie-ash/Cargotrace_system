<script setup>
defineProps({
    events: { type: Array, default: () => [] },
    activeEventId: { type: Number, default: null },
    statusBadgeClass: { type: Function, required: true },
    getDeltaHours: { type: Function, required: true },
});

const emit = defineEmits(['selectCheckpoint']);
</script>

<template>
    <div class="rounded-2xl workspace-panel bg-workspace-panel border border-workspace-line p-5 sm:p-6 text-workspace-ink">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-5 border-b border-workspace-line">
            <div>
                <h2 class="text-sm font-medium text-workspace-ink">Riwayat Tracking</h2>
                <p class="text-xs text-workspace-muted">Klik checkpoint untuk fokus koordinat pada peta</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-lg bg-workspace-subtle border border-workspace-line text-workspace-muted font-mono text-xs tabular-nums">
                {{ events.length }} checkpoint
            </span>
        </div>

        <div v-if="events.length" class="relative pl-6 space-y-4 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-px before:bg-workspace-subtle">
            <div
                v-for="(event, idx) in events"
                :key="event.id"
                @click="emit('selectCheckpoint', event)"
                class="relative cursor-pointer"
            >
                <div
                    class="absolute -left-6 top-3 w-4 h-4 rounded-full border border-workspace-line flex items-center justify-center text-[8px]"
                    :class="[
                        event.event_type === 'EXCEPTION' ? 'bg-workspace-action text-workspace-paper' :
                        event.status === 'DELIVERED' ? 'bg-workspace-action text-workspace-paper' :
                        (idx === events.length - 1 ? 'bg-workspace-action text-workspace-paper' : 'bg-workspace-panel text-workspace-muted')
                    ]"
                >
                    <i :class="event.event_type === 'EXCEPTION' ? 'bi bi-exclamation' : (event.status === 'DELIVERED' ? 'bi bi-check' : 'bi bi-dot')"></i>
                </div>

                <div
                    :class="[
                        'border rounded-xl p-4 transition-colors',
                        activeEventId === event.id
                            ? 'bg-workspace-action/12 border-workspace-action/42'
                            : 'bg-workspace-subtle hover:border-workspace-line border-workspace-line'
                    ]"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span :class="['px-2 py-0.5 rounded-md text-[10px] font-mono border', statusBadgeClass(event.status)]">
                                {{ event.status }}
                            </span>
                            <span class="text-xs font-medium text-workspace-ink">
                                {{ event.location ? `${event.location.name} (${event.location.code})` : 'Lepas Pantai / Transit' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-mono text-workspace-muted tabular-nums">
                            <span v-if="getDeltaHours(idx)" class="text-workspace-ink">{{ getDeltaHours(idx) }}</span>
                            <span>{{ new Date(event.occurred_at).toLocaleString('id-ID') }}</span>
                        </div>
                    </div>

                    <p class="text-xs text-workspace-muted leading-relaxed">{{ event.description }}</p>

                    <div v-if="event.weather_snapshot" class="mt-2 inline-flex flex-wrap items-center gap-2 text-[11px] text-workspace-muted font-mono">
                        <i class="bi bi-cloud-sun text-workspace-ink"></i>
                        <span>{{ event.weather_snapshot.condition }}</span>
                        <span>&middot;</span>
                        <span>{{ event.weather_snapshot.temperature }}&deg;C</span>
                        <span>&middot;</span>
                        <span>{{ event.weather_snapshot.wind_speed ?? event.weather_snapshot.windspeed ?? '-' }} km/h</span>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="py-6 text-center text-xs text-workspace-muted">
            Belum ada checkpoint tercatat
        </div>
    </div>
</template>
