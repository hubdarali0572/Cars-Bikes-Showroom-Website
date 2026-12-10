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
    client: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["cancel"]);

const { t } = useI18n();

const form = useForm({
    _method: "post",
    name: "",
    slug: "", // auto-generated from name, not shown in UI
    industry: "",
    website_url: "",
    person_name: "",
    person_role: "",
    rating: null,
    logo: null,
    status: "published",
    published_at: "",
    testimonial: "",
    status_checking: true,
});

const logoPreview = ref(null);
const logoInput = ref(null);
const logoFileName = ref("");

const isRatingDropdownOpen = ref(false);
const ratingDropdownRef = ref(null);

const isStatusDropdownOpen = ref(false);
const statusDropdownRef = ref(null);

const isEditing = computed(() => !!props.client);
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

/* ── Rating ── */
const starsText = (rating) => "★".repeat(rating) + "☆".repeat(5 - rating);

const ratingSummary = computed(() =>
    form.rating ? starsText(form.rating) : t("clients.select_rating"),
);

const selectRating = (value) => {
    form.rating = value;
    isRatingDropdownOpen.value = false;
};

/* ── Status ── */
const statusOptions = computed(() => [
    {
        value: "published",
        label: t("clients.status_published"),
        dot: "bg-emerald-500",
    },
    {
        value: "scheduled",
        label: t("clients.status_scheduled"),
        dot: "bg-amber-500",
    },
    {
        value: "draft",
        label: t("clients.status_draft"),
        dot: "bg-slate-400",
    },
]);

const statusSummary = computed(
    () =>
        statusOptions.value.find((option) => option.value === form.status)
            ?.label ?? t("clients.status_draft"),
);

const selectStatus = (value) => {
    form.status = value;
    isStatusDropdownOpen.value = false;
};

const fileNameFromPath = (path) => (path ? path.split("/").pop() : "");

const fillForm = (item) => {
    form.clearErrors();
    isFormInitializing.value = true;
    form._method = "put";
    form.name = item?.name ?? "";
    form.slug = item?.slug ?? "";
    form.industry = item?.industry ?? "";
    form.website_url = item?.website_url ?? "";
    form.person_name = item?.person_name ?? "";
    form.person_role = item?.person_role ?? "";
    form.rating = item?.rating ?? null;
    form.logo = null;
    form.status = item?.status ?? "published";
    form.published_at = item?.published_at ?? "";
    form.testimonial = item?.testimonial ?? "";
    form.status_checking =
        item?.status_checking === "inactive" || item?.status_checking === false
            ? false
            : true;

    logoPreview.value = item?.logo ?? item?.image ?? null;
    logoFileName.value = fileNameFromPath(logoPreview.value);
    isFormInitializing.value = false;

    if (logoInput.value) logoInput.value.value = "";
};

const resetForm = () => {
    form.clearErrors();
    form._method = "post";
    form.name = "";
    form.slug = "";
    form.industry = "";
    form.website_url = "";
    form.person_name = "";
    form.person_role = "";
    form.rating = null;
    form.logo = null;
    form.status = "published";
    form.published_at = "";
    form.testimonial = "";
    form.status_checking = true;
    logoPreview.value = null;
    logoFileName.value = "";
    if (logoInput.value) logoInput.value.value = "";
};

watch(
    () => props.client,
    (client) => {
        if (client) {
            fillForm(client);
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

const handleLogoChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    form.logo = file;
    logoFileName.value = file.name;
    readPreview(file, logoPreview);
};

const handleClickOutside = (event) => {
    if (
        ratingDropdownRef.value &&
        !ratingDropdownRef.value.contains(event.target)
    ) {
        isRatingDropdownOpen.value = false;
    }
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
    // checkbox -> active / inactive, empty rating -> "" (cleared on server)
    form.transform((data) => ({
        ...data,
        status_checking: data.status_checking ? "active" : "inactive",
        rating: data.rating ?? "",
    }));

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.reset("logo");
        },
    };

    if (isEditing.value) {
        form.post(route("clients.update", props.client.id), options);
        return;
    }

    form.post(route("clients.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- ── Row 1: Name | Industry | Website URL ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Name -->
                <div class="flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="client-form-name"
                            :value="t('clients.name_label')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <TextInput
                        id="client-form-name"
                        v-model="form.name"
                        type="text"
                        class="theme-form-input"
                        required
                        :placeholder="t('clients.placeholder_name')"
                    />
                    <InputError :message="form.errors.name" class="mt-1.5" />
                    <InputError :message="form.errors.slug" class="mt-1.5" />
                </div>

                <!-- Industry -->
                <div class="flex flex-col">
                    <InputLabel
                        for="client-form-industry"
                        :value="t('clients.industry')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="client-form-industry"
                        v-model="form.industry"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('clients.placeholder_industry')"
                    />
                    <InputError
                        :message="form.errors.industry"
                        class="mt-1.5"
                    />
                </div>

                <!-- Website URL -->
                <div class="flex flex-col">
                    <InputLabel
                        for="client-form-website"
                        :value="t('clients.website_url')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="client-form-website"
                        v-model="form.website_url"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('clients.placeholder_website_url')"
                    />
                    <InputError
                        :message="form.errors.website_url"
                        class="mt-1.5"
                    />
                </div>
            </div>

            <!-- ── Row 2: Person Name | Person Role | Rating ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Person Name -->
                <div class="flex flex-col">
                    <InputLabel
                        for="client-form-person-name"
                        :value="t('clients.person_name')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="client-form-person-name"
                        v-model="form.person_name"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('clients.placeholder_person_name')"
                    />
                    <InputError
                        :message="form.errors.person_name"
                        class="mt-1.5"
                    />
                </div>

                <!-- Person Role -->
                <div class="flex flex-col">
                    <InputLabel
                        for="client-form-person-role"
                        :value="t('clients.person_role')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="client-form-person-role"
                        v-model="form.person_role"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('clients.placeholder_person_role')"
                    />
                    <InputError
                        :message="form.errors.person_role"
                        class="mt-1.5"
                    />
                </div>

                <!-- Rating (dropdown style) -->
                <div ref="ratingDropdownRef" class="relative flex flex-col">
                    <InputLabel
                        for="client-form-rating"
                        :value="t('clients.rating')"
                        class="theme-form-label"
                    />
                    <div
                        class="theme-form-select"
                        :class="{
                            'theme-form-select-open': isRatingDropdownOpen,
                        }"
                        @click="isRatingDropdownOpen = !isRatingDropdownOpen"
                    >
                        <span
                            :class="
                                form.rating
                                    ? 'text-sm font-semibold tracking-wider text-amber-500'
                                    : 'theme-text-muted text-sm font-medium'
                            "
                        >
                            {{ ratingSummary }}
                        </span>
                        <svg
                            class="h-4 w-4 text-slate-400 transition-transform duration-200"
                            :class="{ 'rotate-180': isRatingDropdownOpen }"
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
                            v-if="isRatingDropdownOpen"
                            class="theme-dropdown absolute z-50 mt-1 w-full"
                        >
                            <ul class="py-2">
                                <li
                                    v-for="value in [5, 4, 3, 2, 1]"
                                    :key="value"
                                    class="theme-dropdown-option cursor-pointer"
                                    @click.stop="selectRating(value)"
                                >
                                    <span
                                        class="min-w-0 flex-1 truncate tracking-wider text-amber-500"
                                    >
                                        {{ starsText(value) }}
                                    </span>
                                    <span
                                        class="theme-text-muted shrink-0 text-xs"
                                    >
                                        {{ value }}/5
                                    </span>
                                </li>
                                <li
                                    class="theme-dropdown-option cursor-pointer"
                                    @click.stop="selectRating(null)"
                                >
                                    <span
                                        class="min-w-0 flex-1 truncate text-xs text-slate-400"
                                    >
                                        {{ t("clients.clear_rating") }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </transition>
                    <InputError :message="form.errors.rating" class="mt-1.5" />
                </div>
            </div>

            <!-- ── Row 3: Logo | Status ── -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <!-- Logo Upload -->
                <div class="flex flex-col">
                    <InputLabel
                        for="client-form-logo"
                        :value="t('clients.logo')"
                        class="theme-form-label"
                    />
                    <input
                        ref="logoInput"
                        type="file"
                        class="hidden"
                        accept="image/*"
                        @change="handleLogoChange"
                    />
                    <div
                        class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                    >
                        <div
                            class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-[2px] border border-slate-200 bg-slate-100 dark:border-slate-600 dark:bg-slate-700"
                        >
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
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
                        <button
                            type="button"
                            class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                            @click="logoInput?.click()"
                        >
                            {{ t("clients.select_logo") }}
                        </button>
                        <span
                            class="min-w-0 flex-1 truncate text-xs"
                            :class="
                                logoFileName
                                    ? 'font-medium text-slate-700 dark:text-slate-200'
                                    : 'text-slate-400 dark:text-slate-500'
                            "
                        >
                            {{ logoFileName || t("clients.logo_hint") }}
                        </span>
                    </div>
                    <InputError :message="form.errors.logo" class="mt-1" />
                </div>

                <!-- Status (dropdown style) -->
                <div ref="statusDropdownRef" class="relative flex flex-col">
                    <InputLabel
                        for="client-form-status"
                        :value="t('clients.status')"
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
                                for="client-form-published-at"
                                :value="t('contents.published_at')"
                                class="theme-form-label"
                            />
                            <span class="theme-form-label text-red-500">*</span>
                        </div>
                        <input
                            id="client-form-published-at"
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

            <!-- ── Row 4: Testimonial (full width) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="client-form-testimonial"
                    :value="t('clients.testimonial')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="client-form-testimonial"
                    v-model="form.testimonial"
                    :placeholder="t('clients.placeholder_testimonial')"
                    min-height="10rem"
                />
                <InputError
                    :message="form.errors.testimonial"
                    class="mt-1.5"
                />
            </div>

            <!-- ── Actions ── -->
            <div
                class="flex flex-wrap items-center justify-center gap-2.5 border-slate-200 pt-3.5 dark:border-slate-700"
            >
                <Link
                    :href="route('clients.index')"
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
                            ? t("clients.update_button")
                            : t("clients.create_button")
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

/* ── File field 3px border-radius ── */
.theme-file-field {
    border-radius: 3px !important;
}

:deep(.rounded),
:deep(.rounded-lg),
:deep(.rounded-xl) {
    border-radius: 3px !important;
}
</style>
