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

const thumbnailUrl = computed(
    () => props.service?.thumbnail ?? props.service?.thumbnail_path ?? null,
);
const bannerUrl = computed(
    () => props.service?.banner ?? props.service?.banner_path ?? null,
);

const steps = computed(() =>
    Array.isArray(props.service?.process_steps)
        ? props.service.process_steps
        : [],
);

const features = computed(() =>
    Array.isArray(props.service?.features) ? props.service.features : [],
);
const hasRichFeatures = computed(
    () => features.value.length === 1 && /<[^>]+>/.test(features.value[0]),
);

// gallery item can be {path, alt} or a plain string
const galleryItems = computed(() =>
    (Array.isArray(props.service?.gallery) ? props.service.gallery : []).map(
        (item) =>
            typeof item === "string"
                ? { path: item, alt: "" }
                : { path: item?.path, alt: item?.alt ?? "" },
    ),
);

// Meta fields: show stored HTML only when something is actually there
const hasMetaTitle = computed(() => !!plainText(props.service?.meta_title));
const hasMetaDescription = computed(
    () => !!plainText(props.service?.meta_description),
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
                        class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[70rem] max-h-[90vh] flex flex-col"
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
                            <!-- Thumbnail + Title + badges -->
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="thumbnailUrl"
                                        :src="thumbnailUrl"
                                        :alt="plainText(service.title)"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-400 dark:text-slate-500"
                                    >
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <!-- Title: stored HTML renders here -->
                                    <div
                                        class="theme-heading rich-content text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                        v-html="service.title"
                                    />
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                            :class="statusClass"
                                        >
                                            {{ statusLabel }}
                                        </span>
                                        <!-- Category: stored HTML renders here -->
                                        <span
                                            v-if="service.category"
                                            class="rich-content inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                            v-html="service.category.name"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Details grid -->
                           <dl
    class="grid grid-cols-12 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700"
>
    <!-- Slug: 6 Columns -->
    <div class="col-span-6 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("services.slug") }}
        </dt>
        <dd class="theme-heading mt-0.5 truncate font-mono font-semibold" :title="service.slug">
            {{ service.slug || "—" }}
        </dd>
    </div>

    <!-- Process Steps: 2 Columns -->
    <div class="col-span-2 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("services.process_steps") }}
        </dt>
        <dd class="theme-heading mt-0.5 font-mono font-semibold">
            {{ steps.length }}
        </dd>
    </div>

    <!-- Features: 2 Columns -->
    <div class="col-span-2 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("services.features") }}
        </dt>
        <dd class="theme-heading mt-0.5 font-mono font-semibold">
            {{ features.length }}
        </dd>
    </div>

    <!-- Gallery: 2 Columns -->
    <div class="col-span-2 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("services.gallery") }}
        </dt>
        <dd class="theme-heading mt-0.5 font-mono font-semibold">
            {{ galleryItems.length }}
        </dd>
    </div>
                            </dl>

                            <!-- Banner -->
                            <section class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("services.banner") }}
                                    </span>
                                </header>
                                <div class="p-2.5">
                                    <div
                                        v-if="bannerUrl"
                                        class="w-full overflow-hidden rounded-[3px] border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-900"
                                    >
                                        <img
                                            :src="bannerUrl"
                                            :alt="plainText(service.title)"
                                            class="max-h-48 w-full object-contain"
                                        />
                                    </div>
                                    <span v-else class="text-xs italic text-slate-400">
                                        {{ t("services.no_banner") }}
                                    </span>
                                </div>
                            </section>

                            <!-- Process Steps -->
                            <section class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("services.process_steps") }}
                                    </span>
                                    <span class="theme-text-muted font-mono text-[10px] font-semibold">
                                        {{ steps.length }}
                                    </span>
                                </header>
                                <div class="p-2.5">
                                    <ol v-if="steps.length" class="grid gap-2 sm:grid-cols-2">
                                        <li
                                            v-for="(step, index) in steps"
                                            :key="index"
                                            class="flex items-start gap-2.5 rounded-[3px] border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-700 dark:bg-slate-900/60"
                                        >
                                            <span
                                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-[11px] font-bold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                            >
                                                {{ index + 1 }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="theme-heading text-sm font-semibold leading-tight break-words [overflow-wrap:anywhere]">
                                                    {{ step.title }}
                                                </p>
                                                <div
                                                    class="rich-content break-words text-xs text-slate-600 dark:text-slate-300 [overflow-wrap:anywhere]"
                                                    v-html="step.text"
                                                />
                                            </div>
                                        </li>
                                    </ol>
                                    <span v-else class="text-xs italic text-slate-400">
                                        {{ t("services.no_steps") }}
                                    </span>
                                </div>
                            </section>

                            <!-- Features -->
                            <section class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("services.features") }}
                                    </span>
                                    <span class="theme-text-muted font-mono text-[10px] font-semibold">
                                        {{ features.length }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5 text-sm">
                                    <div v-if="features.length">
                                        <div v-if="hasRichFeatures" class="rich-content" v-html="features[0]" />
                                        <div v-else class="flex flex-wrap gap-1.5">
                                            <span
                                                v-for="(feature, index) in features"
                                                :key="`${feature}-${index}`"
                                                class="inline-flex items-center rounded-[3px] bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700 dark:bg-violet-950/50 dark:text-violet-300"
                                            >
                                                {{ feature }}
                                            </span>
                                        </div>
                                    </div>
                                    <span v-else class="text-xs italic text-slate-400">
                                        {{ t("services.no_features") }}
                                    </span>
                                </div>
                            </section>

                            <!-- Gallery -->
                            <section class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("services.gallery") }}
                                    </span>
                                    <span class="theme-text-muted font-mono text-[10px] font-semibold">
                                        {{ galleryItems.length }}
                                    </span>
                                </header>
                                <div class="p-2.5">
                                    <div
                                        v-if="galleryItems.length"
                                        class="grid grid-cols-3 gap-2 sm:grid-cols-5 md:grid-cols-6"
                                    >
                                        <div
                                            v-for="(item, index) in galleryItems"
                                            :key="`${item.path}-${index}`"
                                            class="aspect-square overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-900"
                                        >
                                            <img
                                                :src="item.path"
                                                :alt="item.alt || plainText(service.title)"
                                                class="h-full w-full object-cover"
                                            />
                                        </div>
                                    </div>
                                    <span v-else class="text-xs italic text-slate-400">
                                        {{ t("services.no_gallery") }}
                                    </span>
                                </div>
                            </section>

                            <!-- SEO -->
                            <section
                                v-if="hasMetaTitle || hasMetaDescription"
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">SEO</span>
                                </header>
                                <div class="divide-y divide-slate-200 text-sm dark:divide-slate-700">
                                    <div v-if="hasMetaTitle" class="px-3 py-2.5">
                                        <span class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider">
                                            {{ t("services.meta_title") }}
                                        </span>
                                        <div
                                            class="rich-content break-words text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="service.meta_title"
                                        />
                                    </div>
                                    <div v-if="hasMetaDescription" class="px-3 py-2.5">
                                        <span class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider">
                                            {{ t("services.meta_description") }}
                                        </span>
                                        <div
                                            class="rich-content break-words leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="service.meta_description"
                                        />
                                    </div>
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