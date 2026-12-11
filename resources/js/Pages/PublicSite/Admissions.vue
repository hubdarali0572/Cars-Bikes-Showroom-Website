<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicAccordion from "@/Components/PublicSite/PublicAccordion.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

const cms = computed(() => {
    const value = usePage().props.institution;
    return value && typeof value === "object" && !Array.isArray(value) ? value : {};
});
const type = computed(() => {
    const value = String(cms.value.type || "university").toLowerCase();
    return ["school", "college", "university"].includes(value) ? value : "university";
});
const typeLabel = computed(
    () => ({
        school: t("site.admissions.type_school"),
        college: t("site.admissions.type_college"),
        university: t("site.admissions.type_university"),
    })[type.value],
);
const studentPortalUrl = computed(() => cms.value.student_portal_url || "/login");

const steps = computed(() => [
    { step: 1, title: t("site.admissions.step_1_title"), body: t("site.admissions.step_1_body") },
    { step: 2, title: t("site.admissions.step_2_title"), body: t("site.admissions.step_2_body") },
    { step: 3, title: t("site.admissions.step_3_title"), body: t("site.admissions.step_3_body") },
    { step: 4, title: t("site.admissions.step_4_title"), body: t("site.admissions.step_4_body") },
    { step: 5, title: t("site.admissions.step_5_title"), body: t("site.admissions.step_5_body") },
    { step: 6, title: t("site.admissions.step_6_title"), body: t("site.admissions.step_6_body") },
    { step: 7, title: t("site.admissions.step_7_title"), body: t("site.admissions.step_7_body") },
    { step: 8, title: t("site.admissions.step_8_title"), body: t("site.admissions.step_8_body") },
]);

const eligibilityByType = {
    school: [
        { program: t("site.admissions.program_early_years"), level: t("site.admissions.level_foundation"), icon: "star", requirement: t("site.admissions.req_age_3_plus") },
        { program: t("site.admissions.program_primary"), level: t("site.admissions.level_primary"), icon: "book", requirement: t("site.admissions.req_early_years_completion") },
        { program: t("site.admissions.program_middle_school"), level: t("site.admissions.level_middle"), icon: "users", requirement: t("site.admissions.req_primary_completion") },
        { program: t("site.admissions.program_secondary_school"), level: t("site.admissions.level_secondary"), icon: "cap", requirement: t("site.admissions.req_middle_completion") },
        { program: t("site.admissions.program_o_level"), level: t("site.admissions.level_o_level"), icon: "clipboard", requirement: t("site.admissions.req_middle_or_equivalent_aptitude") },
        { program: t("site.admissions.program_a_level"), level: t("site.admissions.level_a_level"), icon: "chart", requirement: t("site.admissions.req_o_level_matric_grades") },
    ],
    college: [
        { program: t("site.admissions.program_fsc_pre_medical"), level: t("site.admissions.level_intermediate"), icon: "heart", requirement: t("site.admissions.req_matric_science_marks") },
        { program: t("site.admissions.program_fsc_pre_engineering"), level: t("site.admissions.level_intermediate"), icon: "cog", requirement: t("site.admissions.req_matric_science_marks") },
        { program: t("site.admissions.program_ics"), level: t("site.admissions.level_intermediate"), icon: "monitor", requirement: t("site.admissions.req_matric_math") },
        { program: t("site.admissions.program_icom"), level: t("site.admissions.level_intermediate"), icon: "briefcase", requirement: t("site.admissions.req_matric_or_equivalent") },
        { program: t("site.admissions.program_adp_cs"), level: t("site.admissions.level_associate_degree"), icon: "monitor", requirement: t("site.admissions.req_intermediate_or_equivalent") },
        { program: t("site.admissions.program_adp_business"), level: t("site.admissions.level_associate_degree"), icon: "briefcase", requirement: t("site.admissions.req_intermediate_or_equivalent") },
    ],
    university: [
        { program: t("site.admissions.program_bs_cs"), level: t("site.admissions.level_undergraduate"), icon: "monitor", requirement: t("site.admissions.req_intermediate_alevel_math") },
        { program: t("site.admissions.program_bs_se"), level: t("site.admissions.level_undergraduate"), icon: "cog", requirement: t("site.admissions.req_intermediate_alevel_math") },
        { program: t("site.admissions.program_bs_it"), level: t("site.admissions.level_undergraduate"), icon: "monitor", requirement: t("site.admissions.req_intermediate_alevel") },
        { program: t("site.admissions.program_bba"), level: t("site.admissions.level_undergraduate"), icon: "briefcase", requirement: t("site.admissions.req_intermediate_alevel") },
        { program: t("site.admissions.program_bs_math"), level: t("site.admissions.level_undergraduate"), icon: "chart", requirement: t("site.admissions.req_intermediate_alevel_math") },
        { program: t("site.admissions.program_mba"), level: t("site.admissions.level_graduate"), icon: "briefcase", requirement: t("site.admissions.req_bachelors_cgpa") },
        { program: t("site.admissions.program_ms"), level: t("site.admissions.level_graduate"), icon: "cap", requirement: t("site.admissions.req_relevant_bachelors") },
        { program: t("site.admissions.program_phd"), level: t("site.admissions.level_doctoral"), icon: "star", requirement: t("site.admissions.req_ms_mphil_relevant") },
    ],
};

const feesByType = {
    school: [
        { program: t("site.admissions.program_early_years"), admission: 15000, tuition: 42000, other: 8000 },
        { program: t("site.admissions.program_primary"), admission: 18000, tuition: 48000, other: 9000 },
        { program: t("site.admissions.program_middle_school"), admission: 20000, tuition: 54000, other: 10000 },
        { program: t("site.admissions.program_o_level"), admission: 25000, tuition: 72000, other: 12000 },
        { program: t("site.admissions.program_a_level"), admission: 28000, tuition: 85000, other: 14000 },
    ],
    college: [
        { program: t("site.admissions.program_fsc_pre_medical"), admission: 20000, tuition: 55000, other: 10000 },
        { program: t("site.admissions.program_fsc_pre_engineering"), admission: 20000, tuition: 55000, other: 10000 },
        { program: t("site.admissions.program_ics"), admission: 22000, tuition: 58000, other: 11000 },
        { program: t("site.admissions.program_icom"), admission: 18000, tuition: 48000, other: 9000 },
        { program: t("site.admissions.program_adp_programs"), admission: 25000, tuition: 65000, other: 12000 },
    ],
    university: [
        { program: t("site.admissions.program_bs_cs"), admission: 25000, tuition: 110000, other: 15000 },
        { program: t("site.admissions.program_bs_se"), admission: 25000, tuition: 115000, other: 15000 },
        { program: t("site.admissions.program_bba"), admission: 22000, tuition: 95000, other: 12000 },
        { program: t("site.admissions.program_mba"), admission: 30000, tuition: 140000, other: 18000 },
        { program: t("site.admissions.program_ms"), admission: 28000, tuition: 125000, other: 16000 },
        { program: t("site.admissions.program_phd"), admission: 35000, tuition: 150000, other: 20000 },
    ],
};

const documents = computed(() => [
    { name: t("site.admissions.doc_cnic_name"), icon: "clipboard", body: t("site.admissions.doc_cnic_body") },
    { name: t("site.admissions.doc_photo_name"), icon: "user", body: t("site.admissions.doc_photo_body") },
    { name: t("site.admissions.doc_certificate_name"), icon: "cap", body: t("site.admissions.doc_certificate_body") },
    { name: t("site.admissions.doc_result_name"), icon: "chart", body: t("site.admissions.doc_result_body") },
    { name: t("site.admissions.doc_domicile_name"), icon: "pin", body: t("site.admissions.doc_domicile_body") },
    { name: t("site.admissions.doc_transfer_name"), icon: "download", body: t("site.admissions.doc_transfer_body") },
]);

const scholarships = computed(() => [
    {
        title: t("site.admissions.scholarship_merit_title"),
        icon: "star",
        eligibility: t("site.admissions.scholarship_merit_eligibility"),
        benefits: t("site.admissions.scholarship_merit_benefits"),
        deadline: t("site.admissions.date_15_sep_2026"),
    },
    {
        title: t("site.admissions.scholarship_need_title"),
        icon: "heart",
        eligibility: t("site.admissions.scholarship_need_eligibility"),
        benefits: t("site.admissions.scholarship_need_benefits"),
        deadline: t("site.admissions.date_15_sep_2026"),
    },
    {
        title: t("site.admissions.scholarship_sports_title"),
        icon: "trophy",
        eligibility: t("site.admissions.scholarship_sports_eligibility"),
        benefits: t("site.admissions.scholarship_sports_benefits"),
        deadline: t("site.admissions.date_10_sep_2026"),
    },
    {
        title: t("site.admissions.scholarship_talent_title"),
        icon: "bolt",
        eligibility: t("site.admissions.scholarship_talent_eligibility"),
        benefits: t("site.admissions.scholarship_talent_benefits"),
        deadline: t("site.admissions.date_10_sep_2026"),
    },
    {
        title: t("site.admissions.scholarship_kinship_title"),
        icon: "users",
        eligibility: t("site.admissions.scholarship_kinship_eligibility"),
        benefits: t("site.admissions.scholarship_kinship_benefits"),
        deadline: t("site.admissions.date_15_sep_2026"),
    },
    {
        title: t("site.admissions.scholarship_financial_title"),
        icon: "briefcase",
        eligibility: t("site.admissions.scholarship_financial_eligibility"),
        benefits: t("site.admissions.scholarship_financial_benefits"),
        deadline: t("site.admissions.deadline_open_session"),
    },
]);

const dates = computed(() => [
    { label: t("site.admissions.date_application_opening_label"), date: t("site.admissions.date_01_aug_2026") },
    { label: t("site.admissions.date_application_deadline_label"), date: t("site.admissions.date_15_sep_2026") },
    { label: t("site.admissions.date_entry_test_label"), date: t("site.admissions.date_22_sep_2026") },
    { label: t("site.admissions.date_interview_label"), date: t("site.admissions.date_28_sep_2026") },
    { label: t("site.admissions.date_merit_list_label"), date: t("site.admissions.date_05_oct_2026") },
    { label: t("site.admissions.date_fee_submission_label"), date: t("site.admissions.date_12_oct_2026") },
]);

const faqs = computed(() => [
    { q: t("site.admissions.faq_1_q"), a: t("site.admissions.faq_1_a") },
    { q: t("site.admissions.faq_2_q"), a: t("site.admissions.faq_2_a") },
    { q: t("site.admissions.faq_3_q"), a: t("site.admissions.faq_3_a") },
    { q: t("site.admissions.faq_4_q"), a: t("site.admissions.faq_4_a") },
    { q: t("site.admissions.faq_5_q"), a: t("site.admissions.faq_5_a") },
    { q: t("site.admissions.faq_6_q"), a: t("site.admissions.faq_6_a") },
]);

const eligibility = computed(() => eligibilityByType[type.value] || eligibilityByType.university);
const fees = computed(() =>
    (feesByType[type.value] || feesByType.university).map((row) => ({
        ...row,
        total: row.admission + row.tuition + row.other,
    })),
);

const rupees = (value) => `Rs ${Number(value).toLocaleString("en-PK")}`;
</script>

<template>
    <PublicSiteLayout>
        <Head :title="t('site.admissions.page_title')">
            <meta
                head-key="description"
                name="description"
                :content="t('site.admissions.meta_description')"
            />
            <link head-key="canonical" rel="canonical" :href="route('publicSite.admissions')" />
        </Head>

        <PublicPageHero
            image="/images/hero-admissions.jpg"
            object-position="center 38%"
            :alt="t('site.admissions.hero_alt')"
            :kicker="t('site.admissions.hero_kicker')"
            :title="t('site.admissions.hero_title')"
            :description="t('site.admissions.hero_description')"
            :crumbs="[{ label: t('site.admissions.crumb_admissions') }]"
            :facts="[
                { icon: 'calendar', label: t('site.admissions.fact_apply_by') },
                { icon: 'clipboard', label: t('site.admissions.fact_entry_test') },
                { icon: 'star', label: t('site.admissions.fact_scholarships') },
                { icon: 'pin', label: t('site.admissions.fact_campus') },
            ]"
        >
            <template #actions>
                <a href="#apply" class="ps-btn ps-btn-primary">{{ t('site.admissions.apply_online') }}</a>
                <Link :href="`${route('publicSite.news')}#downloads`" class="ps-btn ps-btn-outline">
                    {{ t('site.admissions.download_prospectus') }}
                </Link>
            </template>
        </PublicPageHero>

        <section id="eligibility" class="ps-section ps-section-muted">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t('site.admissions.eligibility_title') }}</h2>
                    <p class="ps-lead">{{ t('site.admissions.eligibility_lead', { type: typeLabel.toLowerCase() }) }}</p>
                </div>
                <div class="ps-grid ps-grid-2">
                    <article
                        v-for="(item, index) in eligibility"
                        :key="item.program"
                        class="ps-unit-card ps-unit-card-wide"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 2) * 80"
                    >
                        <span class="ps-unit-card-accent" aria-hidden="true" />
                        <span class="ps-unit-icon" aria-hidden="true">
                            <PublicIcon :name="item.icon" />
                        </span>
                        <div class="ps-unit-wide-copy">
                            <div class="ps-unit-wide-head">
                                <p class="ps-badge">{{ item.level }}</p>
                                <span class="ps-unit-index">{{ String(index + 1).padStart(2, "0") }}</span>
                            </div>
                            <h3 class="ps-unit-name">{{ item.program }}</h3>
                            <p class="ps-unit-copy">{{ item.requirement }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t('site.admissions.documents_title') }}</h2>
                    <p class="ps-lead">{{ t('site.admissions.documents_lead') }}</p>
                </div>
                <div class="ps-grid ps-grid-3">
                    <article
                        v-for="(item, index) in documents"
                        :key="item.name"
                        class="ps-unit-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <span class="ps-unit-card-accent" aria-hidden="true" />
                        <div class="ps-unit-card-top">
                            <span class="ps-unit-icon" aria-hidden="true">
                                <PublicIcon :name="item.icon" />
                            </span>
                            <span class="ps-unit-index">{{ String(index + 1).padStart(2, "0") }}</span>
                        </div>
                        <h3 class="ps-unit-name">{{ item.name }}</h3>
                        <p class="ps-unit-copy">{{ item.body }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="scholarships" class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t('site.admissions.scholarships_title') }}</h2>
                    <p class="ps-lead">{{ t('site.admissions.scholarships_lead') }}</p>
                </div>
                <div class="ps-grid ps-grid-3">
                    <article
                        v-for="(item, index) in scholarships"
                        :key="item.title"
                        class="ps-unit-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <span class="ps-unit-card-accent" aria-hidden="true" />
                        <div class="ps-unit-card-top">
                            <span class="ps-unit-icon" aria-hidden="true">
                                <PublicIcon :name="item.icon" />
                            </span>
                            <span class="ps-unit-index">{{ String(index + 1).padStart(2, "0") }}</span>
                        </div>
                        <h3 class="ps-unit-name">{{ item.title }}</h3>
                        <div class="ps-unit-meta">
                            <p class="ps-unit-meta-row"><strong>{{ t('site.admissions.label_eligibility') }}:</strong> {{ item.eligibility }}</p>
                            <p class="ps-unit-meta-row"><strong>{{ t('site.admissions.label_benefits') }}:</strong> {{ item.benefits }}</p>
                        </div>
                        <p class="ps-unit-deadline">
                            <PublicIcon name="calendar" />
                            <span>{{ t('site.admissions.label_deadline') }}: {{ item.deadline }}</span>
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <section class="ps-section ps-section-muted">
            <div class="ps-container" style="max-width: 48rem">
                <div class="ps-section-head">
                    <h2 class="ps-h2">{{ t('site.admissions.faq_title') }}</h2>
                </div>
                <PublicAccordion v-for="item in faqs" :key="item.q" :question="item.q">
                    {{ item.a }}
                </PublicAccordion>
            </div>
        </section>
    </PublicSiteLayout>
</template>
