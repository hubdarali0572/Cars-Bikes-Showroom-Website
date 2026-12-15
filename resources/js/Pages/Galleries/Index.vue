<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import GalleryViewModal from "@/Components/Galleries/GalleryViewModal.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    items: Object,
    albums: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ title: "", album: "", type: "", status: "" }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

/* ── Filters ── */
const filterForm = ref({
    title: props.filters?.title ?? "",
    album: props.filters?.album ?? "",
    type: props.filters?.type ?? "",
    status: props.filters?.status ?? "",
});

const hasActiveFilters = computed(() =>
    !!(
        filterForm.value.title ||
        filterForm.value.album ||
        filterForm.value.type ||
        filterForm.value.status
    ),
);

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const run = () => {
        router.get(
            route("galleries.index"),
            {
                title: filterForm.value.title || undefined,
                album: filterForm.value.album || undefined,
                type: filterForm.value.type || undefined,
                status: filterForm.value.status || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    if (immediate) run();
    else filterTimeout = setTimeout(run, 350);
};

const resetFilters = () => {
    filterForm.value = { title: "", album: "", type: "", status: "" };
    applyFilters(true);
};

watch(
    () => props.filters,
    (val) => {
        if (val) {
            filterForm.value.title = val.title ?? "";
            filterForm.value.album = val.album ?? "";
            filterForm.value.type = val.type ?? "";
            filterForm.value.status = val.status ?? "";
        }
    },
    { deep: true },
);

/* ── Permissions ── */
const canCreate = computed(() => can("create gallery"));
const canEdit = computed(() => can("edit gallery"));
const canDelete = computed(() => can("delete gallery"));

/* ── Status / type styling ── */
const isActive = (status) => (status ?? "active") === "active";

const statusClass = (status) =>
    isActive(status)
        ? "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
        : "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";

const statusDotClass = (status) =>
    isActive(status) ? "bg-emerald-500" : "bg-rose-500";

const typeClass = (type) =>
    type === "video"
        ? "bg-violet-50 text-violet-700 dark:bg-violet-950/50 dark:text-violet-300"
        : "bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300";

/* ── Modals ── */
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

const openViewModal = (item) => {
    viewTarget.value = item;
    isViewModalOpen.value = true;
};

const closeViewModal = () => {
    isViewModalOpen.value = false;
    setTimeout(() => {
        viewTarget.value = null;
    }, 300);
};

const openDeleteModal = (item) => {
    deleteTarget.value = item;
    isDeleteModalOpen.value = true;
};

const closeDeleteModal = () => {
    isDeleteModalOpen.value = false;
    setTimeout(() => {
        deleteTarget.value = null;
    }, 300);
};

const confirmDelete = () => {
    if (deleteTarget.value) {
        router.delete(route("galleries.destroy", deleteTarget.value.id), {
            preserveScroll: true,
            onSuccess: () => closeDeleteModal(),
            onFinish: () => closeDeleteModal(),
        });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('galleries.title')" />

        <PageHeader
            :title="t('galleries.title')"
            :subtitle="t('galleries.subtitle')"
        />

        <FlashMessage />

        <div class="theme-table-card">
            <!-- Filter bar -->
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4">
                <div class="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center xl:flex-nowrap">
                    <!-- Title search -->
                    <div class="relative min-w-[180px] flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.title"
                            type="text"
                            :placeholder="t('galleries.title_label') + '...'"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.title"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="filterForm.title = ''; applyFilters(true)"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Album (folder icon) -->
                    <div class="relative w-full shrink-0 sm:w-48">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.album"
                            :aria-label="t('galleries.album')"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("galleries.album") }} ({{ t("common.all") }})</option>
                            <option v-for="album in albums" :key="album" :value="album">{{ album }}</option>
                        </select>
                    </div>

                    <!-- Type (grid icon) -->
                    <div class="relative w-full shrink-0 sm:w-44">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.type"
                            :aria-label="t('galleries.type')"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("galleries.type") }} ({{ t("common.all") }})</option>
                            <option value="image">{{ t("galleries.type_image") }}</option>
                            <option value="video">{{ t("galleries.type_video") }}</option>
                        </select>
                    </div>

                    <!-- Status (check icon) -->
                    <div class="relative w-full shrink-0 sm:w-44">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.status"
                            :aria-label="t('galleries.status')"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("galleries.status") }} ({{ t("common.all") }})</option>
                            <option value="active">{{ t("galleries.status_active") }}</option>
                            <option value="inactive">{{ t("galleries.status_inactive") }}</option>
                        </select>
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex h-8 shrink-0 items-center justify-center gap-1 rounded px-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-200/60 hover:text-rose-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                        @click="resetFilters"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        {{ t("common.cancel") }}
                    </button>

                    <Link
                        v-if="canCreate"
                        :href="route('galleries.create')"
                        class="theme-btn-primary !h-8 !min-w-0 shrink-0 !px-3 !text-xs"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("galleries.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <!-- Preview -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    {{ t("galleries.preview") }}
                                </span>
                            </th>
                            <!-- Title -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                    </svg>
                                    {{ t("galleries.title_label") }}
                                </span>
                            </th>
                            <!-- Type -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                                    </svg>
                                    {{ t("galleries.type") }}
                                </span>
                            </th>
                            <!-- Album -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                    </svg>
                                    {{ t("galleries.album") }}
                                </span>
                            </th>
                            <!-- Status -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ t("galleries.status") }}
                                </span>
                            </th>
                            <!-- Created -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                    </svg>
                                    {{ t("galleries.created_at") }}
                                </span>
                            </th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="item in items.data" :key="item.id" class="theme-table-row group">
                            <!-- Preview -->
                            <td class="theme-table-cell">
                                <button
                                    type="button"
                                    class="relative block h-14 w-20 shrink-0 cursor-pointer overflow-hidden rounded-md bg-slate-100 ring-1 ring-slate-200 shadow-sm transition hover:ring-2 hover:ring-sky-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-slate-800 dark:ring-slate-700 dark:hover:ring-sky-500"
                                    :title="t('galleries.view')"
                                    :aria-label="t('galleries.view')"
                                    @click="openViewModal(item)"
                                >
                                    <img
                                        v-if="item.preview"
                                        :src="item.preview"
                                        :alt="item.title"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                    />
                                    <video
                                        v-else-if="item.type === 'video' && item.file"
                                        :src="item.file"
                                        class="h-full w-full object-cover"
                                        muted
                                        preload="metadata"
                                    ></video>
                                    <span v-else class="flex h-full w-full items-center justify-center text-slate-400">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z" />
                                        </svg>
                                    </span>
                                    <!-- Play badge for videos -->
                                    <span
                                        v-if="item.type === 'video'"
                                        class="absolute inset-0 flex items-center justify-center bg-black/20"
                                    >
                                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-white shadow ring-1 ring-white/30">
                                            <svg class="ml-0.5 h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M6.5 4.5v11l9-5.5-9-5.5z" /></svg>
                                        </span>
                                    </span>
                                </button>
                            </td>

                            <!-- Title + caption -->
                            <td class="theme-table-cell">
                                <div class="flex max-w-[360px] min-w-0 flex-col gap-0.5">
                                    <div
                                        class="theme-heading index-record-title line-clamp-2 cursor-pointer break-words text-sm font-bold leading-snug tracking-tight transition hover:text-indigo-600 dark:hover:text-blue-300"
                                        @click="openViewModal(item)"
                                    >
                                        {{ item.title || "—" }}
                                    </div>
                                    <p v-if="item.caption" class="line-clamp-1 text-xs text-slate-500 dark:text-slate-400">
                                        {{ item.caption }}
                                    </p>
                                </div>
                            </td>

                            <!-- Type -->
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold"
                                    :class="typeClass(item.type)"
                                >
                                    <svg
                                        v-if="item.type === 'video'"
                                        class="h-3.5 w-3.5 shrink-0"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.75"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    <svg
                                        v-else
                                        class="h-3.5 w-3.5 shrink-0"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.75"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    {{ item.type === "video" ? t("galleries.type_video") : t("galleries.type_image") }}
                                </span>
                            </td>

                            <!-- Album -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="item.album"
                                    class="inline-flex max-w-[180px] items-center gap-1.5 rounded-md bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                    :title="item.album"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                    </svg>
                                    <span class="truncate">{{ item.album }}</span>
                                </span>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Status -->
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="statusClass(item.status_checking)"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(item.status_checking)"></span>
                                    {{ isActive(item.status_checking) ? t("galleries.status_active") : t("galleries.status_inactive") }}
                                </span>
                            </td>

                            <!-- Created -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="item.created_at"
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-200"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                    </svg>
                                    {{ item.created_at }}
                                </span>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Actions -->
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <button
                                        type="button"
                                        class="theme-table-action-btn hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/40"
                                        :title="t('galleries.view')"
                                        :aria-label="t('galleries.view')"
                                        @click="openViewModal(item)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </button>

                                    <Link
                                        v-if="canEdit"
                                        :href="route('galleries.edit', item.id)"
                                        class="theme-table-action-btn theme-table-action-edit"
                                        :title="t('galleries.edit')"
                                        :aria-label="t('galleries.edit')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                        </svg>
                                    </Link>

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="theme-table-action-btn theme-table-action-delete"
                                        :title="t('galleries.delete')"
                                        :aria-label="t('galleries.delete')"
                                        @click="openDeleteModal(item)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="items.data.length === 0">
                            <td colspan="7" class="theme-table-cell py-12 text-center text-slate-400">
                                {{ t("galleries.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="items" noun="gallery items" />
        </div>

        <GalleryViewModal
            :show="isViewModalOpen"
            :item="viewTarget"
            @close="closeViewModal"
            @edit="(item) => router.visit(route('galleries.edit', item.id))"
        />

        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('galleries.delete_title')"
            :message="t('galleries.delete_message')"
            :confirm-text="t('galleries.delete_confirm')"
            :cancel-text="t('galleries.delete_cancel')"
            @confirm="confirmDelete"
            @close="closeDeleteModal"
        />
    </AuthenticatedLayout>
</template>