<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";

const props = defineProps({
    services: { type: Array, default: () => [] },
    vehicleCategories: { type: Array, default: () => [] },
    vehicleBrands: { type: Array, default: () => [] },
    vehicleModels: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    galleries: { type: Array, default: () => [] },
});

const vReveal = {
    mounted(el, binding) {
        el.classList.add("reveal");
        if (binding.value) el.style.transitionDelay = `${binding.value}ms`;
        const io = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            el.classList.add("is-visible");
            io.disconnect();
        }, { threshold: 0.15 });
        io.observe(el);
    },
};

/* ============================ HERO ============================= */
const taglines = [
    "Where Your Dream Drive Begins",
    "Discover More. Drive Better. Live Bigger.",
    "Exceptional Vehicles. Extraordinary Experiences.",
    "Your Destination for Premium Automotive Excellence",
    "Driven by Passion. Defined by Trust.",
    "The Right Vehicle. The Right Deal. Every Time.",
    "Turning Your Automotive Dreams Into Reality",
    "Experience the Difference of Driving Excellence",
];
const rotating = [
    "Dream Cars", "Luxury Motorcycles", "Premium SUVs", "Exceptional Deals",
    "Verified Vehicles", "Expert Guidance", "Professional Inspections",
    "Hassle-Free Purchases", "Transparent Pricing", "Trusted After-Sale Care",
];
const heroVideos = ["/images/services.mp4", "/images/car1.mp4"];

const tagIndex = ref(0);
const rotIndex = ref(0);
const videoIndex = ref(0);
const videoEls = [];
const setVideo = (el, i) => (videoEls[i] = el);

const nextVideo = () => {
    const previous = videoIndex.value;
    videoIndex.value = (previous + 1) % heroVideos.length;

    const current = videoEls[videoIndex.value];
    if (!current) return;
    current.muted = true;
    current.currentTime = 0;
    current.play().catch(() => {});

    setTimeout(() => {
        if (videoIndex.value !== previous) videoEls[previous]?.pause();
    }, 1000);
};

let timers = [];
onMounted(() => {
    timers = [
        setInterval(() => (tagIndex.value = (tagIndex.value + 1) % taglines.length), 4000),
        setInterval(() => (rotIndex.value = (rotIndex.value + 1) % rotating.length), 2500),
        setInterval(nextVideo, 8000),
    ];
});
onUnmounted(() => timers.forEach(clearInterval));

/* ========================== SERVICES =========================== */
const u = (id) => `https://images.unsplash.com/${id}?auto=format&fit=crop&w=900&q=80`;

const defaultServiceImages = [
    "photo-1503376780353-7e6692767b70",
    "photo-1494976388531-d1058494cdd8",
    "photo-1618843479313-40f8afb4b4d8",
    "photo-1583121274602-3e2820c69888",
    "photo-1552519507-da3b142c6e3d",
    "photo-1568772585407-9361f9bf3a87",
];
const fallbackImage = (i) => u(defaultServiceImages[i % defaultServiceImages.length]);

const fallbackServices = [
    { title: "Buy a vehicle", description: "Browse inspected cars and bikes with clear pricing and honest histories." },
    { title: "Sell your vehicle", description: "Get a fair market offer fast and a smooth handover with no hidden fees." },
    { title: "Trade-in", description: "Swap your current ride for an upgrade and we handle the valuation." },
    { title: "Financing", description: "Flexible payment plans that fit your budget, with quick approvals." },
    { title: "Inspection", description: "Every vehicle passes a multi-point check before it reaches our floor." },
    { title: "Warranty cover", description: "Drive with confidence under our extended warranty options." },
    { title: "Paperwork", description: "Transfer, registration and title work done for you, start to finish." },
    { title: "Delivery", description: "Your vehicle brought to your door, safely and on schedule." },
    { title: "Detailing", description: "Showroom-grade cleaning and polish before every handover." },
];

const resolveImage = (img) => (/^(https?:|\/|data:)/.test(img) ? img : `/storage/${img}`);

const truncate = (text, max = 120) => {
    const t = (text || "").trim();
    return t.length > max ? t.slice(0, max).trimEnd() + "..." : t;
};

const serviceGallery = (s, i) => {
    const img = s.image || s.thumbnail_url || s.thumbnail || s.banner_url || s.banner;
    const main = img ? resolveImage(img) : fallbackImage(i);
    const raw = s.images || s.gallery || s.gallery_images || [];
    const extra = (Array.isArray(raw) ? raw : [])
        .map((g) => (typeof g === "string" ? g : g?.url || g?.image || g?.path || g?.src))
        .filter(Boolean)
        .map(resolveImage);
    return [main, ...extra.filter((x) => x !== main)];
};

const servicesList = computed(() => {
    const src = props.services.length ? props.services : fallbackServices;
    return src.map((s, i) => ({
        key: s.id ?? i,
        categoryId: s.category_id ?? null,
        categoryName: s.category_name || "",
        title: s.title || s.name || "",
        text: s.description || s.short_description || s.text || "",
        meta_title: truncate(s.meta_title),
        images: serviceGallery(s, i),
        fallback: fallbackImage(i),
    }));
});

/* ======================= CATEGORY FILTER ======================= */
const activeCategory = ref("all");

// Only categories that have at least one service, in your display order
const categories = computed(() => {
    const found = new Map();
    servicesList.value.forEach((s) => {
        if (s.categoryId && s.categoryName) found.set(s.categoryId, s.categoryName);
    });
    const order = props.vehicleCategories.map((c) => c.id);
    const list = [...found]
        .map(([id, name]) => ({ id, name }))
        .sort((a, b) => order.indexOf(a.id) - order.indexOf(b.id));
    return list.length ? [{ id: "all", name: "All" }, ...list] : [];
});

const filteredServices = computed(() =>
    activeCategory.value === "all"
        ? servicesList.value
        : servicesList.value.filter((s) => s.categoryId === activeCategory.value),
);

/* ========================= CARD SLIDER ========================= */
const galleryIndex = ref({});
const currentImage = (s) => s.images[galleryIndex.value[s.key] || 0];
const slide = (s, step) => {
    const cur = galleryIndex.value[s.key] || 0;
    galleryIndex.value[s.key] = (cur + step + s.images.length) % s.images.length;
};
const useFallback = (event, s) => {
    event.target.onerror = null;
    event.target.src = s.fallback;
};
</script>

<template>
    <PublicSiteLayout>
        <Head title="Royal Sparks | Your Destination for Quality Cars & Bikes" />

        <div class="bg-white text-slate-900">
            <!-- ============================== HERO ============================== -->
            <!-- 70px = navbar height. Change it if your navbar is taller or shorter. -->
            <section class="relative mt-[-10px] flex h-[calc(100svh-70px)] items-center overflow-hidden bg-[#02101c] text-white">
                <video
                    v-for="(src, i) in heroVideos"
                    :key="src"
                    :ref="(el) => setVideo(el, i)"
                    :src="src"
                    :autoplay="i === 0"
                    muted
                    loop
                    playsinline
                    preload="auto"
                    aria-hidden="true"
                    :poster="i === 0 ? '/images/bikecollections.jpeg' : undefined"
                    class="absolute inset-0 h-full w-full object-cover object-top transition-opacity duration-1000"
                    :class="videoIndex === i ? 'opacity-100' : 'opacity-0'"
                ></video>
                <div class="absolute inset-0 bg-gradient-to-r from-[#02101c]/85 via-[#02101c]/55 to-[#02101c]/15"></div>

                <div class="relative mx-auto w-full max-w-7xl px-5 py-4 sm:px-6 lg:px-8">
                    <p class="hero-in inline-flex max-w-full items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] backdrop-blur sm:text-xs lg:text-sm [@media(max-height:620px)]:hidden" style="animation-delay: 0.1s">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="absolute inset-0 animate-ping rounded-full bg-[#2aa0f0] motion-reduce:animate-none"></span>
                            <span class="relative h-2 w-2 rounded-full bg-[#2aa0f0]"></span>
                        </span>
                        <span class="grid">
                            <!-- Hidden copies keep the badge width fixed -->
                            <span v-for="t in taglines" :key="t" class="invisible [grid-area:1/1]" aria-hidden="true">{{ t }}</span>
                            <Transition name="word" mode="out-in">
                                <span :key="tagIndex" class="[grid-area:1/1]">{{ taglines[tagIndex] }}</span>
                            </Transition>
                        </span>
                    </p>

                    <h1 class="hero-in mt-[2vh] max-w-3xl text-[1.75rem] font-extrabold leading-[1.08] tracking-tight sm:text-4xl md:text-5xl lg:text-6xl xl:text-[4.25rem] 2xl:text-7xl" style="animation-delay: 0.2s">
                        <span class="block">Find Your Perfect</span>
                        <span class="block h-[1.2em] overflow-hidden text-[#5cb8f5]">
                            <Transition name="word" mode="out-in">
                                <span :key="rotIndex" class="block">{{ rotating[rotIndex] }}</span>
                            </Transition>
                        </span>
                        <span class="block">Drive with Confidence.</span>
                    </h1>

                    <p class="hero-in mt-3 max-w-2xl text-sm leading-7 text-white/90 drop-shadow-md sm:mt-6 sm:text-base sm:leading-8 lg:text-lg" style="animation-delay: 0.3s">
                        Discover premium cars, luxury bikes, and quality SUVs with trusted deals, transparent pricing, and expert guidance.
                        <br class="hidden sm:block" />
                        Your dream ride starts here with
                        <strong class="text-[#5cb8f5]">Royal Sparks.</strong>
                    </p>
                </div>
            </section>

            <!-- ============================ SERVICES ============================ -->
            <section id="services" class="scroll-mt-24 bg-slate-50 py-12 sm:py-20">
                <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                    <div v-reveal class="mx-auto max-w-2xl text-center">
                        <span class="mb-2 inline-flex items-center gap-2 rounded-full bg-[#0870bd]/10 px-4 py-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-[#0870bd] sm:text-[11px] lg:text-xs">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#0870bd]"></span>
                            Services We Offer
                        </span>
                        <h2 class="text-balance text-xl font-extrabold tracking-tight text-[#02101c] sm:text-2xl md:text-3xl lg:text-4xl xl:text-5xl">
                            Beyond Buying & Selling
                            <span class="text-[#0870bd]">We Make Every Move Easier</span>
                        </h2>
                        <span class="mx-auto mt-4 block h-1 w-16 rounded-full bg-gradient-to-r from-[#02101c] to-[#0870bd]"></span>
                        <p class="mt-4 text-sm leading-7 text-slate-600 sm:text-base lg:text-lg">
                            Explore professional vehicle services designed around your needs. From inspection and verification to financing and documentation, we take care of every detail so you can enjoy a smooth, secure, and worry-free experience.
                        </p>
                    </div>

                    <!-- Category buttons -->
                    <div v-if="categories.length" class="mt-8 flex flex-wrap justify-center gap-3">
                        <button
                            v-for="c in categories"
                            :key="c.id"
                            type="button"
                            :aria-pressed="activeCategory === c.id"
                            class="rounded-full border px-4 py-2 text-xs font-semibold transition sm:px-6 sm:py-2.5 sm:text-sm"
                            :class="activeCategory === c.id
                                ? 'border-transparent bg-gradient-to-r from-[#02101c] to-[#0870bd] text-white shadow-md'
                                : 'border-slate-200 bg-slate-100 text-slate-600 hover:border-[#0870bd] hover:text-[#0870bd]'"
                            @click="activeCategory = c.id"
                        >
                            {{ c.name }}
                        </button>
                    </div>

                    <div class="mt-8 grid gap-4 sm:mt-12 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
                        <div v-for="(s, i) in filteredServices" :key="s.key" v-reveal="(i % 3) * 120">
                            <article class="group relative flex h-full flex-col overflow-hidden rounded-md border border-slate-200 bg-white shadow-[0_12px_32px_-18px_rgba(2,16,28,0.4)] transition duration-500 hover:-translate-y-2 hover:border-[#0870bd]">
                                <div class="relative aspect-video w-full shrink-0 overflow-hidden bg-slate-50">
                                    <img
                                        :src="currentImage(s)"
                                        :alt="s.title"
                                        loading="lazy"
                                        class="block h-full w-full object-cover object-top transition duration-700 group-hover:scale-105"
                                        @error="useFallback($event, s)"
                                    />

                                    <template v-if="s.images.length > 1">
                                        <button
                                            v-for="step in [-1, 1]"
                                            :key="step"
                                            type="button"
                                            :aria-label="step < 0 ? 'Previous image' : 'Next image'"
                                            class="absolute top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white text-xl text-[#02101c] shadow-md transition hover:bg-[#0870bd] hover:text-white"
                                            :class="step < 0 ? 'left-3' : 'right-3'"
                                            @click.prevent.stop="slide(s, step)"
                                        >
                                            {{ step < 0 ? "‹" : "›" }}
                                        </button>
                                        <span class="absolute bottom-3 right-3 rounded-full bg-black/60 px-2.5 py-0.5 text-xs font-semibold text-white">
                                            {{ (galleryIndex[s.key] || 0) + 1 }} / {{ s.images.length }}
                                        </span>
                                    </template>
                                </div>

                                <div class="flex flex-1 flex-col p-4 sm:p-5">
                                    <div class="flex items-center gap-3">
                                        <span class="h-6 w-1 shrink-0 rounded-full bg-gradient-to-b from-[#02101c] to-[#0870bd]"></span>
                                        <h3 class="min-w-0 text-base font-bold leading-snug text-[#02101c] sm:text-base md:text-lg">{{ s.title }}</h3>
                                    </div>

                                    <p v-if="s.text" class="mt-3 line-clamp-3 text-[13px] leading-6 text-slate-600 sm:text-sm">{{ s.text }}</p>

                                    <p v-if="s.meta_title" class="mt-3 rounded-md bg-sky-50 px-3 py-2 text-xs font-medium leading-5 text-[#02101c]">
                                        ✓ {{ s.meta_title }}
                                    </p>

                                    <div class="mt-auto pt-5">
                                        <!-- The overlay keeps the whole card clickable -->
                                        <a href="#contact" class="flex items-center justify-center gap-2 rounded bg-gradient-to-r from-[#02101c] to-[#0870bd] py-2.5 text-xs font-semibold !text-white after:absolute after:inset-0 sm:text-sm">
                                            Ask about this <span aria-hidden="true">→</span>
                                        </a>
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
.reveal {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.7s ease, transform 0.7s ease;
}
.reveal.is-visible {
    opacity: 1;
    transform: none;
}
.hero-in {
    animation: hero-in 0.8s ease both;
}
@keyframes hero-in {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
}
.word-enter-active,
.word-leave-active {
    transition: opacity 0.4s ease, transform 0.4s ease;
}
.word-enter-from {
    opacity: 0;
    transform: translateY(40%);
}
.word-leave-to {
    opacity: 0;
    transform: translateY(-40%);
}
@media (prefers-reduced-motion: reduce) {
    .reveal,
    .hero-in {
        opacity: 1;
        transform: none;
        transition: none;
        animation: none;
    }
}
</style>