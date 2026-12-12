<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import VehicleViewModal from "@/Components/Vechicles/VechicleViewModal.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    vehicles: Object,
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({
            title: "",
            category_id: "",
            brand_id: "",
            status: "",
            condition: "",
        }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    search: ["m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"],
    car: [
        "M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
    ],
    grid: [
        "M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z",
    ],
    tag: [
        "M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z",
        "M6 6h.008v.008H6V6z",
    ],
    sparkles: [
        "M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z",
    ],
    check: ["M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"],
    pin: [
        "M15 10.5a3 3 0 11-6 0 3 3 0 016 0z",
        "M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z",
    ],
    idcard: [
        "M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z",
    ],
    cog: [
        "M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z",
        "M15 12a3 3 0 11-6 0 3 3 0 016 0z",
    ],
    hash: ["M5.25 8.25h15m-16.5 7.5h15m-1.8-13.5l-3.9 19.5m-2.1-19.5l-3.9 19.5"],
    swatch: [
        "M4.098 19.902a3.75 3.75 0 005.304 0l6.401-6.402M6.75 21A3.75 3.75 0 013 17.25V4.125C3 3.504 3.504 3 4.125 3h5.25c.621 0 1.125.504 1.125 1.125v4.072M6.75 21a3.75 3.75 0 003.75-3.75V8.197M6.75 21h13.125c.621 0 1.125-.504 1.125-1.125v-5.25c0-.621-.504-1.125-1.125-1.125h-4.072M10.5 8.197l2.88-2.88c.438-.439 1.15-.439 1.59 0l3.712 3.713c.44.44.44 1.152 0 1.59l-2.879 2.88M6.75 17.25h.008v.008H6.75v-.008z",
    ],
};

/* ── Filters ── */
const emptyFilters = () => ({
    title: "",
    category_id: "",
    brand_id: "",
    status: "",
    condition: "",
});

const filterForm = ref({ ...emptyFilters(), ...(props.filters ?? {}) });

const hasActiveFilters = computed(() =>
    Object.values(filterForm.value).some((v) => !!v),
);

let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const run = () => {
        const query = {};
        Object.entries(filterForm.value).forEach(([key, value]) => {
            if (value) query[key] = value;
        });
        router.get(route("vehicles.index"), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    if (immediate) run();
    else filterTimeout = setTimeout(run, 350);
};

const resetFilters = () => {
    filterForm.value = emptyFilters();
    applyFilters(true);
};

watch(
    () => props.filters,
    (val) => {
        if (val) filterForm.value = { ...emptyFilters(), ...val };
    },
    { deep: true },
);

/* ── Permissions ── */
const canCreate = computed(() => can("create vehicle"));
const canEdit = computed(() => can("edit vehicle"));
const canDelete = computed(() => can("delete vehicle"));

/* ── Modals ── */
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

/* Extra columns shown after Vehicle, Condition and Status. */
const detailColumns = [
    { key: "registration_city", label: "vehicles.registration_city", icon: "pin", mono: false },
    { key: "registration_number", label: "vehicles.registration_number", icon: "idcard", mono: true },
    { key: "engine_number", label: "vehicles.engine_number", icon: "cog", mono: true },
    { key: "chassis_number", label: "vehicles.chassis_number", icon: "hash", mono: true },
    { key: "color", label: "vehicles.color", icon: "swatch", mono: false },
];

const hasValue = (value) =>
    !(value === null || value === undefined || String(value).trim() === "");

/* ── Vehicle subtitle: "Brand Model · Year" without stray separators ── */
const vehicleSubtitle = (item) => {
    const name = [plainText(item.brand?.name), plainText(item.model?.name)]
        .filter(Boolean)
        .join(" ");
    return [name, item.year].filter(Boolean).join(" · ");
};

/* ── Condition / status styling ── */
const conditionClass = (condition) =>
    condition === "new"
        ? "bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300"
        : "bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300";

const statusClass = (status) => {
    if (status === "available") {
        return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
    }
    if (status === "booked") {
        return "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300";
    }
    if (status === "sold") {
        return "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";
    }
    return "bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300";
};

const statusDotClass = (status) => {
    if (status === "available") return "bg-emerald-500";
    if (status === "booked") return "bg-amber-500";
    if (status === "sold") return "bg-rose-500";
    return "bg-slate-400";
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
        router.delete(route("vehicles.destroy", deleteTarget.value.id), {
            onSuccess: () => closeDeleteModal(),
            onFinish: () => closeDeleteModal(),
        });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('vehicles.page_title')" />

        <PageHeader :title="t('vehicles.page_title')" :subtitle="t('vehicles.page_subtitle')" />

        <FlashMessage />

        <div class="theme-table-card">
            <!-- Filter bar -->
            <div class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 p-3 sm:px-4">
                <div class="flex flex-col sm:flex-row sm:flex-wrap 2xl:flex-nowrap items-stretch sm:items-center gap-2.5">
                    <!-- Title search -->
                    <div class="relative flex-1 min-w-[180px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path v-for="(d, i) in icons.search" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                            </svg>
                        </span>
                        <input
                            v-model="filterForm.title"
                            type="text"
                            :placeholder="t('vehicles.search_placeholder')"
                            class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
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

                    <!-- Category -->
                    <div class="relative w-full sm:w-44 shrink-0">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path v-for="(d, i) in icons.grid" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.category_id"
                            :aria-label="t('vehicles.category')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pl-8 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.category") }} ({{ t("common.all") }})</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ plainText(cat.name) }}
                            </option>
                        </select>
                    </div>

                    <!-- Brand -->
                    <div v-if="brands.length" class="relative w-full sm:w-40 shrink-0">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path v-for="(d, i) in icons.tag" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.brand_id"
                            :aria-label="t('vehicles.brand')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pl-8 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.brand") }} ({{ t("common.all") }})</option>
                            <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                                {{ plainText(brand.name) }}
                            </option>
                        </select>
                    </div>

                    <!-- Condition -->
                    <div class="relative w-full sm:w-40 shrink-0">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path v-for="(d, i) in icons.sparkles" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.condition"
                            :aria-label="t('vehicles.condition')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pl-8 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.condition") }} ({{ t("common.all") }})</option>
                            <option value="new">{{ t("vehicles.condition_new") }}</option>
                            <option value="used">{{ t("vehicles.condition_used") }}</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="relative w-full sm:w-40 shrink-0">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path v-for="(d, i) in icons.check" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                            </svg>
                        </span>
                        <select
                            v-model="filterForm.status"
                            :aria-label="t('vehicles.status')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pl-8 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.status") }} ({{ t("common.all") }})</option>
                            <option value="available">{{ t("vehicles.status_available") }}</option>
                            <option value="booked">{{ t("vehicles.status_booked") }}</option>
                            <option value="sold">{{ t("vehicles.status_sold") }}</option>
                        </select>
                    </div>

                    <!-- Reset -->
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
                        :href="route('vehicles.create')"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs shrink-0"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("vehicles.add_vehicle") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <!-- Vehicle -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.car" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("vehicles.vehicle") }}
                                </span>
                            </th>
                            <!-- Condition -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.sparkles" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("vehicles.condition") }}
                                </span>
                            </th>
                            <!-- Status -->
                            <th class="theme-table-header-cell">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons.check" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t("vehicles.status") }}
                                </span>
                            </th>
                            <!-- Detail columns -->
                            <th
                                v-for="col in detailColumns"
                                :key="col.key"
                                class="theme-table-header-cell"
                            >
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                        <path v-for="(d, i) in icons[col.icon]" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                    {{ t(col.label) }}
                                </span>
                            </th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="item in vehicles.data" :key="item.id" class="theme-table-row group">
                            <!-- Vehicle -->
                            <td class="theme-table-cell">
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 ring-1 ring-slate-200 transition hover:text-sky-600 hover:ring-sky-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-slate-700 dark:text-slate-300 dark:ring-slate-600 dark:hover:text-sky-400 dark:hover:ring-sky-500"
                                        :title="t('vehicles.view')"
                                        :aria-label="t('vehicles.view')"
                                        @click="openViewModal(item)"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                            <path v-for="(d, i) in icons.car" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                        </svg>
                                    </button>
                                    <div class="min-w-0 max-w-[280px]">
                                        <div
                                            class="theme-heading index-record-title line-clamp-1 break-words cursor-pointer text-sm font-bold leading-snug tracking-tight transition hover:text-indigo-600 dark:hover:text-blue-300"
                                            @click="openViewModal(item)"
                                        >
                                            {{ plainText(item.title) }}
                                        </div>
                                        <div
                                            v-if="vehicleSubtitle(item)"
                                            class="line-clamp-1 text-[11px] text-slate-500 dark:text-slate-400"
                                        >
                                            {{ vehicleSubtitle(item) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Condition -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="item.condition"
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="conditionClass(item.condition)"
                                >
                                    {{ t(`vehicles.condition_${item.condition}`) }}
                                </span>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Status -->
                            <td class="theme-table-cell">
                                <span
                                    v-if="item.status"
                                    class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-semibold"
                                    :class="statusClass(item.status)"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(item.status)"></span>
                                    {{ t(`vehicles.status_${item.status}`) }}
                                </span>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Registration city, number, engine, chassis, color -->
                            <td
                                v-for="col in detailColumns"
                                :key="col.key"
                                class="theme-table-cell"
                            >
                                <span
                                    v-if="hasValue(item[col.key])"
                                    class="whitespace-nowrap text-xs font-semibold text-slate-700 dark:text-slate-200"
                                    :class="{ 'font-mono': col.mono }"
                                >
                                    {{ item[col.key] }}
                                </span>
                                <span v-else class="theme-text-muted text-xs">—</span>
                            </td>

                            <!-- Actions -->
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <button
                                        type="button"
                                        class="theme-table-action-btn hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40"
                                        :title="t('vehicles.view')"
                                        :aria-label="t('vehicles.view')"
                                        @click="openViewModal(item)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </button>

                                    <Link
                                        v-if="canEdit"
                                        :href="route('vehicles.edit', item.id)"
                                        class="theme-table-action-btn theme-table-action-edit"
                                        :title="t('vehicles.edit')"
                                        :aria-label="t('vehicles.edit')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                        </svg>
                                    </Link>

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="theme-table-action-btn theme-table-action-delete"
                                        :title="t('vehicles.delete')"
                                        :aria-label="t('vehicles.delete')"
                                        @click="openDeleteModal(item)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="vehicles.data.length === 0">
                            <td :colspan="detailColumns.length + 4" class="theme-table-cell py-12 text-center text-slate-400">
                                {{ t("vehicles.empty") }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PaginationFooter :paginator="vehicles" :noun="t('vehicles.noun')" />
        </div>

        <VehicleViewModal
            :show="isViewModalOpen"
            :vehicle="viewTarget"
            @close="closeViewModal"
            @edit="(item) => router.visit(route('vehicles.edit', item.id))"
        />

        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('vehicles.delete_title')"
            :message="t('vehicles.delete_message')"
            :confirm-text="t('vehicles.delete_confirm')"
            :cancel-text="t('vehicles.delete_cancel')"
            @confirm="confirmDelete"
            @close="closeDeleteModal"
        />
    </AuthenticatedLayout>
</template>