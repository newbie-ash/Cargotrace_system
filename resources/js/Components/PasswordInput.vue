<script setup>
import { ref } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });
const visible = ref(false);
</script>

<template>
    <div class="relative">
        <input
            v-bind="$attrs"
            v-model="model"
            :type="visible ? 'text' : 'password'"
            :class="[$attrs.class, 'pr-11']"
        />
        <button
            type="button"
            class="absolute inset-y-0 right-1 grid w-10 place-items-center rounded-lg text-workspace-muted hover:text-workspace-ink transition-colors cursor-pointer"
            :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <i :class="visible ? 'bi bi-eye-slash' : 'bi bi-eye'" aria-hidden="true"></i>
        </button>
    </div>
</template>
