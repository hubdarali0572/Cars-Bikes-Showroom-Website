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
const rating = computed(() =>
    Math.min(5, Math.max(0, Number(props.client?.rating) || 0)),
);

/* ── Person / review ── */
const hasPerson = computed(
    () => !!(props.client?.person_name || props.client?.person_role),
);

const hasTestimonial = computed(() => !!props.client?.testimonial);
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
                        class="theme-modal-panel !w-[calc(100vw-2rem)] !max-w-2xl max-h-[90vh] flex flex-col"
                        role="dialog"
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
                        <div class="overflow-y-auto max-h-[calc(90vh-7rem)]">
                            <!-- Hero: Logo + Showroom name + Person + Role -->
                            <div
                                class="flex flex-col items-center border-b border-slate-200 bg-gradient-to-b from-slate-50 to-white px-5 pb-4 pt-3 text-center dark:border-slate-700 dark:from-slate-900/70 dark:to-slate-900"
                            >
                                <!-- Logo -->
                                <div
                                    class="flex h-40 w-40 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-md ring-4 ring-white dark:border-slate-700 dark:bg-slate-800 dark:ring-slate-900 sm:h-44 sm:w-44"
                                >
                                    <img
                                        v-if="logoUrl"
                                        :src="logoUrl"
                                        :alt="plainText(client.name)"
                                        class="h-full w-full object-contain"
                                    />
                                    <div
                                        v-else-if="clientInitials"
                                        class="flex h-full w-full items-center justify-center rounded-xl bg-slate-100 text-4xl font-bold tracking-wide text-slate-400 dark:bg-slate-700 dark:text-slate-300"
                                    >
                                        {{ clientInitials }}
                                    </div>
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-300 dark:text-slate-600"
                                    >
                                        <svg
                                            class="h-16 w-16"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.25"
                                                d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <!-- Showroom name: stored HTML tags render here -->
                                <div
                                    class="theme-heading rich-content mt-2 max-w-full text-xl font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                    v-html="client.name"
                                />
                                <!-- Person name + role -->
                                <div
                                    v-if="hasPerson"
                                    class="mt-2 flex items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1.5 pl-1.5 pr-4 text-left shadow-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <div
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500 dark:bg-slate-700 dark:text-slate-200"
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
                            </div>

                            <!-- Review -->
                            <div class="p-4">
                                <section
                                    class="rounded-lg border border-slate-200 dark:border-slate-700"
                                >
                                    <header
                                        class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-900/60"
                                    >
                                        <span
                                            class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                        >
                                            {{ t("clients.testimonial") }}
                                        </span>
                                        <span
                                            v-if="rating"
                                            class="text-sm font-semibold tracking-wider text-amber-500"
                                            :aria-label="`${rating} / 5`"
                                        >
                                            {{ "★".repeat(rating) + "☆".repeat(5 - rating) }}
                                        </span>
                                    </header>
                                    <div class="px-4 py-3.5 text-sm">
                                        <div
                                            v-if="hasTestimonial"
                                            class="flex gap-3"
                                        >
                                            <svg
                                                class="mt-0.5 h-5 w-5 shrink-0 text-slate-300 dark:text-slate-600"
                                                fill="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    d="M9.983 3v7.391c0 5.704-3.731 9.57-8.983 10.609l-.995-2.151c2.432-.917 3.995-3.638 3.995-5.849h-4v-10h9.983zm14.017 0v7.391c0 5.704-3.748 9.571-9 10.609l-.996-2.151c2.433-.917 3.996-3.638 3.996-5.849h-3.983v-10h9.983z"
                                                />
                                            </svg>
                                            <!-- Review: stored HTML tags render here -->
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