<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

const props = defineProps({
    solution: {
        type: Object,
        required: true,
    },
    relatedSolutions: {
        type: Array,
        default: () => [],
    },
});

const fallbackImage = "/images/hero-news.jpg";
</script>

<template>
    <PublicSiteLayout>
        <Head>
            <title>{{ plainText(solution.meta_title || solution.title) }}</title>
            <meta
                head-key="description"
                name="description"
                :content="plainText(solution.meta_description || solution.excerpt)"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.solution', solution.slug)"
            />
        </Head>

        <PublicPageHero
            :image="solution.banner_url || solution.thumbnail_url || fallbackImage"
            object-position="center 40%"
            :alt="plainText(solution.title)"
            :kicker="solution.category ? plainText(solution.category.name) : t('site.solution_detail.fallback_kicker')"
            :title="plainText(solution.title)"
            :description="solution.excerpt"
            :crumbs="[
                { label: t('site.solution_detail.solutions_crumb'), href: route('publicSite.solutions') },
                { label: plainText(solution.title) },
            ]"
        />

        <article class="ps-section">
            <div class="ps-container">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Main Body -->
                    <div class="lg:col-span-2 space-y-6">
                        <div v-if="solution.banner_url" class="rounded-xl overflow-hidden shadow-md">
                            <img :src="solution.banner_url" :alt="plainText(solution.title)" class="w-full object-cover max-h-96" />
                        </div>

                        <div class="rich-content" v-html="solution.body" />

                        <!-- Related Products -->
                        <div v-if="solution.products && solution.products.length" class="mt-8 pt-8 border-t border-slate-200 dark:border-slate-800">
                            <h2 class="text-xl font-bold mb-4">{{ t("site.solution_detail.related_products") }}</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <Link
                                    v-for="p in solution.products"
                                    :key="p.slug"
                                    :href="route('publicSite.product', p.slug)"
                                    class="p-4 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-primary transition flex items-center gap-3"
                                >
                                    <img v-if="p.thumbnail_url" :src="p.thumbnail_url" :alt="p.title" class="w-12 h-12 object-cover rounded" />
                                    <div>
                                        <div class="font-semibold">{{ plainText(p.title) }}</div>
                                        <div v-if="p.price" class="text-xs text-primary font-bold">${{ p.price }}</div>
                                    </div>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <aside class="space-y-6">
                        <div class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 space-y-4">
                            <h2 class="font-bold text-base border-b border-slate-200 dark:border-slate-700 pb-2">{{ t("site.solution_detail.overview") }}</h2>
                            <div v-if="solution.category" class="text-sm">
                                <span class="text-slate-500">{{ t("site.solution_detail.category_label") }}</span>
                                <span class="font-semibold ml-1">{{ plainText(solution.category.name) }}</span>
                            </div>
                            <div v-if="solution.published_at" class="text-sm">
                                <span class="text-slate-500">{{ t("site.solution_detail.published_label") }}</span>
                                <span class="font-semibold ml-1">{{ solution.published_at }}</span>
                            </div>
                            <Link :href="route('publicSite.contact')" class="ps-btn ps-btn-primary w-full text-center block mt-4">
                                {{ t("site.solution_detail.inquire") }}
                            </Link>
                        </div>

                        <!-- Related Solutions -->
                        <div v-if="relatedSolutions.length" class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 space-y-3">
                            <h2 class="font-bold text-base">Other Solutions</h2>
                            <div v-for="rel in relatedSolutions" :key="rel.slug" class="border-b border-slate-100 dark:border-slate-800 pb-3 last:border-0 last:pb-0">
                                <Link :href="route('publicSite.solution', rel.slug)" class="font-semibold text-sm hover:text-primary transition">
                                    {{ plainText(rel.title) }}
                                </Link>
                                <div class="rich-content text-xs text-slate-500 line-clamp-2 mt-1" v-html="rel.excerpt" />
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </article>
    </PublicSiteLayout>
</template>
