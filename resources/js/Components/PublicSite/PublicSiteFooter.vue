<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref } from "vue";
import InstitutionLogo from "@/Components/PublicSite/InstitutionLogo.vue";
import PublicModal from "@/Components/PublicSite/PublicModal.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();
const cms = computed(() => usePage().props.institution || {});
const name = computed(() => cms.value.name || "Technofog");
const phone = computed(() => cms.value.phone || "+1 (214) 477-9291");
const year = computed(() => new Date().getFullYear());
const legal = ref(null);

// Use the translation if it exists, otherwise fall back to plain English
const label = (key, fallback, params) => {
    const value = params ? t(key, params) : t(key);
    return !value || value === key ? fallback : value;
};

const waLabel = computed(() => label("site.footer.whatsapp", "WhatsApp"));
const waTip = computed(() => label("site.footer.whatsapp_chat", "Chat with us"));

const phoneDigits = computed(() => phone.value.replace(/[^\d+]/g, ""));
const phoneHref = computed(() => `tel:${phoneDigits.value}`);

// Replace these fallbacks by filling address / location / email in your institution settings
const address = computed(() => cms.value.address || "123 Business Avenue, Suite 100");
const location = computed(() => cms.value.location || cms.value.city || "Dallas, TX, USA");
const email = computed(() => cms.value.email || "info@technofog.com");

const social = computed(() => ({
    whatsapp:
        cms.value.social?.whatsapp ||
        `https://wa.me/${phoneDigits.value.replace(/\D/g, "")}?text=${encodeURIComponent(
            label(
                "site.footer.whatsapp_message",
                "Hello, I would like to know more about your vehicles.",
            ),
        )}`,
    facebook: cms.value.social?.facebook || "https://www.facebook.com",
    tiktok: cms.value.social?.tiktok || "https://www.tiktok.com",
    instagram: cms.value.social?.instagram || "https://www.instagram.com",
    linkedin: cms.value.social?.linkedin || "https://www.linkedin.com",
}));

const socialLinks = computed(() => [
    { key: "facebook", label: label("site.footer.facebook", "Facebook"), href: social.value.facebook },
    { key: "tiktok", label: label("site.footer.tiktok", "TikTok"), href: social.value.tiktok },
    { key: "instagram", label: label("site.footer.instagram", "Instagram"), href: social.value.instagram },
    { key: "linkedin", label: label("site.footer.linkedin", "LinkedIn"), href: social.value.linkedin },
]);

const contactItems = computed(() => [
    {
        key: "address",
        title: label("site.footer.address", "Address"),
        text: address.value,
        href: null,
    },
    {
        key: "phone",
        title: label("site.footer.phone", "Phone"),
        text: phone.value,
        href: phoneHref.value,
    },
    {
        key: "location",
        title: label("site.footer.location", "Location"),
        text: location.value,
        href: `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(
            `${address.value}, ${location.value}`,
        )}`,
        external: true,
    },
    {
        key: "email",
        title: label("site.footer.email", "Email"),
        text: email.value,
        href: `mailto:${email.value}`,
    },
]);

const rights = computed(() =>
    label(
        "site.footer.all_rights",
        `© ${year.value} ${name.value}. All rights reserved.`,
        { year: year.value, name: name.value },
    ),
);

const legalCopy = {
    privacy: {
        title: label("site.footer.privacy", "Privacy Policy"),
        body: label(
            "site.footer.privacy_body",
            "We respect your privacy and only use your information to answer your enquiries and provide our services.",
        ),
    },
    terms: {
        title: label("site.footer.terms", "Terms of Service"),
        body: label(
            "site.footer.terms_body",
            "By using this website you agree to use it lawfully. Vehicle details, prices and availability may change without notice.",
        ),
    },
    accessibility: {
        title: label("site.footer.accessibility", "Accessibility"),
        body: label(
            "site.footer.accessibility_body",
            "We aim to keep this website easy to use for everyone. If you have trouble with any content, please contact us.",
        ),
    },
};

// Avoid a crash if a route name isn't defined yet
const safeRoute = (routeName) => {
    try {
        return route().has(routeName) ? route(routeName) : "#";
    } catch (e) {
        return "#";
    }
};

const linkItems = [
    { key: "vehicles", label: label("site.footer.vehicles", "Vehicles"), href: safeRoute("publicSite.vehicles") },
    { key: "clients", label: label("site.footer.clients", "Clients"), href: safeRoute("publicSite.clients") },
    { key: "services", label: label("site.footer.services", "Services"), href: safeRoute("publicSite.academics") },
    { key: "about", label: label("site.footer.about", "About"), href: safeRoute("publicSite.about") },
    { key: "gallery", label: label("site.footer.gallery", "Gallery"), href: safeRoute("publicSite.gallery") },
];

// Reveal the footer sections when the footer scrolls into view
const footerEl = ref(null);
const revealed = ref(false);
let observer = null;

onMounted(() => {
    if (!("IntersectionObserver" in window) || !footerEl.value) {
        revealed.value = true;
        return;
    }
    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                revealed.value = true;
                observer.disconnect();
            }
        },
        { threshold: 0.12 },
    );
    observer.observe(footerEl.value);
});

onUnmounted(() => {
    if (observer) observer.disconnect();
});
</script>

<template>
    <footer ref="footerEl" class="pf-footer" :class="{ 'is-in': revealed }">
        <div class="pf-container">
            <div class="pf-grid">
                <!-- Brand + social -->
                <div class="pf-col pf-reveal" style="--i: 0">
                    <Link
                        :href="route('publicSite.home')"
                        class="pf-brand"
                        :aria-label="name"
                    >
                        <span class="pf-brand-mark">
                            <InstitutionLogo />
                        </span>
                    </Link>

                    <p class="pf-desc">
                        <span>{{ label("site.footer.desc_line1", "Your trusted showroom to buy and sell cars and bikes.") }}</span>
                        <span>{{ label("site.footer.desc_line2", "Quality vehicles, fair prices, smooth deals.") }}</span>
                    </p>

                    <p class="pf-follow">{{ label("site.footer.follow_us", "Follow us") }}</p>
                    <div class="pf-social">
                        <a
                            v-for="item in socialLinks"
                            :key="item.key"
                            :href="item.href"
                            :aria-label="item.label"
                            :title="item.label"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="pf-social-btn"
                        >
                            <!-- Facebook -->
                            <svg v-if="item.key === 'facebook'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.3H7.9v3h2.6V21h3Z" />
                            </svg>
                            <!-- TikTok -->
                            <svg v-else-if="item.key === 'tiktok'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z" />
                            </svg>
                            <!-- Instagram -->
                            <svg v-else-if="item.key === 'instagram'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="5" />
                                <circle cx="12" cy="12" r="4" />
                                <circle cx="17.5" cy="6.5" r="0.8" fill="currentColor" stroke="none" />
                            </svg>
                            <!-- LinkedIn -->
                            <svg v-else viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M4.98 3.5a2.5 2.5 0 110 5 2.5 2.5 0 010-5ZM3 9.75h4v11H3v-11Zm6.5 0h3.8v1.5h.1c.5-1 1.8-1.8 3.7-1.8 4 0 4.7 2.6 4.7 6v5.3h-4v-4.7c0-1.2 0-2.8-1.7-2.8s-1.9 1.3-1.9 2.7v4.8h-4v-11Z" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Links -->
                <div class="pf-col pf-reveal" style="--i: 1">
                    <div class="pf-heading">
                        <h3>{{ label("site.footer.links", "Links") }}</h3>
                        <span aria-hidden="true"></span>
                    </div>
                    <ul class="pf-list">
                        <li v-for="link in linkItems" :key="link.key">
                            <Link :href="link.href" class="pf-link">
                                <span class="pf-link-arrow" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 6l6 6-6 6" />
                                    </svg>
                                </span>
                                <span class="pf-link-text">{{ link.label }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Contact -->
                <div class="pf-col pf-col-contact pf-reveal" style="--i: 2">
                    <div class="pf-heading">
                        <h3>{{ label("site.footer.contact", "Contact") }}</h3>
                        <span aria-hidden="true"></span>
                    </div>
                    <ul class="pf-list">
                        <li v-for="item in contactItems" :key="item.key">
                            <component
                                :is="item.href ? 'a' : 'div'"
                                :href="item.href || undefined"
                                :target="item.external ? '_blank' : undefined"
                                :rel="item.external ? 'noopener noreferrer' : undefined"
                                :title="item.title"
                                class="pf-link"
                            >
                                <span class="pf-link-arrow" aria-hidden="true">
                                    <!-- Address -->
                                    <svg v-if="item.key === 'address'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 21V5a1 1 0 011-1h8a1 1 0 011 1v16M14 9h5a1 1 0 011 1v11M3 21h18M8 8h2M8 12h2M8 16h2" />
                                    </svg>
                                    <!-- Phone -->
                                    <svg v-else-if="item.key === 'phone'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2Z" />
                                    </svg>
                                    <!-- Location -->
                                    <svg v-else-if="item.key === 'location'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11Z" />
                                        <circle cx="12" cy="10" r="2.5" />
                                    </svg>
                                    <!-- Email -->
                                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2" />
                                        <path d="M3 7l9 6 9-6" />
                                    </svg>
                                </span>
                                <span class="pf-link-text">{{ item.text }}</span>
                            </component>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="pf-bottom pf-reveal" style="--i: 3">
                <p>{{ rights }}</p>
                <div class="pf-legal">
                    <button type="button" @click="legal = 'privacy'">{{ legalCopy.privacy.title }}</button>
                    <button type="button" @click="legal = 'terms'">{{ legalCopy.terms.title }}</button>
                    <button type="button" @click="legal = 'accessibility'">{{ legalCopy.accessibility.title }}</button>
                </div>
            </div>
        </div>

        <!-- Floating WhatsApp button -->
        <a
            :href="social.whatsapp"
            class="pf-wa"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="waLabel"
        >
            <span class="pf-wa-tip">{{ waTip }}</span>
            <span class="pf-wa-btn">
                <span class="pf-wa-ring" aria-hidden="true"></span>
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                </svg>
            </span>
        </a>

        <PublicModal
            :open="Boolean(legal)"
            :title="legal ? legalCopy[legal].title : ''"
            @close="legal = null"
        >
            <p v-if="legal">{{ legalCopy[legal].body }}</p>
        </PublicModal>
    </footer>
</template>

<style scoped>
/* Palette: black, white and the dashboard blue only */
.pf-footer {
    --f-black: #000000;
    --f-white: #ffffff;
    --f-blue: #0a7fc2;
    --f-blue-deep: #064c74;
    --f-grad: linear-gradient(135deg, var(--f-blue) 0%, var(--f-blue-deep) 100%);

    position: relative;
    overflow: hidden;
    padding: 4.5rem 0 0;
    color: var(--f-white);
    background: linear-gradient(135deg, #000000 0%, #000000 42%, var(--f-blue-deep) 100%);
}

/* animated light line along the top edge */
.pf-footer::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #000000, var(--f-blue), var(--f-white), var(--f-blue), #000000);
    background-size: 200% 100%;
    animation: pf-line 6s linear infinite;
}

/* soft blue glow drifting in the corner */
.pf-footer::after {
    content: "";
    position: absolute;
    right: -10%;
    bottom: -35%;
    width: 520px;
    height: 520px;
    pointer-events: none;
    background: radial-gradient(circle, rgba(10, 127, 194, 0.35), transparent 70%);
    animation: pf-float 9s ease-in-out infinite alternate;
}

@keyframes pf-line {
    from { background-position: 0% 0; }
    to { background-position: 200% 0; }
}

@keyframes pf-float {
    from { transform: translate(0, 0) scale(1); }
    to { transform: translate(-40px, -30px) scale(1.12); }
}

.pf-container {
    position: relative;
    z-index: 1;
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 2rem;
}

.pf-grid {
    display: grid;
    grid-template-columns: 1.2fr 0.9fr 1.4fr;
    gap: 2.5rem;
    padding-bottom: 3rem;
}

.pf-col {
    min-width: 0;
}

/* scroll reveal, staggered */
.pf-reveal {
    opacity: 0;
    transform: translateY(26px);
    transition: opacity 0.7s ease, transform 0.7s ease;
    transition-delay: calc(var(--i, 0) * 0.12s);
}

.pf-footer.is-in .pf-reveal {
    opacity: 1;
    transform: none;
}

/* ---------- Brand + social ---------- */
.pf-brand {
    display: inline-flex;
    align-items: center;
}

.pf-brand-mark {
    display: inline-flex;
    align-items: center;
    transition: transform 0.3s ease;
}

.pf-brand:hover .pf-brand-mark {
    transform: scale(1.05);
}

.pf-brand-mark :deep(img),
.pf-brand-mark :deep(svg) {
    height: 72px;
    width: auto;
}

 .pf-desc {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    max-width: 440px;
    margin: 1.1rem 0 0;
    font-size: 0.93rem;
    line-height: 1.55;
    color: rgba(255, 255, 255, 0.8);
}

.pf-follow {
    margin: 1.4rem 0 0.75rem;
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--f-white);
}

.pf-social {
    display: flex;
    flex-wrap: wrap;
    gap: 0.65rem;
}

.pf-social-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    color: var(--f-white);
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.28);
    border-radius: 50%;
    transition: background 0.25s ease, border-color 0.25s ease, transform 0.25s ease,
        box-shadow 0.25s ease;
}

.pf-social-btn svg {
    width: 20px;
    height: 20px;
    transition: transform 0.25s ease;
}

.pf-social-btn:hover {
    background: var(--f-grad);
    border-color: var(--f-blue);
    transform: translateY(-5px);
    box-shadow: 0 10px 22px rgba(10, 127, 194, 0.5);
}

.pf-social-btn:hover svg {
    transform: scale(1.15) rotate(-6deg);
}

/* ---------- Headings ---------- */
.pf-heading {
    margin-bottom: 1.5rem;
}

.pf-heading h3 {
    margin: 0 0 0.6rem;
    font-size: 1.1rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    color: var(--f-white);
}

.pf-heading span {
    display: block;
    width: 0;
    height: 3px;
    background: var(--f-blue);
    border-radius: 3px;
    transition: width 0.8s ease 0.4s;
}

.pf-footer.is-in .pf-heading span {
    width: 40px;
}

/* ---------- Links ---------- */
.pf-link-columns {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem 1.25rem;
}

.pf-list {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin: 0;
    padding: 0;
    list-style: none;
}

.pf-link {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.35rem 0;
    font-size: 0.95rem;
    line-height: 1.4;
    color: rgba(255, 255, 255, 0.82);
    text-decoration: none;
    transition: color 0.25s ease, transform 0.25s ease;
}

.pf-link-arrow {
    display: inline-flex;
    align-self: flex-start;
    margin-top: 0.1rem;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    color: var(--f-white);
    background: rgba(255, 255, 255, 0.12);
    border-radius: 50%;
    flex-shrink: 0;
    transition: background 0.25s ease, transform 0.25s ease;
}

.pf-link-arrow svg {
    width: 12px;
    height: 12px;
}

.pf-link-text {
    position: relative;
    min-width: 0;
    overflow-wrap: anywhere;
}

.pf-link-text::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: -3px;
    height: 2px;
    background: var(--f-white);
    border-radius: 2px;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}

.pf-link:hover {
    color: var(--f-white);
    transform: translateX(6px);
}

.pf-link:hover .pf-link-arrow {
    background: var(--f-blue);
    transform: scale(1.12);
}

.pf-link:hover .pf-link-text::after {
    transform: scaleX(1);
}

/* ---------- Floating WhatsApp ---------- */
.pf-wa {
    position: fixed;
    right: max(1.25rem, env(safe-area-inset-right));
    bottom: calc(3rem + env(safe-area-inset-bottom, 0px));
    z-index: 60;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
    animation: pf-wa-in 0.7s cubic-bezier(0.2, 1.2, 0.3, 1) 0.8s both;
}

/* label that slides out on hover */
.pf-wa-tip {
    padding: 0.55rem 1.05rem;
    font-size: 0.875rem;
    font-weight: 600;
    white-space: nowrap;
    color: var(--f-white);
    background: var(--f-black);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 999px;
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.35);
    opacity: 0;
    transform: translateX(14px);
    pointer-events: none;
    transition: opacity 0.25s ease, transform 0.25s ease;
}

.pf-wa:hover .pf-wa-tip,
.pf-wa:focus-visible .pf-wa-tip {
    opacity: 1;
    transform: none;
}

.pf-wa-btn {
    position: relative;
    display: grid;
    place-items: center;
    width: 60px;
    height: 60px;
    color: var(--f-white);
    background: var(--f-grad);
    border: 2px solid var(--f-white);
    border-radius: 50%;
    box-shadow: 0 10px 26px rgba(10, 127, 194, 0.55), 0 2px 6px rgba(0, 0, 0, 0.3);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.pf-wa-btn svg {
    width: 30px;
    height: 30px;
    transition: transform 0.25s ease;
}

.pf-wa:hover .pf-wa-btn {
    transform: translateY(-4px) scale(1.06);
    box-shadow: 0 16px 32px rgba(10, 127, 194, 0.65), 0 2px 6px rgba(0, 0, 0, 0.3);
}

.pf-wa:hover .pf-wa-btn svg {
    transform: rotate(-8deg) scale(1.08);
}

.pf-wa:active .pf-wa-btn {
    transform: scale(0.95);
}

.pf-wa:focus-visible {
    outline: none;
}

.pf-wa:focus-visible .pf-wa-btn {
    outline: 3px solid var(--f-white);
    outline-offset: 3px;
}

/* attention ring */
.pf-wa-ring {
    position: absolute;
    inset: -2px;
    border: 2px solid var(--f-blue);
    border-radius: 50%;
    pointer-events: none;
    animation: pf-wa-ping 2.4s ease-out infinite;
}

@keyframes pf-wa-ping {
    0% { transform: scale(1); opacity: 0.9; }
    80%, 100% { transform: scale(1.65); opacity: 0; }
}

@keyframes pf-wa-in {
    from { opacity: 0; transform: translateY(24px) scale(0.6); }
    to { opacity: 1; transform: none; }
}

/* ---------- Bottom bar ---------- */
.pf-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    padding: 1.25rem 0 1.5rem;
    border-top: 1px solid rgba(255, 255, 255, 0.18);
}

.pf-bottom p {
    margin: 0;
    font-size: 0.88rem;
    color: rgba(255, 255, 255, 0.8);
}

.pf-legal {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
}

.pf-legal button {
    position: relative;
    padding: 0.2rem 0;
    font-size: 0.88rem;
    color: rgba(255, 255, 255, 0.85);
    background: none;
    border: 0;
    cursor: pointer;
    transition: color 0.25s ease;
}

.pf-legal button::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: -2px;
    height: 2px;
    background: var(--f-blue);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}

.pf-legal button:hover {
    color: var(--f-white);
}

.pf-legal button:hover::after {
    transform: scaleX(1);
}

.pf-social-btn:focus-visible,
.pf-link:focus-visible,
.pf-legal button:focus-visible {
    outline: 2px solid var(--f-white);
    outline-offset: 3px;
}

/* ---------- Responsive ---------- */
@media (max-width: 1199px) {
    .pf-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 767px) {
    .pf-wa {
        bottom: calc(2.25rem + env(safe-area-inset-bottom, 0px));
    }

    .pf-wa-btn {
        width: 54px;
        height: 54px;
    }

    .pf-wa-btn svg {
        width: 27px;
        height: 27px;
    }

    .pf-footer {
        padding-top: 3.5rem;
    }

    .pf-container {
        padding: 0 1.25rem;
    }

    .pf-grid {
        grid-template-columns: 1fr;
        gap: 2.25rem;
    }

    .pf-bottom {
        flex-direction: column;
        align-items: flex-start;
    }
}


@media (prefers-reduced-motion: reduce) {
    .pf-footer::before,
    .pf-footer::after {
        animation: none;
    }

    .pf-reveal {
        opacity: 1;
        transform: none;
        transition: none;
    }

    .pf-heading span {
        width: 40px;
        transition: none;
    }

    .pf-social-btn,
    .pf-link {
        transition: none;
    }

    .pf-wa,
    .pf-wa-ring {
        animation: none;
    }
}
</style>