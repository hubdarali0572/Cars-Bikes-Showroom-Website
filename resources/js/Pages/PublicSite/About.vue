<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicPageHero from "@/Components/PublicSite/PublicPageHero.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

const cms = computed(() => {
    const value = usePage().props.institution;
    return value && typeof value === "object" && !Array.isArray(value) ? value : {};
});
const name = computed(() => cms.value.name || "Bright Future Educational Institute");
const established = computed(() => cms.value.established || 2010);
const type = computed(() => {
    const value = String(cms.value.type || "university").toLowerCase();
    return ["school", "college", "university"].includes(value) ? value : "university";
});

const images = {
    leader: "https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=400&h=400&q=80",
    faculty1: "https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=400&h=400&q=80",
    faculty2: "https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=400&h=400&q=80",
    faculty3: "https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=400&h=400&q=80",
    faculty4: "https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=400&h=400&q=80",
    faculty5: "https://images.unsplash.com/photo-1594824476967-48c8b964273f?auto=format&fit=crop&w=400&h=400&q=80",
    faculty6: "https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=400&h=400&q=80",
    faculty7: "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=400&h=400&q=80",
    faculty8: "https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=400&h=400&q=80",
};

const leadership = computed(() => {
    if (cms.value.leadership) {
        return cms.value.leadership;
    }

    const heads = {
        school: {
            name: "Dr. Ahmed Khan",
            designation: t("site.about.role_principal"),
            qualification: "PhD Education, University of the Punjab",
            experience: t("site.about.exp_principal_school"),
            photo: images.leader,
        },
        college: {
            name: "Dr. Ahmed Khan",
            designation: t("site.about.role_principal"),
            qualification: "PhD Physics, Quaid-i-Azam University",
            experience: t("site.about.exp_principal_college"),
            photo: images.leader,
        },
        university: {
            name: "Dr. Ahmed Khan",
            designation: t("site.about.role_vc"),
            qualification: "PhD Computer Science, University of Cambridge",
            experience: t("site.about.exp_vc"),
            photo: images.leader,
        },
    };

    const roles = {
        school: [
            { name: "Ms. Ayesha Malik", designation: t("site.about.role_vice_principal"), qualification: "MPhil Education", experience: t("site.about.exp_years_16"), photo: images.faculty1 },
            { name: "Mr. Imran Qureshi", designation: t("site.about.role_academic_director"), qualification: "MS Mathematics", experience: t("site.about.exp_years_14"), photo: images.faculty2 },
            { name: "Dr. Sana Raza", designation: t("site.about.role_head_secondary"), qualification: "PhD Computer Science", experience: t("site.about.exp_years_12"), photo: images.faculty3 },
            { name: "Mr. Hassan Ali", designation: t("site.about.role_head_primary"), qualification: "MBA, MPhil Management", experience: t("site.about.exp_years_15"), photo: images.faculty4 },
            { name: "Dr. Nadia Sheikh", designation: t("site.about.role_head_student_affairs"), qualification: "PhD Educational Leadership", experience: t("site.about.exp_years_18"), photo: images.faculty5 },
            { name: "Mr. Usman Tariq", designation: t("site.about.role_head_examinations"), qualification: "MEd Assessment", experience: t("site.about.exp_years_13"), photo: images.faculty6 },
            { name: "Mr. Bilal Ahmad", designation: t("site.about.role_head_administration"), qualification: "MBA", experience: t("site.about.exp_years_11"), photo: images.faculty7 },
            { name: "Ms. Hina Farooq", designation: t("site.about.role_head_early_years"), qualification: "MA Education", experience: t("site.about.exp_years_10"), photo: images.faculty8 },
        ],
        college: [
            { name: "Ms. Ayesha Malik", designation: t("site.about.role_vice_principal"), qualification: "MPhil Education", experience: t("site.about.exp_years_16"), photo: images.faculty1 },
            { name: "Mr. Imran Qureshi", designation: t("site.about.role_academic_director"), qualification: "MS Mathematics", experience: t("site.about.exp_years_14"), photo: images.faculty2 },
            { name: "Dr. Sana Raza", designation: t("site.about.role_head_cs"), qualification: "PhD Computer Science", experience: t("site.about.exp_years_12"), photo: images.faculty3 },
            { name: "Mr. Hassan Ali", designation: t("site.about.role_head_science"), qualification: "MBA, MPhil Management", experience: t("site.about.exp_years_15"), photo: images.faculty4 },
            { name: "Dr. Nadia Sheikh", designation: t("site.about.role_head_student_affairs"), qualification: "PhD Educational Leadership", experience: t("site.about.exp_years_18"), photo: images.faculty5 },
            { name: "Mr. Usman Tariq", designation: t("site.about.role_controller_examinations"), qualification: "MEd Assessment", experience: t("site.about.exp_years_13"), photo: images.faculty6 },
            { name: "Mr. Bilal Ahmad", designation: t("site.about.role_director_administration"), qualification: "MBA", experience: t("site.about.exp_years_11"), photo: images.faculty7 },
            { name: "Ms. Hina Farooq", designation: t("site.about.role_head_commerce"), qualification: "MCom, MPhil", experience: t("site.about.exp_years_10"), photo: images.faculty8 },
        ],
        university: [
            { name: "Prof. Khalid Mehmood", designation: t("site.about.role_pro_vc"), qualification: "PhD Engineering", experience: t("site.about.exp_years_21"), photo: images.faculty7 },
            { name: "Ms. Ayesha Malik", designation: t("site.about.role_registrar"), qualification: "MPhil Education", experience: t("site.about.exp_years_16"), photo: images.faculty1 },
            { name: "Mr. Imran Qureshi", designation: t("site.about.role_academic_director"), qualification: "MS Mathematics", experience: t("site.about.exp_years_14"), photo: images.faculty2 },
            { name: "Dr. Sana Raza", designation: t("site.about.role_head_cs"), qualification: "PhD Computer Science", experience: t("site.about.exp_years_12"), photo: images.faculty3 },
            { name: "Mr. Hassan Ali", designation: t("site.about.role_head_business"), qualification: "MBA, MPhil Management", experience: t("site.about.exp_years_15"), photo: images.faculty4 },
            { name: "Dr. Nadia Sheikh", designation: t("site.about.role_director_qec"), qualification: "PhD Educational Leadership", experience: t("site.about.exp_years_18"), photo: images.faculty5 },
            { name: "Mr. Usman Tariq", designation: t("site.about.role_controller_examinations"), qualification: "MEd Assessment", experience: t("site.about.exp_years_13"), photo: images.faculty6 },
            { name: "Ms. Hina Farooq", designation: t("site.about.role_director_student_affairs"), qualification: "MA Education", experience: t("site.about.exp_years_10"), photo: images.faculty8 },
        ],
    };

    return [heads[type.value] || heads.university, ...(roles[type.value] || roles.university)];
});

const values = computed(() => [
    { title: t("site.about.value_excellence_title"), icon: "star", body: t("site.about.value_excellence_body") },
    { title: t("site.about.value_integrity_title"), icon: "check", body: t("site.about.value_integrity_body") },
    { title: t("site.about.value_innovation_title"), icon: "flask", body: t("site.about.value_innovation_body") },
    { title: t("site.about.value_respect_title"), icon: "users", body: t("site.about.value_respect_body") },
    { title: t("site.about.value_leadership_title"), icon: "cap", body: t("site.about.value_leadership_body") },
    { title: t("site.about.value_responsibility_title"), icon: "briefcase", body: t("site.about.value_responsibility_body") },
]);

const achievements = computed(() => {
    const programCount = type.value === "university" ? "30+" : type.value === "college" ? "18+" : "12+";
    const items = [
        { title: t("site.about.achievement_years_title"), body: t("site.about.achievement_years_body") },
        { title: t("site.about.achievement_success_title"), body: t("site.about.achievement_success_body") },
        { title: t("site.about.achievement_programs_title", { count: programCount }), body: t("site.about.achievement_programs_body") },
        { title: t("site.about.achievement_recognition_title"), body: t("site.about.achievement_recognition_body") },
        { title: t("site.about.achievement_accredited_title"), body: t("site.about.achievement_accredited_body") },
    ];

    if (type.value !== "school") {
        items.push({ title: t("site.about.achievement_alumni_title"), body: t("site.about.achievement_alumni_body") });
    }

    return items;
});

const accreditation = computed(() => cms.value.accreditation || []);
const objectives = computed(() => [
    t("site.about.objective_1"),
    t("site.about.objective_2"),
    t("site.about.objective_3"),
    t("site.about.objective_4"),
    t("site.about.objective_5"),
]);
</script>

<template>
    <PublicSiteLayout>
        <Head :title="t('site.about.page_title')">
            <meta
                head-key="description"
                name="description"
                :content="t('site.about.meta_description')"
            />
            <link head-key="canonical" rel="canonical" :href="route('publicSite.about')" />
        </Head>

        <PublicPageHero
            image="/images/hero-about.jpg"
            object-position="center 40%"
            :alt="t('site.about.hero_alt')"
            :kicker="t('site.about.hero_kicker')"
            :title="t('site.about.hero_title')"
            :description="t('site.about.hero_description', { established, name })"
            :crumbs="[{ label: t('site.about.crumb_about') }]"
            :facts="[
                { icon: 'calendar', label: t('site.about.fact_established', { year: established }) },
                { icon: 'pin', label: 'Lahore, Pakistan' },
                { icon: 'cap', label: t('site.about.fact_academic_excellence') },
                { icon: 'users', label: t('site.about.fact_leadership_character') },
            ]"
        />

        <section class="ps-section">
            <div class="ps-container ps-grid p-8">
                <h2 class="ps-h2">{{ t('site.about.history_title') }}</h2>
                <p class="ps-lead">
                    {{ t('site.about.history_body') }}
                </p>
                <h2 class="ps-h2 ps-mt-8">{{ t('site.about.philosophy_title') }}</h2>
                <p class="ps-lead">
                    {{ t('site.about.philosophy_body') }}
                </p>
                <h2 class="ps-h2 ps-mt-8">{{ t('site.about.objectives_title') }}</h2>
                <ul class="ps-mt-4" style="display: grid; gap: 0.6rem; padding-left: 1.1rem">
                    <li v-for="item in objectives" :key="item">{{ item }}</li>
                </ul>
                <h2 class="ps-h2 ps-mt-8">{{ t('site.about.community_title') }}</h2>
                <p class="ps-lead">
                    {{ t('site.about.community_body') }}
                </p>
            </div>
        </section>

        <section id="vision" class="ps-section ps-section-muted">
            <div class="ps-container ps-grid ps-grid-2">
                <article class="ps-card" data-aos="fade-right">
                    <p class="ps-kicker">{{ t('site.about.vision_kicker') }}</p>
                    <h2 class="ps-h2">{{ t('site.about.vision_title') }}</h2>
                    <p class="ps-lead">
                        {{ t('site.about.vision_body') }}
                    </p>
                </article>
                <article class="ps-card" data-aos="fade-left">
                    <p class="ps-kicker">{{ t('site.about.mission_kicker') }}</p>
                    <h2 class="ps-h2">{{ t('site.about.mission_title') }}</h2>
                    <p class="ps-lead">
                        {{ t('site.about.mission_body') }}
                    </p>
                </article>
            </div>
        </section>

        <section class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head center" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t('site.about.values_title') }}</h2>
                </div>
                <div class="ps-grid ps-grid-3">
                    <article
                        v-for="(value, index) in values"
                        :key="value.title"
                        class="ps-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 90"
                    >
                        <span class="ps-card-icon">
                            <PublicIcon :name="value.icon" />
                        </span>
                        <h3 class="ps-h3 ps-mt-4">{{ value.title }}</h3>
                        <p class="ps-muted ps-mt-2">{{ value.body }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="leadership" class="ps-section ps-section-muted">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t('site.about.leadership_title') }}</h2>
                    <p class="ps-lead">{{ t('site.about.leadership_lead') }}</p>
                </div>
                <div class="ps-grid ps-grid-3">
                    <article
                        v-for="(person, index) in leadership"
                        :key="person.name"
                        class="ps-card ps-card-profile"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <div class="ps-card-profile-head">
                            <span class="ps-card-avatar-wrap">
                                <img
                                    class="ps-card-avatar"
                                    :src="person.photo"
                                    :alt="person.name"
                                />
                            </span>
                        </div>
                        <div class="ps-card-profile-body">
                            <h3 class="ps-h3">{{ person.name }}</h3>
                            <p class="ps-card-role">{{ person.designation }}</p>
                            <p class="ps-muted">{{ person.qualification }}</p>
                            <p class="ps-caption">{{ person.experience }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="achievements" class="ps-section">
            <div class="ps-container">
                <div class="ps-section-head" data-aos="fade-up">
                    <h2 class="ps-h2">{{ t('site.about.achievements_title') }}</h2>
                </div>
                <div class="ps-grid ps-grid-3">
                    <article
                        v-for="(item, index) in achievements"
                        :key="item.title"
                        class="ps-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 80"
                    >
                        <h3 class="ps-h3">{{ item.title }}</h3>
                        <p class="ps-muted ps-mt-2">{{ item.body }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="ps-section ps-section-muted">
            <div class="ps-container">
                <h2 class="ps-h2">{{ t('site.about.accreditation_title') }}</h2>
                <div v-if="accreditation.length" class="ps-grid ps-grid-4 ps-mt-6">
                    <article v-for="item in accreditation" :key="item.title" class="ps-card">
                        {{ item.title }}
                    </article>
                </div>
                <p v-else class="ps-empty ps-mt-4">
                    {{ t('site.about.accreditation_empty') }}
                </p>
            </div>
        </section>
    </PublicSiteLayout>
</template>
