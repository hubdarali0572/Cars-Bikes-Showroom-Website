<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import RichTextEditor from "@/Components/RichTextEditor.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    content: {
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
    author_name: "",
    slug: "",
    views: 0,
    body: "",
    status: "draft",
    published_at: "",
    meta_title: "",
    meta_description: "",
    image: null,
    audio: [],
    status_checking: true,
});

const imagePreview = ref(null);
const imageInput = ref(null);
const thumbnailFileName = ref("");
const audioInput = ref(null);
const audioFileName = ref("");

const isCategoryDropdownOpen = ref(false);
const searchCategory = ref("");
const categoryDropdownRef = ref(null);

const isEditing = computed(() => !!props.content);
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
    return cat ? plainText(cat.name) : t("contents.select_category");
});

const selectCategory = (cat) => {
    form.category_id = cat.id;
    isCategoryDropdownOpen.value = false;
    searchCategory.value = "";
};

const fillForm = (item) => {
    form.clearErrors();
    isFormInitializing.value = true;
    form._method = "put";
    form.category_id = item?.category_id ?? item?.category?.id ?? "";
    form.title = item?.title ?? "";
    form.author_name = item?.author_name ?? "";
    form.slug = item?.display_slug ?? item?.slug ?? "";
    form.views = item?.views ?? 0;
    form.body = item?.body ?? "";
    form.status = item?.status ?? "draft";
    form.published_at = item?.published_at ?? "";
    form.meta_title = item?.meta_title ?? "";
    form.meta_description = item?.meta_description ?? "";
    form.image = null;
    form.audio = [];
    form.status_checking =
        item?.status_checking === "inactive" || item?.status_checking === false
            ? false
            : true;
    imagePreview.value = item?.image ?? null;
    thumbnailFileName.value = item?.image ? item.image.split("/").pop() : "";
    audioFileName.value = (
        item?.audios?.length ? item.audios : item?.audio ? [item.audio] : []
    )
        .map((audio) => audio.split("/").pop())
        .join(", ");
    isFormInitializing.value = false;

    if (imageInput.value) {
        imageInput.value.value = "";
    }
    if (audioInput.value) {
        audioInput.value.value = "";
    }
};

const resetForm = () => {
    form.clearErrors();
    form._method = "post";
    form.category_id = "";
    form.title = "";
    form.author_name = "";
    form.slug = "";
    form.views = 0;
    form.body = "";
    form.status = "draft";
    form.published_at = "";
    form.meta_title = "";
    form.meta_description = "";
    form.image = null;
    form.audio = [];
    form.status_checking = true;
    imagePreview.value = null;
    thumbnailFileName.value = "";
    audioFileName.value = "";
    if (imageInput.value) {
        imageInput.value.value = "";
    }
    if (audioInput.value) {
        audioInput.value.value = "";
    }
};

watch(
    () => props.content,
    (content) => {
        if (content) {
            fillForm(content);
            return;
        }
        resetForm();
    },
    { immediate: true },
);

const handleImageChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    form.image = file;
    thumbnailFileName.value = file.name;
    const reader = new FileReader();
    reader.onload = (loadEvent) => {
        imagePreview.value = loadEvent.target.result;
    };
    reader.readAsDataURL(file);
};

const handleAudioChange = (event) => {
    const files = Array.from(event.target.files ?? []);
    if (!files.length) return;

    form.audio = files;
    audioFileName.value = files.map((file) => file.name).join(", ");
};

const handleClickOutside = (event) => {
    if (
        categoryDropdownRef.value &&
        !categoryDropdownRef.value.contains(event.target)
    ) {
        isCategoryDropdownOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
});

const submit = () => {
    const options = {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.reset("image", "audio");
        },
    };

    if (isEditing.value) {
        form.post(route("contents.update", props.content.id), options);
        return;
    }

    form.post(route("contents.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- ── Row 1: Category | Author | Views | Publish Status ── -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <!-- Category Dropdown -->
                <div ref="categoryDropdownRef" class="relative flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="content-form-category"
                            :value="t('contents.category')"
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
                                    required
                                    :placeholder="t('contents.search_category')"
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
                                    {{ t("contents.no_categories_found") }}
                                </li>
                            </ul>
                        </div>
                    </transition>
                    <InputError
                        :message="form.errors.category_id"
                        class="mt-1.5"
                    />
                </div>
                <!-- Author -->
                <div class="flex flex-col">
                    <InputLabel
                        for="content-form-author"
                        :value="t('contents.author')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="content-form-author"
                        v-model="form.author_name"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('contents.placeholder_author')"
                    />
                    <InputError
                        :message="form.errors.author_name"
                        class="mt-1.5"
                    />
                </div>

                <!-- Views -->
                <div class="flex flex-col">
                    <InputLabel
                        for="content-form-views"
                        :value="t('contents.views')"
                        class="theme-form-label"
                    />
                    <input
                        id="content-form-views"
                        v-model.number="form.views"
                        type="number"
                        min="0"
                        class="theme-form-input"
                        placeholder="0"
                    />
                    <InputError :message="form.errors.views" class="mt-1.5" />
                </div>

                <!-- Status -->
                <div class="flex flex-col">
                    <InputLabel
                        for="content-form-status"
                        :value="t('contents.status')"
                        class="theme-form-label"
                    />
                    <select
                        id="content-form-status"
                        v-model="form.status"
                        class="theme-form-input"
                    >
                        <option value="draft">
                            {{ t("contents.status_draft") }}
                        </option>
                        <option value="scheduled">
                            {{ t("contents.status_scheduled") }}
                        </option>
                        <option value="published">
                            {{ t("contents.status_published") }}
                        </option>
                    </select>
                    <InputError :message="form.errors.status" class="mt-1.5" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                <!-- Thumbnail Upload -->
                <div class="flex flex-col">
                    <InputLabel
                        for="content-form-image"
                        :value="t('contents.thumbnail')"
                        class="theme-form-label"
                    />
                    <input
                        ref="imageInput"
                        type="file"
                        class="hidden"
                        accept="image/*"
                        @change="handleImageChange"
                    />
                    <div
                        class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                    >
                        <!-- Mini Preview / Icon Box -->
                        <div
                            class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-[2px] border border-slate-200 bg-slate-100 dark:border-slate-600 dark:bg-slate-700"
                        >
                            <img
                                v-if="imagePreview"
                                :src="imagePreview"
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
                            @click="imageInput?.click()"
                        >
                            {{ t("contents.select_thumbnail") }}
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
                                t("contents.thumbnail_hint")
                            }}
                        </span>
                    </div>
                    <InputError :message="form.errors.image" class="mt-1" />
                </div>

                <!-- Audio File Upload -->
                <div class="flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="content-form-audio"
                            :value="t('contents.audio_file')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <input
                        ref="audioInput"
                        type="file"
                        class="hidden"
                        accept="audio/*"
                        multiple
                        @change="handleAudioChange"
                    />
                    <div
                        class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                    >
                        <!-- Audio Icon Box -->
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
                                    stroke-width="1.75"
                                    d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"
                                />
                            </svg>
                        </div>

                        <!-- Button -->
                        <button
                            type="button"
                            class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                            @click="audioInput?.click()"
                        >
                            {{ t("contents.select_audio") }}
                        </button>

                        <!-- Filename / Hint -->
                        <span
                            class="min-w-0 flex-1 truncate text-xs"
                            :class="
                                audioFileName
                                    ? 'font-medium text-slate-700 dark:text-slate-200'
                                    : 'text-slate-400 dark:text-slate-500'
                            "
                        >
                            {{ audioFileName || t("contents.audio_hint") }}
                        </span>
                    </div>
                    <InputError :message="form.errors.audio" class="mt-1" />
                </div>
            </div>

            <!-- ── Blog Title ── -->
            <div class="flex flex-col">
                <div class="flex items-center gap-1">
                    <InputLabel
                        for="content-form-title"
                        :value="t('contents.title_label')"
                        class="theme-form-label"
                    />
                    <span class="theme-form-label text-red-500">*</span>
                </div>
                <RichTextEditor
                    id="content-form-title"
                    v-model="form.title"
                    :placeholder="t('contents.placeholder_title')"
                />
                <InputError :message="form.errors.title" class="mt-1.5" />
                <InputError :message="form.errors.slug" class="mt-1.5" />
            </div>

            <!-- Published At (only needed when status = scheduled) -->
            <div
                v-if="form.status === 'scheduled'"
                class="grid grid-cols-1 md:grid-cols-3 gap-3"
            >
                <div class="flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="content-form-published-at"
                            :value="t('contents.published_at')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <input
                        id="content-form-published-at"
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

            <!-- ── Row 3: Meta Title | Thumbnail | Audio ── -->
            <div class="grid grid-cols-1 md:grid-cols-1 gap-3">
                <!-- Meta Title -->
                <div class="flex flex-col">
                    <InputLabel
                        for="content-form-meta-title"
                        :value="t('contents.meta_title')"
                        class="theme-form-label"
                    />
                    <RichTextEditor
                        id="content-form-meta-title"
                        v-model="form.meta_title"
                        :placeholder="t('contents.placeholder_meta_title')"
                    />
                    <InputError
                        :message="form.errors.meta_title"
                        class="mt-1.5"
                    />
                </div>

            </div>

            <!-- ── Body / Content (full width / col-12) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="content-form-body"
                    :value="t('contents.body')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="content-form-body"
                    v-model="form.body"
                    :placeholder="t('contents.placeholder_body')"
                    min-height="14rem"
                />
                <InputError
                    :message="form.errors.body"
                    class="mt-1.5"
                />
            </div>

            <!-- ── Row 4: Meta Description (full width) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="content-form-meta-desc"
                    :value="t('contents.meta_description')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="content-form-meta-desc"
                    v-model="form.meta_description"
                    :placeholder="t('contents.placeholder_meta_description')"
                />
                <InputError
                    :message="form.errors.meta_description"
                    class="mt-1.5"
                />
            </div>

            <!-- ── Actions ── -->
            <div
                class="flex flex-wrap items-center justify-center gap-2.5 border-slate-200 pt-3.5 dark:border-slate-700"
            >
                <Link
                    :href="route('contents.index')"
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
                            ? t("contents.update_button")
                            : t("contents.create_button")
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
