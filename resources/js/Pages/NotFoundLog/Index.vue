<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const page = usePage();

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    sort: {
        type: Object,
        default: () => ({ field: "created_at", direction: "desc" }),
    },
    methods: {
        type: Array,
        default: () => [],
    },
});

const { t, locale } = useI18n();
const { can } = usePermissions();
const canDelete = computed(() => can("delete not found log"));

const isDeleteModalOpen = ref(false);
const isClearModalOpen = ref(false);
const selectedLogId = ref(null);

const search = ref(props.filters?.search ?? "");
const dateFrom = ref(props.filters?.date_from ?? "");
const dateTo = ref(props.filters?.date_to ?? "");
const method = ref(props.filters?.method ?? "");

const sortField = computed(() => props.sort?.field ?? "created_at");
const sortDirection = computed(() => props.sort?.direction ?? "desc");

const hasFilters = computed(
    () =>
        search.value !== "" ||
        dateFrom.value !== "" ||
        dateTo.value !== "" ||
        method.value !== "",
);

watch(
    () => props.filters,
    (filters) => {
        search.value = filters?.search ?? "";
        dateFrom.value = filters?.date_from ?? "";
        dateTo.value = filters?.date_to ?? "";
        method.value = filters?.method ?? "";
    },
    { deep: true },
);

const currentQuery = () => ({
    search: search.value || undefined,
    date_from: dateFrom.value || undefined,
    date_to: dateTo.value || undefined,
    method: method.value || undefined,
    sort: sortField.value,
    direction: sortDirection.value,
});

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);

    const run = () => {
        router.get(route("not-found-logs.index"), currentQuery(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    if (immediate) {
        run();
    } else {
        filterTimeout = setTimeout(run, 350);
    }
};

const resetFilters = () => {
    search.value = "";
    dateFrom.value = "";
    dateTo.value = "";
    method.value = "";
    applyFilters(true);
};

const sortBy = (field) => {
    const direction =
        sortField.value === field && sortDirection.value === "asc"
            ? "desc"
            : "asc";

    router.get(
        route("not-found-logs.index"),
        {
            ...currentQuery(),
            sort: field,
            direction,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const sortArrow = (field) => {
    if (sortField.value !== field) {
        return "";
    }

    return sortDirection.value === "asc" ? "↑" : "↓";
};

const dateLocale = computed(() => {
    if (locale.value === "ur") {
        return "ur-PK";
    }

    if (locale.value === "si") {
        return "sd-PK";
    }

    return "en-US";
});

const formatDate = (value) => {
    if (!value) {
        return "—";
    }

    return new Date(value).toLocaleString(dateLocale.value, {
        timeZone: page.props.timezone,
        month: "short",
        day: "numeric",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const methodBadgeClass = (requestMethod) => {
    const classes = {
        GET: "bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300",
        POST: "bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300",
        PUT: "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300",
        PATCH: "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300",
        DELETE: "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300",
    };

    return (
        classes[requestMethod] ??
        "bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
    );
};

const statusBadgeClass = (statusCode) => {
    const code = Number(statusCode);

    if (code >= 500) {
        return "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";
    }

    if (code >= 400) {
        return "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300";
    }

    return "bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300";
};

const statusMeaning = (statusCode) => {
    const key = `not_found_logs.meaning_${Number(statusCode)}`;
    const meaning = t(key);

    return meaning === key ? "—" : meaning;
};

const safeExternalUrl = (value) => {
    if (!value) {
        return null;
    }

    try {
        const url = new URL(value);

        return ["http:", "https:"].includes(url.protocol) ? url.href : null;
    } catch {
        return null;
    }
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
    if (!selectedLogId.value) {
        return;
    }

    router.delete(route("not-found-logs.destroy", selectedLogId.value), {
        preserveScroll: true,
        onSuccess: () => closeModals(),
        onFinish: () => closeModals(),
    });
};

const confirmClearAll = () => {
    router.delete(route("not-found-logs.clear"), {
        onSuccess: () => closeModals(),
        onFinish: () => closeModals(),
    });
};

const isModalOpen = computed(
    () => isDeleteModalOpen.value || isClearModalOpen.value,
);

const modalTitle = computed(() =>
    isDeleteModalOpen.value
        ? t("not_found_logs.delete_title")
        : t("not_found_logs.clear_title"),
);

const modalMessage = computed(() =>
    isDeleteModalOpen.value
        ? t("not_found_logs.delete_message")
        : t("not_found_logs.clear_message"),
);

const modalConfirmLabel = computed(() =>
    isDeleteModalOpen.value
        ? t("not_found_logs.delete_confirm")
        : t("not_found_logs.clear_confirm"),
);

const modalCancelLabel = computed(() =>
    isDeleteModalOpen.value
        ? t("not_found_logs.delete_cancel")
        : t("not_found_logs.clear_cancel"),
);

const modalBadge = computed(() =>
    isDeleteModalOpen.value && selectedLogId.value
        ? t("not_found_logs.log_id", { id: selectedLogId.value })
        : null,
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
        <Head :title="t('not_found_logs.title')" />

        <PageHeader
            :title="t('not_found_logs.page_title')"
            :subtitle="t('not_found_logs.subtitle')"
        />

        <FlashMessage />

        <div class="theme-table-card">
            <!-- Filter Bar Above Table -->
            <div
                class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 p-3 sm:px-4"
            >
                <div
                    class="flex flex-col sm:flex-row sm:flex-wrap xl:flex-nowrap items-stretch sm:items-center gap-2.5"
                >
                    <!-- Search -->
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
                            v-model="search"
                            type="text"
                            :placeholder="t('not_found_logs.search_placeholder')"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="search"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="
                                search = '';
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

                    <!-- Filter by Method -->
                    <div class="w-full sm:w-44 shrink-0">
                        <select
                            v-model="method"
                            :aria-label="t('not_found_logs.request_method')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">
                                {{ t("not_found_logs.all_methods") }}
                            </option>
                            <option
                                v-for="requestMethod in methods"
                                :key="requestMethod"
                                :value="requestMethod"
                            >
                                {{ requestMethod }}
                            </option>
                        </select>
                    </div>

                    <!-- Filter by Date From -->
                    <div class="w-full sm:w-40 shrink-0">
                        <input
                            v-model="dateFrom"
                            type="date"
                            :title="t('not_found_logs.date_from')"
                            :aria-label="t('not_found_logs.date_from')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @change="applyFilters(true)"
                        />
                    </div>

                    <!-- Filter by Date To -->
                    <div class="w-full sm:w-40 shrink-0">
                        <input
                            v-model="dateTo"
                            type="date"
                            :title="t('not_found_logs.date_to')"
                            :aria-label="t('not_found_logs.date_to')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @change="applyFilters(true)"
                        />
                    </div>

                    <!-- Reset Button -->
                    <button
                        v-if="hasFilters"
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
                        {{ t("not_found_logs.reset") }}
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
                        {{ t("not_found_logs.clear_all") }}
                    </button>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th
                                class="theme-table-header-cell cursor-pointer select-none"
                                @click="sortBy('user')"
                            >
                                {{ t("not_found_logs.user") }}
                                <span
                                    v-if="sortField === 'user'"
                                    class="text-[10px]"
                                >
                                    {{ sortArrow("user") }}
                                </span>
                            </th>
                            <th
                                class="theme-table-header-cell cursor-pointer select-none"
                                @click="sortBy('requested_url')"
                            >
                                {{ t("not_found_logs.requested_url") }}
                                <span
                                    v-if="sortField === 'requested_url'"
                                    class="text-[10px]"
                                >
                                    {{ sortArrow("requested_url") }}
                                </span>
                            </th>
                            <th
                                class="theme-table-header-cell text-start cursor-pointer select-none"
                                @click="sortBy('request_method')"
                            >
                                {{ t("not_found_logs.request_method") }}
                                <span
                                    v-if="sortField === 'request_method'"
                                    class="text-[10px]"
                                >
                                    {{ sortArrow("request_method") }}
                                </span>
                            </th>
                            <th
                                class="theme-table-header-cell cursor-pointer select-none"
                                @click="sortBy('ip_address')"
                            >
                                {{ t("not_found_logs.ip_address") }}
                                <span
                                    v-if="sortField === 'ip_address'"
                                    class="text-[10px]"
                                >
                                    {{ sortArrow("ip_address") }}
                                </span>
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("not_found_logs.browser_device") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("not_found_logs.referrer_url") }}
                            </th>
                            <th
                                class="theme-table-header-cell text-start cursor-pointer select-none"
                                @click="sortBy('status_code')"
                            >
                                {{ t("not_found_logs.status_code") }}
                                <span
                                    v-if="sortField === 'status_code'"
                                    class="text-[10px]"
                                >
                                    {{ sortArrow("status_code") }}
                                </span>
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("not_found_logs.status_meaning") }}
                            </th>
                            <th
                                class="theme-table-header-cell cursor-pointer select-none"
                                @click="sortBy('created_at')"
                            >
                                {{ t("not_found_logs.date_time") }}
                                <span
                                    v-if="sortField === 'created_at'"
                                    class="text-[10px]"
                                >
                                    {{ sortArrow("created_at") }}
                                </span>
                            </th>
                            <th
                                class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center"
                            >
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr
                            v-for="log in logs.data"
                            :key="log.id"
                            class="theme-table-row"
                        >
                            <td class="theme-table-cell">
                                <div
                                    class="text-sm font-bold text-slate-800 dark:text-slate-100"
                                >
                                    {{
                                        log.user?.name ||
                                        t("not_found_logs.guest")
                                    }}
                                </div>
                                <div
                                    v-if="log.user?.email"
                                    class="text-xs text-slate-600 dark:text-slate-400"
                                >
                                    {{ log.user.email }}
                                </div>
                            </td>
                            <td class="theme-table-cell">
                                <Link
                                    :href="route('not-found-logs.show', log.id)"
                                    class="theme-heading block max-w-[320px] truncate text-xs font-semibold hover:underline"
                                    :title="log.requested_url"
                                >
                                    {{ log.requested_url }}
                                </Link>
                            </td>
                            <td class="theme-table-cell text-start">
                                <span
                                    class="inline-flex rounded px-2 py-0.5 text-[10px] font-black uppercase tracking-wide"
                                    :class="methodBadgeClass(log.request_method)"
                                >
                                    {{ log.request_method }}
                                </span>
                            </td>
                            <td
                                class="theme-table-cell text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                {{ log.ip_address || "—" }}
                            </td>
                            <td class="theme-table-cell">
                                <div
                                    class="text-xs font-semibold text-slate-700 dark:text-slate-200"
                                >
                                    {{
                                        log.browser_info?.browser ||
                                        t("not_found_logs.unknown")
                                    }}
                                </div>
                                <div
                                    class="text-[11px] text-slate-600 dark:text-slate-400"
                                >
                                    {{ log.browser_info?.platform || "—" }}
                                    <span class="mx-1">·</span>
                                    {{ log.browser_info?.device || "—" }}
                                </div>
                            </td>
                            <td class="theme-table-cell">
                                <a
                                    v-if="safeExternalUrl(log.referrer_url)"
                                    :href="safeExternalUrl(log.referrer_url)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="theme-heading block max-w-[220px] truncate text-xs hover:underline"
                                    :title="log.referrer_url"
                                >
                                    {{ log.referrer_url }}
                                </a>
                                <span
                                    v-else-if="log.referrer_url"
                                    class="block max-w-[220px] truncate text-xs text-slate-600 dark:text-slate-400"
                                    :title="log.referrer_url"
                                >
                                    {{ log.referrer_url }}
                                </span>
                                <span
                                    v-else
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    —
                                </span>
                            </td>
                            <td class="theme-table-cell text-start">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold"
                                    :class="statusBadgeClass(log.status_code)"
                                >
                                    {{ log.status_code }}
                                </span>
                            </td>
                            <td
                                class="theme-table-cell text-xs text-slate-700 dark:text-slate-300"
                            >
                                {{ statusMeaning(log.status_code) }}
                            </td>
                            <td
                                class="theme-table-cell text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                {{ formatDate(log.created_at) }}
                            </td>
                            <td
                                class="theme-table-cell theme-table-sticky-actions-cell text-center"
                            >
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('not-found-logs.show', log.id)"
                                        class="theme-table-action-btn theme-table-action-view"
                                        :title="t('not_found_logs.view')"
                                        :aria-label="t('not_found_logs.view')"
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
                                        :title="t('not_found_logs.delete')"
                                        :aria-label="t('not_found_logs.delete')"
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
                        <tr v-if="logs.data.length === 0">
                            <td colspan="10" class="theme-table-empty">
                                {{ t("not_found_logs.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="logs" noun="not_found_logs" />
        </div>

        <ConfirmModal
            :show="isModalOpen"
            :title="modalTitle"
            :message="modalMessage"
            :confirm-label="modalConfirmLabel"
            :cancel-label="modalCancelLabel"
            :badge="modalBadge"
            :icon="isClearModalOpen ? 'warning' : 'delete'"
            @close="closeModals"
            @confirm="handleModalConfirm"
        />
    </AuthenticatedLayout>
</template>
