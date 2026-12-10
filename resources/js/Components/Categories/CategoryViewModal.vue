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
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("categories.view_title") }}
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
                            <!-- Image + Name + badges -->
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="category.image"
                                        :src="category.image"
                                        :alt="plainText(category.name)"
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
                                                d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25c.621 0 1.217.246 1.657.686L11.56 6.09a2.25 2.25 0 0 0 1.657.66h4.533A2.25 2.25 0 0 1 20 9v9.75A2.25 2.25 0 0 1 17.75 21H6a2.25 2.25 0 0 1-2.25-2.25V6Z"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <!-- Name: plain text -->
                                    <div
                                        class="theme-heading text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                    >
                                        {{ category.name }}
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                isInactive
                                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            "
                                        >
                                            {{ isInactive ? t("categories.inactive") : t("categories.active") }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Details grid -->
                            <dl
                                class="grid grid-cols-3 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700"
                            >
                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("categories.slug") }}
                                    </dt>
                                    <dd
                                        class="theme-heading mt-0.5 truncate font-mono font-semibold"
                                        :title="category.display_slug || category.slug"
                                    >
                                        {{ category.display_slug || category.slug || "—" }}
                                    </dd>
                                </div>
                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("categories.type_label") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 truncate font-semibold">
                                        {{ category.display_type || category.type || "—" }}
                                    </dd>
                                </div>
                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("categories.created_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ category.created_at || "—" }}
                                    </dd>
                                </div>
                            </dl>

                            <!-- Description -->
                            <div
                                class="rounded-[3px] border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
                            >
                                <div class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                    {{ t("categories.description") }}
                                </div>
                                <p class="theme-heading mt-1 whitespace-pre-line break-words text-sm font-normal [overflow-wrap:anywhere]">
                                    {{ category.description || "—" }}
                                </p>
                            </div>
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
                                    emit('edit', category);
                                    emit('close');
                                "
                            >
                                {{ t("categories.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>