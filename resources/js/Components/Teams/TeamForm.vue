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
    team: {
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
    designation: "",
    department: "",
    photo: null,
    email: "",
    experience_years: "",
    linkedin_url: "",
    skills: [],
    status: "published",
    published_at: "",
    bio: "",
    status_checking: true, // checkbox -> "active" / "inactive" on submit
});

const photoPreview = ref(null);
const photoInput = ref(null);
const photoFileName = ref("");

const isSkillsDropdownOpen = ref(false);
const skillsDropdownRef = ref(null);
const newSkill = ref("");

const isStatusDropdownOpen = ref(false);
const statusDropdownRef = ref(null);

const isEditing = computed(() => !!props.team);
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

/* ── Skills ── */
const skillsSummary = computed(() =>
    form.skills.length
        ? `${form.skills.length} ${t("teams.skills_count")}`
        : t("teams.select_skills"),
);

const addSkill = () => {
    const value = newSkill.value.trim();
    if (!value) return;
    if (!form.skills.includes(value)) {
        form.skills.push(value);
    }
    newSkill.value = "";
};

const removeSkill = (index) => {
    form.skills.splice(index, 1);
};

/* ── Status ── */
const statusOptions = computed(() => [
    {
        value: "published",
        label: t("teams.status_published"),
        dot: "bg-emerald-500",
    },
    {
        value: "scheduled",
        label: t("teams.status_scheduled"),
        dot: "bg-amber-500",
    },
    {
        value: "draft",
        label: t("teams.status_draft"),
        dot: "bg-slate-400",
    },
]);

const statusSummary = computed(
    () =>
        statusOptions.value.find((option) => option.value === form.status)
            ?.label ?? t("teams.status_draft"),
);

const selectStatus = (value) => {
    if (value === "scheduled" && form.status !== "scheduled") {
        form.published_at = "";
    }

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
    form.designation = item?.designation ?? "";
    form.department = item?.department ?? "";
    form.photo = null;
    form.email = item?.email ?? "";
    form.experience_years = item?.experience_years ?? "";
    form.linkedin_url = item?.linkedin_url ?? "";
    form.skills = Array.isArray(item?.skills) ? [...item.skills] : [];
    form.status = item?.status ?? "published";
    form.published_at = item?.published_at ?? "";
    form.bio = item?.bio ?? "";
    form.status_checking =
        item?.status_checking === "inactive" || item?.status_checking === false
            ? false
            : true;

    photoPreview.value = item?.photo ?? item?.image ?? null;
    photoFileName.value = fileNameFromPath(photoPreview.value);
    isFormInitializing.value = false;

    if (photoInput.value) photoInput.value.value = "";
};

const resetForm = () => {
    form.clearErrors();
    form._method = "post";
    form.name = "";
    form.slug = "";
    form.designation = "";
    form.department = "";
    form.photo = null;
    form.email = "";
    form.experience_years = "";
    form.linkedin_url = "";
    form.skills = [];
    form.status = "published";
    form.published_at = "";
    form.bio = "";
    form.status_checking = true;
    photoPreview.value = null;
    photoFileName.value = "";
    newSkill.value = "";
    if (photoInput.value) photoInput.value.value = "";
};

watch(
    () => props.team,
    (team) => {
        if (team) {
            fillForm(team);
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

const handlePhotoChange = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    form.photo = file;
    photoFileName.value = file.name;
    readPreview(file, photoPreview);
};

const handleClickOutside = (event) => {
    if (
        skillsDropdownRef.value &&
        !skillsDropdownRef.value.contains(event.target)
    ) {
        isSkillsDropdownOpen.value = false;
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
    // remove empty skills, checkbox -> active / inactive
    form.transform((data) => ({
        ...data,
        skills: data.skills.filter((x) => x && x.trim()),
        status_checking: data.status_checking ? "active" : "inactive",
    }));

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.reset("photo");
        },
    };

    if (isEditing.value) {
        form.post(route("teams.update", props.team.id), options);
        return;
    }

    form.post(route("teams.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- ── Row 1: Name | Designation | Department ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Name -->
                <div class="flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="team-form-name"
                            :value="t('teams.name_label')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <TextInput
                        id="team-form-name"
                        v-model="form.name"
                        type="text"
                        class="theme-form-input"
                        required
                        :placeholder="t('teams.placeholder_name')"
                    />
                    <InputError :message="form.errors.name" class="mt-1.5" />
                    <InputError :message="form.errors.slug" class="mt-1.5" />
                </div>

                <!-- Designation -->
                <div class="flex flex-col">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="team-form-designation"
                            :value="t('teams.designation')"
                            class="theme-form-label"
                        />
                        <span class="theme-form-label text-red-500">*</span>
                    </div>
                    <TextInput
                        id="team-form-designation"
                        v-model="form.designation"
                        type="text"
                        class="theme-form-input"
                        required
                        :placeholder="t('teams.placeholder_designation')"
                    />
                    <InputError
                        :message="form.errors.designation"
                        class="mt-1.5"
                    />
                </div>

                <!-- Department -->
                <div class="flex flex-col">
                    <InputLabel
                        for="team-form-department"
                        :value="t('teams.department')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="team-form-department"
                        v-model="form.department"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('teams.placeholder_department')"
                    />
                    <InputError
                        :message="form.errors.department"
                        class="mt-1.5"
                    />
                </div>
            </div>

            <!-- ── Row 2: Photo | Email | Experience ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- Photo Upload -->
                <div class="flex flex-col">
                    <InputLabel
                        for="team-form-photo"
                        :value="t('teams.photo')"
                        class="theme-form-label"
                    />
                    <input
                        ref="photoInput"
                        type="file"
                        class="hidden"
                        accept="image/*"
                        @change="handlePhotoChange"
                    />
                    <div
                        class="theme-file-field flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px] transition-colors hover:border-slate-300 dark:hover:border-slate-600"
                    >
                        <div
                            class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-[2px] border border-slate-200 bg-slate-100 dark:border-slate-600 dark:bg-slate-700"
                        >
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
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
                            @click="photoInput?.click()"
                        >
                            {{ t("teams.select_photo") }}
                        </button>
                        <span
                            class="min-w-0 flex-1 truncate text-xs"
                            :class="
                                photoFileName
                                    ? 'font-medium text-slate-700 dark:text-slate-200'
                                    : 'text-slate-400 dark:text-slate-500'
                            "
                        >
                            {{ photoFileName || t("teams.photo_hint") }}
                        </span>
                    </div>
                    <InputError :message="form.errors.photo" class="mt-1" />
                </div>

                <!-- Email -->
                <div class="flex flex-col">
                    <InputLabel
                        for="team-form-email"
                        :value="t('teams.email')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="team-form-email"
                        v-model="form.email"
                        type="email"
                        class="theme-form-input"
                        :placeholder="t('teams.placeholder_email')"
                    />
                    <InputError :message="form.errors.email" class="mt-1.5" />
                </div>

                <!-- Experience Years -->
                <div class="flex flex-col">
                    <InputLabel
                        for="team-form-experience"
                        :value="t('teams.experience_years')"
                        class="theme-form-label"
                    />
                    <input
                        id="team-form-experience"
                        v-model="form.experience_years"
                        type="number"
                        min="0"
                        max="60"
                        class="theme-form-input"
                        :placeholder="t('teams.placeholder_experience_years')"
                    />
                    <InputError
                        :message="form.errors.experience_years"
                        class="mt-1.5"
                    />
                </div>
            </div>

            <!-- ── Row 3: LinkedIn | Skills | Status ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- LinkedIn -->
                <div class="flex flex-col">
                    <InputLabel
                        for="team-form-linkedin"
                        :value="t('teams.linkedin_url')"
                        class="theme-form-label"
                    />
                    <TextInput
                        id="team-form-linkedin"
                        v-model="form.linkedin_url"
                        type="text"
                        class="theme-form-input"
                        :placeholder="t('teams.placeholder_linkedin_url')"
                    />
                    <InputError
                        :message="form.errors.linkedin_url"
                        class="mt-1.5"
                    />
                </div>

                <!-- Skills (dropdown style) -->
                <div ref="skillsDropdownRef" class="relative flex flex-col">
                    <InputLabel
                        for="team-form-skills"
                        :value="t('teams.skills')"
                        class="theme-form-label"
                    />
                    <div
                        class="theme-form-select"
                        :class="{
                            'theme-form-select-open': isSkillsDropdownOpen,
                        }"
                        @click="isSkillsDropdownOpen = !isSkillsDropdownOpen"
                    >
                        <span
                            :class="
                                form.skills.length
                                    ? 'theme-heading text-sm font-semibold'
                                    : 'theme-text-muted text-sm font-medium'
                            "
                        >
                            {{ skillsSummary }}
                        </span>
                        <svg
                            class="h-4 w-4 text-slate-400 transition-transform duration-200"
                            :class="{ 'rotate-180': isSkillsDropdownOpen }"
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
                            v-if="isSkillsDropdownOpen"
                            class="theme-dropdown absolute z-50 mt-1 w-full"
                        >
                            <div class="theme-dropdown-search">
                                <input
                                    v-model="newSkill"
                                    type="text"
                                    class="theme-form-input py-2.5 text-sm"
                                    :placeholder="t('teams.add_skill')"
                                    @keydown.enter.prevent="addSkill"
                                    @click.stop
                                />
                            </div>
                            <ul class="max-h-48 overflow-y-auto py-2">
                                <li
                                    v-for="(skill, index) in form.skills"
                                    :key="index"
                                    class="theme-dropdown-option"
                                >
                                    <span class="min-w-0 flex-1 truncate">
                                        {{ skill }}
                                    </span>
                                    <button
                                        type="button"
                                        class="shrink-0 text-xs text-slate-400 hover:text-red-500"
                                        @click.stop="removeSkill(index)"
                                    >
                                        ✕
                                    </button>
                                </li>
                                <li
                                    v-if="form.skills.length === 0"
                                    class="px-5 py-6 text-center text-xs text-slate-400"
                                >
                                    {{ t("teams.no_skills") }}
                                </li>
                            </ul>
                        </div>
                    </transition>
                    <InputError :message="form.errors.skills" class="mt-1.5" />
                </div>

                <!-- Status (dropdown style) -->
                <div ref="statusDropdownRef" class="relative flex flex-col">
                    <InputLabel
                        for="team-form-status"
                        :value="t('teams.status')"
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
                                for="team-form-published-at"
                                :value="t('teams.published_at')"
                                class="theme-form-label"
                            />
                            <span class="theme-form-label text-red-500">*</span>
                        </div>
                        <input
                            id="team-form-published-at"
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

            <!-- ── Row 4: Bio (full width) ── -->
            <div class="flex flex-col">
                <InputLabel
                    for="team-form-bio"
                    :value="t('teams.bio')"
                    class="theme-form-label"
                />
                <RichTextEditor
                    id="team-form-bio"
                    v-model="form.bio"
                    :placeholder="t('teams.placeholder_bio')"
                    min-height="10rem"
                />
                <InputError :message="form.errors.bio" class="mt-1.5" />
            </div>
            <!-- ── Actions ── -->
            <div
                class="flex flex-wrap items-center justify-center gap-2.5 border-t border-slate-200 pt-3.5 dark:border-slate-700"
            >
                <Link
                    :href="route('teams.index')"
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
                            ? t("teams.update_button")
                            : t("teams.create_button")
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
