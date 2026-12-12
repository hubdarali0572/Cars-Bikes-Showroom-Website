<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    vehicleModel: { type: Object, default: null },
});

const emit = defineEmits(["close", "edit"]);
const { t } = useI18n();

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    car: [
        "M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
    ],
    tag: [
        "M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z",
        "M6 6h.008v.008H6V6z",
    ],
    grid: [
        "M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z",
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
    () => props.vehicleModel?.status_checking === "inactive",
);

/* Brand and category cards (shown even when empty, as "—"). */
const infoCards = computed(() => {
    const m = props.vehicleModel;
    if (!m) return [];

    return [
        { key: "brand", label: t("vehicle_models.brand"), value: m.brand_name, icon: "tag" },
        { key: "category", label: t("vehicle_models.category"), value: m.category_name, icon: "grid" },
    ];
});

const handleEdit = () => {
    emit("edit", props.vehicleModel);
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
                        v-if="show && vehicleModel"
                        class="theme-modal-panel !w-full max-w-xl max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="t('vehicle_models.view_title')"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title inline-flex items-center gap-2">
                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                    <path v-for="(d, i) in icons.car" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                </svg>
                                {{ t("vehicle_models.view_title") }}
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
                                        v-if="vehicleModel.image"
                                        :src="vehicleModel.image"
                                        :alt="plainText(vehicleModel.name)"
                                        class="h-full w-full object-contain"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-300 dark:text-slate-600"
                                    >
                                        <svg class="h-16 w-16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.25">
                                            <path v-for="(d, i) in icons.car" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </div>
                                </div>

                                <div
                                    class="theme-heading mt-3 max-w-full text-lg font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                >
                                    {{ vehicleModel.name }}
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
                                        {{ isInactive ? t("vehicle_models.inactive") : t("vehicle_models.active") }}
                                    </span>
                                </div>
                            </div>

                            <!-- Brand / Category -->
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div
                                    v-for="card in infoCards"
                                    :key="card.key"
                                    class="flex min-w-0 items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-300">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                            <path v-for="(d, i) in icons[card.icon]" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="theme-text-muted text-[11px] font-medium">
                                            {{ card.label }}
                                        </div>
                                        <div
                                            class="theme-heading truncate text-sm font-semibold"
                                            :title="card.value || ''"
                                        >
                                            {{ card.value || "—" }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900">
                                <div class="theme-text-muted flex items-center gap-1.5 text-[11px] font-medium">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.doc" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("vehicle_models.description") }}
                                </div>
                                <p class="theme-heading mt-1.5 whitespace-pre-line break-words text-sm font-normal leading-relaxed [overflow-wrap:anywhere]">
                                    {{ vehicleModel.description || "—" }}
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
                                {{ t("vehicle_models.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>