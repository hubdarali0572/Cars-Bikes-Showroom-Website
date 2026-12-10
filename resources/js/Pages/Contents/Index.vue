<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import ContentViewModal from "@/Components/Contents/ContentViewModal.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";
import { formatPublishedAt } from "@/utils/formatPublishedAt";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    contents: Object,
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            title: "",
            category_id: "",
            status: "",
        }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

const filterForm = ref({
    title: props.filters?.title ?? "",
    category_id: props.filters?.category_id ?? "",
    status: props.filters?.status ?? "",
});

const hasActiveFilters = computed(() => {
    return !!(
        filterForm.value.title ||
        filterForm.value.category_id ||
        filterForm.value.status
    );
});

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const run = () => {
        router.get(
            route("contents.index"),
            {
                title: filterForm.value.title || undefined,
                category_id: filterForm.value.category_id || undefined,
                status: filterForm.value.status || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    if (immediate) {
        run();
    } else {
        filterTimeout = setTimeout(run, 350);
    }
};

const resetFilters = () => {
    filterForm.value.title = "";
    filterForm.value.category_id = "";
    filterForm.value.status = "";
    applyFilters(true);
};

watch(
    () => props.filters,
    (val) => {
        if (val) {
            filterForm.value.title = val.title ?? "";
            filterForm.value.category_id = val.category_id ?? "";
            filterForm.value.status = val.status ?? "";
        }
    },
    { deep: true },
);

const canCreate = computed(() => can("create content"));
const canEdit = computed(() => can("edit content"));
const canDelete = computed(() => can("delete content"));
const showActions = computed(() => true);

const brokenImages = ref({});
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

const markImageBroken = (contentId) => {
    brokenImages.value[contentId] = true;
};

const showContentImage = (item) => item.image && !brokenImages.value[item.id];

const statusLabel = (status) => {
    if (status === "published") return t("contents.status_published");
    if (status === "scheduled") return t("contents.status_scheduled");
    return t("contents.status_draft");
};

const statusClass = (status) => {
    if (status === "published") {
        return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
    }
    if (status === "scheduled") {
        return "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300";
    }
    return "bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300";
};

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
        router.delete(route("contents.destroy", deleteTarget.value.id), {
            onSuccess: () => {
                closeDeleteModal();
            },
            onFinish: () => closeDeleteModal(),
        });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('contents.title')" />

        <PageHeader
            :title="t('contents.title')"
            :subtitle="t('contents.subtitle')"
        />

        <FlashMessage />

        <!-- Full Width Content Table Card (Matching Activity Log Style) -->
        <div class="theme-table-card">
            <!-- Filter Bar Above Table -->
            <div
                class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 p-3 sm:px-4"
            >
                <div
                    class="flex flex-col sm:flex-row sm:flex-wrap xl:flex-nowrap items-stretch sm:items-center gap-2.5"
                >
                    <!-- Filter by Blog Title -->
                    <div class="relative flex-1 min-w-[180px]">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400"
                        >
                            <svg
                                class="h-3.5 w-3.5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                                />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.title"
                            type="text"
                            :placeholder="t('contents.title_label') + '...'"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.title"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="
                                filterForm.title = '';
                                applyFilters(true);
                            "
                        >
                            <svg
                                class="h-3.5 w-3.5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <!-- Filter by Category -->
                    <div class="w-full sm:w-48 shrink-0">
                        <select
                            v-model="filterForm.category_id"
                            :aria-label="t('contents.category')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">
                                {{ t("contents.category") }} ({{
                                    t("common.all")
                                }})
                            </option>
                            <option
                                v-for="cat in categories"
                                :key="cat.id"
                                :value="cat.id"
                            >
                                {{ plainText(cat.name) }}
                            </option>
                        </select>
                    </div>

                    <!-- Filter by Status -->
                    <div class="w-full sm:w-44 shrink-0">
                        <select
                            v-model="filterForm.status"
                            :aria-label="t('contents.status')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">
                                {{ t("contents.status") }} ({{
                                    t("common.all")
                                }})
                            </option>
                            <option value="published">
                                {{ t("contents.status_published") }}
                            </option>
                            <option value="draft">
                                {{ t("contents.status_draft") }}
                            </option>
                            <option value="scheduled">
                                {{ t("contents.status_scheduled") }}
                            </option>
                        </select>
                    </div>

                    <!-- Reset Button -->
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex items-center justify-center gap-1 h-8 px-2.5 text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-slate-200/60 dark:hover:bg-slate-800 rounded transition shrink-0"
                        @click="resetFilters"
                    >
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                        {{ t("common.cancel") }}
                    </button>

                    <Link
                        v-if="canCreate"
                        :href="route('contents.create')"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs shrink-0"
                    >
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 4.5v15m7.5-7.5h-15"
                            />
                        </svg>
                        {{ t("contents.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">
                                {{ t("contents.info") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("contents.category") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("contents.views") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("contents.audio_file") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("contents.publish_status") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("contents.published_at") }}
                            </th>
                            <th
                                v-if="showActions"
                                class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center"
                            >
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr
                            v-for="item in contents.data"
                            :key="item.id"
                            class="theme-table-row group"
                        >
                            <!-- Info: Thumbnail + Title + Slug -->
                            <td class="theme-table-cell">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100 shadow-sm dark:border-slate-700 dark:bg-slate-700"
                                    >
                                        <img
                                            v-if="showContentImage(item)"
                                            :src="item.image"
                                            :alt="plainText(item.title)"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                            decoding="async"
                                            @error="markImageBroken(item.id)"
                                        />
                                        <svg
                                            v-if="!showContentImage(item)"
                                            class="h-5 w-5 text-slate-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="1.5"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"
                                            />
                                        </svg>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <!-- FIXED: same pattern as Category (rich-content + line-clamp-1, v-html only) -->
                                        <div
                                            class="theme-heading rich-content index-record-title line-clamp-1 cursor-pointer text-sm font-bold tracking-tight hover:underline"
                                            v-html="item.title"
                                            @click="openViewModal(item)"
                                        />
                                    </div>
                                </div>
                            </td>

                            <!-- Category & Subcategory -->
                            <td class="theme-table-cell">
                                <div class="flex flex-col gap-1 items-start">
                                    <!-- FIXED: render stored rich HTML -->
                                    <span
                                        v-if="item.category"
                                        class="rich-content inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                        v-html="item.category.name"
                                    />   
                                </div>
                            </td>

                            <!-- Views -->
                            <td class="theme-table-cell">
                                <span
                                    class="text-xs font-semibold text-slate-700 dark:text-slate-200 font-mono"
                                >
                                    {{ item.views ?? 0 }}
                                </span>
                            </td>

                            <!-- Audio File -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="item.audios?.length || item.audio"
                                    class="inline-flex items-center gap-1.5 rounded-md bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300"
                                >
                                    <svg
                                        class="h-3.5 w-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.75"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"
                                        />
                                    </svg>
                                    {{
                                        (item.audios?.length ??
                                            (item.audio ? 1 : 0)) === 1
                                            ? `1 ${t("contents.audio_file")}`
                                            : `${item.audios?.length ?? 1} ${t("contents.audio_files")}`
                                    }}
                                </span>
                                <span v-else class="theme-text-muted text-xs"
                                    >—</span
                                >
                            </td>

                            <!-- Publish Status (draft / scheduled / published) -->
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="statusClass(item.status)"
                                >
                                    {{ statusLabel(item.status) }}
                                </span>
                            </td>

                            <!-- Published At -->
                            <td class="theme-table-cell">
                                <span
                                    class="text-xs font-semibold text-slate-700 dark:text-slate-200 font-mono"
                                >
                                    {{ formatPublishedAt(item.published_at) }}
                                </span>
                            </td>

                            <!-- Actions (Static Pinned on Right) -->
                            <td
                                v-if="showActions"
                                class="theme-table-cell theme-table-sticky-actions-cell text-center"
                            >
                                <div class="theme-table-actions justify-center">
                                    <!-- View Modal Button -->
                                    <button
                                        type="button"
                                        class="theme-table-action-btn hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40"
                                        :title="t('contents.view')"
                                        :aria-label="t('contents.view')"
                                        @click="openViewModal(item)"
                                    >
                                        <svg
                                            class="h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                            />
                                        </svg>
                                    </button>

                                    <!-- Edit Page Link (Separate Page) -->
                                    <Link
                                        v-if="canEdit"
                                        :href="route('contents.edit', item.id)"
                                        class="theme-table-action-btn theme-table-action-edit"
                                        :title="t('contents.edit')"
                                        :aria-label="t('contents.edit')"
                                    >
                                        <svg
                                            class="h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                        >
                                            <path
                                                d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </Link>

                                    <!-- Delete Button -->
                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="theme-table-action-btn theme-table-action-delete"
                                        :title="t('contents.delete')"
                                        :aria-label="t('contents.delete')"
                                        @click="openDeleteModal(item)"
                                    >
                                        <svg
                                            class="h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                        >
                                            <path
                                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="contents.data.length === 0">
                            <td
                                colspan="8"
                                class="theme-table-cell py-12 text-center text-slate-400"
                            >
                                {{ t("contents.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="contents" noun="contents" />
        </div>

        <!-- View Details Modal -->
        <ContentViewModal
            :show="isViewModalOpen"
            :content="viewTarget"
            @close="closeViewModal"
            @edit="(item) => router.visit(route('contents.edit', item.id))"
        />

        <!-- Confirm Delete Modal -->
        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('contents.delete_title')"
            :message="t('contents.delete_message')"
            :confirm-text="t('contents.delete_confirm')"
            :cancel-text="t('contents.delete_cancel')"
            @confirm="confirmDelete"
            @close="closeDeleteModal"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.theme-table-sticky-actions-header {
    position: sticky !important;
    right: 0 !important;
    inset-inline-end: 0 !important;
    z-index: 20 !important;
    background-color: var(--color-table-header, #070a14) !important;
    box-shadow: -4px 0 8px -2px rgba(0, 0, 0, 0.25);
    border-inline-start: 1px solid rgba(255, 255, 255, 0.08);
}

.theme-table-sticky-actions-cell {
    position: sticky !important;
    right: 0 !important;
    inset-inline-end: 0 !important;
    z-index: 10 !important;
    background-color: var(--color-surface, #ffffff);
    box-shadow: -4px 0 8px -2px rgba(0, 0, 0, 0.06);
    border-inline-start: 1px solid var(--color-border, #e2e8f0);
}

.theme-table-row:hover .theme-table-sticky-actions-cell {
    background-color: var(--color-row-hover, #f8fafc) !important;
}

:global(.dark) .theme-table-sticky-actions-cell {
    background-color: #1e293b !important;
    border-inline-start-color: rgba(255, 255, 255, 0.08);
    box-shadow: -4px 0 8px -2px rgba(0, 0, 0, 0.4);
}

:global(.dark) .theme-table-row:hover .theme-table-sticky-actions-cell {
    background-color: #27354a !important;
}
</style>
