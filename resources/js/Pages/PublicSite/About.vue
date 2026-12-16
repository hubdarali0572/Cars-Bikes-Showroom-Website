<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";

const props = defineProps({ stats: { type: Array, default: () => [] } });

const taglines = [
    "Driven by Trust, Powered by Quality",
    "Your Trusted Automotive Partner",
    "Committed to Quality & Excellence",
    "Building Relationships Through Trust",
    "Passion for Cars, Bikes & More",
    "Your Journey, Our Commitment",
];

const rotating = [
    "Our Story",
    "Our Journey",
    "Our Commitment",
    "Trusted Service",
    "Quality Standards",
    "Customer First",
    "Automotive Excellence",
    "Our Experience",
    "Our Passion",
    "Your Trusted Partner",
];

const defaultStats = [
    { value: 1200, suffix: "+", label: "Vehicles sold" },
    { value: 850, suffix: "+", label: "Happy clients" },
    { value: 15, suffix: "+", label: "Years of trust" },
];
// Uses the stats from the controller if sent, otherwise the defaults
const shownStats = computed(() =>
    props.stats.length ? props.stats : defaultStats,
);

const steps = [
    {
        title: "Step Into a World of Possibilities",
        text: "Explore an exceptional collection of cars and bikes, carefully selected to bring you quality, style, performance, and value under one roof.",
    },
    {
        title: "Find the Ride That Feels Right",
        text: "Get personalized guidance from our team, compare your favourite vehicles, and discover the perfect match for your lifestyle and budget.",
    },
    {
        title: "Experience Quality Firsthand",
        text: "Take a closer look, explore every detail, and enjoy a test drive to experience the performance and comfort before making your decision.",
    },
    {
        title: "Make Your Deal with Confidence",
        text: "Enjoy honest discussions, transparent pricing, and a straightforward buying process with no unnecessary surprises or hidden complications.",
    },
    {
        title: "Leave Happy, Drive with Pride",
        text: "Complete your purchase with peace of mind, collect your keys, and become part of the Royal Sparks family. Your next great journey starts here.",
    },
];

const heroImages = ["/images/about.jpeg", "/images/about1.jpeg"];
const tagIndex = ref(0);
const rotIndex = ref(0);
const imageIndex = ref(0);

const teamImages = [
    "/images/about4.jpeg",
    "/images/about3.jpeg",
    "/images/about5.jpeg",
    "/images/about6.jpeg",
];
// Right side: add or replace with your bike images
const sideImages = [
    "/images/bikecollections.jpeg",
    "/images/about1.jpeg",
    "/images/about.jpeg",
];
const teamIndex = ref(0);
const sideIndex = ref(0);

const whenVisible = (el, run) => {
    const io = new IntersectionObserver(
        ([entry]) => {
            if (!entry.isIntersecting) return;
            run();
            io.disconnect();
        },
        { threshold: 0.2 },
    );
    io.observe(el);
};

// v-reveal: fades the block in once it scrolls into view
const vReveal = {
    mounted: (el) => whenVisible(el, () => el.classList.add("in")),
};

// v-count: counts the number up once visible
const vCount = {
    mounted(el, { value }) {
        const show = (n) => (el.textContent = n.toLocaleString("en-US"));
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return show(value);
        show(0);
        whenVisible(el, () => {
            const start = performance.now();
            const tick = (now) => {
                const p = Math.min((now - start) / 1800, 1);
                show(Math.round(value * (1 - Math.pow(1 - p, 3))));
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
    },
};
// v-show-in: adds "in" once visible (timeline and step cards)
const vShowIn = {
    mounted: (el) => whenVisible(el, () => el.classList.add("in")),
};

// The main slider advances when its progress bar finishes
const next = () => (teamIndex.value = (teamIndex.value + 1) % teamImages.length);

let timers = [];
const cycle = (index, length, ms) =>
    setInterval(() => (index.value = (index.value + 1) % length), ms);

onMounted(() => {
    // Preload so a slide never comes in blank
    [...teamImages, ...sideImages].forEach((src) => (new Image().src = src));

    timers = [
        cycle(sideIndex, sideImages.length, 4500),
        cycle(tagIndex, taglines.length, 3500),
        cycle(rotIndex, rotating.length, 2400),
        cycle(imageIndex, heroImages.length, 5000),
    ];
});

onUnmounted(() => timers.forEach(clearInterval));
</script>

<template>
    <PublicSiteLayout>
        <Head title="Royal Sparks | Your Destination for Quality Cars & Bikes" />

        <div class="bg-white text-slate-900">
            <!-- ===================== HERO ===================== -->
            <section
                class="relative -mt-[10px] flex h-[calc(100svh-70px)] items-center overflow-hidden bg-[#02101c] text-white"
            >
                <img
                    v-for="(src, i) in heroImages"
                    :key="src"
                    :src="src"
                    alt=""
                    class="absolute inset-0 h-full w-full object-cover object-top transition-opacity duration-1000"
                    :class="imageIndex === i ? 'opacity-100' : 'opacity-0'"
                />
             
                <div class="relative mx-auto w-full max-w-7xl px-5 py-4 sm:px-6 lg:px-8">
                    <p
                        class="hero-in inline-flex max-w-full items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] backdrop-blur sm:text-xs lg:text-sm"
                    >
                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#2aa0f0]"></span>
                        <Transition name="word" mode="out-in">
                            <span :key="tagIndex">{{ taglines[tagIndex] }}</span>
                        </Transition>
                    </p>

                    <h1
                        class="hero-in mt-[2vh] max-w-3xl text-[1.75rem] font-extrabold leading-[1.08] tracking-tight sm:text-4xl md:text-5xl lg:text-6xl xl:text-[4.25rem] 2xl:text-7xl"
                    >
                        <span class="block">More Than Vehicles,</span>
                        <span class="block h-[1.2em] overflow-hidden text-[#5cb8f5]">
                            <Transition name="word" mode="out-in">
                                <span :key="rotIndex" class="block">{{ rotating[rotIndex] }}</span>
                            </Transition>
                        </span>
                        <span class="block">A Legacy of Trust.</span>
                    </h1>

                    <p class="hero-in mt-3 max-w-2xl text-sm leading-7 text-white/90 sm:mt-6 sm:text-base sm:leading-8 lg:text-lg">
                        At <strong class="text-[#5cb8f5]">Royal Sparks</strong>, we bring quality
                        vehicles, trusted service, and exceptional experiences together. Driven by
                        passion, built on trust, and committed to your satisfaction.
                    </p>
                </div>
            </section>

            <!-- ===================== YOUR VISIT ===================== -->
            <section id="visit" class="bg-[#eef6fd] py-12 sm:py-20 lg:py-28">
                <div class="mx-auto grid max-w-7xl gap-8 px-5 sm:gap-10 sm:px-6 lg:grid-cols-12 lg:gap-14 lg:px-8">
                    <div class="self-start lg:sticky lg:top-28 lg:col-span-4">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#0870bd] sm:text-[11px] lg:text-xs">
                            The Royal Sparks Experience
                        </span>

                        <h2 class="mt-4 text-xl font-extrabold leading-[1.1] tracking-tight text-slate-950 sm:text-2xl md:text-3xl lg:text-4xl xl:text-5xl">
                            More Than a Showroom.
                            <span class="text-[#0870bd]">A Better Way to Drive.</span>
                        </h2>

                        <p class="mt-4 max-w-md text-sm leading-7 text-slate-600 sm:mt-5 sm:text-base sm:leading-8 lg:text-lg">
                            From discovering your dream vehicle to driving it home,
                            experience a journey built around quality, honest deals,
                            personalized service, and complete customer confidence.
                        </p>

                        <a
                            href="#contact"
                            class="mt-6 inline-block rounded-lg bg-[#0870bd] px-6 py-3 text-xs font-semibold text-white transition hover:bg-[#065f9f] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[#5cb8f5]/60 sm:mt-8 sm:px-8 sm:py-4 sm:text-sm"
                        >
                            Visit Royal Sparks
                        </a>
                    </div>

                    <ol v-show-in class="timeline relative space-y-3 lg:col-span-8">
                        <li
                            v-for="(s, i) in steps"
                            :key="s.title"
                            v-show-in
                            class="step group relative pl-16 sm:pl-20"
                        >
                            <span
                                class="badge absolute left-0 top-6 z-10 flex h-12 w-12 items-center justify-center rounded-full bg-[#0870bd] text-sm font-bold text-white ring-8 ring-[#eef6fd] sm:text-base"
                            >
                                {{ i + 1 }}
                            </span>
                            <div class="card relative overflow-hidden rounded-md bg-white p-4 shadow-sm sm:p-5 lg:p-6">
                                <h3 class="text-base font-bold text-slate-950 transition-colors duration-300 group-hover:text-[#0870bd] sm:text-lg lg:text-xl">
                                    {{ s.title }}
                                </h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600 sm:text-base sm:leading-7">{{ s.text }}</p>
                                <span class="absolute inset-x-0 bottom-0 h-1 origin-left scale-x-0 bg-[#0870bd] transition-transform duration-500 group-hover:scale-x-100"></span>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>
        </div>
    </PublicSiteLayout>
</template>

<style scoped>
.hero-in {
    animation: rise 0.8s ease both;
}
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}

.word-enter-active,
.word-leave-active {
    transition: opacity 0.4s ease, transform 0.4s ease;
}
.word-enter-from {
    opacity: 0;
    transform: translateY(100%);
}
.word-leave-to {
    opacity: 0;
    transform: translateY(-100%);
}

/* vertical line that draws down the steps */
.timeline::before {
    content: "";
    position: absolute;
    top: 3rem;
    bottom: 3rem;
    left: calc(1.5rem - 1px);
    width: 2px;
    background: #0870bd;
    transform: scaleY(0);
    transform-origin: top;
    transition: transform 1.6s ease;
}
.timeline.in::before {
    transform: scaleY(1);
}

@media (prefers-reduced-motion: reduce) {
    .hero-in {
        animation: none;
    }
    .timeline::before,
    .word-enter-active,
    .word-leave-active {
        transition: none;
    }
}

.showroom {
    background:
        radial-gradient(50rem 30rem at 10% 0%, rgba(8, 112, 189, 0.35), transparent),
        #02101c;
}

.rise {
    opacity: 0;
    transform: translateY(40px);
    transition: opacity 0.9s ease, transform 0.9s cubic-bezier(0.2, 0.7, 0.2, 1);
}
.rise.in {
    opacity: 1;
    transform: none;
}

/* new photo sweeps in over the old one */
.wipe-enter-active {
    z-index: 2;
    transition: clip-path 1.2s cubic-bezier(0.7, 0, 0.2, 1);
}
.wipe-enter-from {
    clip-path: inset(0 0 0 100%);
}
.wipe-enter-to {
    clip-path: inset(0 0 0 0);
}
.wipe-leave-active {
    transition: opacity 1.2s;
}
.wipe-leave-to {
    opacity: 0.99;
}

.zoom {
    animation: zoom 6s ease-out both;
}
@keyframes zoom {
    from {
        transform: scale(1.12);
    }
}

.bar {
    transform-origin: left;
    animation: fill 4.5s linear both;
}
.stage:hover .bar {
    animation-play-state: paused;
}
@keyframes fill {
    from {
        transform: scaleX(0);
    }
}

.up-enter-active,
.up-leave-active {
    transition: transform 1.1s cubic-bezier(0.7, 0, 0.2, 1);
}
.up-enter-from {
    transform: translateY(100%);
}
.up-leave-to {
    transform: translateY(-100%);
}

@media (prefers-reduced-motion: reduce) {
    .rise {
        opacity: 1;
        transform: none;
        transition: none;
    }
    .zoom,
    .bar {
        animation: none;
    }
    .wipe-enter-active,
    .wipe-leave-active,
    .up-enter-active,
    .up-leave-active {
        transition: none;
    }
}

/* step cards slide in from the right, then their number pops */
.card {
    opacity: 0;
    transform: translateX(70px) scale(0.96);
    transition:
        opacity 0.7s ease,
        transform 0.7s cubic-bezier(0.2, 0.8, 0.2, 1),
        box-shadow 0.3s ease;
}
.step.in .card {
    opacity: 1;
    transform: none;
}
.step.in:hover .card {
    transform: translateY(-6px);
    box-shadow: 0 20px 40px -12px rgba(8, 112, 189, 0.3);
}
.step.in .badge {
    animation: pop 0.6s 0.25s cubic-bezier(0.3, 1.6, 0.5, 1) both;
}
@keyframes pop {
    from {
        transform: scale(0);
    }
}
@media (prefers-reduced-motion: reduce) {
    .card {
        opacity: 1;
        transform: none;
        transition: none;
    }
    .step.in .badge {
        animation: none;
    }
}
</style>