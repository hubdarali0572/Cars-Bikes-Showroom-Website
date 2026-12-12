<script setup>
import { ref, computed, watch, onUnmounted } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    gallery: { type: Object, default: null },
    albums: { type: Array, default: () => [] },
});

const { t } = useI18n();

const form = useForm({
    _method: "post",
    title: "",
    album: "",
    youtube_url: "",
    caption: "",
    status_checking: "active",
    files: [],
    thumbnail: null,
});

const isEditing = computed(() => !!props.gallery);

const fileInput = ref(null);
const thumbInput = ref(null);
const thumbName = ref("");
const selected = ref([]); // [{ file, url, isVideo }]
const isDragging = ref(false);

const fileErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => key === "file" || key === "files" || key.startsWith("files."))
        .map(([, message]) => message),
);

const formatSize = (bytes) => {
    if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const syncFiles = () => {
    form.files = selected.value.map((item) => item.file);
};

const clearSelected = () => {
    selected.value.forEach((item) => URL.revokeObjectURL(item.url));
    selected.value = [];
    syncFiles();
};

// Files are appended, so the user can keep adding images and videos
// (create mode). In edit mode a record has one file, so it is replaced.
const addFiles = (list) => {
    let incoming = Array.from(list ?? []).filter(
        (f) => f.type.startsWith("image/") || f.type.startsWith("video/"),
    );
    if (!incoming.length) return;

    if (isEditing.value) {
        clearSelected();
        incoming = incoming.slice(0, 1);
    }

    incoming.forEach((file) => {
        const duplicate = selected.value.some(
            (s) =>
                s.file.name === file.name &&
                s.file.size === file.size &&
                s.file.lastModified === file.lastModified,
        );
        if (!duplicate) {
            selected.value.push({
                file,
                url: URL.createObjectURL(file),
                isVideo: file.type.startsWith("video/"),
            });
        }
    });
    syncFiles();
};

const onFileChange = (event) => {
    addFiles(event.target.files);
    event.target.value = ""; // allows picking the same file again
};

const onDrop = (event) => {
    isDragging.value = false;
    addFiles(event.dataTransfer?.files);
};

const removeSelected = (index) => {
    const [removed] = selected.value.splice(index, 1);
    if (removed) URL.revokeObjectURL(removed.url);
    syncFiles();
};

const onThumbChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    form.thumbnail = file;
    thumbName.value = file ? file.name : "";
};

const fillForm = (item) => {
    form.clearErrors();
    form._method = "put";
    form.title = item?.title ?? "";
    form.album = item?.album ?? "";
    form.youtube_url = item?.youtube_url ?? "";
    form.caption = item?.caption ?? "";
    form.status_checking = item?.status_checking ?? "active";
    form.thumbnail = null;
    thumbName.value = "";
    clearSelected();
};

const resetForm = () => {
    form.clearErrors();
    form._method = "post";
    form.title = "";
    form.album = "";
    form.youtube_url = "";
    form.caption = "";
    form.status_checking = "active";
    form.thumbnail = null;
    thumbName.value = "";
    clearSelected();
};

watch(
    () => props.gallery,
    (item) => (item ? fillForm(item) : resetForm()),
    { immediate: true },
);

onUnmounted(() => clearSelected());

const submit = () => {
    form.transform((data) => {
        const out = { ...data };

        if (isEditing.value) {
            delete out.files;
            if (data.files[0]) out.file = data.files[0];
        }
        if (!out.thumbnail) delete out.thumbnail;

        return out;
    });

    const options = { forceFormData: true, preserveScroll: true };

    if (isEditing.value) {
        form.post(route("galleries.update", props.gallery.id), options);
        return;
    }

    form.post(route("galleries.store"), options);
};
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-3" @submit.prevent="submit">
            <!-- ── Row 1: Title (3) | Album (3) | Status (3) | YouTube (3) ── -->
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="flex flex-col md:col-span-3">
                    <InputLabel
                        for="gallery-form-title"
                        :value="t('galleries.title_label')"
                        class="theme-form-label"
                    />
                    <input
                        id="gallery-form-title"
                        v-model="form.title"
                        type="text"
                        maxlength="255"
                        class="theme-form-input"
                        :placeholder="t('galleries.placeholder_title')"
                    />
                    <InputError :message="form.errors.title" class="mt-1.5" />
                </div>

                <div class="flex flex-col md:col-span-3">
                    <InputLabel
                        for="gallery-form-album"
                        :value="t('galleries.album')"
                        class="theme-form-label"
                    />
                    <input
                        id="gallery-form-album"
                        v-model="form.album"
                        type="text"
                        list="gallery-album-list"
                        maxlength="255"
                        class="theme-form-input"
                        :placeholder="t('galleries.album_placeholder')"
                    />
                    <datalist id="gallery-album-list">
                        <option v-for="album in albums" :key="album" :value="album" />
                    </datalist>
                    <InputError :message="form.errors.album" class="mt-1.5" />
                </div>

                <div class="flex flex-col md:col-span-3">
                    <InputLabel
                        for="gallery-form-status"
                        :value="t('galleries.status')"
                        class="theme-form-label"
                    />
                    <select
                        id="gallery-form-status"
                        v-model="form.status_checking"
                        class="theme-form-input"
                    >
                        <option value="active">{{ t("galleries.status_active") }}</option>
                        <option value="inactive">{{ t("galleries.status_inactive") }}</option>
                    </select>
                    <InputError :message="form.errors.status_checking" class="mt-1.5" />
                </div>

                <div class="flex flex-col md:col-span-3">
                    <InputLabel
                        for="gallery-form-youtube"
                        :value="t('galleries.youtube_url')"
                        class="theme-form-label"
                    />
                    <input
                        id="gallery-form-youtube"
                        v-model="form.youtube_url"
                        type="url"
                        maxlength="255"
                        class="theme-form-input"
                        placeholder="https://www.youtube.com/watch?v=..."
                    />
                    <InputError :message="form.errors.youtube_url" class="mt-1.5" />
                </div>
            </div>

            <!-- ── Row 2: Files (8) | Thumbnail (4) ── -->
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="flex flex-col md:col-span-8">
                    <div class="flex items-center gap-1">
                        <InputLabel
                            for="gallery-form-files"
                            :value="isEditing ? t('galleries.replace_file') : t('galleries.files')"
                            class="theme-form-label"
                        />
                    </div>

                    <input
                        id="gallery-form-files"
                        ref="fileInput"
                        type="file"
                        class="hidden"
                        accept="image/*,video/*"
                        :multiple="!isEditing"
                        @change="onFileChange"
                    />

                    <!-- Drop zone -->
                    <div
                        role="button"
                        tabindex="0"
                        class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-[3px] border border-dashed px-3 py-5 text-center transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
                        :class="
                            isDragging
                                ? 'border-indigo-400 bg-indigo-50 dark:border-indigo-500 dark:bg-indigo-950/30'
                                : 'border-slate-300 bg-white hover:border-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600'
                        "
                        @click="fileInput?.click()"
                        @keydown.enter.prevent="fileInput?.click()"
                        @keydown.space.prevent="fileInput?.click()"
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="onDrop"
                    >
                        <svg class="h-6 w-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {{ selected.length && !isEditing ? t("galleries.add_more") : t("galleries.select_files") }}
                        </p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">
                            {{ t("galleries.drop_hint") }}
                        </p>
                    </div>
                    <InputError v-for="(message, i) in fileErrors" :key="i" :message="message" class="mt-1.5" />

                    <!-- Upload progress -->
                    <div v-if="form.progress" class="mt-2">
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                            <div
                                class="h-full bg-indigo-500 transition-all"
                                :style="{ width: form.progress.percentage + '%' }"
                            ></div>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ t("galleries.uploading") }} {{ form.progress.percentage }}%
                        </p>
                    </div>

                    <!-- Current file (edit mode, nothing new selected) -->
                    <div
                        v-if="isEditing && !selected.length && (gallery.preview || gallery.file)"
                        class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/50"
                    >
                        <p class="mb-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {{ t("galleries.current_file") }}
                        </p>
                        <div class="relative h-32 w-48 overflow-hidden rounded-md border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800">
                            <img
                                v-if="gallery.preview"
                                :src="gallery.preview"
                                :alt="gallery.title"
                                class="h-full w-full object-cover"
                            />
                            <video
                                v-else-if="gallery.type === 'video' && gallery.file"
                                :src="gallery.file"
                                class="h-full w-full object-cover"
                                muted
                                preload="metadata"
                            ></video>
                            <span
                                v-if="gallery.type === 'video'"
                                class="absolute bottom-1 left-1 rounded-[3px] bg-black/70 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                            >
                                {{ t("galleries.type_video") }}
                            </span>
                        </div>
                    </div>

                    <!-- Selected files preview -->
                    <div
                        v-if="selected.length"
                        class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900/50"
                    >
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                {{ selected.length }} {{ t("galleries.files_selected") }}
                            </p>
                            <button
                                v-if="!isEditing"
                                type="button"
                                class="text-[11px] font-medium text-slate-500 hover:text-rose-600 dark:text-slate-400"
                                @click="clearSelected"
                            >
                                {{ t("galleries.clear_all") }}
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div
                                v-for="(item, index) in selected"
                                :key="item.url"
                                class="group relative overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
                            >
                                <div class="relative">
                                    <video
                                        v-if="item.isVideo"
                                        :src="item.url"
                                        class="h-28 w-full object-cover"
                                        muted
                                        preload="metadata"
                                    ></video>
                                    <img
                                        v-else
                                        :src="item.url"
                                        :alt="item.file.name"
                                        class="h-28 w-full object-cover transition duration-200 group-hover:scale-105"
                                    />
                                    <span
                                        v-if="item.isVideo"
                                        class="absolute bottom-1 left-1 rounded-[3px] bg-black/70 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                    >
                                        {{ t("galleries.type_video") }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2 px-2.5 py-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-[11px] font-medium text-slate-600 dark:text-slate-300" :title="item.file.name">
                                            {{ item.file.name }}
                                        </p>
                                        <p class="text-[10px] text-slate-400">{{ formatSize(item.file.size) }}</p>
                                    </div>
                                    <button
                                        type="button"
                                        class="shrink-0 rounded p-1 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40"
                                        :aria-label="t('galleries.remove_file', { name: item.file.name })"
                                        @click="removeSelected(index)"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Thumbnail (for videos) -->
                <div class="flex flex-col md:col-span-4">
                    <InputLabel
                        for="gallery-form-thumbnail"
                        :value="t('galleries.thumbnail')"
                        class="theme-form-label"
                    />
                    <input
                        id="gallery-form-thumbnail"
                        ref="thumbInput"
                        type="file"
                        class="hidden"
                        accept="image/*"
                        @change="onThumbChange"
                    />
                    <div
                        class="theme-file-field flex h-[38px] items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 transition-colors hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-slate-600"
                    >
                        <button
                            type="button"
                            class="theme-btn-secondary !h-6 !min-w-0 shrink-0 !rounded-[3px] !px-2.5 !text-[11px] font-medium"
                            @click="thumbInput?.click()"
                        >
                            {{ t("galleries.select_thumbnail") }}
                        </button>
                        <span
                            class="min-w-0 flex-1 truncate text-xs"
                            :class="
                                thumbName
                                    ? 'font-medium text-slate-700 dark:text-slate-200'
                                    : 'text-slate-400 dark:text-slate-500'
                            "
                        >
                            {{ thumbName || t("galleries.thumbnail_hint") }}
                        </span>
                    </div>
                    <InputError :message="form.errors.thumbnail" class="mt-1" />
                </div>
            </div>

            <!-- ── Row 3: Caption (12) ── -->
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="flex flex-col md:col-span-12">
                    <InputLabel
                        for="gallery-form-caption"
                        :value="t('galleries.caption')"
                        class="theme-form-label"
                    />
                    <textarea
                        id="gallery-form-caption"
                        v-model="form.caption"
                        rows="3"
                        class="theme-form-input resize-y"
                        :placeholder="t('galleries.caption_placeholder')"
                    />
                    <InputError :message="form.errors.caption" class="mt-1.5" />
                </div>
            </div>

            <!-- ── Actions ── -->
            <div
                class="flex flex-wrap items-center justify-center gap-2.5 border-t border-slate-200 pt-3.5 dark:border-slate-700"
            >
                <Link
                    :href="route('galleries.index')"
                    class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-4 !text-xs"
                >
                    {{ t("common.cancel") }}
                </Link>
                <PrimaryButton
                    :disabled="form.processing"
                    class="!h-8 !min-w-0 !rounded-[3px] !px-5 !text-xs"
                >
                    {{ isEditing ? t("galleries.update_button") : t("galleries.create_button") }}
                </PrimaryButton>
            </div>
        </form>
    </div>
</template>

<style scoped>
:deep(.theme-form-body) {
    padding: 1.125rem 1.25rem !important;
}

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

:deep(.theme-form-label) {
    margin-bottom: 0.2rem !important;
    font-size: 0.75rem !important;
}

.theme-file-field {
    border-radius: 3px !important;
}

:deep(.rounded),
:deep(.rounded-lg),
:deep(.rounded-xl) {
    border-radius: 3px !important;
}
</style>