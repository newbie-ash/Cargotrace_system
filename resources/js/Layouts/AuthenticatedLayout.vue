<script setup>
import { computed, defineAsyncComponent } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DynamicIslandToast from '@/Components/DynamicIslandToast.vue';
import AdminSidebar from '@/Components/Layout/AdminSidebar.vue';
import AdminTopNavPill from '@/Components/Layout/AdminTopNavPill.vue';
import CustomerNavbar from '@/Components/Layout/CustomerNavbar.vue';

const DraggableAiCopilot = defineAsyncComponent(() => import('@/Components/DraggableAiCopilot.vue'));

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const isCustomer = computed(() => user.value.role === 'customer');
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-[#072836] via-[#051C26] to-[#030E14] text-slate-100 flex flex-col font-sans selection:bg-cyan-500 selection:text-slate-950 relative overflow-x-hidden">
        <!-- Ambient Glowing Background Accents -->
        <div class="fixed top-0 left-1/4 w-96 h-96 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="fixed bottom-0 right-1/4 w-[30rem] h-[30rem] bg-sky-600/10 rounded-full blur-3xl pointer-events-none"></div>

        <!-- Dynamic Island Flash Notification -->
        <DynamicIslandToast />

        <!-- Customer Layout Wrapper -->
        <div v-if="isCustomer" class="flex flex-col flex-1 min-h-screen p-4 sm:p-6 max-w-7xl mx-auto w-full relative z-10 space-y-6">
            <CustomerNavbar />
            <main class="flex-1 w-full">
                <slot />
            </main>
        </div>

        <!-- Admin & Operator Layout Wrapper (Matching Reference Grid) -->
        <div v-else class="flex flex-1 min-h-screen p-4 sm:p-6 gap-5 max-w-[1720px] mx-auto w-full relative z-10">
            <!-- Left: Floating Frosted Glass Sidebar -->
            <AdminSidebar />

            <!-- Right: Top Search Pill & Main Content Canvas -->
            <div class="flex-1 flex flex-col min-w-0 space-y-5">
                <AdminTopNavPill />
                <main class="flex-1 w-full">
                    <slot />
                </main>
            </div>
        </div>

        <!-- Interactive AI Copilot -->
        <DraggableAiCopilot />
    </div>
</template>
