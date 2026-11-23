<template>
    <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
        <!-- Deep Base Color Matching Image Palette (#02211C) -->
        <div class="absolute inset-0 bg-[#02211C]"></div>

        <!-- High-Resolution Cargo Terminal Background Image (Crisp 2.5K) -->
        <img
            src="/images/login-cargo-terminal.jpg"
            alt="Cargo Transport Terminal Background"
            class="absolute inset-0 w-full h-full object-cover object-left-center sm:object-center opacity-90"
            loading="eager"
            fetchpriority="high"
        />

        <!-- Subtle Atmospheric Brand Aura (Magenta & Teal Glows) -->
        <div class="absolute -top-32 -left-28 w-[600px] h-[600px] rounded-full bg-[#BE2388]/15 blur-[140px]"></div>
        <div class="absolute -bottom-24 -right-24 w-[650px] h-[650px] rounded-full bg-[#0D9488]/18 blur-[140px]"></div>

        <!-- Ambient Contrast Gradients for Superior Text Readability -->
        <div class="absolute inset-0 bg-gradient-to-t from-[#011C17]/80 via-transparent to-[#011C17]/50"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-[#011C17]/50 via-transparent to-[#011C17]/65"></div>
    </div>
</template>
