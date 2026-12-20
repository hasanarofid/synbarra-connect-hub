<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="w-full bg-surface border border-line rounded-xl px-4 py-3 text-sm text-ink placeholder-muted/80 focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent/20 transition-colors"
        v-model="model"
        ref="input"
    />
</template>
