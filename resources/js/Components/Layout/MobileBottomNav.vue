<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    role: { type: String, default: 'customer' },
    menuOpen: { type: Boolean, default: false },
});

defineEmits(['openMenu']);

const page = usePage();
const url = computed(() => page.url);
const customerItems = [
    { href: '/dashboard', label: 'Beranda', icon: 'bi bi-grid-1x2' },
    { href: '/shipments', label: 'Kargo', icon: 'bi bi-box-seam' },
    { href: '/documents', label: 'Dokumen', icon: 'bi bi-file-earmark-text' },
    { href: '/calculator', label: 'Tarif', icon: 'bi bi-calculator' },
];
const staffItems = customerItems.slice(0, 3);
const items = computed(() => props.role === 'customer' ? customerItems : staffItems);
const isCurrent = (href) => href === '/dashboard'
    ? url.value === '/dashboard' || url.value.startsWith('/dashboard?')
    : url.value.startsWith(href);
const isMoreCurrent = computed(() => props.menuOpen || !staffItems.some(item => isCurrent(item.href)));
</script>

<template>
    <nav
        id="mobile-bottom-nav"
        aria-label="Navigasi utama mobile"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-workspace-muted/20 bg-workspace-panel px-2 pt-1.5 pb-[max(8px,env(safe-area-inset-bottom))] lg:hidden"
    >
        <div class="grid grid-cols-4 gap-1 max-w-lg mx-auto">
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                :aria-current="isCurrent(item.href) ? 'page' : undefined"
                :class="isCurrent(item.href) ? 'bg-workspace-greige text-workspace-ink' : 'text-workspace-muted hover:text-workspace-ink'"
                class="min-w-0 min-h-14 rounded-xl flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition-colors"
            >
                <i :class="[item.icon, 'text-lg leading-none']" aria-hidden="true"></i>
                <span class="truncate max-w-full">{{ item.label }}</span>
            </Link>
            <button
                v-if="role !== 'customer'"
                type="button"
                aria-label="Buka menu lengkap"
                :aria-expanded="menuOpen"
                @click="$emit('openMenu')"
                :class="isMoreCurrent ? 'bg-workspace-greige text-workspace-ink' : 'text-workspace-muted hover:text-workspace-ink'"
                class="min-w-0 min-h-14 rounded-xl flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition-colors cursor-pointer"
            >
                <i class="bi bi-list text-lg leading-none" aria-hidden="true"></i>
                <span>Menu</span>
            </button>
        </div>
    </nav>
</template>
