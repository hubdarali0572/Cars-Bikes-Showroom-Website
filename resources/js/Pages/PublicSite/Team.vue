<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";

const props = defineProps({
    teams: { type: Array, default: () => [] },
    // tolerate alternate prop names
    clients: { type: Array, default: () => [] },
});

// Showroom Owner Information
const owner = reactive({
    name: "MUHAMMAD ALI MALIK",
    role: "Founder & Managing Director",
    photo: "/images/profile.jpeg",

    message:
        "At Royal Sparks, I believe that buying a vehicle should be an experience built on trust, confidence, and complete peace of mind. Our commitment is not simply to offer great vehicles, but to deliver honesty, quality, and lasting relationships with every customer. Your satisfaction is our greatest achievement, and my team and I take pride in making every journey with Royal Sparks truly worthwhile.",

    promises: [
        "Honest & Transparent Deals",
        "Quality You Can Trust",
        "Service Beyond the Sale",
    ],

    phone: "923003445688",
});

const broken = reactive({});

const plainText = (html) =>
    String(html || "")
        .replace(/<[^>]*>/g, " ")
        .replace(/&nbsp;/g, " ")
        .replace(/&amp;/g, "&")
        .replace(/&quot;/g, '"')
        .replace(/&#0?39;/g, "'")
        .replace(/&lt;/g, "<")
        .replace(/&gt;/g, ">")
        .replace(/\s+/g, " ")
        .trim();

const teamList = computed(() => {
    const src = props.teams?.length ? props.teams : props.clients || [];
    return src.map((m, i) => {
        // the email column may hold a phone number
        const isEmail = String(m.email || "").includes("@");
        const phone = String(m.phone || (isEmail ? "" : m.email) || "")
            .replace(/\D/g, "")
            .replace(/^0/, "92");
        return {
            id: m.id ?? i,
            name: m.name || m.person_name || m.showroom_name || "Team Member",
            designation: m.designation || m.person_role || "",
            department: m.department || "",
            bio: plainText(m.bio || m.review || m.testimonial || ""),
            photo:
                m.photo_url ||
                m.photo_path ||
                m.photo ||
                m.image ||
                m.logo_url ||
                m.logo ||
                null,
            linkedin: m.linkedin_url || m.linkedin || null,
            email: isEmail ? m.email : null,
            phone: phone || null,
            experience_years: m.experience_years ?? null,
            skills: Array.isArray(m.skills) ? m.skills : [],
        };
    });
});

const photoUrl = (m) => {
    const path = m.photo;
    if (!path) return null;
    return /^(https?:|\/|data:)/.test(path) ? path : `/storage/${path}`;
};

const initials = (name) =>
    String(name || "")
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase() || "")
        .join("") || "T";

const vReveal = {
    mounted(el) {
        if (!("IntersectionObserver" in window)) return;
        el.classList.add("reveal");
        const io = new IntersectionObserver(
            ([entry]) => {
                if (!entry.isIntersecting) return;
                el.classList.add("is-visible");
                io.disconnect();
            },
            { threshold: 0.1 },
        );
        io.observe(el);
    },
};
/* ============================ HERO ============================= */
const taglines = [
    "Building Trust. Creating Relationships.",
    "Every Customer Has a Story.",
    "Your Satisfaction Is Our Success.",
    "Trusted by Customers, Driven by Excellence.",
    "Turning Dreams into Driving Experiences.",
    "Relationships That Go Beyond the Road.",
];
const rotating = [
    "Happy Customers",
    "Trusted Relationships",
    "Success Stories",
    "Happy Experiences",
    "Lasting Connections",
    "Customer Satisfaction",
    "Trusted Partnerships",
    "Memorable Journeys",
    "Real Experiences",
    "Smiling Faces",
];
const heroStats = [
    { value: 1200, suffix: "+", label: "Vehicles sold" },
    { value: 850, suffix: "+", label: "Happy clients" },
    { value: 15, suffix: "+", label: "Years of trust" },
];
const heroImages = [
    "/images/carbike1.jpeg",
    "/images/bikes02.jpeg",
    "/images/carbike.jpeg",
];

const tagIndex = ref(0);
const rotIndex = ref(0);
const imageIndex = ref(0);
const counters = reactive(heroStats.map(() => 0));

let slideTimer, wordTimer, frame;

onMounted(() => {
    slideTimer = setInterval(() => {
        imageIndex.value = (imageIndex.value + 1) % heroImages.length;
        tagIndex.value = (tagIndex.value + 1) % taglines.length;
    }, 5000);
    wordTimer = setInterval(() => {
        rotIndex.value = (rotIndex.value + 1) % rotating.length;
    }, 2500);

    const start = performance.now();
    const count = (now) => {
        const t = Math.min(Math.max((now - start) / 1800, 0), 1);
        heroStats.forEach((stat, i) => {
            counters[i] = Math.round(stat.value * (1 - (1 - t) ** 3));
        });
        if (t < 1) frame = requestAnimationFrame(count);
    };
    frame = requestAnimationFrame(count);
});

onBeforeUnmount(() => {
    clearInterval(slideTimer);
    clearInterval(wordTimer);
    cancelAnimationFrame(frame);
});
</script>

<template>
    <PublicSiteLayout>
        <Head title="Our Team | Royal Sparks" />

        <div class="bg-white text-slate-900">
            <!-- ============================== HERO ============================== -->
            <section
                class="relative flex min-h-[320px] items-center overflow-hidden bg-[#02101c] text-white sm:min-h-[420px]"
            >
                <img
                    v-for="(src, i) in heroImages"
                    :key="src"
                    :src="src"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover object-center transition duration-[1500ms] ease-in-out motion-reduce:transition-none"
                    :class="
                        i === imageIndex
                            ? 'scale-105 opacity-100'
                            : 'scale-100 opacity-0'
                    "
                />
                <div
                    class="absolute inset-0 bg-gradient-to-r from-[#02101c]/60 via-[#02101c]/25 to-transparent"
                ></div>

                <div
                    class="relative mx-auto w-full max-w-7xl px-5 py-10 [text-shadow:0_1px_8px_rgb(0_0_0/0.8)] sm:px-6 sm:py-16 lg:px-8 lg:py-20"
                >
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em] text-white/90 backdrop-blur sm:text-xs"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full bg-[#2aa0f0]"
                        ></span>
                        Meet Our Team
                    </p>
                    <h1
                        class="mt-5 max-w-3xl text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl md:text-4xl lg:text-5xl"
                    >
                        Meet the People Who
                        <span class="text-[#5cb8f5]"
                            >Drive Royal Sparks Forward.</span
                        >
                    </h1>
                    <p
                        class="mt-5 max-w-2xl text-sm leading-7 text-white/85 sm:text-base sm:leading-8"
                    >
                        More than a showroom team, we're your trusted partners
                        on the road to finding the perfect ride. Bringing
                        passion, knowledge, and dedication together to make
                        every vehicle journey exceptional.
                    </p>

                    <div class="mt-5 min-h-[4.5rem]">
                        <Transition name="swap" mode="out-in">
                            <p
                                :key="tagIndex"
                                class="text-sm font-semibold sm:text-base lg:text-lg"
                            >
                                {{ taglines[tagIndex] }}
                            </p>
                        </Transition>
                        <Transition name="swap" mode="out-in">
                            <p
                                :key="rotIndex"
                                class="mt-1 text-xs font-bold text-[#5cb8f5] sm:text-sm"
                            >
                                {{ rotating[rotIndex] }}
                            </p>
                        </Transition>
                    </div>

                    <dl class="mt-6 flex flex-wrap gap-x-10 gap-y-4">
                        <div
                            v-for="(stat, i) in heroStats"
                            :key="stat.label"
                            class="flex flex-col-reverse"
                        >
                            <dt class="text-xs text-white/70">
                                {{ stat.label }}
                            </dt>
                            <dd
                                class="text-xl font-extrabold tabular-nums sm:text-2xl lg:text-3xl"
                            >
                                {{ counters[i] }}{{ stat.suffix }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="bg-slate-50 py-12 sm:py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                    <!-- Owner card -->
                    <article
                        class="grid gap-2 rounded-md bg-gradient-to-br from-[#0b2a47] to-[#02101c] p-3 text-white shadow-2xl shadow-[#02101c]/20 lg:grid-cols-[5fr_7fr]"
                    >
                        <div
                            class="relative min-h-[260px] overflow-hidden rounded-md sm:min-h-[300px] lg:min-h-[400px]"
                        >
                            <img
                                :src="owner.photo"
                                :alt="owner.name"
                                class="absolute inset-0 h-full w-full object-cover object-top"
                                @error="owner.photo = '/images/profile.jpeg'"
                            />
                            <div
                                class="absolute inset-x-3 bottom-3 rounded-md border border-white/20 bg-[#02101c]/60 p-3 backdrop-blur-md sm:inset-x-4 sm:bottom-4 sm:p-4"
                            >
                                <p class="text-base font-bold sm:text-lg">
                                    {{ owner.name }}
                                </p>
                                <p class="text-sm text-[#e0b45a]">
                                    {{ owner.role }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex flex-col justify-center p-4 sm:p-8 lg:p-12"
                        >
                            <h2
                                class="text-2xl font-extrabold leading-tight tracking-tight [text-wrap:balance] sm:text-3xl lg:text-4xl"
                            >
                                A Personal Commitment
                                <span class="text-[#e0b45a]"
                                    >to Every Customer.</span
                                >
                            </h2>

                            <blockquote
                                class="mt-4 border-l-2 border-[#e0b45a] pl-4 text-sm leading-7 text-white/80 sm:mt-6 sm:pl-5 sm:text-base sm:leading-8"
                            >
                                “{{ owner.message }}”
                            </blockquote>

                            <ul class="mt-8 grid gap-4 sm:grid-cols-3">
                                <li
                                    v-for="card in [
                                        {
                                            title: 'Honest & Transparent Deals',
                                            icon: 'M9 12.75 11.25 15 15 9.75M12 3l7.5 3v5.25c0 4.5-3 8.25-7.5 9.75-4.5-1.5-7.5-5.25-7.5-9.75V6L12 3Z',
                                        },
                                        {
                                            title: 'Quality You Can Trust',
                                            icon: 'm12 3.5 2.6 5.3 5.9.9-4.25 4.1 1 5.8L12 16.9l-5.25 2.7 1-5.8L3.5 9.7l5.9-.9L12 3.5Z',
                                        },
                                        {
                                            title: 'Service Beyond the Sale',
                                            icon: 'M12 20.25S3.75 15.5 3.75 9.4A4.4 4.4 0 0 1 12 7.2a4.4 4.4 0 0 1 8.25 2.2c0 6.1-8.25 10.85-8.25 10.85Z',
                                        },
                                    ]"
                                    :key="card.title"
                                    class="group flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 p-3 transition hover:border-[#e0b45a]/60"
                                >
                                    <span
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#e0b45a]/15 text-[#e0b45a] transition group-hover:bg-[#e0b45a] group-hover:text-[#02101c]"
                                    >
                                        <svg
                                            class="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path :d="card.icon" />
                                        </svg>
                                    </span>
                                    <h3
                                        class="text-[11px] font-bold leading-5 sm:text-xs"
                                    >
                                        {{ card.title }}
                                    </h3>
                                </li>
                            </ul>
                        </div>
                    </article>

                    <!-- Team: three per row -->

                    <div class="mt-10 text-center">
                        <h2
                            class="text-xl font-extrabold tracking-tight text-[#02101c] sm:text-2xl md:text-3xl lg:text-4xl"
                        >
                            Meet the People
                            <span class="text-[#0870bd]"
                                >Behind Royal Sparks</span
                            >
                        </h2>
                        <p class="mx-auto mt-3 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base lg:text-lg">
                            Get to know the passionate professionals behind our
                            showroom. From expert vehicle guidance to
                            personalized customer care, our team is here to make
                            every experience exceptional.
                        </p>
                    </div>
                    <div
                        v-if="teamList.length"
                        class="mx-auto mt-8 flex max-w-5xl flex-wrap justify-center gap-4 sm:mt-12 sm:gap-6"
                    >
                        <div
                            v-for="(member, index) in teamList"
                            :key="member.id"
                            v-reveal
                            :style="{
                                transitionDelay: `${(index % 3) * 120}ms`,
                            }"
                            class="w-full max-w-xs sm:w-[calc(50%-0.75rem)] lg:w-[calc(33.333%-1rem)]"
                        >
                            <article
                                class="group relative flex h-full flex-col overflow-hidden rounded-lg border border-sky-100 bg-gradient-to-br from-white via-[#eef8ff] to-[#cfe9ff] bg-[length:200%_200%] bg-left-top text-center text-[#02101c] shadow-lg shadow-slate-200/70 transition-all duration-500 hover:-translate-y-2 hover:border-[#0a7fc4]/40 hover:bg-right-bottom hover:shadow-2xl hover:shadow-[#0a7fc4]/20 motion-reduce:transform-none motion-reduce:transition-none"
                            >
                                <!-- Light sweep on hover -->
                                <span
                                    class="pointer-events-none absolute inset-y-0 -left-1/2 w-1/3 -skew-x-12 bg-gradient-to-r from-transparent via-white/70 to-transparent transition-all duration-1000 group-hover:left-[130%] motion-reduce:hidden"
                                    aria-hidden="true"
                                ></span>

                                <!-- Round photo with turning ring -->
                                <div class="relative mx-auto mt-7 h-28 w-28">
                                    <span
                                        class="absolute inset-0 rounded-full bg-gradient-to-br from-[#bfe3ff] via-[#0a7fc4] to-[#05324d] transition-transform duration-700 group-hover:rotate-180 motion-reduce:transform-none"
                                        aria-hidden="true"
                                    ></span>
                                    <div
                                        class="absolute inset-1 overflow-hidden rounded-full border-2 border-white bg-[#02101c]"
                                    >
                                        <img
                                            v-if="
                                                photoUrl(member) &&
                                                !broken[member.id]
                                            "
                                            :src="photoUrl(member)"
                                            :alt="member.name"
                                            loading="lazy"
                                            class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-500 group-hover:scale-110 motion-reduce:transform-none"
                                            @error="broken[member.id] = true"
                                        />
                                        <div
                                            v-else
                                            class="absolute inset-0 flex items-center justify-center text-xl font-extrabold sm:text-2xl"
                                        >
                                            {{ initials(member.name) }}
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="relative flex flex-1 flex-col px-5 pb-5 pt-4"
                                >
                                    <h3
                                        class="text-base font-extrabold tracking-tight !text-[#02101c] sm:text-lg"
                                    >
                                        {{ member.name }}
                                    </h3>
                                    <p
                                        v-if="member.designation"
                                        class="mt-0.5 text-xs font-semibold text-[#0870bd] sm:text-sm"
                                    >
                                        {{ member.designation
                                        }}<span v-if="member.department"
                                            >, {{ member.department }}</span
                                        >
                                    </p>
                                    <p
                                        v-if="member.experience_years"
                                        class="mt-1 text-xs text-slate-500"
                                    >
                                        {{ member.experience_years }}+ years
                                        experience
                                    </p>

                                    <div
                                        v-if="member.skills.length"
                                        class="mt-3 flex flex-wrap justify-center gap-1.5"
                                    >
                                        <span
                                            v-for="skill in member.skills.slice(
                                                0,
                                                3,
                                            )"
                                            :key="skill"
                                            class="rounded-full border border-sky-200 bg-white/80 px-3 py-1 text-[11px] font-medium text-[#0870bd] sm:text-xs"
                                        >
                                            {{ skill }}
                                        </span>
                                    </div>

                                    <div
                                        v-if="
                                            member.phone ||
                                            member.email ||
                                            member.linkedin
                                        "
                                        class="mt-auto pt-4"
                                    >
                                        <div
                                            class="flex flex-wrap gap-2 border-t border-sky-200/70 pt-4 text-[11px] font-semibold sm:text-xs"
                                        >
                                            <a
                                                v-if="member.phone"
                                                :href="`https://wa.me/${member.phone}`"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="min-w-0 flex-1 rounded-full bg-gradient-to-r from-[#05324d] to-[#0a7fc4] py-2.5 !text-white transition hover:brightness-110"
                                                >WhatsApp</a
                                            >
                                            <a
                                                v-if="member.phone"
                                                :href="`tel:+${member.phone}`"
                                                class="min-w-0 flex-1 rounded-full border border-[#0a7fc4]/40 bg-white py-2.5 !text-[#02101c] transition hover:bg-sky-50"
                                                >Call</a
                                            >
                                            <a
                                                v-if="member.email"
                                                :href="`mailto:${member.email}`"
                                                class="min-w-0 flex-1 rounded-full border border-[#0a7fc4]/40 bg-white py-2.5 !text-[#02101c] transition hover:bg-sky-50"
                                                >Email</a
                                            >
                                            <a
                                                v-if="member.linkedin"
                                                :href="member.linkedin"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="min-w-0 flex-1 rounded-full border border-[#0a7fc4]/40 bg-white py-2.5 !text-[#02101c] transition hover:bg-sky-50"
                                                >LinkedIn</a
                                            >
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </PublicSiteLayout>
</template>

<style scoped>
.swap-enter-active,
.swap-leave-active {
    transition:
        opacity 0.4s ease,
        transform 0.4s ease;
}
.swap-enter-from {
    opacity: 0;
    transform: translateY(8px);
}
.swap-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}
.reveal {
    opacity: 0;
    transform: translateY(16px);
    transition:
        opacity 0.6s ease,
        transform 0.6s ease;
}
.reveal.is-visible {
    opacity: 1;
    transform: none;
}
@media (prefers-reduced-motion: reduce) {
    .reveal {
        opacity: 1;
        transform: none;
        transition: none;
    }
}
</style>
