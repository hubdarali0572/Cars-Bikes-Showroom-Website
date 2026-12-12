<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    category: { type: Object, default: null },
});

const emit = defineEmits(["close", "edit"]);
const { t } = useI18n();

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    grid: [
        "M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z",
    ],
    link: [
        "M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244",
    ],
    tag: [
        "M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z",
        "M6 6h.008v.008H6V6z",
    ],
    order: [
        "M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0l-3.75-3.75M17.25 21L21 17.25",
    ],
    doc: [
        "M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z",
    ],
    pencil: [
        "M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125",
    ],
    close: ["M6 18L18 6M6 6l12 12"],
};

/* ── Close on Escape + lock body scroll while open ── */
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
);

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
    if (props.show) {
        document.body.style.overflow = "hidden";
    }
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
});

const isInactive = computed(
    () => props.category?.status_checking === "inactive",
);

/* Detail rows: only shown when the category has a value for them. */
const hasValue = (v) => !(v === null || v === undefined || String(v).trim() === "");

const details = computed(() => {
    const c = props.category;
    if (!c) return [];

    return [
        { key: "slug", label: t("categories.slug"), value: c.slug, icon: "link", mono: true },
        { key: "type", label: t("categories.type"), value: c.type, icon: "tag", capitalize: true },
        { key: "order", label: t("categories.display_order"), value: c.display_order, icon: "order", mono: true },
    ].filter((row) => hasValue(row.value));
});

const handleEdit = () => {
    emit("edit", props.category);
    emit("close");
};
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
            <div v-if="show" class="theme-modal-overlay">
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
                        v-if="show && category"
                        class="theme-modal-panel !w-full max-w-xl max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="t('categories.view_title')"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title inline-flex items-center gap-2">
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                    <path v-for="(d, i) in icons.grid" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                </svg>
                                {{ t("categories.view_title") }}
                            </h3>
                            <button
                                type="button"
                                class="theme-modal-close"
                                :aria-label="t('common.close')"
                                @click="emit('close')"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path v-for="(d, i) in icons.close" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                </svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="space-y-4 overflow-y-auto p-4 max-h-[calc(90vh-7rem)]">
                            <!-- Hero: Image + Name + Status -->
                            <div class="flex flex-col items-center text-center">
                                <div
                                    class="flex h-48 w-full items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-3 sm:h-56 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="category.image"
                                        :src="category.image"
                                        :alt="plainText(category.name)"
                                        class="h-full w-full object-contain"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-300 dark:text-slate-600"
                                    >
                                        <svg class="h-16 w-16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.25">
                                            <path v-for="(d, i) in icons.grid" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </div>
                                </div>

                                <!-- Name: plain text -->
                                <div
                                    class="theme-heading mt-3 max-w-full text-lg font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                >
                                    {{ category.name }}
                                </div>

                                <div class="mt-1.5 flex flex-wrap items-center justify-center gap-1.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="
                                            isInactive
                                                ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        "
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="isInactive ? 'bg-rose-500' : 'bg-emerald-500'"
                                        ></span>
                                        {{ isInactive ? t("categories.inactive") : t("categories.active") }}
                                    </span>
                                </div>
                            </div>

                            <!-- Details (slug, type, display order) -->
                            <div
                                v-if="details.length"
                                class="grid grid-cols-1 gap-2 sm:grid-cols-3"
                            >
                                <div
                                    v-for="row in details"
                                    :key="row.key"
                                    class="flex min-w-0 items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-300">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                            <path v-for="(d, i) in icons[row.icon]" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="theme-text-muted text-[11px] font-medium">
                                            {{ row.label }}
                                        </div>
                                        <div
                                            class="theme-heading truncate text-xs font-semibold"
                                            :class="{ 'font-mono': row.mono, capitalize: row.capitalize }"
                                            :title="String(row.value)"
                                        >
                                            {{ row.value }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div
                                class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900"
                            >
                                <div class="theme-text-muted flex items-center gap-1.5 text-[11px] font-medium">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.doc" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("categories.description") }}
                                </div>
                                <p class="theme-heading mt-1.5 whitespace-pre-line break-words text-sm font-normal leading-relaxed [overflow-wrap:anywhere]">
                                    {{ category.description || "—" }}
                                </p>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="theme-modal-footer">
                            <button
                                type="button"
                                class="theme-btn-secondary inline-flex items-center gap-1.5 text-xs"
                                @click="emit('close')"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path v-for="(d, i) in icons.close" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                </svg>
                                {{ t("common.close") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-primary inline-flex items-center gap-1.5 text-xs"
                                @click="handleEdit"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path v-for="(d, i) in icons.pencil" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                </svg>
                                {{ t("categories.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>