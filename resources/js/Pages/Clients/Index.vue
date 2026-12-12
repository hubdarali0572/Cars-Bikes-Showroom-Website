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

/* ── Filters ── */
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

/* ── Permissions ── */
const canCreate = computed(() => can("create client"));
const canEdit = computed(() => can("edit client"));
const canDelete = computed(() => can("delete client"));
const showActions = computed(() => true);

/* ── Images ── */
const brokenImages = ref({});
const markImageBroken = (clientId) => {
    brokenImages.value[clientId] = true;
};
const clientImage = (item) => item.logo ?? item.image ?? null;
const showClientImage = (item) =>
    clientImage(item) && !brokenImages.value[item.id];

/* ── Status ── */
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

const statusDotClass = (status) => {
    if (status === "published") return "bg-emerald-500";
    if (status === "scheduled") return "bg-amber-500";
    return "bg-slate-400";
};

/* ── Website: show host only, keep full URL in href/tooltip ── */
const websiteHost = (url) => {
    try {
        return new URL(url).hostname.replace(/^www\./, "");
    } catch {
        return String(url).replace(/^https?:\/\//, "").replace(/^www\./, "");
    }
};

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
                    <!-- Filter by Client Name (building icon) -->
                    <div class="relative flex-1 min-w-[150px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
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

                    <!-- Filter by Industry (tag icon) -->
                    <div class="relative flex-1 min-w-[140px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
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

                    <!-- Filter by Person Name (user icon) -->
                    <div class="relative flex-1 min-w-[150px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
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

                    <!-- Filter by Person Role (briefcase icon) -->
                    <div class="relative flex-1 min-w-[140px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z" />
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
                            <!-- Client -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
                                    </svg>
                                    {{ t("clients.name_label") }}
                                </span>
                            </th>
                            <!-- Website -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                                    </svg>
                                    {{ t("clients.website") }}
                                </span>
                            </th>
                            <!-- Contact person -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                    {{ t("clients.person") }}
                                </span>
                            </th>
                            <!-- Rating -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                    </svg>
                                    {{ t("clients.rating") }}
                                </span>
                            </th>
                            <!-- Status -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ t("clients.status") }}
                                </span>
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
                        <tr v-for="item in clients.data" :key="item.id" class="theme-table-row group">
                            <!-- Client: Logo (clickable) + Name + Industry -->
                            <td class="theme-table-cell">
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        class="flex h-14 w-14 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full bg-white p-1.5 ring-1 ring-slate-200 shadow-sm transition hover:ring-2 hover:ring-sky-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-slate-700 dark:ring-slate-600 dark:hover:ring-sky-500"
                                        :title="t('clients.view')"
                                        :aria-label="t('clients.view')"
                                        @click="openViewModal(item)"
                                    >
                                        <img
                                            v-if="showClientImage(item)"
                                            :src="clientImage(item)"
                                            :alt="plainText(item.name)"
                                            class="h-full w-full object-contain"
                                            loading="lazy"
                                            decoding="async"
                                            @error="markImageBroken(item.id)"
                                        />
                                        <svg
                                            v-else
                                            class="h-6 w-6 text-slate-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            stroke-width="1.5"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
                                        </svg>
                                    </button>

                                    <div class="flex min-w-0 max-w-[360px] flex-col gap-1">
                                        <!-- stored HTML tags render here -->
                                        <div
                                            class="theme-heading rich-content index-record-title line-clamp-2 break-words cursor-pointer text-sm font-bold leading-snug tracking-tight transition hover:text-indigo-600 dark:hover:text-blue-300"
                                            v-html="item.name"
                                            @click="openViewModal(item)"
                                        />
                                        <span
                                            v-if="item.industry"
                                            class="inline-flex w-fit max-w-full items-center gap-1 rounded-md bg-indigo-50 px-1.5 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                        >
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                                            </svg>
                                            <span class="truncate">{{ item.industry }}</span>
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- Website -->
                            <td class="theme-table-cell">
                                <a
                                    v-if="item.website_url"
                                    :href="item.website_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    :title="item.website_url"
                                    class="inline-flex max-w-[240px] items-center gap-1.5 text-xs font-medium text-sky-600 transition hover:text-sky-700 hover:underline dark:text-sky-400 dark:hover:text-sky-300"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                    </svg>
                                    <span class="truncate">{{ websiteHost(item.website_url) }}</span>
                                </a>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Contact person -->
                            <td class="theme-table-cell">
                                <div v-if="item.person_name || item.person_role" class="flex items-center gap-2">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                        </svg>
                                    </span>
                                    <div class="flex min-w-0 flex-col">
                                        <span class="truncate text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            {{ item.person_name || "—" }}
                                        </span>
                                        <span v-if="item.person_role" class="theme-text-muted truncate text-[11px]">
                                            {{ item.person_role }}
                                        </span>
                                    </div>
                                </div>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Rating (SVG stars) -->
                            <td class="theme-table-cell">
                                <div
                                    v-if="item.rating"
                                    class="inline-flex items-center gap-0.5"
                                    :title="`${item.rating} / 5`"
                                    role="img"
                                    :aria-label="`${item.rating} / 5`"
                                >
                                    <svg
                                        v-for="n in 5"
                                        :key="n"
                                        class="h-4 w-4"
                                        :class="n <= item.rating ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'"
                                        fill="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path fill-rule="evenodd" clip-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" />
                                    </svg>
                                </div>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Publish Status -->
                            <td class="theme-table-cell">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="statusClass(item.status)"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(item.status)"></span>
                                    {{ statusLabel(item.status) }}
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
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </button>

                                    <Link
                                        v-if="canEdit"
                                        :href="route('clients.edit', item.id)"
                                        class="theme-table-action-btn theme-table-action-edit"
                                        :title="t('clients.edit')"
                                        :aria-label="t('clients.edit')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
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
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="clients.data.length === 0">
                            <td colspan="6" class="theme-table-cell py-12 text-center text-slate-400">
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