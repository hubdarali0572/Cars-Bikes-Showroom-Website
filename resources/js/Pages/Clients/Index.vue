<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import ClientViewModal from "@/Components/Clients/ClientViewModal.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";
import { formatPublishedAt } from "@/utils/formatPublishedAt";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    clients: Object,
    filters: {
        type: Object,
        default: () => ({
            name: "",
            industry: "",
            person_name: "",
            person_role: "",
            status: "",
        }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

const filterForm = ref({
    name: props.filters?.name ?? "",
    industry: props.filters?.industry ?? "",
    person_name: props.filters?.person_name ?? "",
    person_role: props.filters?.person_role ?? "",
    status: props.filters?.status ?? "",
});

const hasActiveFilters = computed(() => {
    return !!(
        filterForm.value.name ||
        filterForm.value.industry ||
        filterForm.value.person_name ||
        filterForm.value.person_role ||
        filterForm.value.status
    );
});

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const run = () => {
        router.get(
            route("clients.index"),
            {
                name: filterForm.value.name || undefined,
                industry: filterForm.value.industry || undefined,
                person_name: filterForm.value.person_name || undefined,
                person_role: filterForm.value.person_role || undefined,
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
    filterForm.value.name = "";
    filterForm.value.industry = "";
    filterForm.value.person_name = "";
    filterForm.value.person_role = "";
    filterForm.value.status = "";
    applyFilters(true);
};

watch(
    () => props.filters,
    (val) => {
        if (val) {
            filterForm.value.name = val.name ?? "";
            filterForm.value.industry = val.industry ?? "";
            filterForm.value.person_name = val.person_name ?? "";
            filterForm.value.person_role = val.person_role ?? "";
            filterForm.value.status = val.status ?? "";
        }
    },
    { deep: true },
);

const canCreate = computed(() => can("create client"));
const canEdit = computed(() => can("edit client"));
const canDelete = computed(() => can("delete client"));
const showActions = computed(() => true);

const brokenImages = ref({});
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

const markImageBroken = (clientId) => {
    brokenImages.value[clientId] = true;
};

const clientImage = (item) => item.logo ?? item.image ?? null;

const showClientImage = (item) =>
    clientImage(item) && !brokenImages.value[item.id];

const statusLabel = (status) => {
    if (status === "published") return t("clients.status_published");
    if (status === "scheduled") return t("clients.status_scheduled");
    return t("clients.status_draft");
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

const stars = (rating) =>
    rating ? "★".repeat(rating) + "☆".repeat(5 - rating) : "";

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
        router.delete(route("clients.destroy", deleteTarget.value.id), {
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
        <Head :title="t('clients.title')" />

        <PageHeader
            :title="t('clients.title')"
            :subtitle="t('clients.subtitle')"
        />

        <FlashMessage />

        <div class="theme-table-card">
            <!-- Filter Bar Above Table -->
            <div class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 p-3 sm:px-4">
                <div class="flex flex-col sm:flex-row sm:flex-wrap xl:flex-nowrap items-stretch sm:items-center gap-2.5">
                    <!-- Filter by Client Name -->
                    <div class="relative flex-1 min-w-[150px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.name"
                            type="text"
                            :placeholder="t('clients.name_label') + '...'"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.name"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="filterForm.name = ''; applyFilters(true)"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Filter by Industry -->
                    <div class="relative flex-1 min-w-[140px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.industry"
                            type="text"
                            :placeholder="t('clients.industry') + '...'"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.industry"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="filterForm.industry = ''; applyFilters(true)"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Filter by Person Name -->
                    <div class="relative flex-1 min-w-[150px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.person_name"
                            type="text"
                            :placeholder="t('clients.person_name') + '...'"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.person_name"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="filterForm.person_name = ''; applyFilters(true)"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Filter by Person Role -->
                    <div class="relative flex-1 min-w-[140px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.person_role"
                            type="text"
                            :placeholder="t('clients.person_role') + '...'"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                            @input="applyFilters(false)"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                        <button
                            v-if="filterForm.person_role"
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            :title="t('common.cancel')"
                            @click="filterForm.person_role = ''; applyFilters(true)"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Filter by Status -->
                    <div class="w-full sm:w-44 shrink-0">
                        <select
                            v-model="filterForm.status"
                            :aria-label="t('clients.status')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("clients.status") }} ({{ t("common.all") }})</option>
                            <option value="published">{{ t("clients.status_published") }}</option>
                            <option value="draft">{{ t("clients.status_draft") }}</option>
                            <option value="scheduled">{{ t("clients.status_scheduled") }}</option>
                        </select>
                    </div>

                    <!-- Reset Button -->
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex items-center justify-center gap-1 h-8 px-2.5 text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-slate-200/60 dark:hover:bg-slate-800 rounded transition shrink-0"
                        @click="resetFilters"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        {{ t("common.cancel") }}
                    </button>

                    <Link
                        v-if="canCreate"
                        :href="route('clients.create')"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs shrink-0"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("clients.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">
                                {{ t("clients.info") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("clients.industry") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("clients.person") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("clients.rating") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("clients.status") }}
                            </th>
                            <th class="theme-table-header-cell">
                                {{ t("clients.published_at") }}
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
                            v-for="item in clients.data"
                            :key="item.id"
                            class="theme-table-row group"
                        >
                            <!-- Info: Logo + Name + Slug -->
                            <td class="theme-table-cell">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100 shadow-sm dark:border-slate-700 dark:bg-slate-700"
                                    >
                                        <img
                                            v-if="showClientImage(item)"
                                            :src="clientImage(item)"
                                            :alt="plainText(item.name)"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                            decoding="async"
                                            @error="markImageBroken(item.id)"
                                        />
                                        <svg
                                            v-if="!showClientImage(item)"
                                            class="h-5 w-5 text-slate-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="1.5"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"
                                            />
                                        </svg>
                                    </div>
                                    <div class="min-w-0 max-w-[360px]">
                                        <!-- FIXED: stored HTML tags render here -->
                                        <div
                                            class="theme-heading rich-content index-record-title line-clamp-2 break-words cursor-pointer text-sm font-bold leading-snug tracking-tight hover:underline"
                                            v-html="item.name"
                                            @click="openViewModal(item)"
                                        />
                                    </div>
                                </div>
                            </td>

                            <!-- Industry + Website -->
                            <td class="theme-table-cell">
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="text-xs font-semibold text-slate-700 dark:text-slate-200"
                                    >
                                        {{ item.industry || "—" }}
                                    </span>
                                    <a
                                        v-if="item.website_url"
                                        :href="item.website_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="theme-text-muted max-w-[180px] truncate text-[11px] hover:underline"
                                    >
                                        {{ item.website_url }}
                                    </a>
                                </div>
                            </td>

                            <!-- Person -->
                            <td class="theme-table-cell">
                                <div class="flex flex-col gap-0.5">
                                    <span
                                        class="text-xs font-semibold text-slate-700 dark:text-slate-200"
                                    >
                                        {{ item.person_name || "—" }}
                                    </span>
                                    <span
                                        v-if="item.person_role"
                                        class="theme-text-muted text-[11px]"
                                    >
                                        {{ item.person_role }}
                                    </span>
                                </div>
                            </td>

                            <!-- Rating -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="item.rating"
                                    class="text-xs font-semibold tracking-wider text-amber-500"
                                >
                                    {{ stars(item.rating) }}
                                </span>
                                <span v-else class="theme-text-muted text-xs">
                                    —
                                </span>
                            </td>

                            <!-- Publish Status -->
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
                                        :title="t('clients.view')"
                                        :aria-label="t('clients.view')"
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
                                        :href="route('clients.edit', item.id)"
                                        class="theme-table-action-btn theme-table-action-edit"
                                        :title="t('clients.edit')"
                                        :aria-label="t('clients.edit')"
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
                                        :title="t('clients.delete')"
                                        :aria-label="t('clients.delete')"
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

                        <tr v-if="clients.data.length === 0">
                            <td
                                colspan="8"
                                class="theme-table-cell py-12 text-center text-slate-400"
                            >
                                {{ t("clients.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="clients" noun="clients" />
        </div>

        <ClientViewModal
            :show="isViewModalOpen"
            :client="viewTarget"
            @close="closeViewModal"
            @edit="(item) => router.visit(route('clients.edit', item.id))"
        />

        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('clients.delete_title')"
            :message="t('clients.delete_message')"
            :confirm-text="t('clients.delete_confirm')"
            :cancel-text="t('clients.delete_cancel')"
            @confirm="confirmDelete"
            @close="closeDeleteModal"
        />
    </AuthenticatedLayout>
</template>