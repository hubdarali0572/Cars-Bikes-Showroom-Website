<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import FaqViewModal from "@/Components/Faqs/FaqViewModal.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";
import { formatPublishedAt } from "@/utils/formatPublishedAt";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    faqs: Object,
    filters: {
        type: Object,
        default: () => ({
            question: "",
            status: "",
        }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

/* ── Plain-text excerpt: first N characters, then "..." ── */
const excerpt = (html, limit = 60) => {
    const text = String(plainText(html) ?? "")
        .replace(/\s+/g, " ")
        .trim();

    return text.length > limit
        ? text.slice(0, limit).trimEnd() + "..."
        : text;
};

/* ── Filters ── */
const filterForm = ref({
    question: props.filters?.question ?? "",
    status: props.filters?.status ?? "",
});

const hasActiveFilters = computed(() => {
    return !!(filterForm.value.question || filterForm.value.status);
});

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const run = () => {
        router.get(
            route("faqs.index"),
            {
                question: filterForm.value.question || undefined,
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
    filterForm.value.question = "";
    filterForm.value.status = "";
    applyFilters(true);
};

watch(
    () => props.filters,
    (val) => {
        if (val) {
            filterForm.value.question = val.question ?? "";
            filterForm.value.status = val.status ?? "";
        }
    },
    { deep: true },
);

/* ── Permissions ── */
const canCreate = computed(() => can("create faq"));
const canEdit = computed(() => can("edit faq"));
const canDelete = computed(() => can("delete faq"));
const showActions = computed(() => true);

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
        router.delete(route("faqs.destroy", deleteTarget.value.id), {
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
        <Head :title="t('faqs.title')" />

        <PageHeader :title="t('faqs.title')" :subtitle="t('faqs.subtitle')" />

        <FlashMessage />

        <div class="theme-table-card">
            <!-- Filter Bar Above Table -->
            <div
                class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 p-3 sm:px-4"
            >
                <div
                    class="flex flex-col sm:flex-row sm:flex-wrap xl:flex-nowrap items-stretch sm:items-center gap-2.5"
                >
                    <!-- Filter by Question -->
                    <div class="relative flex-1 min-w-[150px]">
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
                            v-model="filterForm.question"
                            type="text"
                            :placeholder="t('faqs.question_label') + '...'"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.question"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="
                                filterForm.question = '';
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

                    <!-- Filter by Status -->
                    <div class="w-full sm:w-44 shrink-0">
                        <select
                            v-model="filterForm.status"
                            :aria-label="t('faqs.status')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">
                                {{ t("faqs.status") }} ({{ t("common.all") }})
                            </option>
                            <option value="published">
                                {{ t("faqs.status_published") }}
                            </option>
                            <option value="draft">
                                {{ t("faqs.status_draft") }}
                            </option>
                            <option value="scheduled">
                                {{ t("faqs.status_scheduled") }}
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
                        :href="route('faqs.create')"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs shrink-0"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("faqs.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">
                                {{ t("faqs.info") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("faqs.answer") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("faqs.status") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("faqs.published_at") }}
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
                            v-for="item in faqs.data"
                            :key="item.id"
                            class="theme-table-row group"
                        >
                            <!-- Info: Question + Slug -->
                            <td class="theme-table-cell">
                                <div
                                    class="flex min-w-0 max-w-xs flex-col gap-0.5"
                                >
                                    <div
                                        class="theme-heading line-clamp-2 break-words cursor-pointer text-sm font-bold leading-snug tracking-tight hover:underline"
                                        @click="openViewModal(item)"
                                    >
                                        {{ item.question }}
                                    </div>
                                </div>
                            </td>

                            <!-- Answer (first 60 characters + ...) -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="plainText(item.answer)"
                                    class="block max-w-xs whitespace-normal break-words text-xs text-slate-700 dark:text-slate-200"
                                    :title="plainText(item.answer)"
                                >
                                    {{ excerpt(item.answer, 60) }}
                                </span>
                                <span v-else class="theme-text-muted text-xs"
                                    >—</span
                                >
                            </td>

                            <!-- Publish Status -->
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300':
                                            item.status === 'published',
                                        'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300':
                                            item.status === 'scheduled',
                                        'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300':
                                            item.status === 'draft',
                                    }"
                                >
                                    {{ t(`faqs.status_${item.status}`) }}
                                </span>
                            </td>

                            <!-- Published At -->
                            <td class="theme-table-cell">
                                <span
                                    class="text-xs font-semibold font-mono text-slate-700 dark:text-slate-200"
                                >
                                    {{ formatPublishedAt(item.published_at) }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td
                                v-if="showActions"
                                class="theme-table-cell theme-table-sticky-actions-cell text-center"
                            >
                                <div class="theme-table-actions justify-center">
                                    <button
                                        type="button"
                                        class="theme-table-action-btn hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40"
                                        :title="t('faqs.view')"
                                        :aria-label="t('faqs.view')"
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

                                    <Link
                                        v-if="canEdit"
                                        :href="route('faqs.edit', item.id)"
                                        class="theme-table-action-btn theme-table-action-edit"
                                        :title="t('faqs.edit')"
                                        :aria-label="t('faqs.edit')"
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

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="theme-table-action-btn theme-table-action-delete"
                                        :title="t('faqs.delete')"
                                        :aria-label="t('faqs.delete')"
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

                        <tr v-if="faqs.data.length === 0">
                            <td
                                colspan="5"
                                class="theme-table-cell py-12 text-center text-slate-400"
                            >
                                {{ t("faqs.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="faqs" noun="faqs" />
        </div>

        <!-- View Details Modal -->
        <FaqViewModal
            :show="isViewModalOpen"
            :faq="viewTarget"
            @close="closeViewModal"
            @edit="(item) => router.visit(route('faqs.edit', item.id))"
        />

        <!-- Confirm Delete Modal -->
        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('faqs.delete_title')"
            :message="t('faqs.delete_message')"
            :confirm-text="t('faqs.delete_confirm')"
            :cancel-text="t('faqs.delete_cancel')"
            @confirm="confirmDelete"
            @close="closeDeleteModal"
        />
    </AuthenticatedLayout>
</template>