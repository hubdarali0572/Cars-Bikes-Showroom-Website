<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    client: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["close", "edit"]);
const { t } = useI18n();

const handleKeydown = (event) => {
    if (event.key === "Escape" && props.show) {
        emit("close");
    }
};

watch(
    () => props.show,
    (isOpen) => {
        document.body.style.overflow = isOpen ? "hidden" : "";
    },
    { immediate: true },
);

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
});

/* ── Status ── */
const statusLabel = computed(() => {
    const status = props.client?.status ?? "draft";
    if (status === "published") return t("clients.status_published");
    if (status === "scheduled") return t("clients.status_scheduled");
    return t("clients.status_draft");
});

const statusClass = computed(() => {
    const status = props.client?.status ?? "draft";
    if (status === "published") {
        return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
    }
    if (status === "scheduled") {
        return "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300";
    }
    return "bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300";
});

const isInactive = computed(() => props.client?.status_checking === "inactive");

/* ── Logo / initials (initials are built from plain text, never from HTML) ── */
const logoUrl = computed(
    () => props.client?.logo ?? props.client?.image ?? null,
);

const initialsOf = (name) =>
    plainText(name ?? "")
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join("");

const clientInitials = computed(() => initialsOf(props.client?.name));
const personInitials = computed(() => initialsOf(props.client?.person_name));

/* ── Rating ── */
const rating = computed(() => Number(props.client?.rating) || 0);

/* ── Website (only http / https, adds https:// when missing) ── */
const websiteHref = computed(() => {
    const raw = (props.client?.website_url ?? "").trim();
    if (!raw) return null;

    const withProtocol = /^[a-z][a-z0-9+.-]*:/i.test(raw)
        ? raw
        : `https://${raw}`;

    return /^https?:\/\//i.test(withProtocol) ? withProtocol : null;
});

const websiteText = computed(() =>
    (props.client?.website_url ?? "")
        .replace(/^https?:\/\//i, "")
        .replace(/\/$/, ""),
);

/* ── Person / testimonial ── */
const hasPerson = computed(
    () => !!(props.client?.person_name || props.client?.person_role),
);

const hasTestimonial = computed(() => !!props.client?.testimonial);

const createdAtText = computed(() => props.client?.created_at ?? "");
const updatedAtText = computed(() => props.client?.updated_at ?? "");
const publishedAtText = computed(() =>
    props.client?.published_at
        ? String(props.client.published_at).replace("T", " ")
        : "",
);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="theme-modal-overlay lg:ps-64">
                <div class="theme-modal-backdrop" @click="emit('close')"></div>

                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div
                        v-if="show && client"
                      class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[70rem] max-h-[90vh] flex flex-col" role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("clients.view_title") }}
                            </h3>
                            <button
                                type="button"
                                class="theme-modal-close"
                                :aria-label="t('common.close')"
                                @click="emit('close')"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div
                            class="space-y-3 overflow-y-auto p-4 max-h-[calc(90vh-7rem)]"
                        >
                            <!-- Logo + Name + badges -->
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="logoUrl"
                                        :src="logoUrl"
                                        :alt="plainText(client.name)"
                                        class="h-full w-full object-contain"
                                    />
                                    <div
                                        v-else-if="clientInitials"
                                        class="flex h-full w-full items-center justify-center text-base font-bold tracking-wide text-slate-400 dark:text-slate-500"
                                    >
                                        {{ clientInitials }}
                                    </div>
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-400 dark:text-slate-500"
                                    >
                                        <svg
                                            class="h-6 w-6"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <!-- Name: stored HTML tags render here -->
                                    <div
                                        class="theme-heading rich-content text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                        v-html="client.name"
                                    />
                                    <div
                                        class="mt-1 flex flex-wrap items-center gap-1.5"
                                    >
                                        <span
                                            class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                            :class="statusClass"
                                        >
                                            {{ statusLabel }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Details grid -->
                            <dl
                                class="grid grid-cols-2 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700 sm:grid-cols-12 max-sm:[&>div:last-child:nth-child(odd)]:col-span-2"
                            >
                                <!-- Slug (row 1) -->
                                <div class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-4">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("clients.slug") }}
                                    </dt>
                                    <dd
                                        class="theme-heading mt-0.5 truncate font-mono font-semibold"
                                        :title="client.slug"
                                    >
                                        {{ client.slug || "—" }}
                                    </dd>
                                </div>

                                <!-- Industry (row 1) -->
                                <div class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-4">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("clients.industry") }}
                                    </dt>
                                    <dd
                                        class="theme-heading mt-0.5 truncate font-semibold"
                                        :title="client.industry"
                                    >
                                        {{ client.industry || "—" }}
                                    </dd>
                                </div>

                                <!-- Rating (row 1) -->
                                <div class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-4">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("clients.rating") }}
                                    </dt>
                                    <dd v-if="rating" class="mt-0.5 flex items-center gap-1.5">
                                        <span class="tracking-wider">
                                            <span class="text-amber-500">{{ "★".repeat(rating) }}</span
                                            ><span class="text-slate-300 dark:text-slate-600">{{
                                                "★".repeat(5 - rating)
                                            }}</span>
                                        </span>
                                        <span class="theme-text-muted font-mono text-[11px]">
                                            {{ rating }}/5
                                        </span>
                                    </dd>
                                    <dd v-else class="theme-heading mt-0.5 font-semibold">—</dd>
                                </div>

                                <!-- Website (row 2) -->
                                <div class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-3">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("clients.website_url") }}
                                    </dt>
                                    <dd class="mt-0.5 truncate font-semibold">
                                        <a
                                            v-if="websiteHref"
                                            :href="websiteHref"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="theme-heading hover:underline"
                                            :title="websiteText"
                                        >
                                            {{ websiteText }}
                                        </a>
                                        <span v-else class="theme-heading">
                                            {{ client.website_url || "—" }}
                                        </span>
                                    </dd>
                                </div>

                                <!-- Published / scheduled date (row 2) -->
                                <div
                                    v-if="publishedAtText"
                                    class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-3"
                                >
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("contents.published_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ publishedAtText }}
                                    </dd>
                                </div>

                                <!-- Created (row 2) -->
                                <div
                                    v-if="createdAtText"
                                    class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-3"
                                >
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("clients.created_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ createdAtText }}
                                    </dd>
                                </div>

                                <!-- Updated (row 2) -->
                                <div
                                    v-if="updatedAtText"
                                    class="bg-white px-3 py-2 dark:bg-slate-900 sm:col-span-3"
                                >
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("clients.updated_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ updatedAtText }}
                                    </dd>
                                </div>
                            </dl>

                            <!-- Contact Person -->
                            <section
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header
                                    class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                                >
                                    <span
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("clients.person") }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5">
                                    <div
                                        v-if="hasPerson"
                                        class="flex items-center gap-2.5"
                                    >
                                        <div
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-xs font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                        >
                                            {{ personInitials || "?" }}
                                        </div>
                                        <div class="min-w-0">
                                            <p
                                                class="theme-heading text-sm font-semibold leading-tight break-words [overflow-wrap:anywhere]"
                                            >
                                                {{ client.person_name || "—" }}
                                            </p>
                                            <p
                                                v-if="client.person_role"
                                                class="theme-text-muted text-xs font-medium break-words [overflow-wrap:anywhere]"
                                            >
                                                {{ client.person_role }}
                                            </p>
                                        </div>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs italic text-slate-400"
                                        >—</span
                                    >
                                </div>
                            </section>

                            <!-- Testimonial: stored HTML tags render here -->
                            <section
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header
                                    class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                                >
                                    <span
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("clients.testimonial") }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5 text-sm">
                                    <div v-if="hasTestimonial" class="flex gap-2.5">
                                        <svg
                                            class="mt-0.5 h-4 w-4 shrink-0 text-slate-300 dark:text-slate-600"
                                            fill="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                d="M9.983 3v7.391c0 5.704-3.731 9.57-8.983 10.609l-.995-2.151c2.432-.917 3.995-3.638 3.995-5.849h-4v-10h9.983zm14.017 0v7.391c0 5.704-3.748 9.571-9 10.609l-.996-2.151c2.433-.917 3.996-3.638 3.996-5.849h-3.983v-10h9.983z"
                                            />
                                        </svg>
                                        <div
                                            class="rich-content min-w-0 break-words italic leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="client.testimonial"
                                        />
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs italic text-slate-400"
                                    >
                                        {{ t("clients.no_testimonial") }}
                                    </span>
                                </div>
                            </section>
                        </div>

                        <!-- Footer -->
                        <div class="theme-modal-footer">
                            <button
                                type="button"
                                class="theme-btn-secondary text-xs"
                                @click="emit('close')"
                            >
                                {{ t("common.close") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-primary text-xs"
                                @click="
                                    emit('edit', client);
                                    emit('close');
                                "
                            >
                                {{ t("clients.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>