<script setup>
import { ref, computed, defineAsyncComponent } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import TelemetryWaveBg from '@/Components/TelemetryWaveBg.vue';
import AdminSidebar from '@/Components/Layout/AdminSidebar.vue';
import AdminTopNavPill from '@/Components/Layout/AdminTopNavPill.vue';
import CustomerNavbar from '@/Components/Layout/CustomerNavbar.vue';
import { usePageEntrance } from '@/Composables/useGsapMotion';

const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isCustomer = computed(() => user.value.role === 'customer');
const isSidebarOpen = ref(false);
const mainRef = ref(null);

usePageEntrance(mainRef);
</script>

<template>
    <div class="min-h-screen bg-[#101820] text-[#F0F5F7] flex flex-col font-sans selection:bg-[#F43F5E] selection:text-white relative overflow-x-hidden">
        <!-- Original Telemetry Shipping Corridors & Wave Canvas with Enhanced Translucency -->
        <TelemetryWaveBg variant="landing" :fixed="true" class="opacity-50 pointer-events-none" />

        <!-- Dynamic Island Flash Notification -->
        <DynamicIslandToast />

        <!-- Customer Layout Wrapper -->
        <div v-if="isCustomer" class="flex flex-col flex-1 min-h-screen p-3 sm:p-6 max-w-7xl mx-auto w-full relative z-10 space-y-5 sm:space-y-6">
            <CustomerNavbar />
            <main ref="mainRef" class="flex-1 w-full min-w-0">
                <slot />
            </main>
        </div>

        <!-- Admin & Operator Layout Wrapper (Responsive Drawer on Mobile, Floating Sidebar on Desktop) -->
        <div v-else class="flex flex-1 min-h-screen p-3 sm:p-6 gap-4 lg:gap-5 max-w-[1720px] mx-auto w-full relative z-10">
            <!-- Left: Floating Sidebar / Mobile Slide-Over Drawer -->
            <AdminSidebar :mobile-open="isSidebarOpen" @close="isSidebarOpen = false" />

            <!-- Right: Top Search Pill & Main Content Canvas -->
            <div class="flex-1 flex flex-col min-w-0 space-y-4 sm:space-y-5">
                <AdminTopNavPill @toggle-sidebar="isSidebarOpen = !isSidebarOpen" />
                <main ref="mainRef" class="flex-1 w-full min-w-0">
                    <slot />
                </main>
            </div>
        </div>

        <!-- Interactive AI Copilot -->
        <DraggableAiCopilot />
    </div>
</template>
