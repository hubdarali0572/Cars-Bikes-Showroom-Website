<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";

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
            <title>Case Studies</title>
            <meta
                head-key="description"
                name="description"
                content="Explore Technofog case studies covering digital transformation, web platforms, and technology partnerships."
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
            alt="Technofog case studies and client work"
            kicker="Our Work"
            title="Case Studies"
            description="See how we help clients solve real business problems with thoughtful strategy, reliable engineering, and measurable results."
            :crumbs="[{ label: 'Case Studies' }]"
            :facts="[
                { icon: 'briefcase', label: 'Client Partnerships' },
                { icon: 'chart', label: 'Measurable Outcomes' },
                { icon: 'bolt', label: 'Technology Delivery' },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">Selected Case Studies</h2>
                    <p class="ps-lead">
                        A closer look at the projects we have delivered and the
                        impact they created for our clients.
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
                                {{ item.is_featured ? "Featured" : "Case Study" }}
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
                                Read Case Study
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>

                <div v-else class="ps-card ps-mt-6" style="padding: 2rem; text-align: center">
                    <h3 class="ps-h3">Case studies are coming soon</h3>
                    <p class="ps-lead" style="margin-left: auto; margin-right: auto">
                        We are preparing detailed stories about our recent work.
                        In the meantime, contact us to learn how we can help.
                    </p>
                    <div class="ps-actions" style="justify-content: center">
                        <Link
                            :href="route('publicSite.contact')"
                            class="ps-btn ps-btn-primary"
                        >
                            Contact Us
                            <PublicIcon name="arrow" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section class="ps-section ps-section-navy">
            <div class="ps-container">
                <div class="ps-section-head center" data-aos="fade-up">
                    <h2 class="ps-h2">Have a project in mind?</h2>
                    <p class="ps-lead">
                        Tell us about your goals and we will help you choose the
                        right approach, technology, and delivery plan.
                    </p>
                    <div class="ps-actions" style="justify-content: center">
                        <Link
                            :href="route('publicSite.contact')"
                            class="ps-btn ps-btn-primary"
                        >
                            Start a Conversation
                            <PublicIcon name="arrow" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
