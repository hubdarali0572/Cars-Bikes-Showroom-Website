<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

defineProps({
    products: {
        type: Object,
        default: () => ({ data: [] }),
    },
});

const fallbackImage = "/images/hero-news.jpg";
</script>

<template>
    <PublicSiteLayout>
        <Head>
            <title>{{ t("site.products.title") }}</title>
            <meta
                head-key="description"
                name="description"
                :content="t('site.products.meta_description')"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.products')"
            />
        </Head>

        <PublicPageHero
            image="/images/hero-news.jpg"
            object-position="center 40%"
            :alt="t('site.products.hero_alt')"
            :kicker="t('site.products.kicker')"
            :title="t('site.products.hero_title')"
            :description="t('site.products.hero_description')"
            :crumbs="[{ label: t('site.products.title') }]"
            :facts="[
                { icon: 'bolt', label: t('site.products.fact_tech') },
                { icon: 'shield', label: t('site.products.fact_enterprise') },
                { icon: 'chart', label: t('site.products.fact_impact') },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t("site.products.featured_heading") }}</h2>
                    <p class="ps-lead">
                        {{ t("site.products.featured_lead") }}
                    </p>
                </div>

                <div v-if="products.data && products.data.length" class="ps-story-grid">
                    <Link
                        v-for="(item, index) in products.data"
                        :key="item.slug"
                        :href="route('publicSite.product', item.slug)"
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
                            <span v-if="item.price" class="ps-story-badge">
                                ${{ item.price }}
                            </span>
                            <span v-else-if="item.category" class="ps-story-badge">
                                {{ plainText(item.category.name) }}
                            </span>
                        </div>
                        <div class="ps-story-body">
                            <p v-if="item.sku" class="ps-story-date">
                                {{ t("site.products.sku", { sku: item.sku }) }}
                            </p>
                            <h3 class="ps-story-name">{{ plainText(item.title) }}</h3>
                            <div class="ps-story-copy rich-content" v-html="item.excerpt" />
                            <span class="ps-btn ps-btn-ghost ps-story-more">
                                {{ t("site.products.view_product") }}
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>

                <div v-else class="ps-card ps-mt-6" style="padding: 2rem; text-align: center">
                    <h3 class="ps-h3">{{ t("site.products.empty_heading") }}</h3>
                    <p class="ps-lead" style="margin-left: auto; margin-right: auto">
                        {{ t("site.products.empty_text") }}
                    </p>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
