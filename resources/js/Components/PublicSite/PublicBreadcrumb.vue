<script setup>
import { Link } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <nav class="ps-crumb" :aria-label="t('site.common.breadcrumb_label')">
        <Link :href="route('publicSite.home')">{{ t("site.common.home") }}</Link>
        <span aria-hidden="true">/</span>
        <template v-for="(item, index) in items" :key="item.label">
            <span v-if="index === items.length - 1" aria-current="page">{{ item.label }}</span>
            <template v-else>
                <Link v-if="item.href" :href="item.href">{{ item.label }}</Link>
                <span v-else>{{ item.label }}</span>
                <span aria-hidden="true">/</span>
            </template>
        </template>
    </nav>
</template>
