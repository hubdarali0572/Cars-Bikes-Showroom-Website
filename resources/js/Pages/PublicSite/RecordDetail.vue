<script setup>
import { Head } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import { plainText } from "@/utils/plainText";

defineProps({
    record: { type: Object, required: true },
});
</script>

<template>
    <PublicSiteLayout>
        <Head :title="plainText(record.title)" />
        <section class="ps-section">
            <div class="ps-container">
                <article class="mx-auto max-w-3xl py-10 md:py-16">
                    <p
                        v-if="record.published_at"
                        class="ps-text-muted ps-mb-3 text-sm"
                    >
                        {{ record.published_at }}
                    </p>
                    <h1
                        class="ps-h1 ps-mb-4 rich-content"
                        v-html="record.title"
                    />
                    <p
                        v-if="record.description"
                        class="ps-lead ps-mb-8"
                    >
                        {{ record.description }}
                    </p>
                    <div
                        v-if="record.body"
                        class="rich-content"
                        v-html="record.body"
                    />
                </article>
            </div>
        </section>
    </PublicSiteLayout>
</template>
