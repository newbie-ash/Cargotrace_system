<script setup>
import DelixieLogo from '@/Components/DelixieLogo.vue';

defineEmits(['scrollTo']);
</script>

<template>
    <!-- SECTION 5: MINIMALIST SINGLE-ROW FOOTER -->
    <footer class="bg-[var(--landing-ink)] text-[var(--landing-paper)] px-4 py-8 sm:px-8 text-sm">
        <div class="max-w-[1216px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
            <!-- Left: Logo & Copyright -->
            <div class="flex flex-wrap items-center justify-center gap-2">
                <DelixieLogo
                    size-class="w-6 h-6"
                    wordmark-class="font-extrabold text-sm text-[var(--landing-paper)]"
                />
                <span class="text-[#d1cbd0] text-xs">
                    &copy; {{ new Date().getFullYear() }} Delixie.
                </span>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-x-4 text-[#d1cbd0]">
                <button type="button" class="min-h-11 cursor-pointer hover:underline" @click="$emit('scrollTo', 'track')">Lacak Resi</button>
                <button type="button" class="min-h-11 cursor-pointer hover:underline" @click="$emit('scrollTo', 'tariff')">Hitung Tarif</button>
                <a href="#bento" class="inline-flex min-h-11 items-center hover:underline">Peta hub</a>
            </div>
        </div>
    </footer>
</template>
