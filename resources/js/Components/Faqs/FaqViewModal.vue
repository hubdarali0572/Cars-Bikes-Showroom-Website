<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    faq: {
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

const publishedAtText = computed(() =>
    props.faq?.published_at
        ? String(props.faq.published_at).replace("T", " ")
        : "",
);

const createdAtText = computed(() => props.faq?.created_at ?? "");
const updatedAtText = computed(() => props.faq?.updated_at ?? "");

// Rich text fields: show stored HTML only when something is actually there
const hasAnswer = computed(() => !!plainText(props.faq?.answer));
const hasMetaTitle = computed(() => !!plainText(props.faq?.meta_title));
const hasMetaDescription = computed(
    () => !!plainText(props.faq?.meta_description),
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
                        v-if="show && faq"
                        class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[70rem] max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("faqs.view_title") }}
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
                            <!-- Question + status badge -->
                            <div class="min-w-0">
                                <h4
                                    class="theme-heading text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                >
                                    {{ faq.question }}
                                </h4>
                                <div
                                    class="mt-1.5 flex flex-wrap items-center gap-1.5"
                                >
                                    <span
                                        class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300':
                                                faq.status === 'published',
                                            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300':
                                                faq.status === 'scheduled',
                                            'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300':
                                                faq.status === 'draft',
                                        }"
                                    >
                                        {{ t(`faqs.status_${faq.status}`) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Details grid -->
                            <dl
    class="grid grid-cols-12 grid-flow-row-dense gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700"
>
    <!-- Slug: 8 Columns -->
    <div class="col-span-8 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("faqs.slug") }}
        </dt>
        <dd
            class="theme-heading mt-0.5 truncate font-mono font-semibold"
            :title="faq.slug"
        >
            {{ faq.slug || "—" }}
        </dd>
    </div>

    <!-- Published At: 2 Columns -->
    <div class="col-span-2 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("faqs.published_at") }}
        </dt>
        <dd class="theme-heading mt-0.5 truncate font-mono font-semibold">
            {{ publishedAtText || "—" }}
        </dd>
    </div>

    <!-- Created At: 2 Columns -->
    <div class="col-span-2 bg-white px-3 py-2 dark:bg-slate-900">
        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
            {{ t("faqs.created_at") }}
        </dt>
        <dd class="theme-heading mt-0.5 truncate font-mono font-semibold">
            {{ createdAtText || "—" }}
        </dd>
    </div>
                            </dl>

                            <!-- Answer -->
                            <section
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header
                                    class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                                >
                                    <span
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("faqs.answer") }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5 text-sm">
                                    <div
                                        v-if="hasAnswer"
                                        class="rich-content break-words leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                        v-html="faq.answer"
                                    />
                                    <span
                                        v-else
                                        class="text-xs italic text-slate-400"
                                        >—</span
                                    >
                                </div>
                            </section>

                            <!-- SEO -->
                            <section
                                v-if="hasMetaTitle || hasMetaDescription"
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header
                                    class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                                >
                                    <span
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        SEO
                                    </span>
                                </header>
                                <div
                                    class="divide-y divide-slate-200 text-sm dark:divide-slate-700"
                                >
                                    <div v-if="hasMetaTitle" class="px-3 py-2.5">
                                        <span
                                            class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider"
                                        >
                                            {{ t("faqs.meta_title") }}
                                        </span>
                                        <div
                                            class="rich-content break-words text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="faq.meta_title"
                                        />
                                    </div>
                                    <div
                                        v-if="hasMetaDescription"
                                        class="px-3 py-2.5"
                                    >
                                        <span
                                            class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider"
                                        >
                                            {{ t("faqs.meta_description") }}
                                        </span>
                                        <div
                                            class="rich-content break-words leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="faq.meta_description"
                                        />
                                    </div>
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
                                    emit('edit', faq);
                                    emit('close');
                                "
                            >
                                {{ t("faqs.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>