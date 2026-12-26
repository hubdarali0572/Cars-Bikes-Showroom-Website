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
    purchases: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({ search: "", from: "", to: "" }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();
const filters = ref({ ...props.filters });
const canCreate = computed(() => can("create purchase"));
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
            route("purchases.index"),
            {
                search: filters.value.search || undefined,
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
        <Head :title="t('purchases.title')" />
        <PageHeader :title="t('purchases.title')" :subtitle="t('purchases.subtitle')" />
        <FlashMessage />

        <div class="theme-table-card">
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4">
                <div class="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center 2xl:flex-nowrap">
                    <input
                        v-model="filters.search"
                        type="search"
                        class="theme-form-input !h-8 min-w-[180px] flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800"
                        :placeholder="t('purchases.search_placeholder')"
                        @input="applyFilters(false)"
                        @keydown.enter.prevent="applyFilters(true)"
                    />
                    <label class="sr-only" for="purchase-filter-from">{{ t("purchases.from") }}</label>
                    <input
                        id="purchase-filter-from"
                        v-model="filters.from"
                        type="date"
                        :aria-label="t('purchases.from')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                    <label class="sr-only" for="purchase-filter-to">{{ t("purchases.to") }}</label>
                    <input
                        id="purchase-filter-to"
                        v-model="filters.to"
                        type="date"
                        :aria-label="t('purchases.to')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                    <Link
                        v-if="canCreate"
                        :href="route('purchases.create')"
                        class="theme-btn-primary !h-8 !min-w-0 shrink-0 !px-3 !text-xs"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("purchases.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("purchases.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.vehicle") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.supplier") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("purchases.total") }}</th>
                            <th class="theme-table-header-cell text-end">Down Payment</th>
                            <th class="theme-table-header-cell text-center">Total Inst.</th>
                            <th class="theme-table-header-cell text-center">Paid</th>
                            <th class="theme-table-header-cell text-center">Pending</th>
                            <th class="theme-table-header-cell text-end">Total Paid</th>
                            <th class="theme-table-header-cell text-end">{{ t("purchases.due") }}</th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="purchase in purchases.data" :key="purchase.id" class="theme-table-row">
                           
                            <td class="theme-table-cell whitespace-nowrap">{{ purchase.purchased_at_display || purchase.purchased_at }}</td>
                            <td class="theme-table-cell">
                                <template v-if="purchase.is_multi_vehicle && purchase.items?.length">
                                    <div v-for="(line, idx) in purchase.items" :key="line.vehicle?.id || idx" class="whitespace-nowrap">
                                        {{ line.vehicle?.title || "-" }}
                                    </div>
                                </template>
                                <template v-else>{{ purchase.vehicle?.title || "-" }}</template>
                            </td>
                            <td class="theme-table-cell">{{ purchase.party?.name || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums whitespace-nowrap">{{ formatMoney(purchase.total_amount) }}</td>
                            <td class="theme-table-cell text-end tabular-nums whitespace-nowrap">
                                {{ Number(purchase.down_payment || 0) > 0 ? formatMoney(purchase.down_payment) : "-" }}
                            </td>
                            <td class="theme-table-cell text-center">
                                <Link
                                    v-if="(purchase.installment_count || 0) > 0"
                                    :href="route('purchases.show', purchase.id) + '#installments'"
                                    class="inline-flex min-w-7 items-center justify-center rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-700 hover:bg-sky-200 dark:bg-sky-900/40 dark:text-sky-300"
                                    title="View installment schedule"
                                >
                                    {{ purchase.installment_count }}
                                </Link>
                                <span v-else class="text-slate-400">-</span>
                            </td>
                            <td class="theme-table-cell text-center tabular-nums">
                                <span v-if="(purchase.installment_count || 0) > 0" class="inline-flex min-w-6 items-center justify-center rounded-full bg-emerald-100 px-1.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">{{ purchase.paid_installments_count || 0 }}</span>
                                <span v-else class="text-slate-400">-</span>
                            </td>
                            <td class="theme-table-cell text-center tabular-nums">
                                <span v-if="(purchase.installment_count || 0) > 0" class="inline-flex min-w-6 items-center justify-center rounded-full bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ purchase.pending_installments_count || 0 }}</span>
                                <span v-else class="text-slate-400">-</span>
                            </td>
                            <td class="theme-table-cell text-end tabular-nums whitespace-nowrap font-medium text-emerald-700 dark:text-emerald-300">{{ formatMoney(purchase.paid_amount) }}</td>
                            <td class="theme-table-cell text-end tabular-nums whitespace-nowrap" :class="Number(purchase.due_amount || 0) > 0 ? 'font-semibold text-amber-700 dark:text-amber-300' : ''">{{ formatMoney(purchase.due_amount) }}</td>
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('purchases.show', purchase.id)"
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
                        <tr v-if="purchases.data.length === 0">
                            <td colspan="12" class="theme-table-empty">{{ t("purchases.empty") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationFooter :paginator="purchases" noun="purchases" />
        </div>
    </AuthenticatedLayout>
</template>
