<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import InstitutionLogo from "@/Components/PublicSite/InstitutionLogo.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import PublicSiteNavLink from "@/Components/PublicSite/PublicSiteNavLink.vue";
import LanguageSwitcher from "@/Components/LanguageSwitcher.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();
const page = usePage();
const cms = computed(() => page.props.institution || {});
const name = computed(() => cms.value.name || "Technofog");
const phone = computed(() => cms.value.phone || "+1 (214) 477-9291");

const isMobileMenuOpen = ref(false);
const isDesktop = ref(false);

const navItems = [
    { label: t("site.header.home"), href: route("publicSite.home"), routeName: "publicSite.home" },
    { label: t("site.header.about_us"), href: route("publicSite.about"), routeName: "publicSite.about" },
    {
        label: t("site.header.services"),
        href: route("publicSite.academics"),
        routeName: "publicSite.academics",
    },
    { label: t("site.header.blog"), href: route("publicSite.news"), routeName: "publicSite.news" },
    {
        label: t("site.header.contact_us"),
        href: route("publicSite.contact"),
        routeName: "publicSite.contact",
    },
];

const isActive = (item) =>
    (Array.isArray(item.routeName) ? item.routeName : [item.routeName]).some(
        (name) => route().current(name),
    );

const closeMobileMenu = () => {
    isMobileMenuOpen.value = false;
};

let mediaQuery = null;

const syncViewport = () => {
    isDesktop.value = mediaQuery ? mediaQuery.matches : false;
    if (isDesktop.value) {
        closeMobileMenu();
    }
};

watch(
    () => page.url,
    () => closeMobileMenu(),
);

watch(isMobileMenuOpen, (open) => {
    document.body.style.overflow = open ? "hidden" : "";
});

onMounted(() => {
    mediaQuery = window.matchMedia("(min-width: 1440px)");
    syncViewport();
    mediaQuery.addEventListener("change", syncViewport);
});

onUnmounted(() => {
    if (mediaQuery) {
        mediaQuery.removeEventListener("change", syncViewport);
    }
    document.body.style.removeProperty("overflow");
});
</script>

<template>
    <div class="ps-chrome">
        <header class="ps-header">
            <nav class="ps-container ps-header-inner" :aria-label="t('site.common.primary_nav')">
                <Link
                    :href="route('publicSite.home')"
                    class="ps-brand"
                    :aria-label="name"
                    @click="closeMobileMenu"
                >
                    <span class="ps-brand-mark">
                        <InstitutionLogo />
                    </span>
                </Link>

                <div v-if="isDesktop" class="ps-nav">
                    <PublicSiteNavLink
                        v-for="item in navItems"
                        :key="item.label"
                        :href="item.href"
                        :active="isActive(item)"
                    >
                        {{ item.label }}
                    </PublicSiteNavLink>
                </div>

                <div class="ps-header-actions">
                    <LanguageSwitcher v-if="isDesktop" variant="public" />
                    <!-- <Link
                        v-if="isDesktop"
                        :href="route('publicSite.contact')"
                        class="ps-meeting-link"
                    >
                        Book Meeting
                        <PublicIcon name="calendar" class="h-5 w-5" />
                    </Link> -->
                    <a
                        :href="`tel:${phone.replace(/[^\d+]/g, '')}`"
                        class="ps-phone-link"
                        :aria-label="t('site.common.call_aria', { phone })"
                    >
                        <span class="ps-phone-icon">
                            <PublicIcon name="phone" class="h-6 w-6" />
                        </span>
                        <span class="ps-phone-copy">
                            <span>{{ t("site.common.call_us_now") }}</span>
                            <strong>{{ phone }}</strong>
                        </span>
                    </a>
                    <button
                        v-if="!isDesktop"
                        type="button"
                        class="ps-menu-btn"
                        :aria-expanded="isMobileMenuOpen"
                        aria-controls="public-mobile-menu"
                        :aria-label="
                            isMobileMenuOpen
                                ? t('site.common.close_menu')
                                : t('site.common.open_menu')
                        "
                        @click="isMobileMenuOpen = !isMobileMenuOpen"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                :d="
                                    isMobileMenuOpen
                                        ? 'M6 18L18 6M6 6l12 12'
                                        : 'M4 6h16M4 12h16M4 18h16'
                                "
                            />
                        </svg>
                    </button>
                </div>
            </nav>

            <div
                v-if="!isDesktop && isMobileMenuOpen"
                id="public-mobile-menu"
                class="ps-mobile-panel"
            >
                <div
                    class="ps-container"
                    style="padding-top: 0.75rem; padding-bottom: 1.25rem"
                >
                    <PublicSiteNavLink
                        v-for="item in navItems"
                        :key="`m-${item.label}`"
                        :href="item.href"
                        :active="isActive(item)"
                        mobile
                        @navigate="closeMobileMenu"
                    >
                        {{ item.label }}
                    </PublicSiteNavLink>
                    <!-- <Link
                        :href="route('publicSite.contact')"
                        class="ps-mobile-link"
                        @click="closeMobileMenu"
                    >
                        Book Meeting
                    </Link> -->
                    <div class="ps-mobile-control-row">
                        <LanguageSwitcher variant="public" />
                    </div>
                    <a
                        :href="`tel:${phone.replace(/[^\d+]/g, '')}`"
                        class="ps-mobile-link ps-mobile-phone-link"
                        @click="closeMobileMenu"
                    >
                        <span>{{ t("site.common.call_us_now") }}</span>
                        <strong>{{ phone }}</strong>
                    </a>
                </div>
            </div>
        </header>
    </div>

    <div
        v-if="!isDesktop && isMobileMenuOpen"
        class="ps-overlay"
        aria-hidden="true"
        @click="closeMobileMenu"
    />
</template>
