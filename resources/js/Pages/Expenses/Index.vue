<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    expenses: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({ search: "", type: "", category_id: "", vehicle_id: "", from: "", to: "" }),
    },
});

const { t } = useI18n();
const { can } = usePermissions();
const filters = ref({ ...props.filters });
const canCreate = computed(() => can("create expense"));
let filterTimeout = null;

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const visit = () =>
        router.get(
            route("expenses.index"),
            {
                search: filters.value.search || undefined,
                type: filters.value.type || undefined,
                category_id: filters.value.category_id || undefined,
                vehicle_id: filters.value.vehicle_id || undefined,
                from: filters.value.from || undefined,
                to: filters.value.to || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    if (immediate) visit();
    else filterTimeout = setTimeout(visit, 350);
};

watch(
    () => props.filters,
    (value) => {
        filters.value = { ...value };
    },
    { deep: true },
);
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('expenses.title')" />
        <PageHeader :title="t('expenses.title')" :subtitle="t('expenses.subtitle')" />
        <FlashMessage />

        <div class="theme-table-card">
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4">
                <div class="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center 2xl:flex-nowrap">
                    <label class="sr-only" for="expense-filter-category">{{ t("expenses.category") }}</label>
                    <select
                        id="expense-filter-category"
                        v-model="filters.category_id"
                        :aria-label="t('expenses.category')"
                        class="theme-form-input !h-8 min-w-[180px] flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800"
                        @change="applyFilters(true)"
                    >
                        <option value="">{{ t("expenses.category") }} ({{ t("common.all") }})</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">
                            {{ category.name }} · {{ t(`expenses.${category.type}`) }}
                        </option>
                    </select>
                    <label class="sr-only" for="expense-filter-from">{{ t("expenses.from") }}</label>
                    <input
                        id="expense-filter-from"
                        v-model="filters.from"
                        type="date"
                        :aria-label="t('expenses.from')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                    <label class="sr-only" for="expense-filter-to">{{ t("expenses.to") }}</label>
                    <input
                        id="expense-filter-to"
                        v-model="filters.to"
                        type="date"
                        :aria-label="t('expenses.to')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                    <Link
                        v-if="canCreate"
                        :href="route('expenses.create')"
                        class="theme-btn-primary !h-8 !min-w-0 shrink-0 !px-3 !text-xs"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("expenses.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("expenses.expense_number") || t("expenses.details") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.type") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.category") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.vehicle_label") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("expenses.amount") }}</th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="expense in expenses.data" :key="expense.id" class="theme-table-row">
                            <td class="theme-table-cell">
                                <Link :href="route('expenses.show', expense.id)" class="font-semibold hover:text-sky-600">
                                    {{ expense.expense_number }}
                                </Link>
                            </td>
                            <td class="theme-table-cell whitespace-nowrap">{{ expense.expense_at }}</td>
                            <td class="theme-table-cell">{{ t(`expenses.${expense.category?.type}`) }}</td>
                            <td class="theme-table-cell">{{ expense.category?.name }}</td>
                            <td class="theme-table-cell">{{ expense.vehicle?.title || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(expense.amount) }}</td>
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('expenses.show', expense.id)"
                                        class="theme-table-action-btn hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/40"
                                        :title="t('common.view')"
                                        :aria-label="t('common.view')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </Link>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="expenses.data.length === 0">
                            <td colspan="7" class="theme-table-empty">{{ t("expenses.empty") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationFooter :paginator="expenses" noun="expenses" />
        </div>
    </AuthenticatedLayout>
</template>