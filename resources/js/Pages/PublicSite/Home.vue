<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import PublicIcon from "@/Components/PublicSite/PublicIcon.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

const cms = computed(() => {
    const value = usePage().props.institution;
    return value && typeof value === "object" && !Array.isArray(value)
        ? value
        : {};
});
const type = computed(() => {
    const value = String(cms.value.type || "university").toLowerCase();
    return ["school", "college", "university"].includes(value)
        ? value
        : "university";
});
const typeLabel = computed(() => t(`site.home.type_${type.value}`));

const images = {
    hero: "/images/hero-home.avif",
    classroom:
        "https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=1200&q=80",
    library:
        "https://images.unsplash.com/photo-1521587760476-6c12a4b040da?auto=format&fit=crop&w=1200&q=80",
    computer:
        "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1200&q=80",
    science:
        "https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1200&q=80",
    sports: "https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=1200&q=80",
    auditorium:
        "https://images.unsplash.com/photo-1587825140708-dfaf72ae4b04?auto=format&fit=crop&w=1200&q=80",
    students: "/images/campus-life.jpg",
    cafeteria:
        "https://images.unsplash.com/photo-1567521464027-f127ff144326?auto=format&fit=crop&w=1200&q=80",
    medical:
        "https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1200&q=80",
    hostel:
        "https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=1200&q=80",
    leader: "https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=800&q=80",
};

const statisticsByType = {
    school: [
        { value: 1800, suffix: "+", label: t("site.home.stat_students") },
        { value: 120, suffix: "+", label: t("site.home.stat_faculty") },
        { value: 12, suffix: "+", label: t("site.home.stat_programs") },
    ],
    college: [
        { value: 3200, suffix: "+", label: t("site.home.stat_students") },
        { value: 160, suffix: "+", label: t("site.home.stat_faculty") },
        { value: 18, suffix: "+", label: t("site.home.stat_programs") },
    ],
    university: [
        { value: 5000, suffix: "+", label: t("site.home.stat_students") },
        { value: 250, suffix: "+", label: t("site.home.stat_faculty") },
        { value: 30, suffix: "+", label: t("site.home.stat_programs") },
        { value: 10000, suffix: "+", label: t("site.home.stat_alumni") },
    ],
};

const programCatalog = {
    school: [
        {
            id: "early-years",
            name: t("site.home.program_early_years_name"),
            level: t("site.home.level_foundation"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_early_years_desc"),
        },
        {
            id: "primary",
            name: t("site.home.program_primary_name"),
            level: t("site.home.level_primary"),
            duration: t("site.home.duration_5_years"),
            description: t("site.home.program_primary_desc"),
        },
        {
            id: "middle",
            name: t("site.home.program_middle_name"),
            level: t("site.home.level_middle"),
            duration: t("site.home.duration_3_years"),
            description: t("site.home.program_middle_desc"),
        },
        {
            id: "secondary",
            name: t("site.home.program_secondary_name"),
            level: t("site.home.level_secondary"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_secondary_desc"),
        },
        {
            id: "olevel",
            name: t("site.home.program_olevel_name"),
            level: t("site.home.level_olevel"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_olevel_desc"),
        },
        {
            id: "alevel",
            name: t("site.home.program_alevel_name"),
            level: t("site.home.level_alevel"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_alevel_desc"),
        },
    ],
    college: [
        {
            id: "pre-medical",
            name: t("site.home.program_premedical_name"),
            level: t("site.home.level_intermediate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_premedical_desc"),
        },
        {
            id: "pre-engineering",
            name: t("site.home.program_preengineering_name"),
            level: t("site.home.level_intermediate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_preengineering_desc"),
        },
        {
            id: "ics",
            name: t("site.home.program_ics_name"),
            level: t("site.home.level_intermediate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_ics_desc"),
        },
        {
            id: "icom",
            name: t("site.home.program_icom_name"),
            level: t("site.home.level_intermediate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_icom_desc"),
        },
        {
            id: "adp-cs",
            name: t("site.home.program_adpcs_name"),
            level: t("site.home.level_associate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_adpcs_desc"),
        },
        {
            id: "adp-ba",
            name: t("site.home.program_adpba_name"),
            level: t("site.home.level_associate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_adpba_desc"),
        },
    ],
    university: [
        {
            id: "bscs",
            name: t("site.home.program_bscs_name"),
            level: t("site.home.level_undergraduate"),
            duration: t("site.home.duration_4_years"),
            description: t("site.home.program_bscs_desc"),
        },
        {
            id: "bsse",
            name: t("site.home.program_bsse_name"),
            level: t("site.home.level_undergraduate"),
            duration: t("site.home.duration_4_years"),
            description: t("site.home.program_bsse_desc"),
        },
        {
            id: "bsit",
            name: t("site.home.program_bsit_name"),
            level: t("site.home.level_undergraduate"),
            duration: t("site.home.duration_4_years"),
            description: t("site.home.program_bsit_desc"),
        },
        {
            id: "bba",
            name: t("site.home.program_bba_name"),
            level: t("site.home.level_undergraduate"),
            duration: t("site.home.duration_4_years"),
            description: t("site.home.program_bba_desc"),
        },
        {
            id: "bsmath",
            name: t("site.home.program_bsmath_name"),
            level: t("site.home.level_undergraduate"),
            duration: t("site.home.duration_4_years"),
            description: t("site.home.program_bsmath_desc"),
        },
        {
            id: "mba",
            name: t("site.home.program_mba_name"),
            level: t("site.home.level_graduate"),
            duration: t("site.home.duration_2_years"),
            description: t("site.home.program_mba_desc"),
        },
    ],
};

const leadersByType = {
    school: {
        name: "Dr. Ahmed Khan",
        designation: t("site.home.designation_principal"),
        photo: images.leader,
    },
    college: {
        name: "Dr. Ahmed Khan",
        designation: t("site.home.designation_principal"),
        photo: images.leader,
    },
    university: {
        name: "Dr. Ahmed Khan",
        designation: t("site.home.designation_vice_chancellor"),
        photo: images.leader,
    },
};

const programs = computed(() => {
    const items =
        cms.value.programs ||
        programCatalog[type.value] ||
        programCatalog.university;
    return items.slice(0, type.value === "university" ? 8 : 6);
});
const statistics = computed(
    () => statisticsByType[type.value] || statisticsByType.university,
);
const leader = computed(
    () => leadersByType[type.value] || leadersByType.university,
);

const whyItems = [
    {
        icon: "cap",
        title: t("site.home.why_qualified_title"),
        body: t("site.home.why_qualified_body"),
    },
    {
        icon: "building",
        title: t("site.home.why_modern_title"),
        body: t("site.home.why_modern_body"),
    },
    {
        icon: "flask",
        title: t("site.home.why_labs_title"),
        body: t("site.home.why_labs_body"),
    },
    {
        icon: "monitor",
        title: t("site.home.why_digital_title"),
        body: t("site.home.why_digital_body"),
    },
    {
        icon: "trophy",
        title: t("site.home.why_development_title"),
        body: t("site.home.why_development_body"),
    },
    {
        icon: "briefcase",
        title: t("site.home.why_career_title"),
        body: t("site.home.why_career_body"),
    },
];

const news = [
    {
        title: t("site.home.news_sports_title"),
        date: t("site.home.news_sports_date"),
        category: t("site.home.news_sports_category"),
        icon: "trophy",
        image: images.sports,
        excerpt: t("site.home.news_sports_excerpt"),
    },
    {
        title: t("site.home.news_science_title"),
        date: t("site.home.news_science_date"),
        category: t("site.home.news_science_category"),
        icon: "flask",
        image: images.science,
        excerpt: t("site.home.news_science_excerpt"),
    },
    {
        title: t("site.home.news_session_title"),
        date: t("site.home.news_session_date"),
        category: t("site.home.news_session_category"),
        icon: "clipboard",
        image: images.students,
        excerpt: t("site.home.news_session_excerpt"),
    },
];

const events = [
    {
        date: t("site.home.event_orientation_date"),
        day: "05",
        month: t("site.home.month_sep"),
        title: t("site.home.event_orientation_title"),
        place: t("site.home.event_orientation_place"),
        icon: "users",
    },
    {
        date: t("site.home.event_sports_date"),
        day: "15",
        month: t("site.home.month_sep"),
        title: t("site.home.event_sports_title"),
        place: t("site.home.facility_sports_complex_name"),
        icon: "trophy",
    },
    {
        date: t("site.home.event_ptm_date"),
        day: "20",
        month: t("site.home.month_sep"),
        title: t("site.home.event_ptm_title"),
        place: t("site.home.event_ptm_place"),
        icon: "users",
    },
];

const facilities = [
    {
        name: t("site.home.facility_classrooms_name"),
        image: images.classroom,
        icon: "monitor",
        note: t("site.home.facility_classrooms_note"),
    },
    {
        name: t("site.home.facility_library_name"),
        image: images.library,
        icon: "book",
        note: t("site.home.facility_library_note"),
    },
    {
        name: t("site.home.facility_computer_labs_name"),
        image: images.computer,
        icon: "monitor",
        note: t("site.home.facility_computer_labs_note"),
    },
    {
        name: t("site.home.facility_science_labs_name"),
        image: images.science,
        icon: "flask",
        note: t("site.home.facility_science_labs_note"),
    },
    {
        name: t("site.home.facility_sports_complex_name"),
        image: images.sports,
        icon: "trophy",
        note: t("site.home.facility_sports_complex_note"),
    },
    {
        name: t("site.home.facility_auditorium_name"),
        image: images.auditorium,
        icon: "users",
        note: t("site.home.facility_auditorium_note"),
    },
    {
        name: t("site.home.facility_cafeteria_name"),
        image: images.cafeteria,
        icon: "cafe",
        note: t("site.home.facility_cafeteria_note"),
    },
    {
        name: t("site.home.facility_medical_name"),
        image: images.medical,
        icon: "plus",
        note: t("site.home.facility_medical_note"),
    },
    {
        name: t("site.home.facility_hostel_name"),
        image: images.hostel,
        icon: "building",
        note: t("site.home.facility_hostel_note"),
    },
];

const stats = ref([]);
let observer;

watch(
    statistics,
    (items) => {
        stats.value = items.map((item) => ({ ...item, display: 0 }));
    },
    { immediate: true },
);

const formatNumber = (value) => value.toLocaleString("en-PK");

onMounted(() => {
    const el = document.getElementById("ps-stats");
    if (!el) {
        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            if (!entries[0]?.isIntersecting) {
                return;
            }
            stats.value.forEach((stat, index) => {
                const start = performance.now();
                const tick = (now) => {
                    const progress = Math.min((now - start) / 900, 1);
                    stats.value[index].display = Math.round(
                        stat.value * progress,
                    );
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    }
                };
                requestAnimationFrame(tick);
            });
            observer.disconnect();
        },
        { threshold: 0.35 },
    );

    observer.observe(el);
});

onUnmounted(() => observer?.disconnect());
</script>

<template>
    <PublicSiteLayout>
        <Head :title="t('site.home.page_title')">
            <meta
                head-key="description"
                name="description"
                :content="t('site.home.meta_description')"
            />
            <link
                head-key="canonical"
                rel="canonical"
                :href="route('publicSite.home')"
            />
        </Head>

        <section class="ps-hero">
            <picture>
                <source srcset="/images/hero-home.avif" type="image/avif" />
                <img
                    class="ps-hero-media"
                    src="/images/hero-home.avif"
                    :alt="t('site.home.hero_image_alt')"
                    width="740"
                    height="419"
                    fetchpriority="high"
                    decoding="async"
                    style="object-position: center 42%"
                />
            </picture>
            <div class="ps-hero-overlay" />
            <div class="ps-container">
                <div class="ps-hero-content" data-aos="fade-up">
                    <p class="ps-kicker">
                        {{ t("site.home.hero_kicker") }}
                    </p>
                    <h1 class="ps-h1">{{ t("site.home.hero_title") }}</h1>
                    <p class="ps-lead">
                        {{ t("site.home.hero_lead") }}
                    </p>
                    <div class="ps-hero-facts">
                        <span class="ps-hero-fact">
                            <PublicIcon name="calendar" />
                            {{ t("site.home.hero_fact_established") }}
                        </span>
                        <span class="ps-hero-fact">
                            <PublicIcon name="pin" />
                            Lahore, Pakistan
                        </span>
                        <span class="ps-hero-fact">
                            <PublicIcon name="book" />
                            {{ t("site.home.hero_fact_programmes") }}
                        </span>
                        <span class="ps-hero-fact">
                            <PublicIcon name="clipboard" />
                            {{ t("site.home.hero_fact_admissions") }}
                        </span>
                    </div>
                    <div class="ps-actions ps-hero-actions">
                        <Link
                            :href="route('publicSite.admissions')"
                            class="ps-btn ps-btn-primary"
                        >
                            {{ t("site.home.hero_apply") }}
                        </Link>
                        <Link
                            :href="route('publicSite.academics')"
                            class="ps-btn ps-btn-outline"
                        >
                            {{ t("site.home.hero_explore") }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section class="ps-section ps-section-muted py-20">
            <div class="ps-container grid lg:grid-cols-12 gap-12 items-center">
                <!-- Left Content Side -->
                <div class="lg:col-span-6" data-aos="fade-right">
                    <!-- Professional Kicker with letter spacing -->
                    <span
                        class="text-primary font-bold uppercase tracking-widest text-sm mb-4 block"
                    >
                        {{ t("site.home.about_kicker") }}
                    </span>

                    <!-- Heading with a subtle accent line -->
                    <h2
                        class="text-4xl lg:text-5xl font-extrabold text-slate-900 leading-tight mb-6 relative"
                    >
                        {{ t("site.home.about_title") }}
                        <span
                            class="block h-1.5 w-20 bg-primary mt-4 rounded-full"
                        ></span>
                    </h2>

                    <!-- Description with better line height and color contrast -->
                    <p
                        class="text-lg text-slate-600 leading-relaxed mb-8 max-w-lg"
                    >
                        {{ t("site.home.about_body") }}
                    </p>

                    <div class="ps-actions">
                        <Link
                            :href="route('publicSite.about')"
                            class="ps-btn ps-btn-primary shadow-lg hover:shadow-xl transition-all px-8 py-3 rounded-md"
                        >
                            {{ t("site.home.about_cta") }}
                        </Link>
                    </div>
                </div>

                <!-- Right Stats Side -->
                <div
                    id="ps-stats"
                    class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-6"
                    data-aos="fade-left"
                >
                    <article
                        v-for="stat in stats"
                        :key="stat.label"
                        class="bg-white p-8 rounded-xl border border-slate-100 shadow-sm hover:shadow-md transition-shadow duration-300"
                    >
                        <p class="text-3xl font-bold text-primary mb-2">
                            {{ formatNumber(stat.display) }}{{ stat.suffix }}
                        </p>
                        <p
                            class="text-slate-500 font-medium uppercase tracking-wide text-xs"
                        >
                            {{ stat.label }}
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <section class="ps-section ps-programs">
            <div class="ps-container">
                <div class="ps-programs-head" data-aos="fade-up">
                    <p class="ps-programs-kicker">
                        {{ t("site.home.programs_kicker") }}
                    </p>
                    <h2 class="ps-programs-title">
                        {{ t("site.home.programs_title") }}
                    </h2>
                    <span class="ps-programs-rule" aria-hidden="true" />
                    <p class="ps-programs-lead">
                        {{
                            t("site.home.programs_lead", {
                                type: typeLabel.toLowerCase(),
                            })
                        }}
                    </p>
                </div>
                <div class="ps-programs-grid">
                    <Link
                        v-for="(program, index) in programs"
                        :key="program.id"
                        :href="`${route('publicSite.academics')}?program=${program.id}`"
                        class="ps-program-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 90"
                    >
                        <span class="ps-program-card-accent" aria-hidden="true" />
                        <div class="ps-program-card-top">
                            <span class="ps-program-icon">
                                <PublicIcon name="book" />
                            </span>
                            <span class="ps-program-level">{{ program.level }}</span>
                        </div>
                        <h3 class="ps-program-name">{{ program.name }}</h3>
                        <p class="ps-program-copy">{{ program.description }}</p>
                        <div class="ps-program-card-foot">
                            <span class="ps-program-duration">
                                <PublicIcon name="calendar" />
                                {{ program.duration }}
                            </span>
                            <span class="ps-program-cta">
                                {{ t("site.home.program_cta") }}
                                <PublicIcon name="arrow" />
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <section class="ps-section ps-section-muted ps-why">
            <div class="ps-container">
                <div class="ps-why-head" data-aos="fade-up">
                    <p class="ps-why-kicker">
                        {{ t("site.home.why_kicker") }}
                    </p>
                    <h2 class="ps-why-title">{{ t("site.home.why_title") }}</h2>
                    <span class="ps-why-rule" aria-hidden="true" />
                    <p class="ps-why-lead">
                        {{ t("site.home.why_lead") }}
                    </p>
                </div>
                <div class="ps-why-grid">
                    <article
                        v-for="(item, index) in whyItems"
                        :key="item.title"
                        class="ps-why-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 90"
                    >
                        <div class="ps-why-card-top">
                            <span class="ps-why-icon" aria-hidden="true">
                                <PublicIcon :name="item.icon" />
                            </span>
                            <span class="ps-why-index">
                                {{ String(index + 1).padStart(2, "0") }}
                            </span>
                        </div>
                        <h3 class="ps-why-name">{{ item.title }}</h3>
                        <p class="ps-why-copy">{{ item.body }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="ps-section ps-leader">
            <div class="ps-container">
                <div class="ps-leader-head" data-aos="fade-up">
                    <p class="ps-leader-kicker">
                        {{ t("site.home.leader_kicker") }}
                    </p>
                    <h2 class="ps-leader-title">
                        {{
                            t("site.home.leader_title", {
                                designation: leader.designation,
                            })
                        }}
                    </h2>
                    <span class="ps-leader-rule" aria-hidden="true" />
                    <p class="ps-leader-lead">
                        {{
                            t("site.home.leader_lead", {
                                name: leader.name,
                            })
                        }}
                    </p>
                </div>

                <article class="ps-leader-card" data-aos="fade-up">
                    <div class="ps-leader-media">
                        <img
                            :src="leader.photo"
                            :alt="leader.name"
                            width="800"
                            height="1200"
                            loading="lazy"
                            decoding="async"
                        />
                        <span class="ps-leader-media-badge">
                            <PublicIcon name="cap" />
                            {{ leader.designation }}
                        </span>
                    </div>
                    <div class="ps-leader-body">
                        <span class="ps-leader-quote-icon" aria-hidden="true">
                            <PublicIcon name="quote" />
                        </span>
                        <blockquote class="ps-leader-quote">
                            {{ t("site.home.leader_quote") }}
                        </blockquote>
                        <div class="ps-leader-person">
                            <span class="ps-leader-person-icon" aria-hidden="true">
                                <PublicIcon name="user" />
                            </span>
                            <div>
                                <p class="ps-leader-name">{{ leader.name }}</p>
                                <p class="ps-leader-role">{{ leader.designation }}</p>
                            </div>
                        </div>
                        <Link
                            :href="`${route('publicSite.about')}#leadership`"
                            class="ps-btn ps-btn-primary"
                        >
                            {{ t("site.home.leader_cta") }}
                            <PublicIcon name="arrow" />
                        </Link>
                    </div>
                </article>
            </div>
        </section>

        <section class="ps-section ps-section-muted ps-updates">
            <div class="ps-container">
                <div class="ps-updates-head" data-aos="fade-up">
                    <p class="ps-updates-kicker">
                        {{ t("site.home.updates_kicker") }}
                    </p>
                    <h2 class="ps-updates-title">
                        {{ t("site.home.updates_title") }}
                    </h2>
                    <span class="ps-updates-rule" aria-hidden="true" />
                    <p class="ps-updates-lead">
                        {{ t("site.home.updates_lead") }}
                    </p>
                </div>
                <div class="ps-updates-grid">
                    <div class="ps-updates-col">
                        <h3 class="ps-updates-col-title">
                            <PublicIcon name="bell" />
                            {{ t("site.home.latest_news") }}
                        </h3>
                        <div class="ps-updates-list">
                        <Link
                            v-for="(item, index) in news"
                            :key="item.title"
                            :href="route('publicSite.news')"
                            class="ps-news-card"
                            data-aos="fade-up"
                            :data-aos-delay="index * 80"
                        >
                            <span class="ps-news-thumb">
                                <img
                                    :src="item.image"
                                    :alt="item.title"
                                    width="1200"
                                    height="800"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </span>
                            <span class="ps-news-body">
                                <span class="ps-news-meta">
                                    <span class="ps-news-cat">
                                        <PublicIcon :name="item.icon" />
                                        {{ item.category }}
                                    </span>
                                    <span class="ps-news-date">
                                        <PublicIcon name="calendar" />
                                        {{ item.date }}
                                    </span>
                                </span>
                                <span class="ps-news-name">{{ item.title }}</span>
                                <span class="ps-news-copy">{{ item.excerpt }}</span>
                            </span>
                        </Link>
                        </div>
                    </div>
                    <div class="ps-updates-col">
                        <h3 class="ps-updates-col-title">
                            <PublicIcon name="calendar" />
                            {{ t("site.home.upcoming_events") }}
                        </h3>
                        <div class="ps-updates-list">
                        <article
                            v-for="(event, index) in events"
                            :key="event.title"
                            class="ps-event-card"
                            data-aos="fade-up"
                            :data-aos-delay="index * 80"
                        >
                            <div class="ps-event-date" aria-hidden="true">
                                <span class="ps-event-day">{{ event.day }}</span>
                                <span class="ps-event-month">{{ event.month }}</span>
                            </div>
                            <div class="ps-event-body">
                                <h3 class="ps-event-name">{{ event.title }}</h3>
                                <p class="ps-event-meta">
                                    <span>
                                        <PublicIcon name="calendar" />
                                        {{ event.date }}
                                    </span>
                                    <span>
                                        <PublicIcon name="pin" />
                                        {{ event.place }}
                                    </span>
                                </p>
                            </div>
                            <span class="ps-event-icon" aria-hidden="true">
                                <PublicIcon :name="event.icon" />
                            </span>
                        </article>
                        </div>
                    </div>
                </div>
                <div class="ps-updates-cta">
                    <Link
                        :href="route('publicSite.news')"
                        class="ps-btn ps-btn-primary"
                    >
                        {{ t("site.home.updates_cta") }}
                        <PublicIcon name="arrow" />
                    </Link>
                </div>
            </div>
        </section>

        <section class="ps-section ps-facilities">
            <div class="ps-container">
                <div class="ps-facilities-head" data-aos="fade-up">
                    <p class="ps-facilities-kicker">
                        {{ t("site.home.facilities_kicker") }}
                    </p>
                    <h2 class="ps-facilities-title">
                        {{ t("site.home.facilities_title") }}
                    </h2>
                    <span class="ps-facilities-rule" aria-hidden="true" />
                    <p class="ps-facilities-lead">
                        {{ t("site.home.facilities_lead") }}
                    </p>
                </div>
                <div class="ps-facilities-grid">
                    <Link
                        v-for="(item, index) in facilities"
                        :key="item.name"
                        :href="route('publicSite.campus')"
                        class="ps-facility-card"
                        data-aos="fade-up"
                        :data-aos-delay="(index % 3) * 90"
                    >
                        <img
                            :src="item.image"
                            :alt="item.name"
                            width="1200"
                            height="800"
                            loading="lazy"
                            decoding="async"
                        />
                        <span class="ps-facility-shade" aria-hidden="true" />
                        <span class="ps-facility-icon">
                            <PublicIcon :name="item.icon" />
                        </span>
                        <span class="ps-facility-copy">
                            <span class="ps-facility-name">{{ item.name }}</span>
                            <span class="ps-facility-note">{{ item.note }}</span>
                        </span>
                    </Link>
                </div>
            </div>
        </section>
    </PublicSiteLayout>
</template>
