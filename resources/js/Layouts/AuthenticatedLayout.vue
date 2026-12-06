<script setup>
import { ref, computed, defineAsyncComponent, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import AdminSidebar from '@/Components/Layout/AdminSidebar.vue';
import AdminTopNavPill from '@/Components/Layout/AdminTopNavPill.vue';
import CustomerNavbar from '@/Components/Layout/CustomerNavbar.vue';
import MobileBottomNav from '@/Components/Layout/MobileBottomNav.vue';
import { usePageEntrance, useStaggerEntrance } from '@/Composables/useGsapMotion';

const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const SIDEBAR_STORAGE_KEY = 'delixie.sidebar.collapsed';

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isCustomer = computed(() => user.value.role === 'customer');
const isSidebarOpen = ref(false);
const isSidebarCollapsed = ref(false);
const mainRef = ref(null);
const shellRef = ref(null);

onMounted(() => {
    try {
        isSidebarCollapsed.value = window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
    } catch {
        isSidebarCollapsed.value = false;
    }
});

const toggleSidebarCollapsed = () => {
    isSidebarCollapsed.value = !isSidebarCollapsed.value;
    try {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, isSidebarCollapsed.value ? '1' : '0');
    } catch {
        // Ignore storage write restriction.
    }
};

usePageEntrance(mainRef);
useStaggerEntrance(shellRef, '.workspace-nav', { y: 8, duration: 0.5 });
</script>

<template>
    <div
        ref="shellRef"
        class="workspace-theme relative flex min-h-screen flex-col overflow-x-clip bg-workspace-paper font-sans text-workspace-ink selection:bg-workspace-action selection:text-workspace-paper"
    >

        <!-- Dynamic Island Flash Notification -->
        <DynamicIslandToast />

        <!-- Customer Layout Wrapper -->
        <div v-if="isCustomer" class="flex flex-col flex-1 min-h-screen px-3 pt-[max(12px,env(safe-area-inset-top))] pb-[calc(92px+env(safe-area-inset-bottom))] sm:px-6 sm:pt-6 lg:pb-6 max-w-7xl mx-auto w-full relative z-10 gap-5 sm:gap-6">
            <CustomerNavbar class="workspace-nav" />
            <main ref="mainRef" class="workspace-content flex-1 w-full min-w-0 pb-8">
                <slot />
            </main>
        </div>

        <!-- Admin & Operator Layout Wrapper (Independent sidebar scroll on desktop, drawer on mobile) -->
        <div v-else class="flex flex-1 min-h-screen px-3 pt-[max(12px,env(safe-area-inset-top))] pb-[calc(92px+env(safe-area-inset-bottom))] sm:px-6 sm:pt-6 lg:pb-6 gap-4 lg:gap-6 max-w-[1600px] mx-auto w-full relative z-10">
            <!-- Left: Floating Sidebar / Mobile Slide-Over Drawer -->
            <AdminSidebar
                :mobile-open="isSidebarOpen"
                :collapsed="isSidebarCollapsed"
                @close="isSidebarOpen = false"
                @toggle-collapse="toggleSidebarCollapsed"
            />

            <!-- Right: Top Search Pill & Main Content Canvas -->
            <div class="flex-1 flex flex-col min-w-0 gap-5 sm:gap-6">
                <AdminTopNavPill class="workspace-nav" />
                <main ref="mainRef" class="workspace-content flex-1 w-full min-w-0 pb-8">
                    <slot />
                </main>
            </div>
        </div>

        <MobileBottomNav
            v-if="isCustomer || !isSidebarOpen"
            :role="user.role"
            :menu-open="isSidebarOpen"
            @open-menu="isSidebarOpen = true"
        />

        <!-- Interactive AI Copilot -->
        <div :class="isSidebarOpen ? 'invisible pointer-events-none' : ''">
            <DraggableAiCopilot />
        </div>
    </div>
</template>
