<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);
const props = defineProps({ value: { type: Number, default: 0 } });
const root = ref(null);
const displayed = ref(props.value);
let media;
let tween;
let hasEntered = false;
let reduceMotion = true;

const animate = (from = displayed.value) => {
    tween?.kill();
    if (reduceMotion || !hasEntered) {
        displayed.value = props.value;
        return;
    }
    const state = { value: from };
    tween = gsap.to(state, {
        value: props.value,
        duration: 0.9,
        ease: 'power2.out',
        onUpdate: () => { displayed.value = Math.round(state.value); },
        onComplete: () => { displayed.value = props.value; },
    });
};

onMounted(() => {
    media = gsap.matchMedia();
    media.add({ reduce: '(prefers-reduced-motion: reduce)', normal: '(prefers-reduced-motion: no-preference)' }, (context) => {
        reduceMotion = context.conditions.reduce;
        displayed.value = props.value;
        if (!reduceMotion) {
            ScrollTrigger.create({
                trigger: root.value,
                start: 'top 95%',
                once: true,
                onEnter: () => {
                    hasEntered = true;
                    animate(0);
                },
            });
        }
        return () => tween?.kill();
    });
});
watch(() => props.value, () => animate());
onUnmounted(() => { tween?.kill(); media?.revert(); });
</script>

<template>
    <span ref="root" class="tabular-nums">
        <span aria-hidden="true">{{ displayed }}</span>
        <span class="sr-only">{{ value }}</span>
    </span>
</template>
