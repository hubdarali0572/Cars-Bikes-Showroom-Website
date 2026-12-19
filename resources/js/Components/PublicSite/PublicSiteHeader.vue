<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import InstitutionLogo from "@/Components/PublicSite/InstitutionLogo.vue";
import PublicSiteNavLink from "@/Components/PublicSite/PublicSiteNavLink.vue";
import LanguageSwitcher from "@/Components/LanguageSwitcher.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();
const page = usePage();
const cms = computed(() => page.props.institution || {});
const name = computed(() => cms.value.name || "Technofog");

const isMobileMenuOpen = ref(false);
const isDesktop = ref(false);

// Use the translation if it exists, otherwise fall back to plain English
const label = (key, fallback) => {
    const value = t(key);
    return !value || value === key ? fallback : value;
};

// Avoid a crash if a route name isn't defined yet
const safeRoute = (routeName) => {
    try {
        return route().has(routeName) ? route(routeName) : "#";
    } catch (e) {
        return "#";
    }
};

const navItems = computed(() => [
    { label: label("site.header.home", "Home"), href: safeRoute("publicSite.home"), routeName: "publicSite.home" },
    { label: label("site.header.vehicles", "Vehicles"), href: safeRoute("publicSite.vehicles"), routeName: "publicSite.vehicles" },
    { label: label("site.header.clients", "Clients"), href: safeRoute("publicSite.clients"), routeName: "publicSite.clients" },
    { label: label("site.header.teams", "Teams"), href: safeRoute("publicSite.teams"), routeName: "publicSite.teams" },
    { label: label("site.header.services", "Services"), href: safeRoute("publicSite.Services"), routeName: "publicSite.Services" },
    { label: label("site.header.gallery", "Gallery"), href: safeRoute("publicSite.gallery"), routeName: "publicSite.gallery" },
    { label: label("site.header.about", "About"), href: safeRoute("publicSite.about"), routeName: "publicSite.about" },
    { label: label("site.header.contact_us", "Contact Us"), href: safeRoute("publicSite.contact"), routeName: "publicSite.contact" },
]);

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
                    <div v-if="isDesktop" class="ps-lang">
                        <LanguageSwitcher variant="public" />
                    </div>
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
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                <div class="ps-container ps-mobile-inner">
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
                    <div class="ps-mobile-control-row ps-lang">
                        <LanguageSwitcher variant="public" />
                    </div>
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

<style scoped>
/* Same light background as the footer, with the dashboard blue as accent */
.ps-chrome {
    --h-bg: #f6f6f6;
    --h-white: #ffffff;
    --h-text: #333333;
    --h-muted: #555555;
    --h-line: #e5e7eb;
    --h-blue: #0a7fc2;
    --h-grad: linear-gradient(90deg, #000000 0%, var(--h-blue) 100%);
    background: var(--h-bg) !important;
}

/* ---------- Header bar ---------- */
.ps-chrome .ps-header {
    position: sticky;
    top: 0;
    z-index: 50;
    background: var(--h-bg) !important;
    border: 0 !important;
    border-bottom: 1px solid var(--h-line) !important;
    border-radius: 0 !important;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
}

.ps-chrome .ps-header::before,
.ps-chrome .ps-header::after {
    display: none !important;
}

.ps-header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    min-height: 70px;
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 2rem;
}

.ps-brand {
    display: flex;
    align-items: center;
    flex: 1 1 0;
    min-width: 0;
}

.ps-brand-mark {
    display: inline-flex;
    align-items: center;
    max-height: 54px;
}

.ps-brand-mark :deep(img),
.ps-brand-mark :deep(svg) {
    height: 54px;
    width: auto;
    max-height: 54px;
}

/* ---------- Desktop nav ---------- */
.ps-nav {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    gap: 0.2rem;
    padding: 6px;
    background: var(--h-white);
    border: 1px solid var(--h-line);
    border-radius: 999px;
}

.ps-nav :deep(a) {
    position: relative;
    display: inline-flex;
    align-items: center;
    padding: 0.6rem 1.2rem;
    font-size: 0.95rem;
    font-weight: 600;
    white-space: nowrap;
    color: var(--h-muted);
    background: transparent !important;
    border: 0;
    border-radius: 999px;
    text-decoration: none;
    transition: color 0.25s ease, background-color 0.25s ease, transform 0.25s ease;
}

/* underline that grows from the centre */
.ps-nav :deep(a)::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 5px;
    width: 18px;
    height: 2px;
    background: var(--h-blue);
    border-radius: 2px;
    transform: translateX(-50%) scaleX(0);
    transition: transform 0.25s ease;
}

.ps-nav :deep(a:hover) {
    color: var(--h-blue);
    background: rgba(10, 127, 194, 0.08) !important;
    transform: translateY(-2px);
}

.ps-nav :deep(a:hover)::after {
    transform: translateX(-50%) scaleX(1);
}

/* active page */
.ps-nav :deep(a[aria-current="page"]),
.ps-nav :deep(a.active),
.ps-nav :deep(a.is-active) {
    color: var(--h-white);
    font-weight: 700;
    background: var(--h-grad) !important;
    box-shadow: 0 6px 16px rgba(10, 127, 194, 0.3);
}

.ps-nav :deep(a[aria-current="page"])::after,
.ps-nav :deep(a.active)::after,
.ps-nav :deep(a.is-active)::after {
    background: var(--h-white);
    transform: translateX(-50%) scaleX(1);
}

.ps-nav :deep(a:focus-visible),
.ps-menu-btn:focus-visible {
    outline: 2px solid var(--h-blue);
    outline-offset: 2px;
}

/* ---------- Actions ---------- */
.ps-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.75rem;
    flex: 1 1 0;
}

/* ---------- Language switcher ---------- */
.ps-lang :deep(*) {
    font-family: inherit;
}

.ps-lang :deep(> div),
.ps-lang :deep(> nav) {
    background: var(--h-white) !important;
    border: 1px solid var(--h-line) !important;
    border-radius: 999px !important;
    padding: 3px !important;
    box-shadow: none !important;
}

.ps-lang :deep(button),
.ps-lang :deep(a) {
    background: transparent !important;
    color: var(--h-text) !important;
    font-size: 0.78rem !important;
    font-weight: 600 !important;
    border-radius: 999px !important;
    box-shadow: none !important;
    transition: background-color 0.2s ease, color 0.2s ease;
}

.ps-lang :deep(button:hover),
.ps-lang :deep(a:hover) {
    color: var(--h-blue) !important;
    background: rgba(10, 127, 194, 0.08) !important;
}

.ps-lang :deep(button[aria-pressed="true"]),
.ps-lang :deep(button[aria-current="true"]),
.ps-lang :deep(button.active),
.ps-lang :deep(a.active) {
    background: var(--h-grad) !important;
    color: var(--h-white) !important;
}

/* icons follow the text color of their button */
.ps-lang :deep(svg) {
    color: currentColor !important;
}

/* ---------- Menu button ---------- */
.ps-menu-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border: 1px solid var(--h-line);
    border-radius: 999px;
    background: var(--h-white);
    color: var(--h-text);
    cursor: pointer;
    transition: transform 0.25s ease;
}

.ps-menu-btn:hover,
.ps-menu-btn[aria-expanded="true"] {
    background: var(--h-grad);
    border-color: var(--h-blue);
    color: var(--h-white);
    transform: scale(1.06);
}

/* ---------- Mobile / tablet panel ---------- */
.ps-mobile-panel {
    background: var(--h-bg);
    border-top: 1px solid var(--h-line);
    max-height: calc(100vh - 70px);
    overflow-y: auto;
    box-shadow: 0 16px 32px rgba(0, 0, 0, 0.12);
}

.ps-mobile-inner {
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
    padding: 0.85rem 1.25rem 1.5rem;
}

.ps-mobile-panel :deep(a) {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.85rem 1.1rem;
    font-size: 1rem;
    font-weight: 600;
    color: var(--h-muted);
    background: var(--h-white);
    border: 1px solid var(--h-line);
    border-radius: 999px;
    text-decoration: none;
    transition: color 0.2s ease, border-color 0.2s ease, padding-left 0.2s ease;
}

.ps-mobile-panel :deep(a:hover) {
    color: var(--h-blue);
    border-color: var(--h-blue);
    padding-left: 1.4rem;
}

.ps-mobile-panel :deep(a[aria-current="page"]),
.ps-mobile-panel :deep(a.active),
.ps-mobile-panel :deep(a.is-active) {
    color: var(--h-white);
    font-weight: 700;
    background: var(--h-grad);
    border-color: var(--h-blue);
}

.ps-mobile-control-row {
    padding: 0.9rem 0.25rem 0.25rem;
}

.ps-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: 40;
}

/* ---------- Responsive ---------- */
@media (max-width: 1439px) {
    .ps-header-inner {
        padding: 0 1.5rem;
    }
}

@media (max-width: 767px) {
    .ps-header-inner {
        min-height: 60px;
        padding: 0 1rem;
    }

    .ps-brand-mark,
    .ps-brand-mark :deep(img),
    .ps-brand-mark :deep(svg) {
        max-height: 44px;
        height: 44px;
    }

    .ps-mobile-panel {
        max-height: calc(100vh - 60px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .ps-nav :deep(a),
    .ps-nav :deep(a)::after,
    .ps-menu-btn,
    .ps-lang :deep(button),
    .ps-mobile-panel :deep(a) {
        transition: none !important;
    }
}
</style>