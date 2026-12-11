<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

defineProps({
    solutions: {
        type: Object,
        default: () => ({ data: [] }),
    },
});

const fallbackImage = "/images/hero-news.jpg";
</script>

<template>
    <PublicSiteLayout>
        <Head>
            <title>{{ t("site.solutions.title") }}</title>
            <meta
                head-key="description"
                name="description"
                :content="t('site.solutions.meta_description')"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.solutions')"
            />
        </Head>

        <PublicPageHero
            image="/images/hero-news.jpg"
            object-position="center 40%"
            :alt="t('site.solutions.hero_alt')"
            :kicker="t('site.solutions.kicker')"
            :title="t('site.solutions.hero_title')"
            :description="t('site.solutions.hero_description')"
            :crumbs="[{ label: t('site.solutions.title') }]"
            :facts="[
                { icon: 'bolt', label: t('site.solutions.fact_scalability') },
                { icon: 'shield', label: t('site.solutions.fact_security') },
                { icon: 'chart', label: t('site.solutions.fact_efficiency') },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t("site.solutions.explore_heading") }}</h2>
                    <p class="ps-lead">
                        {{ t("site.solutions.explore_lead") }}
                    </p>
                </div>

                <div v-if="solutions.data && solutions.data.length" class="ps-story-grid">
                    <Link
                        v-for="(item, index) in solutions.data"
                        :key="item.slug"
                        :href="route('publicSite.solution', item.slug)"
                        class="ps-story-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <div class="ps-story-media">
                            <img
                                :src="item.thumbnail_url || fallbackImage"
                                :alt="plainText(item.title)"
                                loading="lazy"
                            />
                            <span v-if="item.category" class="ps-story-badge">
                                {{ plainText(item.category.name) }}
                            </span>
                        </div>
                        <div class="ps-story-body">
                            <p v-if="item.published_at" class="ps-story-date">
                                <PublicIcon name="calendar" />
                                {{ item.published_at }}
                            </p>
                            <h3 class="ps-story-name">{{ plainText(item.title) }}</h3>
                            <div class="ps-story-copy rich-content" v-html="item.excerpt" />
                            <span class="ps-btn ps-btn-ghost ps-story-more">
                                {{ t("site.solutions.view_solution") }}
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>

                <div v-else class="ps-card ps-mt-6" style="padding: 2rem; text-align: center">
                    <h3 class="ps-h3">{{ t("site.solutions.empty_heading") }}</h3>
                    <p class="ps-lead" style="margin-left: auto; margin-right: auto">
                        {{ t("site.solutions.empty_text") }}
                    </p>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
