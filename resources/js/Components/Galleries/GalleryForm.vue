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
const currentFiles = computed(() => {
    if (props.gallery?.files?.length) return props.gallery.files;
    if (props.gallery?.file) {
        return [{
            id: props.gallery.file,
            url: props.gallery.file,
            type: props.gallery.type,
            file_name: props.gallery.title,
        }];
    }
    if (props.gallery?.preview) {
        return [{ id: props.gallery.preview, url: props.gallery.preview, type: "image", file_name: "" }];
    }

    return [];
});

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

const totalSize = computed(() =>
    formatSize(selected.value.reduce((sum, item) => sum + item.file.size, 0)),
);

const syncFiles = () => {
    form.files = selected.value.map((item) => item.file);
};

const clearSelected = () => {
    selected.value.forEach((item) => URL.revokeObjectURL(item.url));
    selected.value = [];
    syncFiles();
};

const addFiles = (list) => {
    let incoming = Array.from(list ?? []).filter(
        (f) => f.type.startsWith("image/") || f.type.startsWith("video/"),
    );
    if (!incoming.length) return;

    if (isEditing.value) {
        clearSelected();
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
    event.target.value = "";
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

        if (isEditing.value && !data.files.length) {
            delete out.files;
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
        <form class="theme-form-body space-y-4" @submit.prevent="submit">
            <!-- ═════════ SECTION 1: Details ═════════ -->
            <section class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800/60">
                <h3 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <span class="h-3.5 w-1 rounded-full bg-indigo-500"></span>
                    {{ t("galleries.section_details") }}
                </h3>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                    <div class="flex flex-col md:col-span-6 lg:col-span-3">
                        <InputLabel for="gallery-form-title" :value="t('galleries.title')" class="theme-form-label" />
                        <input
                            id="gallery-form-title"
                            v-model="form.title"
                            type="text"
                            maxlength="255"
                            class="theme-form-input"
                            :placeholder="t('galleries.title_placeholder')"
                        />
                        <InputError :message="form.errors.title" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-6 lg:col-span-3">
                        <InputLabel for="gallery-form-album" :value="t('galleries.album')" class="theme-form-label" />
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

                    <div class="flex flex-col md:col-span-4 lg:col-span-2">
                        <InputLabel for="gallery-form-status" :value="t('galleries.status')" class="theme-form-label" />
                        <select id="gallery-form-status" v-model="form.status_checking" class="theme-form-input">
                            <option value="active">{{ t("galleries.status_active") }}</option>
                            <option value="inactive">{{ t("galleries.status_inactive") }}</option>
                        </select>
                        <InputError :message="form.errors.status_checking" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-8 lg:col-span-4">
                        <InputLabel for="gallery-form-youtube" :value="t('galleries.youtube_url')" class="theme-form-label" />
                        <input
                            id="gallery-form-youtube"
                            v-model="form.youtube_url"
                            type="url"
                            class="theme-form-input"
                            :placeholder="t('galleries.youtube_placeholder')"
                        />
                        <InputError :message="form.errors.youtube_url" class="mt-1.5" />
                    </div>
                </div>
            </section>

            <!-- ═════════ SECTION 2: Upload ═════════ -->
            <section class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800/60">
                <h3 class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    <span class="h-3.5 w-1 rounded-full bg-indigo-500"></span>
                    {{ t("galleries.section_upload") }}
                </h3>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    <!-- Files drop zone -->
                    <div class="flex flex-col md:col-span-8">
                        <InputLabel
                            for="gallery-form-files"
                            :value="isEditing ? t('galleries.replace_file') : t('galleries.files')"
                            class="theme-form-label"
                        />

                        <input
                            id="gallery-form-files"
                            ref="fileInput"
                            type="file"
                            class="hidden"
                            accept="image/*,video/*"
                            multiple
                            @change="onFileChange"
                        />

                        <div
                            role="button"
                            tabindex="0"
                            class="flex min-h-[132px] cursor-pointer flex-col items-center justify-center gap-1.5 rounded-lg border-2 border-dashed px-3 py-6 text-center transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
                            :class="
                                isDragging
                                    ? 'border-indigo-400 bg-indigo-50 dark:border-indigo-500 dark:bg-indigo-950/30'
                                    : 'border-slate-300 bg-slate-50 hover:border-indigo-300 hover:bg-indigo-50/40 dark:border-slate-700 dark:bg-slate-900/40 dark:hover:border-slate-600'
                            "
                            @click="fileInput?.click()"
                            @keydown.enter.prevent="fileInput?.click()"
                            @keydown.space.prevent="fileInput?.click()"
                            @dragover.prevent="isDragging = true"
                            @dragleave.prevent="isDragging = false"
                            @drop.prevent="onDrop"
                        >
                            <svg class="h-7 w-7 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" aria-hidden="true">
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
                                <div class="h-full bg-indigo-500 transition-all" :style="{ width: form.progress.percentage + '%' }"></div>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ t("galleries.uploading") }} {{ form.progress.percentage }}%
                            </p>
                        </div>
                    </div>

                    <!-- Thumbnail -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="gallery-form-thumbnail" :value="t('galleries.thumbnail')" class="theme-form-label" />
                        <input
                            id="gallery-form-thumbnail"
                            ref="thumbInput"
                            type="file"
                            class="hidden"
                            accept="image/*"
                            @change="onThumbChange"
                        />
                        <div
                            class="theme-file-field flex min-h-[132px] flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-4 text-center transition-colors hover:border-indigo-300 dark:border-slate-700 dark:bg-slate-900/40 dark:hover:border-slate-600"
                        >
                            <button
                                type="button"
                                class="theme-btn-secondary !h-7 !min-w-0 !rounded-[3px] !px-3 !text-[11px] font-medium"
                                @click="thumbInput?.click()"
                            >
                                {{ t("galleries.select_thumbnail") }}
                            </button>
                            <span
                                class="w-full truncate text-xs"
                                :class="thumbName ? 'font-medium text-slate-700 dark:text-slate-200' : 'text-slate-400 dark:text-slate-500'"
                            >
                                {{ thumbName || t("galleries.thumbnail_hint") }}
                            </span>
                        </div>
                        <InputError :message="form.errors.thumbnail" class="mt-1" />
                    </div>
                </div>

                <!-- Current file (edit mode, nothing new selected) -->
                <div
                    v-if="isEditing && !selected.length && currentFiles.length"
                    class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
                >
                    <div
                        v-for="file in currentFiles"
                        :key="file.id ?? file.url"
                        class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800"
                    >
                        <div class="relative aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-slate-900">
                            <video
                                v-if="file.type === 'video'"
                                :src="file.url"
                                class="h-full w-full object-cover"
                                muted
                                preload="metadata"
                            ></video>
                            <img
                                v-else
                                :src="file.url"
                                :alt="file.file_name || gallery.title"
                                class="h-full w-full object-cover"
                            />
                            <span
                                v-if="file.type === 'video'"
                                class="absolute bottom-1 left-1 rounded-[3px] bg-black/70 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                            >
                                {{ t("galleries.type_video") }}
                            </span>
                        </div>
                        <p class="truncate px-2.5 py-2 text-[11px] font-medium text-slate-700 dark:text-slate-200">
                            {{ file.file_name || t("galleries.current_file") }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- ═════════ SECTION 3: Selected files (separate) ═════════ -->
            <section
                v-if="selected.length"
                class="rounded-lg border border-indigo-200 bg-indigo-50/40 p-4 dark:border-indigo-900/60 dark:bg-indigo-950/20"
            >
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        <span class="h-3.5 w-1 rounded-full bg-indigo-500"></span>
                        {{ t("galleries.section_selected") }}
                        <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-semibold normal-case tracking-normal text-white">
                            {{ selected.length }}
                        </span>
                        <span class="text-[11px] font-medium normal-case tracking-normal text-slate-400">
                            · {{ totalSize }}
                        </span>
                    </h3>
                    <button
                        v-if="!isEditing"
                        type="button"
                        class="rounded px-2 py-1 text-[11px] font-medium text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-rose-950/40"
                        @click="clearSelected"
                    >
                        {{ t("galleries.clear_all") }}
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                    <div
                        v-for="(item, index) in selected"
                        :key="item.url"
                        class="group relative overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition hover:shadow-md dark:border-slate-700 dark:bg-slate-800"
                    >
                        <div class="relative aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-slate-900">
                            <video v-if="item.isVideo" :src="item.url" class="h-full w-full object-cover" muted preload="metadata"></video>
                            <img
                                v-else
                                :src="item.url"
                                :alt="item.file.name"
                                class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                            />

                            <!-- index badge -->
                            <span class="absolute left-1.5 top-1.5 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-black/60 px-1 text-[10px] font-semibold text-white">
                                {{ index + 1 }}
                            </span>

                            <!-- video badge -->
                            <span
                                v-if="item.isVideo"
                                class="absolute bottom-1.5 left-1.5 rounded-[3px] bg-black/70 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                            >
                                {{ t("galleries.type_video") }}
                            </span>

                            <!-- remove button -->
                            <button
                                type="button"
                                class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/90 text-slate-600 shadow transition hover:bg-rose-600 hover:text-white"
                                :aria-label="t('galleries.remove_file', { name: item.file.name })"
                                @click="removeSelected(index)"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>

                        <div class="px-2.5 py-2">
                            <p class="truncate text-[11px] font-medium text-slate-700 dark:text-slate-200" :title="item.file.name">
                                {{ item.file.name }}
                            </p>
                            <p class="text-[10px] text-slate-400">{{ formatSize(item.file.size) }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ═════════ Actions ═════════ -->
            <div class="flex flex-wrap items-center justify-center gap-2.5 border-slate-200 pt-4 dark:border-slate-700">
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
    margin-bottom: 0.25rem !important;
    font-size: 0.75rem !important;
}
</style>