<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";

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
            <title>Solutions</title>
            <meta
                head-key="description"
                name="description"
                content="Discover comprehensive technology solutions designed to empower your digital infrastructure and business growth."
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
            alt="Technofog solutions"
            kicker="Innovation"
            title="Enterprise Solutions"
            description="Tailored digital and software solutions built for scalability, resilience, and operational excellence."
            :crumbs="[{ label: 'Solutions' }]"
            :facts="[
                { icon: 'bolt', label: 'High Scalability' },
                { icon: 'shield', label: 'Robust Security' },
                { icon: 'chart', label: 'Proven Efficiency' },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">Explore Our Solutions</h2>
                    <p class="ps-lead">
                        End-to-end technology solutions tailored to modernize your operations and accelerate growth.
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
                                View Solution
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>

                <div v-else class="ps-card ps-mt-6" style="padding: 2rem; text-align: center">
                    <h3 class="ps-h3">Solutions are coming soon</h3>
                    <p class="ps-lead" style="margin-left: auto; margin-right: auto">
                        We are preparing new solutions to showcase. In the meantime, get in touch with our team.
                    </p>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
