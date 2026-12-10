<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import RichTextEditor from "@/Components/RichTextEditor.vue";
import { Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    faq: {
        type: Object,
        default: null,
    },
});

const { t } = useI18n();

const form = useForm({
    question: "",
    slug: "", // auto-generated from question, not shown in UI
    answer: "",
    meta_title: "",
    meta_description: "",
    status: "published",
    published_at: "",
    is_featured: false,
    status_checking: true, // checkbox -> "active" / "inactive" on submit
});

const isStatusDropdownOpen = ref(false);
const statusDropdownRef = ref(null);

const isEditing = computed(() => !!props.faq);
const isFormInitializing = ref(false);

const slugify = (text) => {
    if (!text) return "";
    return text
        .toString()
        .toLowerCase()
        .trim()
        .replace(/[\s_]+/g, "-")
        .replace(/[^\w\-]+/g, "")
        .replace(/\-\-+/g, "-")
        .replace(/^-+/, "")
        .replace(/-+$/, "")
        .slice(0, 80);
};

watch(
    () => form.question,
    (newQuestion) => {
        if (!isFormInitializing.value) {
            form.slug = slugify(newQuestion);
        }
    },
    { flush: "sync" },
);

/* ── Status ── */
const statusOptions = computed(() => [
    {
        value: "published",
        label: t("faqs.status_published"),
        dot: "bg-emerald-500",
    },
    {
        value: "scheduled",
        label: t("faqs.status_scheduled"),
        dot: "bg-amber-500",
    },
    {
        value: "draft",
        label: t("faqs.status_draft"),
        dot: "bg-slate-400",
    },
]);

const statusSummary = computed(
    () =>
        statusOptions.value.find((option) => option.value === form.status)
            ?.label ?? t("faqs.status_draft"),
);

const selectStatus = (value) => {
    if (value === "scheduled" && form.status !== "scheduled") {
        form.published_at = "";
    }

    form.status = value;
    isStatusDropdownOpen.value = false;
};

const fillForm = (item) => {
    form.clearErrors();
    isFormInitializing.value = true;
    form.question = item?.question ?? "";
    form.slug = item?.slug ?? "";
    form.answer = item?.answer ?? "";
    form.meta_title = item?.meta_title ?? "";
    form.meta_description = item?.meta_description ?? "";
    form.status = item?.status ?? "published";
    form.published_at = item?.published_at ?? "";
    form.is_featured = !!item?.is_featured;
    form.status_checking =
        item?.status_checking === "inactive" || item?.status_checking === false
            ? false
            : true;
    isFormInitializing.value = false;
};

const resetForm = () => {
    form.clearErrors();
    form.question = "";
    form.slug = "";
    form.answer = "";
    form.meta_title = "";
    form.meta_description = "";
    form.status = "published";
    form.published_at = "";
    form.is_featured = false;
    form.status_checking = true;
};

watch(
    () => props.faq,
    (faq) => {
        if (faq) {
            fillForm(faq);
            return;
        }
        resetForm();
    },
    { immediate: true },
);

const handleClickOutside = (event) => {
    if (
        statusDropdownRef.value &&
        !statusDropdownRef.value.contains(event.target)
    ) {
        isStatusDropdownOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
});

const submit = () => {
    // checkbox -> active / inactive
    form.transform((data) => ({
        ...data,
        is_featured: !!data.is_featured,
        status_checking: data.status_checking ? "active" : "inactive",
    }));

    const options = { preserveScroll: true };

    if (isEditing.value) {
        form.put(route("faqs.update", props.faq.id), options);
        return;
    }

    form.post(route("faqs.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- ── Row 1: Question (2 cols) | Status ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Question -->
                <div class="flex flex-col md:col-span-2">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="faq-form-question"
                            :value="t('faqs.question_label')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <TextInput
                        id="faq-form-question"
                        v-model="form.question"
                        type="text"
                        class="theme-form-input"
                        required
                        :placeholder="t('faqs.placeholder_question')"
                    />
                    <InputError
                        :message="form.errors.question"
                        class="mt-1.5"
                    />
                    <InputError :message="form.errors.slug" class="mt-1.5" />
                </div>

                <!-- Status (dropdown style) -->
                <div ref="statusDropdownRef" class="relative flex flex-col">
                    <InputLabel
                        for="faq-form-status"
                        :value="t('faqs.status')"
                        class="theme-form-label"
                    />
                    <div
                        class="theme-form-select"
                        :class="{
                            'theme-form-select-open': isStatusDropdownOpen,
                        }"
                        @click="isStatusDropdownOpen = !isStatusDropdownOpen"
                    >
                        <span class="theme-heading text-sm font-semibold">
                            {{ statusSummary }}
                        </span>
                        <svg
                            class="h-4 w-4 text-slate-400 transition-transform duration-200"
                            :class="{ 'rotate-180': isStatusDropdownOpen }"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                d="M19 9l-7 7-7-7"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                    <transition name="pop">
                        <div
                            v-if="isStatusDropdownOpen"
                            class="theme-dropdown absolute z-50 mt-1 w-full"
                        >
                            <ul class="py-2">
                                <li
                                    v-for="option in statusOptions"
                                    :key="option.value"
                                    class="theme-dropdown-option cursor-pointer"
                                    @click.stop="selectStatus(option.value)"
                                >
                                    <span
                                        class="h-2 w-2 shrink-0 rounded-full"
                                        :class="option.dot"
                                    ></span>
                                    <span
                                        class="min-w-0 flex-1 truncate"
                                        :class="
                                            form.status === option.value
                                                ? 'font-semibold'
                                                : ''
                                        "
                                    >
                                        {{ option.label }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </transition>
                    <InputError :message="form.errors.status" class="mt-1.5" />
                    <div
                        v-if="form.status === 'scheduled'"
                        class="mt-2 flex flex-col"
                    >
                        <div class="flex items-center gap-1">
                            <InputLabel
                                for="faq-form-published-at"
                                :value="t('faqs.published_at')"
                                class="theme-form-label"
                            />
                            <span class="theme-form-label text-red-500">*</span>
                        </div>
                        <input
                            id="faq-form-published-at"
                            v-model="form.published_at"
                            type="datetime-local"
                            class="theme-form-input"
                            required
                        />
                        <InputError
                            :message="form.errors.published_at"
                            class="mt-1.5"
                        />
                    </div>
                </div>
            </div>

            <!-- ── Row 2: Answer (full width) ── -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="faq-form-answer"
                        :value="t('faqs.answer')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <RichTextEditor
                    id="faq-form-answer"
                    v-model="form.answer"
                    :placeholder="t('faqs.placeholder_answer')"
                    min-height="12rem"
                />
                <InputError :message="form.errors.answer" class="mt-1.5" />
            </div>

            <!-- ── Row 3: Meta Title (rich text) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="faq-form-meta-title"
                    :value="t('faqs.meta_title')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="faq-form-meta-title"
                    v-model="form.meta_title"
                    :placeholder="t('faqs.placeholder_meta_title')"
                    min-height="5rem"
                />
                <InputError :message="form.errors.meta_title" class="mt-1.5" />
            </div>

            <!-- ── Row 4: Meta Description (rich text) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="faq-form-meta-description"
                    :value="t('faqs.meta_description')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="faq-form-meta-description"
                    v-model="form.meta_description"
                    :placeholder="t('faqs.placeholder_meta_description')"
                    min-height="8rem"
                />
                <InputError
                    :message="form.errors.meta_description"
                    class="mt-1.5"
                />
            </div>

            <!-- ── Actions ── -->
            <div
                class="flex flex-wrap items-center justify-center gap-2.5 border-t border-slate-200 pt-3.5 dark:border-slate-700"
            >
                <Link
                    :href="route('faqs.index')"
                    class="theme-btn-secondary !h-8 !min-w-0 !px-4 !text-xs !rounded-[3px]"
                >
                    {{ t("common.cancel") }}
                </Link>
                <PrimaryButton
                    :disabled="form.processing"
                    class="!h-8 !min-w-0 !px-5 !text-xs !rounded-[3px]"
                >
                    {{
                        isEditing
                            ? t("faqs.update_button")
                            : t("faqs.create_button")
                    }}
                </PrimaryButton>
            </div>
        </form>
    </div>
</template>

<style scoped>
/* ── Dropdown transition ── */
.pop-enter-active {
    transition: all 0.2s ease-out;
}
.pop-leave-active {
    transition: all 0.1s ease-in;
}
.pop-enter-from,
.pop-leave-to {
    opacity: 0;
    transform: translateY(-8px) scale(0.98);
}

/* ── Form body padding ── */
:deep(.theme-form-body) {
    padding: 1.125rem 1.25rem !important;
}

/* ── Compact input / select / textarea overrides ── */
:deep(.theme-form-input),
:deep(select.theme-form-input),
:deep(textarea.theme-form-input) {
    border-radius: 3px !important;
    padding-top: 0.35rem !important;
    padding-bottom: 0.35rem !important;
    padding-left: 0.6rem !important;
    padding-right: 0.6rem !important;
    font-size: 0.8125rem !important;
    line-height: 1.4 !important;
}

:deep(textarea.theme-form-input) {
    padding-top: 0.45rem !important;
    padding-bottom: 0.45rem !important;
}

/* ── Compact label spacing ── */
:deep(.theme-form-label) {
    margin-bottom: 0.2rem !important;
    font-size: 0.75rem !important;
}

/* ── Dropdown trigger compact ── */
:deep(.theme-form-select) {
    border-radius: 3px !important;
    padding-top: 0.35rem !important;
    padding-bottom: 0.35rem !important;
    padding-left: 0.6rem !important;
    padding-right: 0.6rem !important;
    font-size: 0.8125rem !important;
    min-height: unset !important;
}

:deep(.rounded),
:deep(.rounded-lg),
:deep(.rounded-xl) {
    border-radius: 3px !important;
}
</style>