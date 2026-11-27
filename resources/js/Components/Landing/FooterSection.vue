<script setup>
import DelixieLogo from '@/Components/DelixieLogo.vue';
</script>

<template>
    <!-- SECTION 5: MINIMALIST SINGLE-ROW FOOTER -->
    <footer class="border-t border-slate-200 bg-white py-8 px-6 sm:px-12 text-xs relative z-10">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
            <!-- Left: Logo & Copyright -->
            <div class="flex items-center gap-3">
                <DelixieLogo
                    size-class="w-6 h-6"
                    wordmark-class="font-extrabold text-sm text-[#1D1D1F]"
                    wordmark-text="CargoTrace Platform"
                />
                <span class="text-slate-300 font-mono hidden sm:inline">&bull;</span>
                <span class="text-[#6E6E73] text-xs">
                    &copy; {{ new Date().getFullYear() }} CargoTrace (Delixie) Platform. All rights reserved.
                </span>
            </div>
            <div class="flex items-center gap-6 text-[#6E6E73]">
                <a href="#utility-hub" class="hover:text-[#1D1D1F] transition">Cek Resi</a>
                <a href="#utility-hub" class="hover:text-[#1D1D1F] transition">Hitung Tarif</a>
                <a href="#bento" class="hover:text-[#1D1D1F] transition">Rute Global</a>
            </div>
        </div>
    </footer>
</template>
