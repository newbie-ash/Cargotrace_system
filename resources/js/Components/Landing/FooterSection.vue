<script setup>
import DelixieLogo from '@/Components/DelixieLogo.vue';

defineEmits(['scrollTo']);
</script>

<template>
    <!-- SECTION 5: MINIMALIST SINGLE-ROW FOOTER -->
    <footer class="border-t border-[#B8D0DE]/18 bg-[#101820] py-8 px-6 sm:px-12 text-xs relative z-10">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
            <!-- Left: Logo & Copyright -->
            <div class="flex flex-wrap items-center justify-center gap-2">
                <DelixieLogo
                    size-class="w-6 h-6"
                    wordmark-class="font-extrabold text-sm text-[#F0F5F7]"
                    wordmark-text="CargoTrace Platform"
                />
                <span class="text-[#B8D0DE] text-xs">
                    &copy; {{ new Date().getFullYear() }} CargoTrace (Delixie) Platform. All rights reserved.
                </span>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-x-4 text-[#B8D0DE]">
                <button type="button" class="min-h-11 cursor-pointer hover:underline" @click="$emit('scrollTo', 'track')">Cek Resi</button>
                <button type="button" class="min-h-11 cursor-pointer hover:underline" @click="$emit('scrollTo', 'tariff')">Hitung Tarif</button>
                <a href="#bento" class="inline-flex min-h-11 items-center hover:underline">Peta hub</a>
            </div>
        </div>
    </footer>
</template>
