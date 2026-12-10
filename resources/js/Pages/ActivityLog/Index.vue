<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useActivityLog } from "@/composables/useActivityLog";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    activities: Object,
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const { t } = useI18n();
const { can } = usePermissions();
const canDelete = computed(() => can("delete activity"));
const { formatDate, getModelName, changeSummary, actionBadgeClass, eventLabel } =
    useActivityLog();

const search = ref(props.filters?.search ?? "");
const action = ref(props.filters?.action ?? "");
const isDeleteModalOpen = ref(false);
const isClearModalOpen = ref(false);
const selectedLogId = ref(null);
const hasFilters = computed(() => search.value !== "" || action.value !== "");

watch(
    () => props.filters,
    (filters) => {
        search.value = filters?.search ?? "";
        action.value = filters?.action ?? "";
    },
    { deep: true },
);

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);

    const run = () => {
        router.get(
            route("activity.index"),
            {
                search: search.value || undefined,
                action: action.value || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    if (immediate) {
        run();
    } else {
        filterTimeout = setTimeout(run, 350);
    }
};

const resetFilters = () => {
    search.value = "";
    action.value = "";
    applyFilters(true);
};

const openDeleteModal = (id) => {
    selectedLogId.value = id;
    isDeleteModalOpen.value = true;
};

const closeModals = () => {
    isDeleteModalOpen.value = false;
    isClearModalOpen.value = false;
    setTimeout(() => {
        selectedLogId.value = null;
    }, 300);
};

const confirmDelete = () => {
    router.delete(route("activity.destroy", selectedLogId.value), {
        onSuccess: () => closeModals(),
        onFinish: () => closeModals(),
    });
};

const confirmClearAll = () => {
    router.delete(route("activity.clear"), {
        onSuccess: () => closeModals(),
        onFinish: () => closeModals(),
    });
};

const isModalOpen = computed(
    () => isDeleteModalOpen.value || isClearModalOpen.value,
);

const modalTitle = computed(() =>
    isDeleteModalOpen.value
        ? t("activity.delete_title")
        : t("activity.clear_title"),
);

const modalMessage = computed(() =>
    isDeleteModalOpen.value
        ? t("activity.delete_message")
        : t("activity.clear_message"),
);

const modalConfirmLabel = computed(() =>
    isDeleteModalOpen.value
        ? t("activity.delete_confirm")
        : t("activity.clear_confirm"),
);

const modalCancelLabel = computed(() =>
    isDeleteModalOpen.value
        ? t("activity.delete_cancel")
        : t("activity.clear_cancel"),
);

const modalBadge = computed(() =>
    isDeleteModalOpen.value && selectedLogId.value
        ? t("activity.log_id", { id: selectedLogId.value })
        : null,
);

const modalIcon = computed(() =>
    isClearModalOpen.value ? "warning" : "delete",
);

const handleModalConfirm = () => {
    if (isDeleteModalOpen.value) {
        confirmDelete();
    } else {
        confirmClearAll();
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('activity.title')" />

        <PageHeader
            :title="t('activity.page_title')"
            :subtitle="t('activity.subtitle')"
        />

        <FlashMessage />

        <div class="theme-table-card">
            <div
                class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4"
            >
                <div
                    class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center xl:flex-nowrap"
                >
                    <div class="relative min-w-[180px] flex-1">
                        <svg
                            class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                            />
                        </svg>
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="t('activity.search_user')"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-3 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                    </div>

                    <select
                        v-model="action"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pr-7 text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-44 sm:shrink-0"
                        :aria-label="t('activity.action')"
                        @change="applyFilters(true)"
                    >
                        <option value="">{{ t("activity.all_actions") }}</option>
                        <option value="created">{{ t("activity.created") }}</option>
                        <option value="updated">{{ t("activity.updated") }}</option>
                        <option value="deleted">{{ t("activity.deleted") }}</option>
                    </select>

                    <button
                        v-if="hasFilters"
                        type="button"
                        class="inline-flex h-8 shrink-0 items-center justify-center gap-1 rounded px-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-200/60 hover:text-rose-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                        @click="resetFilters"
                    >
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                        {{ t("activity.reset_filters") }}
                    </button>

                    <button
                        v-if="canDelete"
                        type="button"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs shrink-0"
                        @click="isClearModalOpen = true"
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
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                            />
                        </svg>
                        {{ t("activity.clear_all") }}
                    </button>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("activity.user") }}</th>
                            <th class="theme-table-header-cell">{{ t("activity.action") }}</th>
                            <th class="theme-table-header-cell">{{ t("activity.module") }}</th>
                            <th class="theme-table-header-cell">{{ t("activity.summary") }}</th>
                            <th class="theme-table-header-cell">{{ t("activity.timestamp") }}</th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr
                            v-for="log in activities.data"
                            :key="log.id"
                            class="theme-table-row"
                        >
                            <td class="theme-table-cell">
                                <div class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ log.causer?.name || t("common.system") }}
                                </div>
                                <div
                                    v-if="log.causer?.email"
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    {{ log.causer.email }}
                                </div>
                            </td>
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex rounded px-2 py-0.5 text-[10px] font-black uppercase tracking-wide"
                                    :class="actionBadgeClass(log.description)"
                                >
                                    {{ eventLabel(log.description) }}
                                </span>
                            </td>
                            <td class="theme-table-cell">
                                <span class="text-sm font-semibold uppercase text-slate-700 dark:text-slate-200">
                                    {{ getModelName(log.subject_type) }}
                                </span>
                                <span class="ml-1 text-xs text-slate-400">
                                    #{{ log.subject_id || "—" }}
                                </span>
                            </td>
                            <td class="theme-table-cell">
                                <span class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ changeSummary(log) }}
                                </span>
                            </td>
                            <td class="theme-table-cell text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ formatDate(log.created_at) }}
                            </td>
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('activity.show', log.id)"
                                        class="theme-table-action-btn theme-table-action-view"
                                        :title="t('activity.view')"
                                        :aria-label="t('activity.view')"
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
                                                d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .644C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                            />
                                        </svg>
                                    </Link>
                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="theme-table-action-btn theme-table-action-delete"
                                        :title="t('activity.delete')"
                                        :aria-label="t('activity.delete')"
                                        @click="openDeleteModal(log.id)"
                                    >
                                        <svg
                                            class="h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="2"
                                        >
                                            <path
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="activities.data.length === 0">
                            <td
                                colspan="6"
                                class="theme-table-empty"
                            >
                                {{ t("activity.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="activities" noun="logs" />
        </div>

        <ConfirmModal
            :show="isModalOpen"
            :title="modalTitle"
            :message="modalMessage"
            :confirm-label="modalConfirmLabel"
            :cancel-label="modalCancelLabel"
            :badge="modalBadge"
            :icon="modalIcon"
            @close="closeModals"
            @confirm="handleModalConfirm"
        />
    </AuthenticatedLayout>
</template>
