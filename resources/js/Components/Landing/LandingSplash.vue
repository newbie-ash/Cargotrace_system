<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue';
import gsap from 'gsap';
import DelixieLogo from '@/Components/DelixieLogo.vue';

const emit = defineEmits(['revealed']);

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

const visible = ref(!prefersReducedMotion());
const curtainRef = ref(null);
const markRef = ref(null);
const trackRef = ref(null);
const fillRef = ref(null);
const tagRef = ref(null);
let tl = null;

function play() {
    if (prefersReducedMotion() || !curtainRef.value) {
        visible.value = false;
        emit('revealed');
        return;
    }

    tl?.kill();
    gsap.set(curtainRef.value, { yPercent: 0 });
    gsap.set(markRef.value, { opacity: 0, scale: 0.92, y: 8 });
    gsap.set(trackRef.value, { opacity: 0 });
    gsap.set(tagRef.value, { opacity: 0, y: 4 });
    gsap.set(fillRef.value, { scaleX: 0 });

    tl = gsap.timeline();
    tl.to(markRef.value, { opacity: 1, scale: 1, y: 0, duration: 0.7, ease: 'power3.out' })
        .to([trackRef.value, tagRef.value], { opacity: 1, y: 0, duration: 0.4, ease: 'power2.out' }, '-=0.2')
        .to(fillRef.value, { scaleX: 1, duration: 1.3, ease: 'power2.inOut' }, '-=0.1')
        .to(curtainRef.value, {
            yPercent: -100,
            duration: 0.9,
            ease: 'power4.inOut',
            onComplete: () => {
                visible.value = false;
            },
        }, '+=0.05')
        .call(() => emit('revealed'), null, '-=0.45');
}

async function replay() {
    if (prefersReducedMotion()) {
        emit('revealed');
        return;
    }
    visible.value = true;
    await nextTick();
    play();
}

defineExpose({ replay });

onMounted(() => {
    play();
});

onUnmounted(() => {
    tl?.kill();
});
</script>

<template>
    <div
        v-if="visible"
        ref="curtainRef"
        class="delixie-splash fixed inset-0 z-[100] grid place-items-center text-[#eeebe3] will-change-transform"
        aria-hidden="true"
    >
        <div class="flex flex-col items-center gap-4">
            <div ref="markRef" class="flex items-center gap-3 opacity-0 scale-95 translate-y-2">
                <span class="grid size-12 place-items-center rounded-2xl border border-[#eeebe3]/15 bg-white/5 shadow-xl">
                    <DelixieLogo size-class="size-7" :show-wordmark="false" accent />
                </span>
                <span class="text-2xl font-extrabold tracking-tight text-[#f8f7f4]">Delixie</span>
            </div>

            <div ref="trackRef" class="h-0.5 w-32 overflow-hidden rounded-full bg-white/12 opacity-0">
                <div ref="fillRef" class="h-full w-full origin-left scale-x-0 bg-gradient-to-r from-[#e6007a] to-[#ff5ca8]"></div>
            </div>

            <p ref="tagRef" class="translate-y-1 text-[11px] font-medium uppercase tracking-[0.2em] text-[#eeebe3]/60 opacity-0">
                Global Cargo Visibility
            </p>
        </div>
    </div>
</template>

<style scoped>
.delixie-splash {
    background:
        radial-gradient(60% 50% at 50% 48%, rgba(230, 0, 122, 0.14), transparent 70%),
        #262320;
}
</style>
