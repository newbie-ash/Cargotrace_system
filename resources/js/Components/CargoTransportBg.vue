<template>
    <div class="absolute inset-0 pointer-events-none overflow-hidden select-none" aria-hidden="true">
        <!-- High-Resolution Cargo Terminal Background Image (Subtle Light Blend) -->
        <img
            src="/images/login-cargo-terminal.jpg"
            alt="Cargo Transport Terminal Background"
            class="absolute inset-0 w-full h-full object-cover object-left-center sm:object-center opacity-15 mix-blend-luminosity"
            loading="eager"
            fetchpriority="high"
            decoding="async"
        />

        <!-- Ambient Contrast Gradients for Superior Text Readability -->
        <div class="absolute inset-0 bg-gradient-to-t from-[#101820]/95 via-transparent to-[#101820]/70"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-[#101820]/95 via-[#101820]/50 to-[#101820]/80"></div>
    </div>
</template>
