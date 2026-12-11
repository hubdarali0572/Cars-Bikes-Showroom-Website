<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    faq: { type: Object, default: null },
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

// Rich text fields: show stored HTML only when something is actually there
const hasAnswer = computed(() => !!plainText(props.faq?.answer));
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

                <div
                    v-if="faq"
                    class="theme-modal-panel !w-[calc(100vw-2rem)] !max-w-2xl max-h-[90vh] flex flex-col"
                    role="dialog"
                    aria-modal="true"
                >
                    <!-- Header -->
                    <div class="theme-modal-header">
                        <h3 class="theme-modal-title">{{ t("faqs.view_title") }}</h3>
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
                    <div class="min-h-0 flex-1 overflow-y-auto p-5">
                        <!-- Question -->
                        <h4 class="theme-heading text-xl font-bold leading-snug [overflow-wrap:anywhere]">
                            {{ faq.question }}
                        </h4>

                        <!-- Answer, directly below the question -->
                        <section class="mt-4 border-s-4 border-blue-500 ps-4">
                            <h5 class="mb-1 text-base font-bold text-blue-700 dark:text-blue-300">
                                {{ t("faqs.answer") }}
                            </h5>
                            <div
                                v-if="hasAnswer"
                                class="rich-content text-base leading-7 text-slate-800 dark:text-slate-200 [overflow-wrap:anywhere]"
                                v-html="faq.answer"
                            />
                            <span v-else class="text-sm italic text-slate-400">—</span>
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
                                emit('edit', faq);
                                emit('close');
                            "
                        >
                            {{ t("faqs.edit") }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>