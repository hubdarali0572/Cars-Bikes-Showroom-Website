<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    service: { type: Object, default: null },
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

const statusLabel = computed(() => {
    const status = props.service?.status ?? "draft";
    if (status === "published") return t("services.status_published");
    if (status === "scheduled") return t("contents.status_scheduled");
    if (status === "inactive") return t("services.status_inactive");
    return t("services.status_draft");
});

const statusClass = computed(() => {
    const status = props.service?.status ?? "draft";
    if (status === "published") {
        return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
    }
    if (status === "inactive") {
        return "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";
    }
    if (status === "scheduled") {
        return "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300";
    }
    return "bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300";
});

// gallery item can be {path, alt} or a plain string
const galleryItems = computed(() =>
    (Array.isArray(props.service?.gallery) ? props.service.gallery : []).map(
        (item) =>
            typeof item === "string"
                ? { path: item, alt: "" }
                : { path: item?.path, alt: item?.alt ?? "" },
    ),
);

const hasMetaTitle = computed(() => !!plainText(props.service?.meta_title));

// Icon can be an image path / URL / data URI
const hasIconImage = computed(
    () =>
        typeof props.service?.icon === "string" &&
        /^(https?:\/\/|\/|data:)/.test(props.service.icon),
);

// Icon image first, otherwise the first gallery image
const mainImage = computed(() =>
    hasIconImage.value
        ? props.service.icon
        : (galleryItems.value[0]?.path ?? null),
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
                        v-if="show && service"
                        class="theme-modal-panel !w-[calc(100vw-2rem)] !max-w-[60rem] max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("services.view_title") }}
                            </h3>
                            <button
                                type="button"
                                class="theme-modal-close"
                                :aria-label="t('common.close')"
                                @click="emit('close')"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="space-y-3 overflow-y-auto p-4 max-h-[calc(90vh-7rem)]">
                            <!-- 1. Image: top center -->
                            <div class="flex justify-center">
                                <div
                                    class="flex h-48 w-full max-w-md items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="mainImage"
                                        :src="mainImage"
                                        :alt="plainText(service.title)"
                                        class="h-full w-full object-contain p-2"
                                    />
                                    <span v-else class="text-xs italic">
                                        {{ t("services.no_gallery") }}
                                    </span>
                                </div>
                            </div>

                            <!-- 2. Title + status + category: centered -->
                            <div class="min-w-0 text-center">
                                <h4
                                    class="theme-heading text-lg font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                >
                                    {{ plainText(service.title) }}
                                </h4>
                                <div class="mt-1.5 flex flex-wrap items-center justify-center gap-1.5">
                                    <span
                                        class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                        :class="statusClass"
                                    >
                                        {{ statusLabel }}
                                    </span>
                                    <span
                                        v-if="service.category"
                                        class="inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                    >
                                        {{ plainText(service.category.name) }}
                                    </span>
                                </div>
                            </div>

                            <!-- 3. SEO -->
                            <section
                                v-if="hasMetaTitle"
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">SEO</span>
                                </header>
                                <div class="px-3 py-2.5 text-sm">
                                    <span class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("services.meta_title") }}
                                    </span>
                                    <p class="break-words text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]">
                                        {{ plainText(service.meta_title) }}
                                    </p>
                                </div>
                            </section>
                        </div>

                        <!-- Footer -->
                        <div class="theme-modal-footer">
                            <button type="button" class="theme-btn-secondary text-xs" @click="emit('close')">
                                {{ t("common.close") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-primary text-xs"
                                @click="
                                    emit('edit', service);
                                    emit('close');
                                "
                            >
                                {{ t("services.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>