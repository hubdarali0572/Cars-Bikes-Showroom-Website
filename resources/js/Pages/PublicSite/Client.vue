<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, reactive, ref } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";

/* ============================ PROPS ============================ */
const props = defineProps({
    clients: { type: Array, default: () => [] },
});

/* =========================== HELPERS =========================== */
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

/* ============================ ICONS ============================ */
const icons = {
    truck: "M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
    sparkles:
        "M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z",
    shield: "M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z",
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

const tagIndex = ref(0);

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

const rotIndex = ref(0);

const heroStats = [
    { value: 1200, suffix: "+", label: "Vehicles sold" },
    { value: 850, suffix: "+", label: "Happy clients" },
    { value: 15, suffix: "+", label: "Years of trust" },
];
const counters = reactive(heroStats.map(() => 0));

/* ---- Hero image slideshow (fades, changes every 5 seconds) ---- */
const heroImages = [
    "/images/client(1).jpeg",
    "/images/client(2).jpeg",
    "/images/client(3).jpeg",
];

const imageIndex = ref(0);

const nextImage = () => {
    imageIndex.value = (imageIndex.value + 1) % heroImages.length;
};

/* =========================== CLIENTS =========================== */

// SAMPLE data: remove before going live
const sampleClients = [
    {
        id: 1,
        showroom_name: "Lone Star Motors",
        person_name: "Michael Reeves",
        person_role: "Bought a Mustang GT",
        rating: 5,
        logo_url: null,
        review: "Clear pricing, no pressure and the car was exactly as described. Paperwork was done the same day.",
    },
    {
        id: 2,
        showroom_name: "Dallas Auto Group",
        person_name: "Sana Malik",
        person_role: "Sold a Mercedes C-Class",
        rating: 5,
        logo_url: null,
        review: "I got a fair offer within an hour and the payment landed the next morning. Very professional team.",
    },
    {
        id: 3,
        showroom_name: "Texan Rides",
        person_name: "Daniel Ortiz",
        person_role: "Bought a Ducati Monster",
        rating: 5,
        logo_url: null,
        review: "They helped me finance the bike and even delivered it to my door. Easiest purchase I have made.",
    },
];

const clientList = computed(() => {
    const src = props.clients?.length ? props.clients : sampleClients;
    return src.map((c, i) => ({
        ...c,
        id: c.id ?? i,
        showroom_name: c.showroom_name || c.name || "",
        review: c.review || c.testimonial || "",
        rating: Number(c.rating) || 0,
    }));
});

const logoUrl = (c) => {
    const path = c.logo_url || c.logo || c.image;
    if (!path) return null;
    return /^(https?:|\/|data:)/.test(path) ? path : `/storage/${path}`;
};

// Strips HTML tags. Works on the server too (DOMParser does not exist during SSR).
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

// Marquee list: repeat until there are at least 6 cards, then double it for a seamless loop
const marqueeClients = computed(() => {
    const base = clientList.value;
    if (!base.length) return [];
    let half = [...base];
    while (half.length < 6) half = [...half, ...base];
    return [...half, ...half];
});

/* ============================= FAQ ============================= */
const faqs = [
    {
        q: "Are all vehicles inspected before sale?",
        a: "Yes. Every car and bike goes through a multi-point mechanical and safety inspection, and we share the report with you.",
    },
    {
        q: "Can I trade in my current vehicle?",
        a: "Absolutely. Bring it in or send us photos, and we will value it and apply the amount to your next purchase.",
    },
    {
        q: "Do you offer financing?",
        a: "We work with several lenders to offer flexible plans. Approvals are usually quick, and you can pay a down payment that suits you.",
    },
    {
        q: "How long does the paperwork take?",
        a: "Most transfers and registrations are completed the same day. We handle the forms so you do not have to.",
    },
    {
        q: "Can you deliver the vehicle to me?",
        a: "Yes. We deliver across Dallas and nearby areas, and can arrange transport further away on request.",
    },
    {
        q: "Is there a warranty?",
        a: "Select vehicles include a warranty, and extended coverage is available on all others. Ask our team for the details.",
    },
];
const openFaq = ref(0);

/* ====================== TIMERS / LIFECYCLE ===================== */
let timers = [];

onMounted(() => {
    // preload hero images so the fade never flashes blank
    heroImages.forEach((src) => {
        const img = new Image();
        img.src = src;
    });

    timers = [
        setInterval(
            () => (tagIndex.value = (tagIndex.value + 1) % taglines.length),
            3500,
        ),
        setInterval(
            () => (rotIndex.value = (rotIndex.value + 1) % rotating.length),
            2400,
        ),
        setInterval(nextImage, 5000), // hero image changes every 5 seconds
    ];

    const start = performance.now();
    const tick = (now) => {
        const p = Math.min((now - start) / 1600, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        heroStats.forEach(
            (s, i) => (counters[i] = Math.round(s.value * eased)),
        );
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
});

onUnmounted(() => timers.forEach(clearInterval));
</script>

<template>
    <PublicSiteLayout>
        <Head
            title="Royal Sparks | Your Destination for Quality Cars & Bikes"
        />

        <div class="bg-white text-slate-900">
            <!-- ============================== HERO ============================== -->
            <!-- 70px = navbar height. Change it if your navbar is taller or shorter. -->
            <section
                class="relative flex h-[calc(100svh-70px)] items-center overflow-hidden bg-[#02101c] text-white mt-[-10px]"
            >
                <img
                    v-for="(src, i) in heroImages"
                    :key="i"
                    :src="src"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full object-cover object-top transition-opacity duration-[1500ms] ease-in-out"
                    :class="imageIndex === i ? 'opacity-100' : 'opacity-0'"
                />
                <div
                    class="absolute inset-0 bg-gradient-to-r from-[#02101c]/85 via-[#02101c]/55 to-[#02101c]/15"
                ></div>
                <div
                    class="relative mx-auto w-full max-w-7xl px-5 py-4 sm:px-6 lg:px-8"
                >
                    <p
                        class="hero-in inline-flex max-w-full items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] backdrop-blur sm:text-xs lg:text-sm [@media(max-height:620px)]:hidden"
                        style="animation-delay: 0.1s"
                    >
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span
                                class="absolute inset-0 animate-ping rounded-full bg-[#2aa0f0] motion-reduce:animate-none"
                            ></span>
                            <span
                                class="relative h-2 w-2 rounded-full bg-[#2aa0f0]"
                            ></span>
                        </span>

                        <span class="grid">
                            <!-- Hidden copies keep the badge width fixed -->
                            <span
                                v-for="t in taglines"
                                :key="t"
                                class="invisible [grid-area:1/1]"
                                aria-hidden="true"
                                >{{ t }}</span
                            >

                            <Transition
                                mode="out-in"
                                enter-active-class="transition duration-700 ease-out motion-reduce:transition-none"
                                enter-from-class="translate-y-1 opacity-0"
                                leave-active-class="transition duration-500 ease-in motion-reduce:transition-none"
                                leave-to-class="-translate-y-1 opacity-0"
                            >
                                <span :key="tagIndex" class="[grid-area:1/1]">{{
                                    taglines[tagIndex]
                                }}</span>
                            </Transition>
                        </span>
                    </p>

                    <h1
                        class="hero-in mt-[2vh] max-w-3xl text-[1.75rem] font-extrabold leading-[1.08] tracking-tight sm:text-4xl md:text-5xl lg:text-6xl xl:text-[4.25rem] 2xl:text-7xl"
                        style="animation-delay: 0.2s"
                    >
                        <span class="block">More Than Customers,</span>

                        <span
                            class="block h-[1.2em] overflow-hidden text-[#5cb8f5]"
                        >
                            <Transition name="word" mode="out-in">
                                <span :key="rotIndex" class="block">
                                    {{ rotating[rotIndex] }}
                                </span>
                            </Transition>
                        </span>

                        <span class="block">We're Family.</span>
                    </h1>

                    <p
                        class="hero-in mt-5 max-w-2xl text-sm font-normal leading-7 text-white/90 drop-shadow-md sm:mt-6 sm:text-base sm:leading-8 lg:text-lg"
                        style="animation-delay: 0.3s"
                    >
                        Behind every vehicle is a story, a dream, and a customer
                        who trusts us to make it special. At Royal Sparks, we
                        believe in building lasting relationships through
                        exceptional service, honest deals, and unforgettable
                        experiences.

                        <br class="hidden sm:block" />

                        Your trust drives us forward. Your happiness is our
                        greatest achievement.
                        <strong class="text-[#5cb8f5]"
                            >Welcome to Royal Sparks!</strong
                        >
                    </p>
                </div>
            </section>

            <!-- ============================= CLIENTS ============================= -->
            <section
                id="clients"
                class="scroll-mt-24 overflow-hidden bg-slate-50 py-5 sm:py-20"
            >
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <div v-reveal class="mx-auto max-w-4xl text-center">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-[#0870bd]/10 px-4 mb-2 py-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#0870bd] sm:text-[11px] lg:text-xs"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-[#0870bd]"
                            ></span>
                            Voices of Trust
                        </span>

                        <h2
                            class="text-balance text-xl font-extrabold tracking-tight text-[#02101c] sm:text-2xl md:text-3xl lg:text-4xl xl:text-5xl"
                        >
                            Every Journey Begins with Trust.
                            <span class="text-[#0870bd]"
                                >Every Smile Tells Our Story</span
                            >
                        </h2>

                        <span
                            class="mx-auto mt-4 block h-1 w-16 rounded-full bg-gradient-to-r from-[#02101c] to-[#0870bd]"
                        ></span>

                        <p
                            class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base lg:text-lg"
                        >
                            Nothing speaks louder than a happy customer.
                            Discover the experiences of people who trusted Royal
                            Sparks to find their perfect vehicle. From
                            personalized guidance to smooth purchases, every
                            story reflects our commitment to quality,
                            transparency, and exceptional customer care.
                        </p>
                    </div>
                    <div class="clients-marquee mt-6 py-4">
                        <div class="clients-track">
                            <div
                                v-for="(c, i) in marqueeClients"
                                :key="`${c.id ?? 'c'}-${i}`"
                                class="w-[320px] shrink-0 px-3 sm:w-[360px]"
                            >
                                <article
                                    class="client-card group relative h-full rounded-2xl p-[2px]"
                                    @mousemove="
                                        (e) => {
                                            const el = e.currentTarget;
                                            const r =
                                                el.getBoundingClientRect();
                                            el.style.setProperty(
                                                '--x',
                                                `${e.clientX - r.left}px`,
                                            );
                                            el.style.setProperty(
                                                '--y',
                                                `${e.clientY - r.top}px`,
                                            );
                                        }
                                    "
                                >
                                    <!-- Rotating border -->
                                    <span
                                        aria-hidden="true"
                                        class="card-border"
                                    ></span>

                                    <div
                                        class="relative flex h-full flex-col overflow-hidden rounded-[14px] bg-white p-5"
                                    >
                                        <!-- Cursor glow and shine -->
                                        <span
                                            aria-hidden="true"
                                            class="card-spotlight"
                                        ></span>
                                        <span
                                            aria-hidden="true"
                                            class="card-shine"
                                        ></span>

                                        <!-- Big quote mark -->
                                        <span
                                            aria-hidden="true"
                                            class="pointer-events-none absolute -top-3 right-4 font-serif text-[110px] leading-none text-[#0870bd]/10 transition duration-500 group-hover:-rotate-12 group-hover:scale-110 group-hover:text-[#0870bd]/20"
                                            >”</span
                                        >

                                        <!-- Logo, name, stars -->
                                        <div
                                            class="relative flex items-center gap-4"
                                        >
                                            <div
                                                class="relative h-16 w-16 shrink-0"
                                            >
                                                <span
                                                    aria-hidden="true"
                                                    class="logo-ring"
                                                ></span>
                                                <div
                                                    class="relative flex h-full w-full items-center justify-center overflow-hidden rounded-full border-2 border-white bg-gradient-to-br from-[#0870bd] to-[#02101c] shadow-md"
                                                >
                                                    <img
                                                        v-if="logoUrl(c)"
                                                        :src="logoUrl(c)"
                                                        :alt="c.showroom_name"
                                                        loading="lazy"
                                                        class="h-full w-full object-cover transition duration-500 group-hover:scale-110"
                                                        @error="
                                                            (e) =>
                                                                (e.target.style.display =
                                                                    'none')
                                                        "
                                                    />
                                                    <span
                                                        v-else
                                                        class="text-2xl font-black text-white"
                                                    >
                                                        {{
                                                            c.showroom_name?.charAt(
                                                                0,
                                                            )
                                                        }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="min-w-0">
                                                <h3
                                                    class="truncate text-base font-bold text-[#02101c] transition-colors duration-300 group-hover:text-[#0870bd] sm:text-lg"
                                                >
                                                    {{ c.showroom_name }}
                                                </h3>
                                                <div
                                                    v-if="c.rating"
                                                    role="img"
                                                    :aria-label="`${c.rating} out of 5 stars`"
                                                    class="mt-0.5 flex gap-0.5 text-base"
                                                >
                                                    <span
                                                        v-for="n in 5"
                                                        :key="n"
                                                        aria-hidden="true"
                                                        class="star"
                                                        :class="
                                                            n <= c.rating
                                                                ? 'text-amber-400'
                                                                : 'text-slate-200'
                                                        "
                                                        :style="{
                                                            animationDelay: `${n * 70}ms`,
                                                        }"
                                                        >★</span
                                                    >
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Review -->
                                        <blockquote
                                            class="relative my-5 text-sm leading-7 text-slate-700"
                                        >
                                            <span class="line-clamp-4">{{
                                                plainText(c.review)
                                            }}</span>
                                        </blockquote>

                                        <!-- Person -->
                                        <footer
                                            v-if="c.person_name"
                                            class="relative mt-auto flex items-center gap-3 rounded-xl bg-sky-50 p-3 transition-colors duration-500 group-hover:bg-[#02101c]"
                                        >
                                            <span
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#0870bd] to-[#02101c] text-sm font-bold text-white ring-2 ring-white transition duration-500 group-hover:rotate-[360deg]"
                                            >
                                                {{ c.person_name.charAt(0) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-bold text-[#02101c] transition-colors duration-500 group-hover:text-white"
                                                >
                                                    {{ c.person_name }}
                                                </p>
                                                <p
                                                    class="truncate text-xs font-medium text-[#0870bd] transition-colors duration-500 group-hover:text-sky-300"
                                                >
                                                    {{ c.person_role }}
                                                </p>
                                            </div>
                                        </footer>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

    <!-- ============================= FAQ ============================= -->
    <section
        id="faq"
        class="relative isolate scroll-mt-24 overflow-hidden bg-gradient-to-b from-white via-sky-50/60 to-white py-14 sm:py-24"
    >
        <!-- floating background glow -->
        <div
            aria-hidden="true"
            class="blob pointer-events-none absolute -left-40 top-0 -z-10 h-[28rem] w-[28rem] rounded-full bg-[#0a7fd4]/15 blur-3xl"
        ></div>
        <div
            aria-hidden="true"
            class="blob blob-alt pointer-events-none absolute -right-40 bottom-0 -z-10 h-[28rem] w-[28rem] rounded-full bg-[#5cb8f5]/20 blur-3xl"
        ></div>

        <div class="relative mx-auto max-w-7xl px-6 lg:px-8">
            <!-- header -->
            <div v-reveal class="mx-auto flex max-w-2xl flex-col items-center text-center">
                <span
                    class="inline-flex items-center gap-2 rounded-full bg-[#0870bd]/10 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.2em] text-[#0870bd]"
                >
                    <span class="relative flex h-2 w-2">
                        <span class="absolute h-full w-full rounded-full bg-[#0870bd] opacity-60 motion-safe:animate-ping"></span>
                        <span class="relative h-2 w-2 rounded-full bg-[#0870bd]"></span>
                    </span>
                    FAQs
                </span>

                <h2 class="mt-4 text-balance text-2xl font-black tracking-tight text-[#02101c] sm:text-3xl lg:text-4xl xl:text-5xl">
                    Frequently Asked
                    <span class="title-shimmer">Questions</span>
                </h2>

                <span
                    aria-hidden="true"
                    class="mt-5 block h-1 w-20 rounded-full bg-gradient-to-r from-[#02101c] to-[#0870bd]"
                ></span>

                <p class="mt-5 max-w-xl text-pretty text-sm leading-7 text-slate-600 sm:text-base lg:text-lg">
                    Everything you need to know about buying, selling, and choosing your next
                    vehicle with confidence at
                    <strong class="font-bold text-[#0870bd]">Royal Sparks</strong>.
                </p>
            </div>

            <!-- accordion -->
            <div v-reveal class="mx-auto mt-10 max-w-3xl space-y-4">
                <div
                    v-for="(f, i) in faqs"
                    :key="f.q"
                    class="faq-item rounded-2xl p-[2px]"
                    :class="{ 'is-open': openFaq === i }"
                    @mousemove="
                        (e) => {
                            const el = e.currentTarget;
                            const r = el.getBoundingClientRect();
                            el.style.setProperty('--x', `${e.clientX - r.left}px`);
                            el.style.setProperty('--y', `${e.clientY - r.top}px`);
                        }
                    "
                >
                    <div
                        class="relative overflow-hidden rounded-[14px] transition-colors duration-500"
                        :class="openFaq === i ? 'bg-sky-50' : 'bg-white'"
                    >
                        <span aria-hidden="true" class="faq-spotlight"></span>
                        <span aria-hidden="true" class="faq-shine"></span>

                        <h3 class="relative">
                            <button
                                type="button"
                                :id="`faq-btn-${i}`"
                                :aria-controls="`faq-panel-${i}`"
                                :aria-expanded="openFaq === i"
                                class="group flex w-full items-center gap-3 px-4 py-4 text-left outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-[#0a7fd4]/30 sm:gap-4 sm:px-6 sm:py-5"
                                @click="openFaq = openFaq === i ? null : i"
                            >
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold transition-all duration-500 motion-reduce:transition-none"
                                    :class="
                                        openFaq === i
                                            ? 'rotate-[360deg] bg-gradient-to-br from-[#0870bd] to-[#02101c] text-white shadow-lg shadow-[#0870bd]/40'
                                            : 'bg-sky-50 text-[#0870bd] group-hover:-rotate-6 group-hover:scale-110'
                                    "
                                >
                                    {{ String(i + 1).padStart(2, "0") }}
                                </span>

                                <span
                                    class="flex-1 text-[15px] font-semibold leading-snug transition duration-300 group-hover:translate-x-1 sm:text-base lg:text-lg"
                                    :class="openFaq === i ? 'text-[#0870bd]' : 'text-[#02101c] group-hover:text-[#0870bd]'"
                                >
                                    {{ f.q }}
                                </span>

                                <span
                                    aria-hidden="true"
                                    class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-all duration-500 motion-reduce:transition-none"
                                    :class="
                                        openFaq === i
                                            ? 'rotate-180 bg-[#0870bd] text-white shadow-lg shadow-[#0a7fd4]/40'
                                            : 'bg-sky-50 text-[#0870bd] group-hover:rotate-90 group-hover:bg-[#0870bd] group-hover:text-white'
                                    "
                                >
                                    <span class="absolute h-0.5 w-3.5 rounded-full bg-current"></span>
                                    <span
                                        class="absolute h-3.5 w-0.5 rounded-full bg-current transition-transform duration-300"
                                        :class="openFaq === i ? 'scale-y-0' : 'scale-y-100'"
                                    ></span>
                                </span>
                            </button>
                        </h3>

                        <div
                            :id="`faq-panel-${i}`"
                            role="region"
                            :aria-labelledby="`faq-btn-${i}`"
                            :inert="openFaq !== i"
                            class="relative grid transition-[grid-template-rows,opacity] duration-500 ease-out motion-reduce:transition-none"
                            :class="openFaq === i ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                        >
                            <div class="overflow-hidden">
                                <p
                                    class="mb-5 ml-[4.25rem] mr-5 border-l-2 border-[#0870bd] pl-4 text-[13px] leading-7 text-slate-600 transition duration-500 motion-reduce:transition-none sm:ml-20 sm:mr-8 sm:text-sm lg:text-base"
                                    :class="openFaq === i ? 'translate-y-0 delay-150' : '-translate-y-3'"
                                >
                                    {{ f.a }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
        </div>
    </PublicSiteLayout>
</template>