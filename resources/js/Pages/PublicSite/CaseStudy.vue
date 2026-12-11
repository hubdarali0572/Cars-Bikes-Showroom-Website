<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

const props = defineProps({
    caseStudy: {
        type: Object,
        required: true,
    },
});

const fallbackImage = "/images/hero-news.jpg";

const stats = Array.isArray(props.caseStudy?.stats)
    ? props.caseStudy.stats.filter((item) => item?.label || item?.value)
    : [];

const techStack = Array.isArray(props.caseStudy?.tech_stack)
    ? props.caseStudy.tech_stack.filter(Boolean)
    : [];

const services = Array.isArray(props.caseStudy?.services)
    ? props.caseStudy.services
    : [];

const gallery = Array.isArray(props.caseStudy?.gallery)
    ? props.caseStudy.gallery.filter(Boolean)
    : [];

const testimonial = props.caseStudy?.testimonial;

const hasTestimonial =
    testimonial && (testimonial.name || testimonial.role || testimonial.quote);

const heroFacts = [
    props.caseStudy?.completed_at
        ? {
              icon: "calendar",
              label: t("site.case_study.hero_fact_completed", {
                  date: props.caseStudy.completed_at,
              }),
          }
        : null,
    services.length
        ? {
              icon: "briefcase",
              label: services.map((service) => plainText(service.title)).join(", "),
          }
        : null,
    techStack.length
        ? {
              icon: "bolt",
              label: t("site.case_study.hero_fact_technologies", {
                  count: techStack.length,
              }),
          }
        : null,
].filter(Boolean);
</script>

<template>
    <PublicSiteLayout>
        <Head>
            <title>{{ plainText(caseStudy.title) }}</title>
            <meta
                head-key="description"
                name="description"
                :content="plainText(caseStudy.excerpt || caseStudy.title)"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.caseStudy', caseStudy.slug)"
            />
        </Head>

        <PublicPageHero
            :image="caseStudy.cover || caseStudy.image || fallbackImage"
            object-position="center 40%"
            :alt="plainText(caseStudy.title)"
            :kicker="t('site.case_study.kicker')"
            :title="plainText(caseStudy.title)"
            :description="caseStudy.excerpt || ''"
            :crumbs="[
                { label: t('site.case_study.crumb'), href: route('publicSite.caseStudies') },
                { label: plainText(caseStudy.title) },
            ]"
            :facts="heroFacts"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-split">
                    <div>
                        <div v-if="stats.length" class="ps-grid ps-grid-3 ps-mb-6">
                            <div
                                v-for="(stat, index) in stats"
                                :key="index"
                                class="ps-stat ps-card"
                            >
                                <div class="ps-stat-value">{{ stat.value }}</div>
                                <div class="ps-stat-label">{{ stat.label }}</div>
                            </div>
                        </div>

                        <div class="ps-section-head">
                            <h2 class="ps-h2">{{ t("site.case_study.project_overview") }}</h2>
                        </div>
                        <div
                            v-if="caseStudy.overview"
                            class="ps-lead rich-content"
                        >
                            <div v-html="caseStudy.overview" />
                        </div>
                        <div v-else class="ps-lead rich-content">
                            <div v-html="caseStudy.excerpt" />
                        </div>

                        <div v-if="hasTestimonial" class="ps-mt-8">
                            <div class="ps-section-head">
                                <h2 class="ps-h2">{{ t("site.case_study.client_feedback") }}</h2>
                            </div>
                            <blockquote class="ps-quote">
                                <div class="rich-content" v-html="testimonial.quote" />
                            </blockquote>
                            <p v-if="testimonial.name" class="ps-mt-4">
                                <strong>{{ testimonial.name }}</strong>
                                <span v-if="testimonial.role" class="ps-caption">
                                    — {{ testimonial.role }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <aside>
                        <div v-if="techStack.length" class="ps-card ps-mb-6">
                            <h3 class="ps-h3">{{ t("site.case_study.technologies") }}</h3>
                            <div class="ps-row ps-mt-4">
                                <span
                                    v-for="tech in techStack"
                                    :key="tech"
                                    class="ps-badge"
                                >
                                    {{ tech }}
                                </span>
                            </div>
                        </div>

                        <div v-if="services.length" class="ps-card ps-mb-6">
                            <h3 class="ps-h3">{{ t("site.case_study.services_provided") }}</h3>
                            <ul class="ps-footer-list ps-mt-4">
                                <li
                                    v-for="service in services"
                                    :key="service.slug || service.title"
                                >
                                    {{ plainText(service.title) }}
                                </li>
                            </ul>
                        </div>

                        <div
                            v-if="caseStudy.started_at || caseStudy.completed_at"
                            class="ps-card ps-mb-6"
                        >
                            <h3 class="ps-h3">{{ t("site.case_study.timeline") }}</h3>
                            <p
                                v-if="caseStudy.started_at"
                                class="ps-caption ps-mt-3"
                            >
                                {{ t("site.case_study.started", { date: caseStudy.started_at }) }}
                            </p>
                            <p
                                v-if="caseStudy.completed_at"
                                class="ps-caption ps-mt-2"
                            >
                                {{ t("site.case_study.completed", { date: caseStudy.completed_at }) }}
                            </p>
                        </div>

                        <div class="ps-card">
                            <h3 class="ps-h3">{{ t("site.case_study.discuss_heading") }}</h3>
                            <p class="ps-caption ps-mt-3">
                                {{ t("site.case_study.discuss_text") }}
                            </p>
                            <div class="ps-actions">
                                <Link
                                    :href="route('publicSite.contact')"
                                    class="ps-btn ps-btn-primary"
                                >
                                    {{ t("site.case_study.contact_us") }}
                                    <PublicIcon name="arrow" />
                                </Link>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <section v-if="gallery.length" class="ps-section ps-section-muted">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t("site.case_study.project_gallery") }}</h2>
                </div>
                <div class="ps-grid ps-grid-3">
                    <figure
                        v-for="(image, index) in gallery"
                        :key="image"
                        class="ps-media-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <img
                            :src="image"
                            :alt="t('site.case_study.gallery_alt', { title: plainText(caseStudy.title), index: index + 1 })"
                            loading="lazy"
                        />
                    </figure>
                </div>
            </div>
        </section>

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-actions">
                    <Link
                        :href="route('publicSite.caseStudies')"
                        class="ps-btn ps-btn-outline"
                    >
                        <PublicIcon name="arrow" />
                        {{ t("site.case_study.all_case_studies") }}
                    </Link>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
