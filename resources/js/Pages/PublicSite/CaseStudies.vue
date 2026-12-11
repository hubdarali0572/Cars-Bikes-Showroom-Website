<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

defineProps({
    caseStudies: {
        type: Array,
        default: () => [],
    },
});

const fallbackImage = "/images/hero-news.jpg";
</script>

<template>
    <PublicSiteLayout>
        <Head>
            <title>{{ t("site.case_studies.title") }}</title>
            <meta
                head-key="description"
                name="description"
                :content="t('site.case_studies.meta_description')"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.caseStudies')"
            />
        </Head>

        <PublicPageHero
            image="/images/hero-news.jpg"
            object-position="center 40%"
            :alt="t('site.case_studies.hero_alt')"
            :kicker="t('site.case_studies.kicker')"
            :title="t('site.case_studies.title')"
            :description="t('site.case_studies.description')"
            :crumbs="[{ label: t('site.case_studies.title') }]"
            :facts="[
                { icon: 'briefcase', label: t('site.case_studies.fact_partnerships') },
                { icon: 'chart', label: t('site.case_studies.fact_outcomes') },
                { icon: 'bolt', label: t('site.case_studies.fact_delivery') },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t("site.case_studies.selected_heading") }}</h2>
                    <p class="ps-lead">
                        {{ t("site.case_studies.selected_lead") }}
                    </p>
                </div>

                <div v-if="caseStudies.length" class="ps-story-grid">
                    <Link
                        v-for="(item, index) in caseStudies"
                        :key="item.slug"
                        :href="route('publicSite.caseStudy', item.slug)"
                        class="ps-story-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <div class="ps-story-media">
                            <img
                                :src="item.image || fallbackImage"
                                :alt="plainText(item.title)"
                                loading="lazy"
                            />
                            <span class="ps-story-badge">
                                <PublicIcon
                                    :name="item.is_featured ? 'star' : 'briefcase'"
                                />
                                {{ item.is_featured ? t("site.case_studies.featured_badge") : t("site.case_studies.case_study_badge") }}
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
                                {{ t("site.case_studies.read_case_study") }}
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>

                <div v-else class="ps-card ps-mt-6" style="padding: 2rem; text-align: center">
                    <h3 class="ps-h3">{{ t("site.case_studies.empty_heading") }}</h3>
                    <p class="ps-lead" style="margin-left: auto; margin-right: auto">
                        {{ t("site.case_studies.empty_text") }}
                    </p>
                    <div class="ps-actions" style="justify-content: center">
                        <Link
                            :href="route('publicSite.contact')"
                            class="ps-btn ps-btn-primary"
                        >
                            {{ t("site.case_studies.contact_us") }}
                            <PublicIcon name="arrow" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section class="ps-section ps-section-navy">
            <div class="ps-container">
                <div class="ps-section-head center" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t("site.case_studies.cta_heading") }}</h2>
                    <p class="ps-lead">
                        {{ t("site.case_studies.cta_text") }}
                    </p>
                    <div class="ps-actions" style="justify-content: center">
                        <Link
                            :href="route('publicSite.contact')"
                            class="ps-btn ps-btn-primary"
                        >
                            {{ t("site.case_studies.start_conversation") }}
                            <PublicIcon name="arrow" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
