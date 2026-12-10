<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";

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
            <title>Products</title>
            <meta
                head-key="description"
                name="description"
                content="Explore our range of innovative technology products, software platforms, and digital solutions."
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
            alt="Technofog products"
            kicker="Our Products"
            title="Technology Products"
            description="High-performance software platforms and digital products engineered for modern enterprise environments."
            :crumbs="[{ label: 'Products' }]"
            :facts="[
                { icon: 'bolt', label: 'Cutting-edge Tech' },
                { icon: 'shield', label: 'Enterprise Ready' },
                { icon: 'chart', label: 'Maximum Impact' },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">Featured Products</h2>
                    <p class="ps-lead">
                        Discover intelligent tools and platforms engineered to enhance your digital workflows.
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
                                SKU: {{ item.sku }}
                            </p>
                            <h3 class="ps-story-name">{{ plainText(item.title) }}</h3>
                            <div class="ps-story-copy rich-content" v-html="item.excerpt" />
                            <span class="ps-btn ps-btn-ghost ps-story-more">
                                View Product
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>

                <div v-else class="ps-card ps-mt-6" style="padding: 2rem; text-align: center">
                    <h3 class="ps-h3">Products are coming soon</h3>
                    <p class="ps-lead" style="margin-left: auto; margin-right: auto">
                        We are currently listing our products catalog. Check back shortly or contact our sales team.
                    </p>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
