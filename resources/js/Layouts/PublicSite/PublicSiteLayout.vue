<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import { onMounted, computed } from "vue";
import PublicSiteHeader from "@/Components/PublicSite/PublicSiteHeader.vue";
import PublicSiteFooter from "@/Components/PublicSite/PublicSiteFooter.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();
const cms = computed(() => usePage().props.institution || {});
const favicon = computed(
    () =>
        cms.value.favicon_url ||
        "/images/technofog_images/technofog-favicon.jpeg",
);

onMounted(() => {
    document.documentElement.classList.remove("dark");
});
</script>

<template>
    <div class="ps-site">
        <Head>
            <link
                head-key="icon"
                rel="icon"
                type="image/jpeg"
                :href="favicon"
            />
            <link
                head-key="apple-touch-icon"
                rel="apple-touch-icon"
                :href="favicon"
            />
        </Head>
        <a href="#main-content" class="ps-skip">{{ t("site.common.skip_main") }}</a>
        <PublicSiteHeader />
        <main id="main-content">
            <slot />
        </main>
        <PublicSiteFooter />
    </div>
</template>
