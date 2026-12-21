<script setup>
import { usePage } from "@inertiajs/vue3";

const page = usePage();
</script>

<template>
    <img
        :src="page.props.showroom?.logo || '/images/technofog.png'"
        :alt="page.props.showroom?.name || 'Showroom Logo'"
        class="object-contain h-16 w-auto max-w-[2rem] sm:max-w-[3rem] lg:max-w-[4rem]"
    />
</template>
