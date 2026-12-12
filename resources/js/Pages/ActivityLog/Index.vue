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

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    user: [
        "M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z",
    ],
    bolt: ["M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"],
    cube: [
        "M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9",
    ],
    doc: [
        "M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z",
    ],
    clock: ["M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"],
    plus: ["M12 4.5v15m7.5-7.5h-15"],
    pencil: [
        "M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125",
    ],
    trash: [
        "M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16",
    ],
    cog: [
        "M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z",
        "M15 12a3 3 0 11-6 0 3 3 0 016 0z",
    ],
};

/* Icon for each event type (created / updated / deleted). */
const actionIcon = (description) => {
    const d = String(description ?? "").toLowerCase();
    if (d.includes("creat")) return icons.plus;
    if (d.includes("updat")) return icons.pencil;
    if (d.includes("delet")) return icons.trash;
    return icons.bolt;
};

/* Initial letter for the user avatar. */
const initial = (log) =>
    String(log.causer?.name ?? "").trim().slice(0, 1).toUpperCase();

/* ── Filters ── */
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

/* ── Modals ── */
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
            <!-- Filter bar -->
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4">
                <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center xl:flex-nowrap">
                    <!-- Search by user (user icon) -->
                    <div class="relative min-w-[180px] flex-1">
                        <svg
                            class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path v-for="(d, i) in icons.user" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                        </svg>
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="t('activity.search_user')"
                            :aria-label="t('activity.search_user')"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-3 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                    </div>

                    <!-- Action (bolt icon) -->
                    <div class="relative w-full sm:w-48 sm:shrink-0">
                        <svg
                            class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path v-for="(d, i) in icons.bolt" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                        </svg>
                        <select
                            v-model="action"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            :aria-label="t('activity.action')"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("activity.all_actions") }}</option>
                            <option value="created">{{ t("activity.created") }}</option>
                            <option value="updated">{{ t("activity.updated") }}</option>
                            <option value="deleted">{{ t("activity.deleted") }}</option>
                        </select>
                    </div>

                    <button
                        v-if="hasFilters"
                        type="button"
                        class="inline-flex h-8 shrink-0 items-center justify-center gap-1 rounded px-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-200/60 hover:text-rose-600 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-rose-400"
                        @click="resetFilters"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        {{ t("activity.reset_filters") }}
                    </button>

                    <button
                        v-if="canDelete"
                        type="button"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs shrink-0"
                        @click="isClearModalOpen = true"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path v-for="(d, i) in icons.trash" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                        </svg>
                        {{ t("activity.clear_all") }}
                    </button>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <!-- User -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.user" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("activity.user") }}
                                </span>
                            </th>
                            <!-- Action -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.bolt" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("activity.action") }}
                                </span>
                            </th>
                            <!-- Module -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.cube" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("activity.module") }}
                                </span>
                            </th>
                            <!-- Summary -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.doc" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("activity.summary") }}
                                </span>
                            </th>
                            <!-- Timestamp -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.clock" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("activity.timestamp") }}
                                </span>
                            </th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="log in activities.data" :key="log.id" class="theme-table-row">
                            <!-- User: avatar + name + email -->
                            <td class="theme-table-cell">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold ring-1"
                                        :class="
                                            log.causer
                                                ? 'bg-indigo-50 text-indigo-700 ring-indigo-100 dark:bg-indigo-950/50 dark:text-indigo-300 dark:ring-indigo-900'
                                                : 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:ring-slate-600'
                                        "
                                    >
                                        <template v-if="log.causer && initial(log)">{{ initial(log) }}</template>
                                        <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                            <path v-for="(d, i) in icons.cog" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0 max-w-[240px]">
                                        <div class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                            {{ log.causer?.name || t("common.system") }}
                                        </div>
                                        <div
                                            v-if="log.causer?.email"
                                            class="truncate text-xs text-slate-500 dark:text-slate-400"
                                            :title="log.causer.email"
                                        >
                                            {{ log.causer.email }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Action -->
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-[10px] font-black uppercase tracking-wide"
                                    :class="actionBadgeClass(log.description)"
                                >
                                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path v-for="(d, i) in actionIcon(log.description)" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ eventLabel(log.description) }}
                                </span>
                            </td>

                            <!-- Module -->
                            <td class="theme-table-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.cube" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    <span class="text-sm font-semibold uppercase text-slate-700 dark:text-slate-200">
                                        {{ getModelName(log.subject_type) }}
                                    </span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                                        #{{ log.subject_id || "—" }}
                                    </span>
                                </span>
                            </td>

                            <!-- Summary -->
                            <td class="theme-table-cell">
                                <span
                                    class="line-clamp-2 max-w-[320px] text-xs text-slate-500 dark:text-slate-400"
                                    :title="changeSummary(log)"
                                >
                                    {{ changeSummary(log) }}
                                </span>
                            </td>

                            <!-- Timestamp -->
                            <td class="theme-table-cell">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.clock" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ formatDate(log.created_at) }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('activity.show', log.id)"
                                        class="theme-table-action-btn theme-table-action-view"
                                        :title="t('activity.view')"
                                        :aria-label="t('activity.view')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .644C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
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
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path v-for="(d, i) in icons.trash" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="activities.data.length === 0">
                            <td colspan="6" class="theme-table-empty">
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