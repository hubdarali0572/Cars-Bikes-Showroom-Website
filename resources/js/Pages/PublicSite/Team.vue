<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";

const props = defineProps({
    teams: { type: Array, default: () => [] },
    // tolerate alternate prop names
    clients: { type: Array, default: () => [] },
});

const vReveal = {
    mounted(el, binding) {
        el.classList.add("reveal");
        if (binding.value) el.style.transitionDelay = `${binding.value}ms`;
        const io = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    el.classList.add("is-visible");
                    io.disconnect();
                }
            },
            { threshold: 0.15 },
        );
        io.observe(el);
    },
};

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
    const src = props.teams?.length ? props.teams : props.clients?.length ? props.clients : [];
    return src.map((m, i) => ({
        id: m.id ?? i,
        name: m.name || m.person_name || m.showroom_name || "Team Member",
        designation: m.designation || m.person_role || "",
        department: m.department || "",
        bio: plainText(m.bio || m.review || m.testimonial || ""),
        photo: m.photo_url || m.photo || m.image || m.logo_url || m.logo || null,
        linkedin: m.linkedin_url || m.linkedin || null,
        email: m.email || null,
        experience_years: m.experience_years ?? null,
        skills: Array.isArray(m.skills) ? m.skills : [],
        slug: m.slug || null,
    }));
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
</script>

<template>
    <PublicSiteLayout>
        <Head title="Our Team | Royal Sparks" />

        <div class="bg-white text-slate-900">
            <!-- ============================== HERO ============================== -->
            <section class="relative flex min-h-[320px] items-center overflow-hidden bg-[#02101c] text-white sm:min-h-[420px]">
                <img
                    src="/images/client(1).jpeg"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover object-center opacity-40"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-[#02101c]/90 via-[#02101c]/70 to-[#02101c]/30"></div>

                <div class="relative mx-auto w-full max-w-7xl px-5 py-16 sm:px-6 lg:px-8">
                    <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em] text-white/90 backdrop-blur sm:text-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#2aa0f0]"></span>
                        Meet Our Team
                    </p>

                    <h1 class="mt-5 max-w-3xl text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl md:text-5xl">
                        The People Behind
                        <span class="text-[#5cb8f5]">Royal Sparks</span>
                    </h1>

                    <p class="mt-5 max-w-2xl text-sm leading-7 text-white/85 sm:text-base sm:leading-8">
                        Our dedicated team works with honesty, passion, and expertise to help you
                        find the right vehicle and enjoy a smooth, trusted experience from start to finish.
                    </p>
                </div>
            </section>

            <!-- ============================== TEAM GRID ============================== -->
            <section class="bg-slate-50 py-12 sm:py-20">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div v-reveal class="mx-auto max-w-3xl text-center">
                        <span class="inline-flex items-center gap-2 rounded-full bg-[#0870bd]/10 px-4 py-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#0870bd] sm:text-[11px]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#0870bd]"></span>
                            Our Professionals
                        </span>
                        <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-[#02101c] sm:text-3xl lg:text-4xl">
                            A Team You Can
                            <span class="text-[#0870bd]">Trust</span>
                        </h2>
                        <span class="mx-auto mt-4 block h-1 w-16 rounded-full bg-gradient-to-r from-[#02101c] to-[#0870bd]"></span>
                        <p class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base">
                            Meet the professionals who make every customer journey smooth, transparent, and memorable.
                        </p>
                    </div>

                    <div v-if="teamList.length" class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        <article
                            v-for="(member, index) in teamList"
                            :key="member.id ?? index"
                            v-reveal="index * 60"
                            class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                        >
                            <div class="relative aspect-[4/4.5] overflow-hidden bg-slate-100">
                                <img
                                    v-if="photoUrl(member)"
                                    :src="photoUrl(member)"
                                    :alt="member.name"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                    @error="(e) => (e.target.style.display = 'none')"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[#0870bd] to-[#02101c] text-4xl font-extrabold text-white"
                                >
                                    {{ initials(member.name) }}
                                </div>
                                <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#02101c]/50 to-transparent"></div>
                            </div>

                            <div class="p-5">
                                <p v-if="member.department" class="mb-2 text-[11px] font-bold uppercase tracking-[0.16em] text-[#0870bd]">
                                    {{ member.department }}
                                </p>
                                <h3 class="text-lg font-bold text-[#02101c] transition-colors group-hover:text-[#0870bd]">
                                    {{ member.name }}
                                </h3>
                                <p v-if="member.designation" class="mt-1 text-sm font-medium text-slate-600">
                                    {{ member.designation }}
                                </p>

                                <p v-if="member.bio" class="mt-3 line-clamp-3 text-sm leading-6 text-slate-500">
                                    {{ member.bio }}
                                </p>

                                <div v-if="member.skills.length" class="mt-4 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="(skill, si) in member.skills.slice(0, 3)"
                                        :key="`${skill}-${si}`"
                                        class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-[#0870bd]"
                                    >
                                        {{ skill }}
                                    </span>
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                    <span v-if="member.experience_years !== null && member.experience_years !== undefined" class="text-xs font-medium text-slate-500">
                                        {{ member.experience_years }}+ yrs experience
                                    </span>
                                    <span v-else class="text-xs text-slate-400">Royal Sparks Team</span>

                                    <div class="flex items-center gap-2">
                                        <a
                                            v-if="member.email"
                                            :href="`mailto:${member.email}`"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-[#0870bd] hover:text-white"
                                            aria-label="Email"
                                            title="Email"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                            </svg>
                                        </a>
                                        <a
                                            v-if="member.linkedin"
                                            :href="member.linkedin"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-[#0870bd] hover:text-white"
                                            aria-label="LinkedIn"
                                            title="LinkedIn"
                                        >
                                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M20.45 20.45h-3.55v-5.57c0-1.33-.02-3.04-1.85-3.04-1.86 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.64-1.85 3.37-1.85 3.61 0 4.28 2.37 4.28 5.45v6.29zM5.34 7.43a2.06 2.06 0 110-4.12 2.06 2.06 0 010 4.12zM7.12 20.45H3.56V9h3.56v11.45z" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div v-else class="mt-12 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-sky-50 text-[#0870bd]">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                            </svg>
                        </div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-800">Team members coming soon</h3>
                        <p class="mt-2 text-sm text-slate-500">Our team details will appear here once they are published.</p>
                    </div>
                </div>
            </section>
        </div>
    </PublicSiteLayout>
</template>

<style scoped>
.reveal {
    opacity: 0;
    transform: translateY(20px);
    transition:
        opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1),
        transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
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
