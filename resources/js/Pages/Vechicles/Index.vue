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

const canCreate = computed(() => can("create vehicle"));
const canEdit = computed(() => can("edit vehicle"));
const canDelete = computed(() => can("delete vehicle"));

const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

/* Extra columns shown after Vehicle and Condition. */
const detailColumns = [
    { key: "registration_city", label: "vehicles.registration_city" },
    { key: "registration_number", label: "vehicles.registration_number" },
    { key: "engine_number", label: "vehicles.engine_number" },
    { key: "chassis_number", label: "vehicles.chassis_number" },
    { key: "color", label: "vehicles.color" },
];

const cellValue = (value) =>
    value === null || value === undefined || String(value).trim() === ""
        ? "—"
        : String(value);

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
                <div class="flex flex-col sm:flex-row sm:flex-wrap xl:flex-nowrap items-stretch sm:items-center gap-2.5">
                    <div class="relative flex-1 min-w-[180px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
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

                    <div class="w-full sm:w-40 shrink-0">
                        <select
                            v-model="filterForm.category_id"
                            :aria-label="t('vehicles.category')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.category") }} ({{ t("common.all") }})</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ plainText(cat.name) }}
                            </option>
                        </select>
                    </div>

                    <div class="w-full sm:w-36 shrink-0">
                        <select
                            v-model="filterForm.condition"
                            :aria-label="t('vehicles.condition')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.condition") }} ({{ t("common.all") }})</option>
                            <option value="new">{{ t("vehicles.condition_new") }}</option>
                            <option value="used">{{ t("vehicles.condition_used") }}</option>
                        </select>
                    </div>

                    <div class="w-full sm:w-36 shrink-0">
                        <select
                            v-model="filterForm.status"
                            :aria-label="t('vehicles.status')"
                            class="theme-form-input !h-8 w-full text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 pr-7"
                            @change="applyFilters(true)"
                        >
                            <option value="">{{ t("vehicles.status") }} ({{ t("common.all") }})</option>
                            <option value="available">{{ t("vehicles.status_available") }}</option>
                            <option value="booked">{{ t("vehicles.status_booked") }}</option>
                            <option value="sold">{{ t("vehicles.status_sold") }}</option>
                        </select>
                    </div>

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
                            <th class="theme-table-header-cell">{{ t("vehicles.vehicle") }}</th>
                            <th class="theme-table-header-cell">{{ t("vehicles.condition") }}</th>
                            <th
                                v-for="col in detailColumns"
                                :key="col.key"
                                class="theme-table-header-cell"
                            >
                                {{ t(col.label) }}
                            </th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr
                            v-for="item in vehicles.data"
                            :key="item.id"
                            class="theme-table-row group"
                        >
                            <!-- Vehicle -->
                            <td class="theme-table-cell">
                                <div class="flex items-center gap-2.5">
                                    <div class="min-w-0">
                                        <div
                                            class="theme-heading index-record-title line-clamp-1 break-words cursor-pointer text-sm font-bold leading-snug tracking-tight hover:underline"
                                            @click="openViewModal(item)"
                                        >
                                            {{ plainText(item.title) }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ plainText(item.brand?.name) }}
                                            {{ plainText(item.model?.name) }}
                                            · {{ item.year }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Condition -->
                            <td class="theme-table-cell">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    {{ item.condition ? t(`vehicles.condition_${item.condition}`) : "" }}
                                </span>
                            </td>

                            <!-- Registration city, Registration number, Engine number, Chassis number, Color -->
                            <td
                                v-for="col in detailColumns"
                                :key="col.key"
                                class="theme-table-cell"
                            >
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                    {{ cellValue(item[col.key]) }}
                                </span>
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
                                            <path d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" stroke-linecap="round" stroke-linejoin="round" />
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
                                            <path d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="vehicles.data.length === 0">
                            <td :colspan="detailColumns.length + 3" class="theme-table-cell py-12 text-center text-slate-400">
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