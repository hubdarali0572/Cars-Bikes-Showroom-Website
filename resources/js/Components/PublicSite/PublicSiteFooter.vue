<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import InstitutionLogo from "@/Components/PublicSite/InstitutionLogo.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import PublicModal from "@/Components/PublicSite/PublicModal.vue";

const cms = computed(() => usePage().props.institution || {});
const name = computed(() => cms.value.name || "Technofog");
const phone = computed(() => cms.value.phone || "+1 (214) 477-9291");
const year = computed(() => new Date().getFullYear());
const legal = ref(null);
const social = computed(() => ({
    linkedin: cms.value.social?.linkedin || "https://www.linkedin.com",
    facebook: cms.value.social?.facebook || "https://www.facebook.com",
    instagram: cms.value.social?.instagram || "https://www.instagram.com",
    email: cms.value.email
        ? `mailto:${cms.value.email}`
        : route("publicSite.contact"),
}));

const legalCopy = {
    privacy: {
        title: "Privacy Policy",
        body: "Technofog uses information submitted through this website to respond to enquiries and provide requested services. Personal information is not sold to third parties.",
    },
    terms: {
        title: "Terms & Conditions",
        body: "Website content is provided for general information about Technofog and its services. Service availability and details may change; agreed work is governed by the applicable proposal or service agreement.",
    },
    accessibility: {
        title: "Accessibility",
        body: "We aim to keep this website usable with keyboard navigation, readable contrast, and descriptive labels. If you encounter a barrier, please contact us through the Contact Us page.",
    },
};

const linkColumns = [
    [
        { label: "About", href: route("publicSite.about") },
        { label: "Team", href: `${route("publicSite.about")}#leadership` },
        { label: "Testimonials", href: route("publicSite.about") },
    ],
    [
        { label: "Services", href: route("publicSite.academics") },
        { label: "News & Blog", href: route("publicSite.news") },
        { label: "Clients", href: route("publicSite.home") },
        { label: "Contact Us", href: route("publicSite.contact") },
    ],
];

const phoneHref = computed(() => `tel:${phone.value.replace(/[^\d+]/g, "")}`);
</script>

<template>
    <footer class="ps-footer">
        <div class="ps-container">
            <div class="ps-footer-grid">
                <div class="ps-footer-brand">
                    <Link
                        :href="route('publicSite.home')"
                        class="ps-brand"
                        :aria-label="name"
                    >
                        <span class="ps-brand-mark">
                            <InstitutionLogo />
                        </span>
                    </Link>
                    <div class="ps-social ps-mt-6">
                        <a
                            :href="social.linkedin"
                            aria-label="LinkedIn"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <PublicIcon name="linkedin" class="h-5 w-5" />
                        </a>
                        <a
                            :href="social.facebook"
                            aria-label="Facebook"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <PublicIcon name="facebook" class="h-5 w-5" />
                        </a>
                        <a
                            :href="social.instagram"
                            aria-label="Instagram"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <PublicIcon name="instagram" class="h-5 w-5" />
                        </a>
                        <a :href="social.email" aria-label="Email">
                            <PublicIcon name="mail" class="h-5 w-5" />
                        </a>
                    </div>
                    <a :href="phoneHref" class="ps-footer-phone">
                        Call Us: {{ phone }}
                    </a>
                </div>

                <div class="ps-footer-links">
                    <div class="ps-footer-heading">
                        <h3>Links</h3>
                        <span aria-hidden="true"></span>
                    </div>
                    <div class="ps-footer-link-columns">
                        <ul
                            v-for="(column, columnIndex) in linkColumns"
                            :key="columnIndex"
                            class="ps-footer-list"
                        >
                            <li v-for="link in column" :key="link.label">
                                <Link :href="link.href">{{ link.label }}</Link>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="ps-footer-partner">
                    <div class="ps-footer-heading">
                        <h3>Trusted Technology Partner</h3>
                        <span aria-hidden="true"></span>
                    </div>
                    <div class="ps-partner-badge" aria-label="Zoho Authorized Partner">
                        <div class="ps-partner-logo">
                            <svg
                                class="ps-partner-symbol"
                                viewBox="0 0 230 90"
                                role="img"
                                aria-label="Zoho"
                            >
                                <rect x="14" y="24" width="57" height="51" rx="9" stroke="#ef292f" />
                                <rect x="68" y="17" width="57" height="51" rx="9" stroke="#14a05a" />
                                <rect x="121" y="22" width="57" height="51" rx="9" stroke="#2872b8" />
                                <rect x="169" y="27" width="48" height="48" rx="9" stroke="#ffb31a" />
                            </svg>
                            <span>ZOHO</span>
                        </div>
                        <div class="ps-partner-copy">
                            <strong>Zoho</strong>
                            <span>Authorized<br />Partner</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="ps-footer-bottom">
                <p class="ps-mb-0">© {{ year }} {{ name }}. All Rights Reserved.</p>
                <div class="ps-footer-legal">
                    <button type="button" @click="legal = 'privacy'">Privacy Policy</button>
                    <button type="button" @click="legal = 'terms'">Terms &amp; Conditions</button>
                    <button type="button" @click="legal = 'accessibility'">Accessibility</button>
                </div>
            </div>
        </div>
        <PublicModal
            :open="Boolean(legal)"
            :title="legal ? legalCopy[legal].title : ''"
            @close="legal = null"
        >
            <p v-if="legal">{{ legalCopy[legal].body }}</p>
        </PublicModal>
    </footer>
</template>
