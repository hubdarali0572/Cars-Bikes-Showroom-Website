<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

const props = defineProps({
    alt: {
        type: String,
        default: "",
    },
});

const src = computed(
    () => usePage().props.institution?.logo_url || "/images/technofog.png",
);
</script>

<template>
    <img
        :src="src"
        :alt="props.alt || 'Technofog'"
        width="211"
        height="60"
        class="ps-logo-img"
    />
</template>
