<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, reactive, ref } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";

/* =========================== HELPERS =========================== */
const u = (id) =>
    `https://images.unsplash.com/${id}?auto=format&fit=crop&w=900&q=80`;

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
    bag: "M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z",
    dollar: "M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z",
    swap: "M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99",
    cash: "M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z",
    search: "m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z",
    shield: "M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z",
    doc: "M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z",
    truck: "M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
    sparkles:
        "M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z",
    arrow: "M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3",
    phone: "M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z",
    mail: "M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75",
    pin: "M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z",
    plus: "M12 4.5v15m7.5-7.5h-15",
    close: "M6 18 18 6M6 6l12 12",
    chevron: "m19.5 8.25-7.5 7.5-7.5-7.5",
    clock: "M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z",
};

/* ============================ HERO ============================= */

const taglines = [
    "We're Just a Message Away",
    "Your Questions, Our Priority",
    "Here to Help Every Step",
    "Let's Make Things Happen",
    "Your Trusted Automotive Partner",
];

const tagIndex = ref(0);

const rotating = [
    "Connect With Us",
    "Get Expert Advice",
    "Ask Your Questions",
    "Explore Your Options",
    "Find the Right Support",
    "Talk to Our Team",
];

const rotIndex = ref(0);

const heroStats = [
    { value: 1200, suffix: "+", label: "Vehicles sold" },
    { value: 850, suffix: "+", label: "Happy clients" },
    { value: 15, suffix: "+", label: "Years of trust" },
];
const counters = reactive(heroStats.map(() => 0));

const heroImages = ["/images/contact1.jpeg", "/images/contact2.jpeg"];

const imageIndex = ref(0);
let imageSliderInterval = null;

const nextImage = () => {
    imageIndex.value = (imageIndex.value + 1) % heroImages.length;
};

onMounted(() => {
    imageSliderInterval = setInterval(nextImage, 5000);
});

onUnmounted(() => {
    clearInterval(imageSliderInterval);
});

/* =========================== CONTACT =========================== */
const form = reactive({ name: "", email: "", phone: "", message: "" });
const sent = ref(false);
const submitForm = () => {
    // TODO: connect to your backend, e.g. router.post(route('contact.store'), form)
    sent.value = true;
    setTimeout(() => (sent.value = false), 4000);
    Object.assign(form, { name: "", email: "", phone: "", message: "" });
};
const contactInfo = [
    {
        icon: "pin",
        label: "Visit us",
        value: "123 Business Avenue, Suite 100, Dallas, TX, USA",
    },
    {
        icon: "clock",
        label: "Opening hours",
        value: "Mon to Sat, 9:00 AM to 7:00 PM",
    },
];

/* ====================== TIMERS / LIFECYCLE ===================== */
let timers = [];

onMounted(() => {
    timers = [
        setInterval(
            () => (tagIndex.value = (tagIndex.value + 1) % taglines.length),
            3500,
        ),
        setInterval(
            () => (rotIndex.value = (rotIndex.value + 1) % rotating.length),
            2400,
        ),
        setInterval(nextVideo, 30000),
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
                    :key="src"
                    :src="src"
                    :alt="`Hero image ${i + 1}`"
                    class="absolute inset-0 h-full w-full object-cover object-center transition-all duration-[1500ms] ease-in-out"
                    :class="
                        imageIndex === i
                            ? 'opacity-100 scale-100'
                            : 'opacity-0 scale-105'
                    "
                />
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
                        <span class="block">We're Here to</span>

                        <span
                            class="block h-[1.2em] overflow-hidden text-[#5cb8f5]"
                        >
                            <Transition name="word" mode="out-in">
                                <span :key="rotIndex" class="block">
                                    {{ rotating[rotIndex] }}
                                </span>
                            </Transition>
                        </span>

                        <span class="block">Make Your Journey Easier.</span>
                    </h1>

                    <p
                        class="hero-in mt-5 max-w-2xl text-sm font-normal leading-7 text-white/90 drop-shadow-md sm:mt-6 sm:text-base sm:leading-8 lg:text-lg"
                        style="animation-delay: 0.3s"
                    >
                        Have questions or need assistance? Our friendly team is
                        ready to help you with vehicle inquiries, showroom
                        visits, pricing, and more. Reach out today and let
                        <strong class="text-[#5cb8f5]">Royal Sparks</strong>
                        make your experience smooth and hassle-free.
                    </p>
                </div>
            </section>
            <!-- ======================== SECTION 2: CONTACT US ======================== -->
            <section
                id="contact"
                class="relative scroll-mt-24 overflow-hidden bg-slate-50 py-12 sm:py-16 lg:py-20"
            >
                <!-- background glow -->
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute -right-40 top-0 h-[28rem] w-[28rem] rounded-full bg-[#0a7fd4]/10 blur-3xl"
                ></div>
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute -left-40 bottom-0 h-[28rem] w-[28rem] rounded-full bg-[#5cb8f5]/10 blur-3xl"
                ></div>

                <div class="relative mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                    <!-- Title + description -->
                    <div v-reveal class="mx-auto max-w-2xl text-center">
                        <h2
                            class="text-balance text-xl font-bold tracking-tight text-slate-950 sm:text-2xl md:text-3xl lg:text-4xl xl:text-5xl"
                        >
                            Let's find your next vehicle
                        </h2>
                        <p
                            class="mx-auto mt-4 max-w-xl text-pretty text-sm text-slate-600 sm:text-base lg:text-lg"
                        >
                            Visit our Dallas showroom, call our team, or send a
                            message. We reply within one business day.
                        </p>
                    </div>
                    <!-- CHANGED: items-start -> items-stretch so both columns share the same height -->
                    <div
                        class="mt-8 grid items-stretch gap-6 sm:mt-10 sm:gap-8 lg:mt-14 lg:grid-cols-2 lg:gap-12"
                    >
                        <!-- ============ LEFT: CONTACT DETAILS + MAP ============ -->
                        <!-- CHANGED: flex column so the map can fill the remaining height -->
                        <div v-reveal class="flex h-full flex-col">
                            <h3
                                class="text-base font-bold text-slate-950 sm:text-lg lg:text-xl"
                            >
                                Connect with Royal Sparks
                            </h3>
                            <p
                                class="mt-1.5 text-[13px] leading-6 text-slate-600 sm:text-sm"
                            >
                                Visit our showroom, speak with our team, or
                                reach out online. We're always happy to help you
                                find the right vehicle.
                            </p>

                            <ul
                                class="mt-2 divide-y divide-slate-200 border-y border-slate-200"
                            >
                                <li
                                    v-for="(c, i) in contactInfo"
                                    :key="c.label"
                                    v-reveal
                                    :style="{ transitionDelay: `${i * 90}ms` }"
                                >
                                    <component
                                        :is="c.href ? 'a' : 'div'"
                                        :href="c.href || undefined"
                                        :target="
                                            c.href && c.href.startsWith('http')
                                                ? '_blank'
                                                : undefined
                                        "
                                        :rel="
                                            c.href && c.href.startsWith('http')
                                                ? 'noopener'
                                                : undefined
                                        "
                                        class="group relative flex items-center gap-4 py-2 outline-none transition-all duration-300 focus-visible:ring-4 focus-visible:ring-[#0a7fd4]/30 motion-reduce:transition-none"
                                        :class="c.href ? 'hover:pl-2' : ''"
                                    >
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sky-100 text-[#0870bd] transition duration-300 motion-reduce:transition-none"
                                            :class="
                                                c.href
                                                    ? 'group-hover:scale-110 group-hover:bg-[#0870bd] group-hover:text-white group-hover:shadow-lg group-hover:shadow-[#0a7fd4]/30'
                                                    : ''
                                            "
                                        >
                                            <svg
                                                class="h-5 w-5"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.6"
                                                viewBox="0 0 24 24"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    :d="icons[c.icon]"
                                                />
                                            </svg>
                                        </span>

                                        <span
                                            class="min-w-0 flex-1 sm:grid sm:grid-cols-[8rem_1fr] sm:items-center sm:gap-4"
                                        >
                                            <span
                                                class="block text-xs text-slate-500 sm:text-sm"
                                                >{{ c.label }}</span
                                            >
                                            <span
                                                class="mt-0.5 block break-words text-sm font-semibold leading-6 text-slate-950 transition-colors duration-300 sm:mt-0 sm:text-base"
                                                :class="
                                                    c.href
                                                        ? 'group-hover:text-[#0870bd]'
                                                        : ''
                                                "
                                                >{{ c.value }}</span
                                            >
                                        </span>

                                        <svg
                                            v-if="c.href"
                                            class="h-4 w-4 shrink-0 -translate-x-2 text-[#0870bd] opacity-0 transition duration-300 group-hover:translate-x-0 group-hover:opacity-100 motion-reduce:transition-none"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25"
                                            />
                                        </svg>

                                        <span
                                            v-if="c.href"
                                            aria-hidden="true"
                                            class="absolute -bottom-px left-0 h-px w-full origin-left scale-x-0 bg-[#0870bd] transition-transform duration-500 ease-out group-hover:scale-x-100 motion-reduce:transition-none"
                                        ></span>
                                    </component>
                                </li>
                            </ul>

                            <!-- NEW: MAP below opening hours, stretches to match the form card height -->
                            <div
                                class="relative mt-6 min-h-[260px] flex-1 overflow-hidden rounded-md border border-slate-200 bg-slate-100 shadow-lg shadow-slate-900/5"
                            >
                                <iframe
                                    title="Royal Sparks location map"
                                    class="absolute inset-0 h-full w-full"
                                    src="https://www.google.com/maps?q=123+Business+Avenue,+Dallas,+TX,+USA&output=embed"
                                    style="border: 0"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    allowfullscreen
                                ></iframe>
                            </div>
                        </div>

                        <!-- ============ RIGHT: FORM ============ -->
                        <!-- CHANGED: removed lg:sticky lg:top-28 -->
                        <div
                            v-reveal
                            class="overflow-hidden rounded-md border border-slate-200 bg-white shadow-2xl shadow-slate-900/10"
                        >
                            <!-- moving gradient bar -->
                            <div
                                aria-hidden="true"
                                class="bar-flow h-1.5 bg-[linear-gradient(90deg,#0870bd,#5cb8f5,#0870bd)] bg-[length:200%_100%]"
                            ></div>

                            <div class="p-4 sm:p-6 lg:p-8">
                                <div
                                    class="flex flex-wrap items-start justify-between gap-3"
                                >
                                    <div>
                                        <h3
                                            class="text-lg font-bold text-slate-950 sm:text-xl lg:text-2xl"
                                        >
                                            Get in Touch with Our Team
                                        </h3>
                                        <p
                                            class="mt-1.5 text-[13px] leading-6 text-slate-600 sm:text-sm"
                                        >
                                            Ready to find your next vehicle or
                                            have a question? Send us a message
                                            and let our team assist you every
                                            step of the way.
                                        </p>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-[11px] font-medium text-emerald-700 sm:text-xs"
                                    >
                                        <span class="relative flex h-2 w-2">
                                            <span
                                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:hidden"
                                            ></span>
                                            <span
                                                class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"
                                            ></span>
                                        </span>
                                        Replies within 1 business day
                                    </span>
                                </div>

                                <form
                                    class="mt-7 grid gap-4 sm:grid-cols-2"
                                    @submit.prevent="submitForm"
                                >
                                    <div class="relative">
                                        <input
                                            id="cf-name"
                                            v-model="form.name"
                                            required
                                            type="text"
                                            placeholder=" "
                                            autocomplete="name"
                                            class="peer w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pb-2 pt-6 text-sm text-slate-950 outline-none transition duration-300 hover:border-slate-300 focus:border-[#0870bd] focus:bg-white focus:ring-4 focus:ring-[#0a7fd4]/20 sm:text-base"
                                        />
                                        <label
                                            for="cf-name"
                                            class="pointer-events-none absolute left-4 top-2 text-[11px] text-slate-500 transition-all duration-200 peer-placeholder-shown:top-4 peer-placeholder-shown:text-sm peer-focus:top-2 peer-focus:text-[11px] peer-focus:text-[#0870bd] sm:text-xs sm:peer-placeholder-shown:text-base sm:peer-focus:text-xs"
                                            >Full name</label
                                        >
                                    </div>

                                    <div class="relative">
                                        <input
                                            id="cf-phone"
                                            v-model="form.phone"
                                            type="tel"
                                            placeholder=" "
                                            autocomplete="tel"
                                            class="peer w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pb-2 pt-6 text-sm text-slate-950 outline-none transition duration-300 hover:border-slate-300 focus:border-[#0870bd] focus:bg-white focus:ring-4 focus:ring-[#0a7fd4]/20 sm:text-base"
                                        />
                                        <label
                                            for="cf-phone"
                                            class="pointer-events-none absolute left-4 top-2 text-[11px] text-slate-500 transition-all duration-200 peer-placeholder-shown:top-4 peer-placeholder-shown:text-sm peer-focus:top-2 peer-focus:text-[11px] peer-focus:text-[#0870bd] sm:text-xs sm:peer-placeholder-shown:text-base sm:peer-focus:text-xs"
                                            >Phone</label
                                        >
                                    </div>

                                    <div class="relative sm:col-span-2">
                                        <input
                                            id="cf-email"
                                            v-model="form.email"
                                            required
                                            type="email"
                                            placeholder=" "
                                            autocomplete="email"
                                            class="peer w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pb-2 pt-6 text-sm text-slate-950 outline-none transition duration-300 hover:border-slate-300 focus:border-[#0870bd] focus:bg-white focus:ring-4 focus:ring-[#0a7fd4]/20 sm:text-base"
                                        />
                                        <label
                                            for="cf-email"
                                            class="pointer-events-none absolute left-4 top-2 text-[11px] text-slate-500 transition-all duration-200 peer-placeholder-shown:top-4 peer-placeholder-shown:text-sm peer-focus:top-2 peer-focus:text-[11px] peer-focus:text-[#0870bd] sm:text-xs sm:peer-placeholder-shown:text-base sm:peer-focus:text-xs"
                                            >Email address</label
                                        >
                                    </div>

                                    <div class="relative sm:col-span-2">
                                        <textarea
                                            id="cf-message"
                                            v-model="form.message"
                                            required
                                            rows="3"
                                            placeholder=" "
                                            class="peer w-full resize-none rounded-xl border border-slate-200 bg-slate-50 px-4 pb-2 pt-7 text-sm text-slate-950 outline-none transition duration-300 hover:border-slate-300 focus:border-[#0870bd] focus:bg-white focus:ring-4 focus:ring-[#0a7fd4]/20 sm:text-base"
                                        ></textarea>
                                        <label
                                            for="cf-message"
                                            class="pointer-events-none absolute left-4 top-2 text-[11px] text-slate-500 transition-all duration-200 peer-placeholder-shown:top-4 peer-placeholder-shown:text-sm peer-focus:top-2 peer-focus:text-[11px] peer-focus:text-[#0870bd] sm:text-xs sm:peer-placeholder-shown:text-base sm:peer-focus:text-xs"
                                            >Which vehicle are you interested
                                            in, or what would you like to
                                            sell?</label
                                        >
                                    </div>

                                    <button
                                        type="submit"
                                        class="group relative flex items-center justify-center gap-2 overflow-hidden rounded-xl bg-[#0870bd] py-4 text-sm font-semibold text-white outline-none transition duration-300 hover:-translate-y-0.5 hover:bg-[#065f9f] hover:shadow-lg hover:shadow-[#0a7fd4]/30 focus-visible:ring-4 focus-visible:ring-[#0a7fd4]/40 active:translate-y-0 active:scale-[0.99] motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:col-span-2 sm:text-base"
                                    >
                                        <span
                                            aria-hidden="true"
                                            class="absolute inset-y-0 -left-full w-1/2 -skew-x-12 bg-white/20 transition-transform duration-700 group-hover:translate-x-[300%] motion-reduce:hidden"
                                        ></span>
                                        <span class="relative"
                                            >Send message</span
                                        >
                                        <svg
                                            class="relative h-4 w-4 transition-transform duration-300 group-hover:translate-x-1 group-hover:-translate-y-0.5 motion-reduce:transition-none"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M6 12 3.269 3.126A59.768 59.768 0 0 1 21.485 12 59.77 59.77 0 0 1 3.27 20.876L5.999 12Zm0 0h7.5"
                                            />
                                        </svg>
                                    </button>

                                    <Transition name="pop">
                                        <p
                                            v-if="sent"
                                            role="status"
                                            class="flex items-center justify-center gap-2 rounded-xl bg-sky-50 py-3 text-center text-xs font-medium text-[#0870bd] sm:col-span-2 sm:text-sm"
                                        >
                                            <svg
                                                class="h-5 w-5"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                viewBox="0 0 24 24"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="m4.5 12.75 6 6 9-13.5"
                                                />
                                            </svg>
                                            Message sent. We will contact you
                                            shortly.
                                        </p>
                                    </Transition>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </PublicSiteLayout>
</template>
