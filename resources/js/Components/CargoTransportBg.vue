<template>
    <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
        <!-- Base Horchata Cream Color (#F0F5F7) -->
        <div class="absolute inset-0 bg-[#101820]"></div>

        <!-- High-Resolution Cargo Terminal Background Image (Subtle Light Blend) -->
        <img
            src="/images/login-cargo-terminal.jpg"
            alt="Cargo Transport Terminal Background"
            class="absolute inset-0 w-full h-full object-cover object-left-center sm:object-center opacity-25 mix-blend-luminosity opacity-15"
            loading="eager"
            fetchpriority="high"
            decoding="async"
        />

        <!-- Subtle Atmospheric Brand Aura (Magenta & Loden Green Glows) -->
        <div class="absolute -top-32 -left-28 w-[600px] h-[600px] rounded-full bg-[#7394AC]/8 blur-[140px]"></div>
        <div class="absolute -bottom-24 -right-24 w-[650px] h-[650px] rounded-full bg-[#354B60]/20 blur-[140px]"></div>

        <!-- Ambient Contrast Gradients for Superior Text Readability in Light Mode -->
        <div class="absolute inset-0 bg-gradient-to-t from-[#101820]/95 via-transparent to-[#101820]/70"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-[#101820]/95 via-[#101820]/50 to-[#101820]/80"></div>
    </div>
</template>
