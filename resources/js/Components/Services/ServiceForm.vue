<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import RichTextEditor from "@/Components/RichTextEditor.vue";
import { Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    service: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["cancel"]);

const { t } = useI18n();

const form = useForm({
    _method: "post",
    category_id: "",
    title: "",
    slug: "", // auto-generated from title, not shown in UI
    process_steps: [],
    banner: null,
    image: null,
    meta_title: "",
    status: "draft",
    published_at: "",
    features: [],
    gallery: [],
    meta_description: "",
    status_checking: true,
});

const bannerPreview = ref(null);
const bannerInput = ref(null);
const bannerFileName = ref("");

const thumbnailPreview = ref(null);
const thumbnailInput = ref(null);
const thumbnailFileName = ref("");

const galleryInput = ref(null);
const galleryFileName = ref("");
const featureHtml = ref("");
const galleryPreviews = ref([]);    // new files selected by user
const existingGallery = ref([]);    // already-stored gallery [{path, alt}]

const clearGalleryPreviews = () => {
    galleryPreviews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
    galleryPreviews.value = [];
};

const isCategoryDropdownOpen = ref(false);
const searchCategory = ref("");
const categoryDropdownRef = ref(null);

const isStepsDropdownOpen = ref(false);
const stepsDropdownRef = ref(null);


const isEditing = computed(() => !!props.service);
const isFormInitializing = ref(false);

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
    () => form.title,
    (newTitle) => {
        if (!isFormInitializing.value) {
            form.slug = slugify(newTitle);
        }
    },
    { flush: "sync" },
);

const filteredCategories = computed(() =>
    props.categories.filter((cat) =>
        plainText(cat.name).toLowerCase().includes(searchCategory.value.toLowerCase()),
    ),
);

const selectedCategoryName = computed(() => {
    const cat = props.categories.find((item) => item.id === form.category_id);
    return cat ? plainText(cat.name) : t("services.select_category");
});

const stepsSummary = computed(() =>
    form.process_steps.length
        ? `${form.process_steps.length} ${t("services.steps_count")}`
        : t("services.select_process_steps"),
);

const selectCategory = (cat) => {
    form.category_id = cat.id;
    isCategoryDropdownOpen.value = false;
    searchCategory.value = "";
};

/* ── Process steps ── */
const addStep = () => {
    form.process_steps.push({ title: "", text: "" });
};

const removeStep = (index) => {
    form.process_steps.splice(index, 1);
};

/* ── Features ── */
const fileNameFromPath = (path) => (path ? path.split("/").pop() : "");

const fillForm = (item) => {
    form.clearErrors();
    isFormInitializing.value = true;
    form._method = "put";
    form.category_id = item?.category_id ?? item?.category?.id ?? "";
    form.title = item?.title ?? "";
    form.slug = item?.slug ?? "";
    form.process_steps = Array.isArray(item?.process_steps)
        ? item.process_steps.map((s) => ({
              title: s.title ?? "",
              text: s.text ?? "",
          }))
        : [];
    form.banner = null;
    form.image = null;
    form.meta_title = item?.meta_title ?? "";
    form.status = item?.status ?? "draft";
    form.published_at = item?.published_at ?? "";
    form.features = Array.isArray(item?.features) ? [...item.features] : [];
    featureHtml.value = Array.isArray(item?.features)
        ? item.features.length === 1 && /<[^>]+>/.test(item.features[0])
            ? item.features[0]
            : item.features.length
              ? `<ul>${item.features.map((feature) => `<li>${String(feature).replace(/[&<>"']/g, (character) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[character])}</li>`).join("")}</ul>`
              : ""
        : "";
    form.gallery = [];
    clearGalleryPreviews();
    form.meta_description = item?.meta_description ?? "";
    form.status_checking =
        item?.status_checking === "inactive" || item?.status_checking === false
            ? false
            : true;

    bannerPreview.value = item?.banner ?? item?.banner_path ?? null;
    bannerFileName.value = fileNameFromPath(bannerPreview.value);
    thumbnailPreview.value = item?.thumbnail ?? item?.thumbnail_path ?? null;
    thumbnailFileName.value = fileNameFromPath(thumbnailPreview.value);

    // Populate existing stored gallery for display in edit mode
    existingGallery.value = Array.isArray(item?.gallery)
        ? item.gallery
              .map((g) =>
                  typeof g === "string"
                      ? { path: g, alt: "" }
                      : { path: g?.path ?? "", alt: g?.alt ?? "" },
              )
              .filter((g) => g.path)
        : [];
    galleryFileName.value = "";
    isFormInitializing.value = false;

    if (bannerInput.value) bannerInput.value.value = "";
    if (thumbnailInput.value) thumbnailInput.value.value = "";
    if (galleryInput.value) galleryInput.value.value = "";
};

const resetForm = () => {
    form.clearErrors();
    form._method = "post";
    form.category_id = "";
    form.title = "";
    form.slug = "";
    form.process_steps = [];
    form.banner = null;
    form.image = null;
    form.meta_title = "";
    form.status = "draft";
    form.published_at = "";
    form.features = [];
    featureHtml.value = "";
    form.gallery = [];
    clearGalleryPreviews();
    existingGallery.value = [];
    form.meta_description = "";
    form.status_checking = true;
    bannerPreview.value = null;
    bannerFileName.value = "";
    thumbnailPreview.value = null;
    thumbnailFileName.value = "";
    galleryFileName.value = "";
    if (bannerInput.value) bannerInput.value.value = "";
    if (thumbnailInput.value) thumbnailInput.value.value = "";
    if (galleryInput.value) galleryInput.value.value = "";
};

watch(
    () => props.service,
    (service) => {
        if (service) {
            fillForm(service);
            return;
        }
        resetForm();
    },
    { immediate: true },
);

const readPreview = (file, targetRef) => {
    const reader = new FileReader();
    reader.onload = (loadEvent) => {
        targetRef.value = loadEvent.target.result;
    };
    reader.readAsDataURL(file);
};

const handleBannerChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    form.banner = file;
    bannerFileName.value = file.name;
    readPreview(file, bannerPreview);
};

const handleThumbnailChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    form.image = file;
    thumbnailFileName.value = file.name;
    readPreview(file, thumbnailPreview);
};

const handleGalleryChange = (event) => {
    const files = Array.from(event.target.files ?? []);
    if (!files.length) {
        clearGalleryPreviews();
        form.gallery = [];
        galleryFileName.value = "";
        return;
    }

    clearGalleryPreviews();
    form.gallery = files;
    galleryFileName.value = files.map((file) => file.name).join(", ");
    galleryPreviews.value = files.map((file) => ({
        name: file.name,
        url: URL.createObjectURL(file),
        size: file.size,
    }));
};

const removeGalleryImage = (index) => {
    const [removed] = galleryPreviews.value.splice(index, 1);
    if (removed) URL.revokeObjectURL(removed.url);
    form.gallery.splice(index, 1);
    galleryFileName.value = form.gallery.map((file) => file.name).join(", ");
    if (galleryInput.value) galleryInput.value.value = "";
};

const removeExistingGalleryImage = (index) => {
    existingGallery.value.splice(index, 1);
};

const handleClickOutside = (event) => {
    if (
        categoryDropdownRef.value &&
        !categoryDropdownRef.value.contains(event.target)
    ) {
        isCategoryDropdownOpen.value = false;
    }
    if (
        stepsDropdownRef.value &&
        !stepsDropdownRef.value.contains(event.target)
    ) {
        isStepsDropdownOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
    clearGalleryPreviews();
});

const submit = () => {
    // remove empty steps / features before sending
    form.transform((data) => ({
        ...data,
        process_steps: data.process_steps.filter(
            (s) => s.title.trim() || s.text.trim(),
        ),
        features: featureHtml.value.trim() ? [featureHtml.value] : [],
        // Send existing gallery as JSON so the server knows what to keep
        keep_gallery: JSON.stringify(existingGallery.value),
    }));

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.reset("banner", "image", "gallery");
        },
    };

    if (isEditing.value) {
        form.post(route("services.update", props.service.id), options);
        return;
    }

    form.post(route("services.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- ── Row 1: Category | Subcategory | Title ── -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <!-- Category Dropdown -->
                <div ref="categoryDropdownRef" class="relative flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="service-form-category"
                            :value="t('services.category')"
                            class="theme-form-label"
                            required
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <div
                        class="theme-form-select"
                        :class="{
                            'theme-form-select-open': isCategoryDropdownOpen,
                        }"
                        @click="
                            isCategoryDropdownOpen = !isCategoryDropdownOpen
                        "
                    >
                        <span
                            :class="
                                form.category_id
                                    ? 'theme-heading text-sm font-semibold'
                                    : 'theme-text-muted text-sm font-medium'
                            "
                        >
                            {{ selectedCategoryName }}
                        </span>
                        <svg
                            class="h-4 w-4 text-slate-400 transition-transform duration-200"
                            :class="{ 'rotate-180': isCategoryDropdownOpen }"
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
                            v-if="isCategoryDropdownOpen"
                            class="theme-dropdown absolute z-50 mt-1 w-full"
                        >
                            <div class="theme-dropdown-search">
                                <input
                                    v-model="searchCategory"
                                    type="text"
                                    class="theme-form-input py-2.5 text-sm"
                                    :placeholder="t('services.search_category')"
                                    @click.stop
                                />
                            </div>
                            <ul class="max-h-48 overflow-y-auto py-2">
                                <li
                                    v-for="cat in filteredCategories"
                                    :key="cat.id"
                                    class="theme-dropdown-option"
                                    :class="{
                                        'is-selected':
                                            form.category_id === cat.id,
                                    }"
                                    @click="selectCategory(cat)"
                                >
                                    {{ plainText(cat.name) }}
                                    <svg
                                        v-if="form.category_id === cat.id"
                                        class="h-4 w-4"
                                        fill="currentColor"
                                        viewBox="0 0 20 20"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </li>
                                <li
                                    v-if="filteredCategories.length === 0"
                                    class="px-5 py-6 text-center text-xs text-slate-400"
                                >
                                    {{ t("services.no_categories_found") }}
                                </li>
                            </ul>
                        </div>
                    </transition>
                    <InputError
                        :message="form.errors.category_id"
                        class="mt-1.5"
                    />
                </div>



                <!-- Banner Upload -->
                <div class="flex flex-col">
                    <InputLabel
                        for="service-form-banner"
                        :value="t('services.banner')"
                        class="theme-form-label"
                    />
                    <input
                        ref="bannerInput"
                        type="file"
                        class="hidden"
                        accept="image/*"
                        @change="handleBannerChange"
                    />
                    <div
                        class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                    >
                        <!-- Mini Preview / Icon Box -->
                        <div
                            class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-[2px] border border-slate-200 bg-slate-100 dark:border-slate-600 dark:bg-slate-700"
                        >
                            <img
                                v-if="bannerPreview"
                                :src="bannerPreview"
                                alt=""
                                class="h-full w-full object-cover"
                            />
                            <svg
                                v-else
                                class="h-3.5 w-3.5 text-slate-400"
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

                        <!-- Button -->
                        <button
                            type="button"
                            class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                            @click="bannerInput?.click()"
                        >
                            {{ t("services.select_banner") }}
                        </button>

                        <!-- Filename / Hint -->
                        <span
                            class="min-w-0 flex-1 truncate text-xs"
                            :class="
                                bannerFileName
                                    ? 'font-medium text-slate-700 dark:text-slate-200'
                                    : 'text-slate-400 dark:text-slate-500'
                            "
                        >
                            {{ bannerFileName || t("services.banner_hint") }}
                        </span>
                    </div>
                    <InputError :message="form.errors.banner" class="mt-1" />
                </div>

                <!-- Thumbnail Upload -->
                <div class="flex flex-col">
                    <InputLabel
                        for="service-form-thumbnail"
                        :value="t('services.thumbnail')"
                        class="theme-form-label"
                    />
                    <input
                        ref="thumbnailInput"
                        type="file"
                        class="hidden"
                        accept="image/*"
                        @change="handleThumbnailChange"
                    />
                    <div
                        class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                    >
                        <!-- Mini Preview / Icon Box -->
                        <div
                            class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-[2px] border border-slate-200 bg-slate-100 dark:border-slate-600 dark:bg-slate-700"
                        >
                            <img
                                v-if="thumbnailPreview"
                                :src="thumbnailPreview"
                                alt=""
                                class="h-full w-full object-cover"
                            />
                            <svg
                                v-else
                                class="h-3.5 w-3.5 text-slate-400"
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

                        <!-- Button -->
                        <button
                            type="button"
                            class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                            @click="thumbnailInput?.click()"
                        >
                            {{ t("services.select_thumbnail") }}
                        </button>

                        <!-- Filename / Hint -->
                        <span
                            class="min-w-0 flex-1 truncate text-xs"
                            :class="
                                thumbnailFileName
                                    ? 'font-medium text-slate-700 dark:text-slate-200'
                                    : 'text-slate-400 dark:text-slate-500'
                            "
                        >
                            {{
                                thumbnailFileName ||
                                t("services.thumbnail_hint")
                            }}
                        </span>
                    </div>
                    <InputError
                        :message="form.errors.thumbnail"
                        class="mt-1"
                    />
                </div>


                <!-- Status -->
                <div class="flex flex-col">
                    <InputLabel
                        for="service-form-status"
                        :value="t('services.status')"
                        class="theme-form-label"
                    />
                    <select
                        id="service-form-status"
                        v-model="form.status"
                        class="theme-form-input"
                    >
                        <option value="draft">
                            {{ t("services.status_draft") }}
                        </option>
                        <option value="scheduled">
                            {{ t("contents.status_scheduled") }}
                        </option>
                        <option value="published">
                            {{ t("services.status_published") }}
                        </option>
                    </select>
                    <InputError :message="form.errors.status" class="mt-1.5" />
                </div>

                <div v-if="form.status === 'scheduled'" class="flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel for="service-form-published-at" :value="t('contents.published_at')" class="theme-form-label" />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <input id="service-form-published-at" v-model="form.published_at" type="datetime-local" class="theme-form-input" required />
                    <InputError :message="form.errors.published_at" class="mt-1.5" />
                </div>
              
            </div>
            <div class="grid grid-cols-1 md:grid-cols-1 gap-3">
                  <!-- Title -->
                <div class="flex flex-col ">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="service-form-title"
                            :value="t('services.title_label')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <RichTextEditor
                        id="service-form-title"
                        v-model="form.title"
                        :placeholder="t('services.placeholder_title')"
                    />
                    <InputError :message="form.errors.title" class="mt-1.5" />
                    <InputError :message="form.errors.slug" class="mt-1.5" />
                </div>
            </div>

            <!-- ── Row 2: Process Steps | Banner | Thumbnail ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Process Steps (dropdown style) -->
                <div ref="stepsDropdownRef" class="relative flex flex-col md:col-span-3">
                    <InputLabel
                        for="service-form-process-steps"
                        :value="t('services.process_steps')"
                        class="theme-form-label"
                    />
                    <div
                        class="theme-form-select"
                        :class="{
                            'theme-form-select-open': isStepsDropdownOpen,
                        }"
                        @click="isStepsDropdownOpen = !isStepsDropdownOpen"
                    >
                        <span
                            :class="
                                form.process_steps.length
                                    ? 'theme-heading text-sm font-semibold'
                                    : 'theme-text-muted text-sm font-medium'
                            "
                        >
                            {{ stepsSummary }}
                        </span>
                        <svg
                            class="h-4 w-4 text-slate-400 transition-transform duration-200"
                            :class="{ 'rotate-180': isStepsDropdownOpen }"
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
                            v-if="isStepsDropdownOpen"
                            class="theme-dropdown absolute z-50 mt-1 w-full"
                        >
                            <ul
                                class="max-h-64 space-y-2 overflow-y-auto p-2"
                            >
                                <li
                                    v-for="(step, index) in form.process_steps"
                                    :key="index"
                                    class="flex items-start gap-2"
                                >
                                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                                        <input
                                            v-model="step.title"
                                            type="text"
                                            class="theme-form-input"
                                            :placeholder="
                                                t('services.step_title')
                                            "
                                        />
                                        <RichTextEditor
                                            :id="`service-step-${index}-text`"
                                            v-model="step.text"
                                            :placeholder="
                                                t('services.step_text')
                                            "
                                            min-height="8rem"
                                        />
                                    </div>
                                    <button
                                        type="button"
                                        class="theme-btn-secondary !h-6 !min-w-0 !px-2 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                                        @click="removeStep(index)"
                                    >
                                        ✕
                                    </button>
                                </li>
                                <li
                                    v-if="form.process_steps.length === 0"
                                    class="px-3 py-4 text-center text-xs text-slate-400"
                                >
                                    {{ t("services.no_steps") }}
                                </li>
                            </ul>
                            <div
                                class="border-t border-slate-200 p-2 dark:border-slate-700"
                            >
                                <button
                                    type="button"
                                    class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] font-medium"
                                    @click="addStep"
                                >
                                    + {{ t("services.add_step") }}
                                </button>
                            </div>
                        </div>
                    </transition>
                    <InputError
                        :message="form.errors.process_steps"
                        class="mt-1.5"
                    />
                </div>
            </div>

            <!-- ── Row 3: Meta Title | Status | Features ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Meta Title -->
                <div class="flex flex-col md:col-span-3">
                    <InputLabel
                        for="service-form-meta-title"
                        :value="t('services.meta_title')"
                        class="theme-form-label"
                    />
                    <RichTextEditor
                        id="service-form-meta-title"
                        v-model="form.meta_title"
                        :placeholder="t('services.placeholder_meta_title')"
                    />
                    <InputError
                        :message="form.errors.meta_title"
                        class="mt-1.5"
                    />
                </div>

                <!-- Features (dropdown style) -->
                <div class="flex flex-col md:col-span-3">
                    <InputLabel
                        for="service-form-features"
                        :value="t('services.features')"
                        class="theme-form-label"
                    />
                    <RichTextEditor
                        id="service-form-features"
                        v-model="featureHtml"
                        :placeholder="t('services.add_feature')"
                        min-height="10rem"
                    />
                    <InputError :message="form.errors.features" class="mt-1.5" />
                </div>
            </div>
            <!-- ── Row 4: Gallery (multiple, full width) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="service-form-gallery"
                    :value="t('services.gallery')"
                    class="theme-form-label"
                />
                <input
                    ref="galleryInput"
                    type="file"
                    class="hidden"
                    accept="image/*"
                    multiple
                    @change="handleGalleryChange"
                />
                <div
                    class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                >
                    <!-- Gallery Icon Box -->
                    <div
                        class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-[2px] border border-slate-200 bg-slate-100 text-slate-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400"
                    >
                        <svg
                            class="h-3.5 w-3.5 text-slate-400"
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

                    <!-- Button -->
                    <button
                        type="button"
                        class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                        @click="galleryInput?.click()"
                    >
                        {{ t("services.select_gallery") }}
                    </button>

                    <!-- Filename / Hint -->
                    <span
                        class="min-w-0 flex-1 truncate text-xs"
                        :class="
                            galleryFileName
                                ? 'font-medium text-slate-700 dark:text-slate-200'
                                : 'text-slate-400 dark:text-slate-500'
                        "
                    >
                        {{ galleryFileName || t("services.gallery_hint") }}
                    </span>
                </div>
                <InputError :message="form.errors.gallery" class="mt-1" />

                <!-- Existing stored gallery (edit mode) -->
                <div
                    v-if="existingGallery.length"
                    class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/50"
                >
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {{ t("services.gallery") }} ({{ existingGallery.length }})
                        </p>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ t("services.stored") }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        <div
                            v-for="(item, index) in existingGallery"
                            :key="`existing-${index}`"
                            class="group relative overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
                        >
                            <img :src="item.path" :alt="item.alt" class="h-28 w-full object-cover transition duration-200 group-hover:scale-105" />
                            <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                                <span class="truncate text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ item.alt || t("services.gallery") }}</span>
                                <button type="button" class="shrink-0 rounded p-1 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" :aria-label="`Remove image`" @click="removeExistingGalleryImage(index)">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New gallery previews (newly selected files) -->
                <div
                    v-if="galleryPreviews.length"
                    class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/50"
                >
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {{ galleryPreviews.length }} {{ t("services.gallery") }}
                        </p>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ t("services.select_gallery") }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        <div
                            v-for="(preview, index) in galleryPreviews"
                            :key="preview.url"
                            class="group relative overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
                        >
                            <img :src="preview.url" :alt="preview.name" class="h-28 w-full object-cover transition duration-200 group-hover:scale-105" />
                            <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                                <span class="truncate text-[11px] font-medium text-slate-600 dark:text-slate-300" :title="preview.name">{{ preview.name }}</span>
                                <button type="button" class="shrink-0 rounded p-1 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" :aria-label="`Remove ${preview.name}`" @click="removeGalleryImage(index)">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Row 5: Meta Description (full width) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="service-form-meta-desc"
                    :value="t('services.meta_description')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="service-form-meta-desc"
                    v-model="form.meta_description"
                    :placeholder="t('services.placeholder_meta_description')"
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
                    :href="route('services.index')"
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
                            ? t("services.update_button")
                            : t("services.create_button")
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

/* Keep textarea resize-y taller */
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

/* ── File field 3px border-radius ── */
.theme-file-field {
    border-radius: 3px !important;
}

/* Inline upload box border-radius override */
:deep(.rounded),
:deep(.rounded-lg),
:deep(.rounded-xl) {
    border-radius: 3px !important;
}
</style>
