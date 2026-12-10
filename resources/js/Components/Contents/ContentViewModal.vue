<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    content: { type: Object, default: null },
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
    const status = props.content?.status ?? "draft";
    if (status === "published") return t("contents.status_published");
    if (status === "scheduled") return t("contents.status_scheduled");
    return t("contents.status_draft");
});

const statusClass = computed(() => {
    const status = props.content?.status ?? "draft";
    if (status === "published") {
        return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
    }
    if (status === "scheduled") {
        return "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300";
    }
    return "bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300";
});

// "2026-11-03T10:30" -> "2026-11-03 10:30"
const publishedAtText = computed(() => {
    const value = props.content?.published_at;
    return value ? String(value).replace("T", " ") : "";
});

const audioList = computed(() => {
    if (props.content?.audios?.length) return props.content.audios;
    return props.content?.audio ? [props.content.audio] : [];
});

// Meta fields: show stored HTML only when something is actually there
const hasMetaTitle = computed(() => !!plainText(props.content?.meta_title));
const hasMetaDescription = computed(
    () => !!plainText(props.content?.meta_description),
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
                        v-if="show && content"
                        class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[70rem] max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("contents.view_title") }}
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
                            <!-- Image + Title + badges -->
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="content.image"
                                        :src="content.image"
                                        :alt="plainText(content.title)"
                                        class="h-full w-full object-contain"
                                    />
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
                                                d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <!-- Title: stored HTML renders here -->
                                    <div
                                        class="theme-heading rich-content text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                        v-html="content.title"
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
                                        <!-- Category: stored HTML renders here -->
                                        <span
                                            v-if="content.category"
                                            class="rich-content inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                            v-html="content.category.name"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Details grid -->
                            <dl
                                class="grid grid-cols-12 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700"
                            >
                                <!-- Slug: 6 Columns -->
                                <div
                                    class="col-span-6 bg-white px-3 py-2 dark:bg-slate-900"
                                >
                                    <dt
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("contents.slug") }}
                                    </dt>
                                    <dd
                                        class="theme-heading mt-0.5 truncate font-mono font-semibold"
                                        :title="
                                            content.display_slug || content.slug
                                        "
                                    >
                                        {{
                                            content.display_slug ||
                                            content.slug ||
                                            "—"
                                        }}
                                    </dd>
                                </div>

                                <!-- Published At: 3 Columns -->
                                <div
                                    class="col-span-3 bg-white px-3 py-2 dark:bg-slate-900"
                                >
                                    <dt
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("contents.published_at") }}
                                    </dt>
                                    <dd
                                        class="theme-heading mt-0.5 truncate font-mono font-semibold"
                                    >
                                        {{ publishedAtText || "—" }}
                                    </dd>
                                </div>

                                <!-- Views: 3 Columns -->
                                <div
                                    class="col-span-3 bg-white px-3 py-2 dark:bg-slate-900"
                                >
                                    <dt
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("contents.views") }}
                                    </dt>
                                    <dd
                                        class="theme-heading mt-0.5 font-mono font-semibold"
                                    >
                                        {{ content.views ?? 0 }}
                                    </dd>
                                </div>
                            </dl>

                            <!-- Audio Player -->
                            <section
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header
                                    class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                                >
                                    <span
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("contents.audio_player") }}
                                    </span>
                                </header>
                                <div class="p-2.5">
                                    <div
                                        v-if="audioList.length"
                                        class="w-full space-y-2"
                                    >
                                        <audio
                                            v-for="(audio, index) in audioList"
                                            :key="`${audio}-${index}`"
                                            controls
                                            :src="audio"
                                            class="h-10 w-full"
                                        ></audio>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs italic text-slate-400"
                                    >
                                        {{ t("contents.no_audio") }}
                                    </span>
                                </div>
                            </section>

                            <!-- Body: stored HTML renders here -->
                            <section
                                v-if="content.body"
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header
                                    class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                                >
                                    <span
                                        class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                    >
                                        {{ t("contents.body") }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5 text-sm">
                                    <div
                                        class="rich-content break-words leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                        v-html="content.body"
                                    />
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
                                        >SEO</span
                                    >
                                </header>
                                <div
                                    class="divide-y divide-slate-200 text-sm dark:divide-slate-700"
                                >
                                    <div
                                        v-if="hasMetaTitle"
                                        class="px-3 py-2.5"
                                    >
                                        <span
                                            class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider"
                                        >
                                            {{ t("contents.meta_title") }}
                                        </span>
                                        <div
                                            class="rich-content break-words text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="content.meta_title"
                                        />
                                    </div>
                                    <div
                                        v-if="hasMetaDescription"
                                        class="px-3 py-2.5"
                                    >
                                        <span
                                            class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider"
                                        >
                                            {{ t("contents.meta_description") }}
                                        </span>
                                        <div
                                            class="rich-content break-words leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                            v-html="content.meta_description"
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
                                    emit('edit', content);
                                    emit('close');
                                "
                            >
                                {{ t("contents.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
