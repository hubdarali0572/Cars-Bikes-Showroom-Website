<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (
        input.value?.hasAttribute('autofocus') &&
        document.activeElement !== input.value &&
        (!document.activeElement || document.activeElement === document.body)
    ) {
        try {
            input.value.focus({ preventScroll: true });
        } catch {
            // Ignore focus failures to avoid console noise.
        }
    }
});

defineExpose({
    focus: () => {
        try {
            input.value?.focus({ preventScroll: true });
        } catch {
            // Ignore focus failures to avoid console noise.
        }
    },
});
</script>

<template>
    <input
        class="theme-form-input"
        v-model="model"
        ref="input"
    />
</template>
