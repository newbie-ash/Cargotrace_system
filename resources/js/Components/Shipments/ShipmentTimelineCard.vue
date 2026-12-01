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
    <div class="rounded-2xl bg-white/[0.04] bg-[#101820]/50 backdrop-blur-xl border border-white/10 p-5 sm:p-6 text-[#F0F5F7]">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-5 border-b border-white/10">
            <div>
                <h2 class="text-sm font-medium text-[#F0F5F7]">Riwayat Tracking</h2>
                <p class="text-xs text-[#B8D0DE]/70">Klik checkpoint untuk fokus koordinat pada peta</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-lg bg-white/[0.06] border border-white/10 text-[#B8D0DE] font-mono text-xs tabular-nums">
                {{ events.length }} checkpoint
            </span>
        </div>

        <div v-if="events.length" class="relative pl-6 space-y-4 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-px before:bg-white/15">
            <div
                v-for="(event, idx) in events"
                :key="event.id"
                @click="emit('selectCheckpoint', event)"
                class="relative cursor-pointer"
            >
                <div
                    class="absolute -left-6 top-3 w-4 h-4 rounded-full border border-white/20 flex items-center justify-center text-[8px]"
                    :class="[
                        event.event_type === 'EXCEPTION' ? 'bg-rose-500 text-white' :
                        event.status === 'DELIVERED' ? 'bg-emerald-500 text-white' :
                        (idx === events.length - 1 ? 'bg-[#F43F5E] text-white' : 'bg-[#101820] text-[#B8D0DE]')
                    ]"
                >
                    <i :class="event.event_type === 'EXCEPTION' ? 'bi bi-exclamation' : (event.status === 'DELIVERED' ? 'bi bi-check' : 'bi bi-dot')"></i>
                </div>

                <div
                    :class="[
                        'border rounded-xl p-4 transition-colors',
                        activeEventId === event.id
                            ? 'bg-[#F43F5E]/10 border-[#F43F5E]/60'
                            : 'bg-white/[0.03] hover:border-white/25 border-white/10'
                    ]"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span :class="['px-2 py-0.5 rounded-md text-[10px] font-mono border', statusBadgeClass(event.status)]">
                                {{ event.status }}
                            </span>
                            <span class="text-xs font-medium text-[#F0F5F7]">
                                {{ event.location ? `${event.location.name} (${event.location.code})` : 'Lepas Pantai / Transit' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-[11px] font-mono text-[#B8D0DE]/70 tabular-nums">
                            <span v-if="getDeltaHours(idx)" class="text-[#F43F5E]">{{ getDeltaHours(idx) }}</span>
                            <span>{{ new Date(event.occurred_at).toLocaleString('id-ID') }}</span>
                        </div>
                    </div>

                    <p class="text-xs text-[#B8D0DE]/85 leading-relaxed">{{ event.description }}</p>

                    <div v-if="event.weather_snapshot" class="mt-2 inline-flex flex-wrap items-center gap-2 text-[11px] text-[#B8D0DE]/80 font-mono">
                        <i class="bi bi-cloud-sun text-amber-300"></i>
                        <span>{{ event.weather_snapshot.condition }}</span>
                        <span>&middot;</span>
                        <span>{{ event.weather_snapshot.temperature }}&deg;C</span>
                        <span>&middot;</span>
                        <span>{{ event.weather_snapshot.wind_speed ?? event.weather_snapshot.windspeed ?? '-' }} km/h</span>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="py-6 text-center text-xs text-[#B8D0DE]/60">
            Belum ada checkpoint tercatat
        </div>
    </div>
</template>
