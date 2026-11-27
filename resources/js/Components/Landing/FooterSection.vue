<script setup>
import DelixieLogo from '@/Components/DelixieLogo.vue';
</script>

<template>
    <!-- SECTION 5: MINIMALIST SINGLE-ROW FOOTER -->
    <footer class="border-t border-[#012B23]/10 bg-white/70 backdrop-blur-2xl py-8 px-6 sm:px-12 text-xs relative z-10">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
            <!-- Left: Logo & Copyright -->
            <div class="flex items-center gap-3">
                <DelixieLogo
                    size-class="w-6 h-6"
                    wordmark-class="font-extrabold text-sm text-[#012B23]"
                    wordmark-text="Delixie Platform"
                />
                <span class="text-[#012B23]/30 font-mono hidden sm:inline">&bull;</span>
                <span class="text-[#012B23]/60 text-xs">
                    &copy; {{ new Date().getFullYear() }} Delixie Platform.
                </span>
            </div>
        </div>
    </footer>
</template>
