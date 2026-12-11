<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    show: { type: Boolean, default: false },
    item: { type: Object, default: null },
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
    if (props.show) document.body.style.overflow = "hidden";
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
});

const isActive = computed(() => (props.item?.status_checking ?? "active") === "active");

const statusClass = computed(() =>
    isActive.value
        ? "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
        : "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300",
);

const typeClass = computed(() =>
    props.item?.type === "video"
        ? "bg-violet-50 text-violet-700 dark:bg-violet-950/50 dark:text-violet-300"
        : "bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300",
);

const embedUrl = computed(() =>
    props.item?.youtube_id
        ? `https://www.youtube.com/embed/${props.item.youtube_id}`
        : null,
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
                        v-if="show && item"
                        class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[50rem] max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">{{ t("galleries.view_title") }}</h3>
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
                        <div class="max-h-[calc(90vh-7rem)] space-y-3 overflow-y-auto p-4">
                            <div class="min-w-0">
                                <h4 class="theme-heading break-words text-base font-bold leading-snug tracking-tight [overflow-wrap:anywhere]">
                                    {{ item.title || "—" }}
                                </h4>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold" :class="typeClass">
                                        {{ item.type === "video" ? t("galleries.type_video") : t("galleries.type_image") }}
                                    </span>
                                    <span class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold" :class="statusClass">
                                        {{ isActive ? t("galleries.status_active") : t("galleries.status_inactive") }}
                                    </span>
                                    <span
                                        v-if="item.album"
                                        class="inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                    >
                                        {{ item.album }}
                                    </span>
                                </div>
                            </div>

                            <!-- Media -->
                            <div class="overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-900">
                                <video
                                    v-if="item.type === 'video' && item.file"
                                    :key="item.file"
                                    :src="item.file"
                                    :poster="item.thumbnail || undefined"
                                    class="max-h-[50vh] w-full bg-black"
                                    controls
                                    preload="metadata"
                                ></video>
                                <div v-else-if="embedUrl" class="aspect-video w-full">
                                    <iframe
                                        :src="embedUrl"
                                        class="h-full w-full"
                                        title="YouTube video"
                                        allow="accelerometer; encrypted-media; picture-in-picture"
                                        allowfullscreen
                                        loading="lazy"
                                    ></iframe>
                                </div>
                                <img
                                    v-else-if="item.file"
                                    :src="item.file"
                                    :alt="item.title"
                                    class="mx-auto max-h-[50vh] w-auto object-contain"
                                />
                                <div v-else class="py-10 text-center text-xs italic text-slate-400">
                                    {{ t("galleries.no_preview") }}
                                </div>
                            </div>

                            <!-- Details -->
                            <dl class="grid grid-cols-12 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700">
                                <div class="col-span-6 bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("galleries.album") }}</dt>
                                    <dd class="theme-heading mt-0.5 truncate font-semibold">{{ item.album || "—" }}</dd>
                                </div>
                                <div class="col-span-6 bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("galleries.created_at") }}</dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">{{ item.created_at || "—" }}</dd>
                                </div>
                                <div v-if="item.youtube_url" class="col-span-12 bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("galleries.youtube_url") }}</dt>
                                    <dd class="mt-0.5 truncate font-semibold">
                                        <a :href="item.youtube_url" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline dark:text-indigo-400">
                                            {{ item.youtube_url }}
                                        </a>
                                    </dd>
                                </div>
                            </dl>

                            <!-- Caption -->
                            <section v-if="item.caption" class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("galleries.caption") }}</span>
                                </header>
                                <p class="whitespace-pre-line break-words px-3 py-2.5 text-sm text-slate-700 [overflow-wrap:anywhere] dark:text-slate-300">
                                    {{ item.caption }}
                                </p>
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
                                    emit('edit', item);
                                    emit('close');
                                "
                            >
                                {{ t("galleries.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>