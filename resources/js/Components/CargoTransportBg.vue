<template>
    <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
        <!-- Base Horchata Cream Color (#FAEFDB) -->
        <div class="absolute inset-0 bg-white"></div>

        <!-- High-Resolution Cargo Terminal Background Image (Subtle Light Blend) -->
        <img
            src="/images/login-cargo-terminal.jpg"
            alt="Cargo Transport Terminal Background"
            class="absolute inset-0 w-full h-full object-cover object-left-center sm:object-center opacity-25 mix-blend-multiply"
            loading="eager"
            fetchpriority="high"
            decoding="async"
        />

        <!-- Subtle Atmospheric Brand Aura (Magenta & Loden Green Glows) -->
        <div class="absolute -top-32 -left-28 w-[600px] h-[600px] rounded-full bg-[#BE2388]/10 blur-[140px]"></div>
        <div class="absolute -bottom-24 -right-24 w-[650px] h-[650px] rounded-full bg-[#1D1D1F]/10 blur-[140px]"></div>

        <!-- Ambient Contrast Gradients for Superior Text Readability in Light Mode -->
        <div class="absolute inset-0 bg-gradient-to-t from-[#FAEFDB]/90 via-transparent to-[#FAEFDB]/60"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-[#FAEFDB]/90 via-[#FAEFDB]/40 to-[#FAEFDB]/70"></div>
    </div>
</template>
