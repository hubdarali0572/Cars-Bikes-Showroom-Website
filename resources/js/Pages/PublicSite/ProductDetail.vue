<script setup>
import { Head, Link } from "@inertiajs/vue3";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { plainText } from "@/utils/plainText";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
    relatedProducts: {
        type: Array,
        default: () => [],
    },
});

const fallbackImage = "/images/hero-news.jpg";
</script>

<template>
    <PublicSiteLayout>
        <Head>
            <title>{{ plainText(product.meta_title || product.title) }}</title>
            <meta
                head-key="description"
                name="description"
                :content="plainText(product.meta_description || product.excerpt)"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.product', product.slug)"
            />
        </Head>

        <PublicPageHero
            :image="product.thumbnail_url || fallbackImage"
            object-position="center 40%"
            :alt="plainText(product.title)"
            :kicker="product.category ? plainText(product.category.name) : t('site.product_detail.fallback_kicker')"
            :title="plainText(product.title)"
            :description="product.excerpt"
            :crumbs="[
                { label: t('site.product_detail.products_crumb'), href: route('publicSite.products') },
                { label: plainText(product.title) },
            ]"
        />

        <article class="ps-section">
            <div class="ps-container">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Main Body -->
                    <div class="lg:col-span-2 space-y-6">
                        <div v-if="product.thumbnail_url" class="rounded-xl overflow-hidden shadow-md">
                                    <img :src="product.thumbnail_url" :alt="plainText(product.title)" class="w-full object-cover max-h-96" />
                        </div>

                        <!-- Gallery -->
                        <div v-if="product.gallery && product.gallery.length" class="space-y-2">
                            <h2 class="font-bold text-base">{{ t("site.product_detail.gallery_heading") }}</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <div v-for="(img, idx) in product.gallery" :key="idx" class="rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700">
                                    <img :src="img" :alt="t('site.product_detail.gallery_alt')" class="w-full h-32 object-cover" />
                                </div>
                            </div>
                        </div>

                        <div class="rich-content" v-html="product.body" />

                        <!-- Associated Solutions -->
                        <div v-if="product.solutions && product.solutions.length" class="mt-8 pt-8 border-t border-slate-200 dark:border-slate-800">
                            <h2 class="text-xl font-bold mb-4">{{ t("site.product_detail.powered_by") }}</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <Link
                                    v-for="s in product.solutions"
                                    :key="s.slug"
                                    :href="route('publicSite.solution', s.slug)"
                                    class="p-4 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-primary transition flex items-center gap-3"
                                >
                                    <img v-if="s.thumbnail_url" :src="s.thumbnail_url" :alt="plainText(s.title)" class="w-12 h-12 object-cover rounded" />
                                    <div class="font-semibold">{{ plainText(s.title) }}</div>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <aside class="space-y-6">
                        <div class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 space-y-4">
                            <div v-if="product.price" class="text-2xl font-bold text-primary">
                                ${{ product.price }}
                            </div>
                            <div v-if="product.sku" class="text-xs font-mono text-slate-500">
                                {{ t("site.product_detail.sku", { sku: product.sku }) }}
                            </div>
                            <div v-if="product.category" class="text-sm">
                                <span class="text-slate-500">{{ t("site.product_detail.category_label") }}</span>
                                <span class="font-semibold ml-1">{{ plainText(product.category.name) }}</span>
                            </div>
                            <div v-if="product.published_at" class="text-sm">
                                <span class="text-slate-500">{{ t("site.product_detail.released_label") }}</span>
                                <span class="font-semibold ml-1">{{ product.published_at }}</span>
                            </div>
                            <Link :href="route('publicSite.contact')" class="ps-btn ps-btn-primary w-full text-center block mt-4">
                                {{ t("site.product_detail.order_quote") }}
                            </Link>
                        </div>

                        <!-- Related Products -->
                        <div v-if="relatedProducts.length" class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 space-y-3">
                            <h2 class="font-bold text-base">{{ t("site.product_detail.other_products") }}</h2>
                            <div v-for="rel in relatedProducts" :key="rel.slug" class="border-b border-slate-100 dark:border-slate-800 pb-3 last:border-0 last:pb-0">
                                <Link :href="route('publicSite.product', rel.slug)" class="font-semibold text-sm hover:text-primary transition">
                                    {{ plainText(rel.title) }}
                                </Link>
                                <div v-if="rel.price" class="text-xs font-bold text-primary mt-0.5">${{ rel.price }}</div>
                                <div class="rich-content text-xs text-slate-500 line-clamp-2 mt-1" v-html="rel.excerpt" />
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </article>
    </PublicSiteLayout>
</template>
