<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, reactive, ref } from "vue";
import PublicSiteLayout from "@/Layouts/PublicSite/PublicSiteLayout.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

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

const taglines = computed(() => [
    t('site.contact.tag_1'),
    t('site.contact.tag_2'),
    t('site.contact.tag_3'),
    t('site.contact.tag_4'),
    t('site.contact.tag_5'),
]);

const tagIndex = ref(0);

const rotating = computed(() => [
    t('site.contact.rot_1'),
    t('site.contact.rot_2'),
    t('site.contact.rot_3'),
    t('site.contact.rot_4'),
    t('site.contact.rot_5'),
    t('site.contact.rot_6'),
]);

const rotIndex = ref(0);

const heroStats = computed(() => [
    { value: 1200, suffix: "+", label: t('site.home.stat_vehicles_sold') },
    { value: 850, suffix: "+", label: t('site.home.stat_happy_clients') },
    { value: 15, suffix: "+", label: t('site.home.stat_years_trust') },
]);
const counters = reactive([0,0,0]);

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
const contactInfo = computed(() => [
    {
        icon: "pin",
        label: t('site.contact.visit_us'),
        value: t('site.contact.visit_us_value'),
    },
    {
        icon: "clock",
        label: t('site.contact.opening_hours'),
        value: t('site.contact.opening_hours_value'),
    },
]);

/* ====================== TIMERS / LIFECYCLE ===================== */
let timers = [];

onMounted(() => {
    timers = [
        setInterval(
            () => (tagIndex.value = (tagIndex.value + 1) % taglines.value.length),
            3500,
        ),
        setInterval(
            () => (rotIndex.value = (rotIndex.value + 1) % rotating.value.length),
            2400,
        ),
        // image slider handled above
    ];

    const start = performance.now();
    const tick = (now) => {
        const p = Math.min((now - start) / 1600, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        heroStats.value.forEach(
            (stat, i) => (counters[i] = Math.round(stat.value * eased)),
        );
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
});

onUnmounted(() => timers.forEach(clearInterval));

// Replace the sample phone, email, fax and hours with your real details
const cards = computed(() => [
    {
        title: t('site.contact.address'),
        icon: "pin",
        lines: [t('site.contact.address_line1'), t('site.contact.address_line2')],
    },
    {
        title: t('site.contact.phone_label'),
        icon: "phone",
        lines: ["(214) 555-0100", "(214) 555-0101"],
    },
    {
        title: t('site.contact.email_label'),
        icon: "mail",
        lines: ["info@royalsparks.example", "sales@royalsparks.example"],
    },
    { title: t('site.contact.fax'), icon: "fax", lines: ["(214) 555-0102"] },
]);

const hours = computed(() => [
    { day: t('site.contact.sun'), time: t('site.contact.open'), highlight: true },
    { day: t('site.contact.mon_thu'), time: t('site.contact.mon_thu_time') },
    { day: t('site.contact.lunch_prayer'), time: t('site.contact.lunch_prayer_time') },
]);

const mapSrc =
    "https://www.google.com/maps?q=123+Business+Avenue,+Dallas,+TX,+USA&output=embed";

function submitForm() {
    // Put your existing send logic here
    sent.value = true;
    Object.assign(form, { name: "", email: "", phone: "", message: "" });
}
</script>

<template>
    <PublicSiteLayout>
        <Head :title="t('site.contact.page_title')" />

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
                                v-for="line in taglines"
                                :key="line"
                                class="invisible [grid-area:1/1]"
                                aria-hidden="true"
                                >{{ line }}</span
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
                        <span class="block">{{ t('site.contact.hero_title_1') }}</span>

                        <span
                            class="block h-[1.2em] overflow-hidden text-[#5cb8f5]"
                        >
                            <Transition name="word" mode="out-in">
                                <span :key="rotIndex" class="block">
                                    {{ rotating[rotIndex] }}
                                </span>
                            </Transition>
                        </span>

                        <span class="block">{{ t('site.contact.hero_title_2') }}</span>
                    </h1>

                    <p
                        class="hero-in mt-5 max-w-2xl text-sm font-normal leading-7 text-white/90 drop-shadow-md sm:mt-6 sm:text-base sm:leading-8 lg:text-lg"
                        style="animation-delay: 0.3s"
                    >
{{ t('site.common.questions_assistance') }}
<strong class="text-[#5cb8f5]">Royal Sparks</strong>
                        {{ t('site.contact.make_smooth') }}
                    </p>
                </div>
            </section>
            <!-- SECTION 1: CONTACT -->
            <section
                id="contact"
                class="scroll-mt-24 bg-white pt-10 pb-12 lg:pb-20"
            >
                <div class="mx-auto max-w-[1170px] px-4">
                    <div class="text-center">
                        <p class="text-sm text-[#999]">
{{ t('site.common.wed_love') }}
</p>
                        <h2
                            class="mt-2 text-2xl font-semibold uppercase text-[#333] sm:text-4xl"
                        >
{{ t('site.common.lets_get_in_touch') }}
</h2>
                        <div
                            aria-hidden="true"
                            class="mt-4 flex flex-col items-center gap-2"
                        >
                            <span class="h-px w-[100px] bg-slate-600"></span>
                            <span
                                class="h-0.5 w-[50px] bg-[linear-gradient(90deg,#000000,#05476f,#0a7fc4)]"
                            ></span>
                        </div>
                    </div>

                    <!-- Info cards -->
                    <div
                        class="mt-9 grid auto-rows-fr items-stretch gap-[30px] sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            v-for="card in cards"
                            :key="card.title"
                            class="min-h-[202px] bg-[#f6f6f6] px-4 py-7 text-center"
                        >
                            <span
                                class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[linear-gradient(90deg,#000000,#05476f,#0a7fc4)] text-white"
                            >
                                <svg
                                    class="h-7 w-7"
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path
                                        v-if="card.icon === 'pin'"
                                        d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5Z"
                                    />
                                    <path
                                        v-else-if="card.icon === 'phone'"
                                        d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.300.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.500c.6 0 1 .4 1 1 0 1.300.2 2.500.6 3.600.1.3 0 .7-.2 1Z"
                                    />
                                    <path
                                        v-else-if="card.icon === 'mail'"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        d="M3 5h18v14H3V5Zm0 1.500 9 7 9-7"
                                    />
                                    <path
                                        v-else
                                        fill-rule="evenodd"
                                        d="M2 8h4v13H2V8Zm6-6h9l3 3v5h2v11H8V2Zm2 2v6h8V6h-2V4h-6Zm0 9v2h2v-2h-2Zm4 0v2h2v-2h-2Zm4 0v2h2v-2h-2Zm-8 4v2h2v-2h-2Zm4 0v2h2v-2h-2Zm4 0v2h2v-2h-2Z"
                                    />
                                </svg>
                            </span>
                            <h3
                                class="mt-4 text-lg font-semibold uppercase text-[#333]"
                            >
                                {{ card.title }}
                            </h3>
                            <p
                                class="mt-3 break-words text-sm leading-6 text-[#999]"
                            >
                                <span
                                    v-for="line in card.lines"
                                    :key="line"
                                    class="block"
                                    >{{ line }}</span
                                >
                            </p>
                        </div>
                    </div>

                    <!-- Form + opening hours -->
                    <div
                        class="mt-10 grid items-start gap-[30px] lg:grid-cols-[1fr_360px]"
                    >
                        <form
                            class="grid gap-x-[30px] gap-y-4 sm:grid-cols-3"
                            @submit.prevent="submitForm"
                        >
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                autocomplete="name"
                                :placeholder="`${t('site.contact.name_ph')}*`"
                                :aria-label="t('site.contact.name')"
                                class="w-full rounded-lg !border !border-solid !border-slate-400 !bg-white !px-4 text-sm text-slate-900 outline-none focus:!border-[#0a7fc4] focus:ring-4 focus:ring-[#0a7fc4]/20 h-[46px]"
                            />
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                :placeholder="`${t('site.contact.email_label')}*`"
                                :aria-label="t('site.contact.email_label')"
                                class="w-full rounded-lg !border !border-solid !border-slate-400 !bg-white !px-4 text-sm text-slate-900 outline-none focus:!border-[#0a7fc4] focus:ring-4 focus:ring-[#0a7fc4]/20 h-[46px]"
                            />
                            <input
                                v-model="form.phone"
                                type="tel"
                                required
                                autocomplete="tel"
                                :placeholder="`${t('site.contact.phone_label')}*`"
                                :aria-label="t('site.contact.phone_label')"
                                class="w-full rounded-lg !border !border-solid !border-slate-400 !bg-white !px-4 text-sm text-slate-900 outline-none focus:!border-[#0a7fc4] focus:ring-4 focus:ring-[#0a7fc4]/20 h-[46px]"
                            />
                            <textarea
                                v-model="form.message"
                                required
                                :placeholder="`${t('site.contact.message_ph')}*`"
                                :aria-label="t('site.contact.message')"
                                class="w-full rounded-lg !border !border-solid !border-slate-400 !bg-white !px-4 text-sm text-slate-900 outline-none focus:!border-[#0a7fc4] focus:ring-4 focus:ring-[#0a7fc4]/20 h-[158px] resize-y py-4 sm:col-span-3"
                            ></textarea>
                            <button
                                type="submit"
                                class="-mt-1 h-10 rounded-lg bg-[linear-gradient(90deg,#000000,#05476f,#0a7fc4)] text-sm font-semibold text-white transition hover:brightness-125 focus-visible:ring-4 focus-visible:ring-[#0a7fc4]/40 sm:col-span-3"
                            >
{{ t('site.common.send_your_message') }}
</button>
                            <p
                                v-if="sent"
                                role="status"
                                class="text-center text-sm text-emerald-700 sm:col-span-3"
                            >
{{ t('site.common.message_sent_shortly') }}
</p>
                        </form>

                        <aside class="bg-[#f6f6f6] px-6 py-7">
                            <h3
                                class="text-base font-semibold uppercase text-[#333]"
                            >
{{ t('site.common.opening_hours') }}
</h3>
                            <span
                                aria-hidden="true"
                                class="mt-3 block h-0.5 w-8 bg-[linear-gradient(90deg,#000000,#05476f,#0a7fc4)]"
                            ></span>
                            <dl class="mt-5 space-y-3 text-sm">
                                <div
                                    v-for="row in hours"
                                    :key="row.day"
                                    class="grid grid-cols-[9.5rem_1fr] gap-2"
                                >
                                    <dt class="font-semibold text-[#333]">
                                        {{ row.day }}
                                    </dt>
                                    <dd
                                        :class="
                                            row.highlight
                                                ? 'text-[#0a7fc4]'
                                                : 'text-[#999]'
                                        "
                                    >
                                        {{ row.time }}
                                    </dd>
                                </div>
                            </dl>
                            <p class="mt-3 text-sm text-[#999]">
{{ t('site.common.open_7_days') }}
</p>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- SECTION 2: FULL-WIDTH MAP -->
            <section
                aria-label="Our location"
                class="h-[320px] w-full bg-slate-100 lg:h-[400px]"
            >
                <iframe
                    title="Royal Sparks location map"
                    :src="mapSrc"
                    class="block h-full w-full border-0"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                ></iframe>
            </section>

            <style scoped>
                @import url("https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;600;700&display=swap");

                .contact-font {
                    font-family: "Raleway", sans-serif;
                }

                .field {
                    width: 100%;
                    background: #f6f6f6;
                    border: 1px solid transparent;
                    padding-left: 1rem;
                    padding-right: 1rem;
                    font-size: 0.875rem;
                    color: #333;
                    outline: none;
                }

                .field:focus {
                    border-color: #db2d2e;
                }
            </style>
        </div>
    </PublicSiteLayout>
</template>
