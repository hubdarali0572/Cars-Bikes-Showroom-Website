<script setup>
import { ref, computed, watch } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    vehicleModel: { type: Object, default: null },
    brands: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
});

const emit = defineEmits(["cancel"]);

const { t } = useI18n();

const form = useForm({
    _method: "post",
    brand_id: "",
    category_id: "",
    name: "",
    description: "",
    image: null,
    status_checking: true,
});

const imagePreview = ref(null);
const imageInput = ref(null);

const isEditing = computed(() => !!props.vehicleModel);

const fillForm = (m) => {
    form.clearErrors();
    form._method = "put";
    form.brand_id = m?.brand_id ?? "";
    form.category_id = m?.category_id ?? "";
    form.name = m?.name ?? "";
    form.description = m?.description ?? "";
    form.image = null;
    form.status_checking =
        m?.status_checking === "inactive" || m?.status_checking === false
            ? false
            : true;
    imagePreview.value = m?.image ?? null;

    if (imageInput.value) {
        imageInput.value.value = "";
    }
};

const resetForm = () => {
    form.clearErrors();
    form._method = "post";
    form.brand_id = "";
    form.category_id = "";
    form.name = "";
    form.description = "";
    form.image = null;
    form.status_checking = true;
    imagePreview.value = null;

    if (imageInput.value) {
        imageInput.value.value = "";
    }
};

watch(
    () => props.vehicleModel,
    (m) => {
        if (m) {
            fillForm(m);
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
        form.post(route("vehicle_models.update", props.vehicleModel.id), options);
        return;
    }

    form.post(route("vehicle_models.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card">
        <div class="theme-form-section-header">
            <h3 class="theme-form-section-title">
                {{
                    isEditing
                        ? t("vehicle_models.edit_title")
                        : t("vehicle_models.create_title")
                }}
            </h3>
            <p class="theme-text-muted text-xs">
                {{ t("vehicle_models.form_subtitle") }}
            </p>
        </div>

        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- Brand -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="vehicle-model-form-brand"
                        :value="t('vehicle_models.brand')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <select
                    id="vehicle-model-form-brand"
                    v-model="form.brand_id"
                    class="theme-form-input w-full"
                    required
                >
                    <option value="" disabled>
                        {{ t("vehicle_models.select_brand") }}
                    </option>
                    <option v-for="b in brands" :key="b.id" :value="b.id">
                        {{ b.name }}
                    </option>
                </select>
                <InputError :message="form.errors.brand_id" class="mt-1.5" />
            </div>

            <!-- Category -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="vehicle-model-form-category"
                        :value="t('vehicle_models.category')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <select
                    id="vehicle-model-form-category"
                    v-model="form.category_id"
                    class="theme-form-input w-full"
                    required
                >
                    <option value="" disabled>
                        {{ t("vehicle_models.select_category") }}
                    </option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">
                        {{ c.name }}
                    </option>
                </select>
                <InputError :message="form.errors.category_id" class="mt-1.5" />
            </div>

            <!-- Name -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="vehicle-model-form-name"
                        :value="t('vehicle_models.name')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <input
                    id="vehicle-model-form-name"
                    v-model="form.name"
                    type="text"
                    class="theme-form-input w-full"
                    :placeholder="t('vehicle_models.placeholder_name')"
                    maxlength="255"
                    required
                />
                <InputError :message="form.errors.name" class="mt-1.5" />
            </div>

            <!-- Description -->
            <div class="flex flex-col">
                <InputLabel
                    for="vehicle-model-form-description"
                    :value="t('vehicle_models.description')"
                    class="theme-form-label"
                />
                <textarea
                    id="vehicle-model-form-description"
                    v-model="form.description"
                    rows="4"
                    class="theme-form-input w-full"
                    :placeholder="t('vehicle_models.placeholder_description')"
                ></textarea>
                <InputError :message="form.errors.description" class="mt-1.5" />
            </div>

            <!-- Image Upload -->
            <div class="flex flex-col">
                <InputLabel
                    for="vehicle-model-form-image"
                    :value="t('vehicle_models.photo')"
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
                            {{ t("vehicle_models.select_photo") }}
                        </button>
                    </div>
                </div>
                <InputError :message="form.errors.image" class="mt-1.5" />
            </div>

            <!-- Status Checkbox -->
            <div class="flex flex-col pt-1">
                <div class="flex items-center gap-2 pt-0.5">
                    <input
                        id="vehicle_model_status_checking"
                        name="status_checking"
                        v-model="form.status_checking"
                        type="checkbox"
                        class="theme-form-checkbox h-4 w-4 rounded-[3px] border-slate-300 text-[var(--color-primary)] focus:ring-[var(--color-primary)] dark:border-slate-600 dark:bg-slate-700"
                    />
                    <label
                        for="vehicle_model_status_checking"
                        class="cursor-pointer select-none text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        {{
                            form.status_checking
                                ? t("vehicle_models.active")
                                : t("vehicle_models.inactive")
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
                            ? t("vehicle_models.update_button")
                            : t("vehicle_models.create_button")
                    }}
                </PrimaryButton>
            </div>
        </form>
    </div>
</template>