<script setup>
import { ref, computed, watch } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    category: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["cancel"]);

const { t } = useI18n();

const form = useForm({
    _method: "post",
    name: "",
    slug: "",
    type: "",
    description: "",
    display_order: 0,
    image: null,
    status_checking: true,
});

const imagePreview = ref(null);
const imageInput = ref(null);
const isFormInitializing = ref(false);

const isEditing = computed(() => !!props.category);

const slugify = (text) => {
    if (!text) return "";
    return text
        .toString()
        .replace(/<[^>]*>/g, " ")
        .replace(/&nbsp;/gi, " ")
        .toLowerCase()
        .trim()
        .replace(/[\s_]+/g, "-")
        .replace(/[^\w\-]+/g, "")
        .replace(/\-\-+/g, "-")
        .replace(/^-+/, "")
        .replace(/-+$/, "");
};

watch(
    () => form.name,
    (newName) => {
        if (!isFormInitializing.value) {
            form.slug = slugify(newName);
        }
    },
    { flush: "sync" },
);

const fillForm = (category) => {
    form.clearErrors();
    isFormInitializing.value = true;
    form._method = "put";
    form.name = category?.name ?? "";
    form.slug = category?.slug ?? "";
    form.type = category?.type ?? "";
    form.description = category?.description ?? "";
    form.display_order = category?.display_order ?? 0;
    form.image = null;
    form.status_checking =
        category?.status_checking === "inactive" ||
        category?.status_checking === false
            ? false
            : true;
    imagePreview.value = category?.image ?? null;
    isFormInitializing.value = false;

    if (imageInput.value) {
        imageInput.value.value = "";
    }
};

const resetForm = () => {
    form.clearErrors();
    isFormInitializing.value = true;
    form._method = "post";
    form.name = "";
    form.slug = "";
    form.type = "";
    form.description = "";
    form.display_order = 0;
    form.image = null;
    form.status_checking = true;
    imagePreview.value = null;
    isFormInitializing.value = false;

    if (imageInput.value) {
        imageInput.value.value = "";
    }
};

watch(
    () => props.category,
    (category) => {
        if (category) {
            fillForm(category);
            return;
        }

        resetForm();
    },
    { immediate: true },
);

const handleImageChange = (event) => {
    const file = event.target.files[0];

    if (!file) {
        return;
    }

    form.image = file;

    const reader = new FileReader();
    reader.onload = (loadEvent) => {
        imagePreview.value = loadEvent.target.result;
    };
    reader.readAsDataURL(file);
};

const cancelEdit = () => {
    resetForm();
    emit("cancel");
};

const submit = () => {
    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (isEditing.value) {
                emit("cancel");
            } else {
                resetForm();
            }
        },
        onFinish: () => form.reset("image"),
    };

    if (isEditing.value) {
        form.post(route("categories.update", props.category.id), options);
        return;
    }

    form.post(route("categories.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card">
        <div class="theme-form-section-header">
            <h3 class="theme-form-section-title">
                {{
                    isEditing
                        ? t("categories.edit_title")
                        : t("categories.create_title")
                }}
            </h3>
            <p class="theme-text-muted text-xs">
                {{ t("categories.form_subtitle") }}
            </p>
        </div>

        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- Name (plain input) -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="category-form-name"
                        :value="t('categories.name')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <input
                    id="category-form-name"
                    v-model="form.name"
                    type="text"
                    class="theme-form-input w-full"
                    :placeholder="t('categories.placeholder_name')"
                    maxlength="255"
                    required
                />
                <InputError :message="form.errors.name" class="mt-1.5" />
                <InputError :message="form.errors.slug" class="mt-1.5" />
            </div>

            <!-- Vehicle Type (plain input) -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="category-form-type"
                        :value="t('categories.type_label')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <input
                    id="category-form-type"
                    v-model="form.type"
                    type="text"
                    class="theme-form-input w-full"
                    :placeholder="t('categories.placeholder_type')"
                    maxlength="255"
                    required
                />
                <InputError :message="form.errors.type" class="mt-1.5" />
            </div>

            <!-- Description (textarea) -->
            <div class="flex flex-col">
                <InputLabel
                    for="category-form-description"
                    :value="t('categories.description')"
                    class="theme-form-label"
                />
                <textarea
                    id="category-form-description"
                    v-model="form.description"
                    rows="4"
                    class="theme-form-input w-full"
                    :placeholder="t('categories.placeholder_description')"
                ></textarea>
                <InputError :message="form.errors.description" class="mt-1.5" />
            </div>

            <!-- Image Upload -->
            <div class="flex flex-col">
                <InputLabel
                    for="category-form-image"
                    :value="t('categories.photo')"
                    class="theme-form-label"
                />
                <div
                    class="flex items-center gap-3 rounded-[3px] border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/60"
                >
                    <div
                        class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-[3px] border border-white bg-slate-200 dark:border-slate-600 dark:bg-slate-700"
                    >
                        <img
                            v-if="imagePreview"
                            :src="imagePreview"
                            alt=""
                            class="h-full w-full object-cover"
                        />
                        <svg
                            v-else
                            class="h-7 w-7 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"
                            />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <input
                            ref="imageInput"
                            type="file"
                            class="hidden"
                            accept="image/*"
                            @change="handleImageChange"
                        />
                        <button
                            type="button"
                            class="theme-btn-secondary w-full justify-center text-xs !rounded-[3px]"
                            @click="imageInput?.click()"
                        >
                            {{ t("categories.select_photo") }}
                        </button>
                    </div>
                </div>
                <InputError :message="form.errors.image" class="mt-1.5" />
            </div>

            <!-- Status Checkbox (Active / Inactive) -->
            <div class="flex flex-col pt-1">
                <div class="flex items-center gap-2 pt-0.5">
                    <input
                        id="category_status_checking"
                        name="status_checking"
                        v-model="form.status_checking"
                        type="checkbox"
                        class="theme-form-checkbox h-4 w-4 rounded-[3px] border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-700"
                    />
                    <label
                        for="category_status_checking"
                        class="cursor-pointer select-none text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        {{
                            form.status_checking
                                ? t("categories.active")
                                : t("categories.inactive")
                        }}
                    </label>
                </div>
                <InputError
                    :message="form.errors.status_checking"
                    class="mt-1.5"
                />
            </div>

            <!-- Form Buttons -->
            <div
                class="flex flex-wrap items-center justify-center gap-2 border-t border-slate-200 pt-4 dark:border-slate-700"
            >
                <button
                    v-if="isEditing"
                    type="button"
                    class="theme-btn-secondary"
                    @click="cancelEdit"
                >
                    {{ t("common.cancel") }}
                </button>
                <PrimaryButton
                    :disabled="form.processing"
                    class="w-full sm:w-auto"
                >
                    {{
                        isEditing
                            ? t("categories.update_button")
                            : t("categories.create_button")
                    }}
                </PrimaryButton>
            </div>
        </form>
    </div>
</template>