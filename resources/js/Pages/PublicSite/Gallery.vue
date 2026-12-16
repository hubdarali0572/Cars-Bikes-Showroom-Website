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


/* ============================ GALLERY HERO ============================= */

const taglines = [
    "Every Vehicle Has a Story to Tell",
    "Explore the World of Royal Sparks",
    "A Showcase of Style, Power & Excellence",
    "Where Automotive Dreams Come to Life",
    "Discover the Moments Behind Every Drive",
    "Experience Our Showroom Through Every Frame",
];

const tagIndex = ref(0);

const rotating = [
    "Luxury Cars",
    "Premium Bikes",
    "Dream Vehicles",
    "Showroom Moments",
    "Vehicle Showcases",
    "Customer Deliveries",
    "Automotive Excellence",
    "Behind the Scenes",
    "Unforgettable Experiences",
    "Royal Sparks Stories",
];

const rotIndex = ref(0);


const heroStats = [
    { value: 1200, suffix: "+", label: "Vehicles Featured" },
    { value: 850, suffix: "+", label: "Happy Customers" },
    { value: 15, suffix: "+", label: "Years of Excellence" },
];
const counters = reactive(heroStats.map(() => 0));
const heroImages = [
    "/images/galleryimage87 (1).jpeg",
    "/images/galleryimage87 (2).jpeg",
    // add more images here
];
const imageIndex = ref(0);
let imageTimer;

onMounted(() => {
    imageTimer = setInterval(() => {
        imageIndex.value = (imageIndex.value + 1) % heroImages.length;
    }, 5000);
});

onUnmounted(() => clearInterval(imageTimer));

const nextVideo = () => {
    const previous = videoIndex.value;
    videoIndex.value = (previous + 1) % heroVideos.length;

    const current = videoEls[videoIndex.value];
    current.muted = true;
    current.currentTime = 0;
    current.play().catch(() => {});

    setTimeout(() => {
        if (videoIndex.value !== previous) videoEls[previous]?.pause();
    }, 1000);
};
/* ========================== SERVICES =========================== */
const props = defineProps({
    galleries: { type: Array, default: () => [] },
});

/* =========================== GALLERY =========================== */
const fallbackGallery = [
    ["photo-1583121274602-3e2820c69888", "Sports line-up", "Cars"],
    ["photo-1558981806-ec527fa84c39", "Superbikes", "Bikes"],
    ["photo-1503376780353-7e6692767b70", "Showroom floor", "Showroom"],
    ["photo-1618843479313-40f8afb4b4d8", "Luxury sedans", "Cars"],
    ["photo-1449426468159-d96dbf08f19f", "Cruisers", "Bikes"],
    ["photo-1552519507-da3b142c6e3d", "Delivery day", "Showroom"],
    ["photo-1494976388531-d1058494cdd8", "Muscle cars", "Cars"],
    ["photo-1568772585407-9361f9bf3a87", "Street bikes", "Bikes"],
].map(([id, label, category]) => ({ src: u(id), label, category }));

const galleryItems = computed(() => {
    if (props.galleries?.length) {
        return props.galleries
            .map((g, i) => ({
                id: g.id ?? i,
                src: g.src || g.file || g.preview || "",
                label: g.label || g.title || g.caption || "Gallery image",
                category: g.category || g.album || "Showroom",
            }))
            .filter((g) => g.src);
    }
    return fallbackGallery;
});

const galleryFilters = computed(() => {
    const cats = Array.from(
        new Set(galleryItems.value.map((g) => g.category).filter(Boolean)),
    );
    return ["All", ...cats];
});

const galleryFilter = ref("All");
const PER_CATEGORY = 6;

// max 6 images per category
const limitedGallery = computed(() => {
    const groups = {};
    galleryItems.value.forEach((g) => {
        (groups[g.category] ||= []).push(g);
    });
    return Object.values(groups).flatMap((list) => list.slice(0, PER_CATEGORY));
});

const filteredGallery = computed(() =>
    galleryFilter.value === "All"
        ? limitedGallery.value
        : galleryItems.value
              .filter((g) => g.category === galleryFilter.value)
              .slice(0, PER_CATEGORY),
);

// repeat items so a row is never too short
const fillRow = (list) => {
    if (!list.length) return [];
    let out = [...list];
    while (out.length < 6) out = out.concat(list);
    return out;
};

// two rows: top moves left → right, bottom moves right → left
const galleryRows = computed(() => {
    const all = filteredGallery.value;
    const top = all.filter((_, i) => i % 2 === 0);
    const bottom = all.filter((_, i) => i % 2 === 1);

    return [
        { key: "top", dir: "right", items: fillRow(top) },
        {
            key: "bottom",
            dir: "left",
            items: fillRow(bottom.length ? bottom : [...all].reverse()),
        },
    ];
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
           <section
                class="relative flex h-[calc(100svh-70px)] items-center overflow-hidden bg-[#02101c] text-white mt-[-10px]"
            >
                <Transition name="slide">
                    <img
                        :key="imageIndex"
                        :src="heroImages[imageIndex]"
                        alt=""
                        aria-hidden="true"
                        class="absolute inset-0 h-full w-full object-cover object-top"
                    />
                </Transition>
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
                        <span class="block">Explore the World of</span>

                        <span class="block h-[1.2em] overflow-hidden text-[#5cb8f5]">
                            <Transition name="word" mode="out-in">
                                <span :key="rotIndex" class="block">
                                    {{ rotating[rotIndex] }}
                                </span>
                            </Transition>
                        </span>

                        <span class="block">at Royal Sparks.</span>
                    </h1>

                    <p
                        class="hero-in mt-5 max-w-2xl text-sm font-normal leading-7 text-white/90 drop-shadow-md sm:mt-6 sm:text-base sm:leading-8 lg:text-lg"
                        style="animation-delay: 0.3s"
                    >
                        Take a closer look at our premium vehicles, stunning showroom,
                        and unforgettable customer moments. Explore the pictures and
                        videos that capture our passion for automotive excellence.

                        <br class="hidden sm:block" />

                        Every picture tells a story. Every moment reflects
                        <strong class="text-[#5cb8f5]">Royal Sparks.</strong>
                    </p>

                    <dl
                        class="hero-in mt-[4vh] grid max-w-2xl grid-cols-3 gap-2 sm:gap-4"
                        style="animation-delay: 0.55s"
                    >
                        <div
                            v-for="(st, i) in heroStats"
                            :key="st.label"
                            class="group relative flex min-w-0 flex-col items-center justify-center overflow-hidden rounded-md border border-white/15 bg-gradient-to-br from-white/15 to-white/5 px-2 py-3 text-center shadow-xl backdrop-blur-md transition duration-300 hover:-translate-y-2 hover:border-[#5cb8f5] hover:shadow-[0_18px_40px_-12px_rgba(42,160,240,0.7)] sm:flex-row sm:justify-start sm:gap-3 sm:rounded-full sm:p-4 sm:text-left"
                        >
                            <span
                                class="absolute inset-x-0 top-0 h-0.5 origin-left scale-x-0 bg-[#5cb8f5] transition duration-500 group-hover:scale-x-100"
                            ></span>

                            <span
                                class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#0a7fd4]/30 text-[#8fd0fa] transition duration-300 group-hover:rotate-6 group-hover:bg-[#0870bd] group-hover:text-white sm:flex"
                            >
                                <svg
                                    class="h-6 w-6"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        :d="
                                            icons[
                                                ['truck', 'sparkles', 'shield'][
                                                    i
                                                ]
                                            ]
                                        "
                                    />
                                </svg>
                            </span>

                            <div class="flex min-w-0 flex-col-reverse">
                                <dt
                                    class="text-[10px] leading-4 text-white/70 sm:text-[11px] lg:text-xs"
                                >
                                    {{ st.label }}
                                </dt>
                                <dd
                                    class="text-base font-bold tabular-nums sm:text-lg md:text-xl lg:text-2xl"
                                >
                                    {{ counters[i].toLocaleString("en-US")
                                    }}{{ st.suffix }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </section>


          <!-- ============================= GALLERY ============================= -->
            <section
                id="gallery"
                class="relative isolate scroll-mt-24 overflow-hidden bg-gradient-to-b from-white via-sky-50 to-white py-16 sm:py-24"
            >
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute -right-40 -top-40 -z-10 h-[36rem] w-[36rem] rounded-full bg-[radial-gradient(closest-side,rgba(10,127,212,0.18),transparent)]"
                ></div>

                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <!-- Centered header -->
                    <div
                        v-reveal
                        class="mx-auto flex max-w-3xl flex-col items-center text-center"
                    >
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-[#0870bd]/10 px-4 py-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#0870bd] sm:text-[11px] lg:text-xs"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-[#0870bd]"
                            ></span>
                            Our Gallery
                        </span>
                        <h2
                            class="mt-4 text-xl font-black tracking-tight text-[#02101c] sm:text-2xl md:text-3xl lg:text-4xl xl:text-5xl"
                        >
                            A Closer Look at Our
                            <span
                                class="bg-gradient-to-r from-[#0870bd] to-[#02101c] bg-clip-text text-transparent"
                            >
                                Showroom & Happy Moments
                            </span>
                        </h2>

                        <span
                            aria-hidden="true"
                            class="mx-auto mt-5 block h-1 w-20 rounded-full bg-gradient-to-r from-[#02101c] to-[#0870bd]"
                        ></span>

                        <p
                            class="mt-5 text-sm leading-7 text-slate-600 sm:text-base lg:text-lg"
                        >
                            Explore our showroom, discover our latest vehicle
                            arrivals, and see the happy moments of customers
                            driving away with their new rides. Every picture
                            tells a story of trust and satisfaction.
                        </p>
                    </div>

                    <!-- Category filter -->
                    <div
                        v-reveal
                        class="mt-8 flex flex-wrap items-center justify-center gap-2 sm:gap-3"
                    >
                        <button
                            v-for="f in galleryFilters"
                            :key="f"
                            type="button"
                            :aria-pressed="galleryFilter === f"
                            class="rounded-full px-6 py-2 text-xs font-semibold transition duration-300 sm:text-sm"
                            :class="
                                galleryFilter === f
                                    ? 'bg-gradient-to-r from-[#02101c] to-[#0870bd] text-white shadow-md'
                                    : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 hover:bg-white hover:text-[#0870bd]'
                            "
                            @click="galleryFilter = f"
                        >
                            {{ f }}
                        </button>
                    </div>

                    <!-- Static grid: 3 images per row -->
                    <div
                        :key="galleryFilter"
                        class="gallery-enter mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <div
                            v-for="(g, i) in filteredGallery"
                            :key="(g.id ?? g.src) + '-' + i"
                            class="gx-card group w-full min-w-0"
                            @mousemove="
                                (e) => {
                                    const el = e.currentTarget;
                                    const r = el.getBoundingClientRect();
                                    const x = (e.clientX - r.left) / r.width - 0.5;
                                    const y = (e.clientY - r.top) / r.height - 0.5;
                                    el.style.setProperty('--ry', `${x * 14}deg`);
                                    el.style.setProperty('--rx', `${y * -14}deg`);
                                }
                            "
                            @mouseleave="
                                (e) => {
                                    e.currentTarget.style.setProperty('--rx', '0deg');
                                    e.currentTarget.style.setProperty('--ry', '0deg');
                                }
                            "
                        >
                            <span class="gx-inner block rounded-[22px] p-[3px]">
                                <span
                                    class="relative block overflow-hidden rounded-[19px] bg-white"
                                >
                                    <!-- image area -->
                                    <span
                                        class="relative block aspect-video overflow-hidden bg-[#ececec]"
                                    >
                                        <img
                                            :src="g.src"
                                            :alt="g.label"
                                            loading="lazy"
                                            draggable="false"
                                            class="transition duration-700 ease-out group-hover:scale-[1.07]"
                                            style="
                                                width: 100% !important;
                                                height: 100% !important;
                                                margin: 0 !important;
                                                object-fit: contain !important;
                                            "
                                            @error="
                                                (e) =>
                                                    (e.target.style.display = 'none')
                                            "
                                        />
                                        <span class="gx-shine"></span>

                                        <!-- corner brackets -->
                                        <span
                                            class="pointer-events-none absolute left-3 top-3 h-6 w-6 -translate-x-2 -translate-y-2 rounded-tl-lg border-l-[3px] border-t-[3px] border-[#0870bd] opacity-0 transition duration-500 group-hover:translate-x-0 group-hover:translate-y-0 group-hover:opacity-100"
                                        ></span>
                                        <span
                                            class="pointer-events-none absolute bottom-5 right-3 h-6 w-6 translate-x-2 translate-y-2 rounded-br-lg border-b-[3px] border-r-[3px] border-[#0870bd] opacity-0 transition duration-500 group-hover:translate-x-0 group-hover:translate-y-0 group-hover:opacity-100"
                                        ></span>
                                    </span>

                                    <!-- caption bar -->
                                    <span
                                        class="relative flex items-center gap-3 bg-gradient-to-r from-[#02101c] to-[#0870bd] px-4 py-3 text-left"
                                    >
                                        <span
                                            class="h-8 w-1 shrink-0 rounded-full bg-gradient-to-b from-sky-300 to-[#0870bd] transition-transform duration-500 group-hover:scale-y-125"
                                        ></span>
                                        <span
                                            class="min-w-0 flex-1 truncate text-sm font-bold text-white transition-transform duration-500 group-hover:translate-x-1"
                                        >
                                            {{ g.label }}
                                        </span>
                                        <span
                                            aria-hidden="true"
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm text-amber-300 transition duration-700 group-hover:rotate-[360deg] group-hover:bg-[#0870bd] group-hover:text-white"
                                            >★</span
                                        >
                                    </span>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ======================== SECTION 2: CONTACT US ======================== -->
            <section
                id="contact"
                class="relative scroll-mt-24 overflow-hidden bg-slate-50 py-5 sm:py-10 lg:py-6"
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

                <div class="relative mx-auto max-w-7xl px-6 lg:px-8">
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
                        class="mt-10 grid items-stretch gap-10 lg:mt-14 lg:grid-cols-2 lg:gap-12"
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

                            <div class="p-6 sm:p-8">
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
