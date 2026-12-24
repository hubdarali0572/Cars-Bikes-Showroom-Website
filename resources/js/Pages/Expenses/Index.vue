<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import VehicleSearchSelect from "@/Components/VehicleSearchSelect.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    expenses: { type: Object, required: true },
    dashboard: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({
            search: "",
            type: "",
            category_id: "",
            vehicle_id: "",
            method: "",
            period: "monthly",
            week: "",
            month: "",
            year: "",
            from: "",
            to: "",
        }),
    },
    categories: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
});

const { t } = useI18n();
const { can } = usePermissions();
const filters = ref({ ...props.filters });
const loading = ref(false);
const canCreate = computed(() => can("create expense"));
const canCreateCategory = computed(() => can("create expense category"));
const canExport = computed(() => can("view financial report"));

const label = (key, fallback) => {
    const value = t(key);
    return value === key ? fallback : value;
};

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(
        Number(value || 0),
    );

const compactMoney = (value) => {
    const number = Number(value || 0);
    const abs = Math.abs(number);
    if (abs >= 1_000_000_000)
        return `Rs ${(number / 1_000_000_000).toFixed(abs >= 10_000_000_000 ? 0 : 1).replace(/\.0$/, "")}B`;
    if (abs >= 1_000_000)
        return `Rs ${(number / 1_000_000).toFixed(abs >= 10_000_000 ? 1 : 2).replace(/\.?0+$/, "")}M`;
    if (abs >= 1_000) return `Rs ${(number / 1_000).toFixed(abs >= 100_000 ? 0 : 1).replace(/\.0$/, "")}K`;
    return `Rs ${Math.round(number)}`;
};

const changeText = (change) => {
    if (change === null || change === undefined) return label("expenses.change_new", "New");
    const value = Number(change);
    return `${value > 0 ? "+" : ""}${value.toFixed(1).replace(/\.0$/, "")}%`;
};

const voucherWord = (count) =>
    Number(count) === 1
        ? label("expenses.voucher_one", "voucher")
        : label("expenses.vouchers_count", "vouchers");

const statusLabel = (status) => label(`expenses.status_${status}`, String(status || "").replace(/_/g, " "));
const methodLabel = (method) =>
    label(`purchases.methods.${method}`, String(method || "—").replace(/_/g, " "));
const paidFromLabel = (methods) =>
    (methods || []).length ? methods.map((method) => methodLabel(method)).join(", ") : "—";

const periodOptions = computed(() => [
    { key: "weekly", label: label("dashboard.period_weekly", "Weekly") },
    { key: "monthly", label: label("dashboard.period_monthly", "Monthly") },
    { key: "yearly", label: label("dashboard.period_yearly", "Yearly") },
]);

const breakdown = computed(() => props.dashboard.breakdown || { total: "0.00", count: 0, items: [] });
const comparison = computed(() => props.dashboard.comparison || {});
const highlights = computed(() => props.dashboard.highlights || {});
const period = computed(() => props.dashboard.period || {});

const summaryCards = computed(() => {
    const top = highlights.value.top_category || null;
    return [
        {
            key: "total",
            title: props.dashboard.cards?.[0]?.title || label("expenses.total_expenses", "Total Expenses"),
            value: highlights.value.total ?? breakdown.value.total,
            note: `${period.value.display_from || ""} – ${period.value.display_to || ""} · ${breakdown.value.count ?? 0} ${voucherWord(breakdown.value.count ?? 0)}`,
            change: highlights.value.total_change,
        },
        {
            key: "this_month",
            title: label("expenses.this_month", "This Month"),
            value: highlights.value.this_month ?? "0.00",
            note: label("expenses.month_to_date", "Month to date"),
            change: highlights.value.this_month_change,
        },
        {
            key: "last_month",
            title: label("expenses.last_month", "Last Month"),
            value: highlights.value.last_month ?? "0.00",
            note: label("expenses.previous_calendar_month", "Previous calendar month"),
            change: null,
        },
        {
            key: "top_category",
            title: label("expenses.top_category", "Top Category"),
            value: top?.amount ?? "0.00",
            note: top?.name || "—",
            percent: top?.percent ?? 0,
        },
    ];
});

const palette = ["#0284c7", "#0f7a55", "#e0533d", "#a16207", "#7c3aed", "#475569"];
const legend = computed(() =>
    (breakdown.value.items || []).map((item, index) => ({
        ...item,
        color: palette[index % palette.length],
    })),
);

const donutRadius = 50;
const donutCircumference = 2 * Math.PI * donutRadius;
const donutSegments = computed(() => {
    const total = Number(breakdown.value.total || 0);
    if (total <= 0) return [];
    let offset = 0;
    return legend.value.map((item) => {
        const length = (Number(item.amount || 0) / total) * donutCircumference;
        const segment = {
            ...item,
            dasharray: `${length} ${donutCircumference - length}`,
            dashoffset: -offset,
        };
        offset += length;
        return segment;
    });
});

const comparisonRows = computed(() =>
    ["weekly", "monthly", "yearly"].map((key) => ({
        key,
        title: label(`dashboard.period_${key}`, key),
        total: comparison.value[key]?.total ?? "0.00",
        change: comparison.value[key]?.change ?? null,
        count: comparison.value[key]?.count ?? 0,
    })),
);
const comparisonMax = computed(() =>
    Math.max(1, ...comparisonRows.value.map((row) => Number(row.total || 0))),
);

const exportUrl = computed(() => {
    const query = { report: "general_expenses" };
    if (period.value.from) query.from = period.value.from;
    if (period.value.to) query.to = period.value.to;
    return route("reports.export", query);
});

let filterTimeout = null;
const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const visit = () => {
        const query = {
            period: filters.value.period || "monthly",
            search: filters.value.search || undefined,
            type: filters.value.type || undefined,
            category_id: filters.value.category_id || undefined,
            vehicle_id: filters.value.vehicle_id || undefined,
            method: filters.value.method || undefined,
        };
        if (query.period === "custom") {
            query.from = filters.value.from || undefined;
            query.to = filters.value.to || undefined;
        } else if (query.period === "weekly") {
            query.week = filters.value.week || undefined;
        } else if (query.period === "monthly") {
            query.month = filters.value.month || undefined;
        } else if (query.period === "yearly") {
            query.year = filters.value.year || undefined;
        }
        router.get(route(route().current("expenses.report") ? "expenses.report" : "expenses.index"), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        });
    };
    if (immediate) visit();
    else filterTimeout = setTimeout(visit, 350);
};

const onVehicleFilterChange = (value) => {
    filters.value.vehicle_id = value;
    applyFilters(!value);
};

const switchPeriod = (key) => {
    if (filters.value.period === key) return;
    filters.value.period = key;
    if (key === "custom") {
        filters.value.from = period.value.from;
        filters.value.to = period.value.to;
    }
    applyFilters(true);
};

const clearFilters = () => {
    filters.value = {
        ...filters.value,
        search: "",
        type: "",
        category_id: "",
        vehicle_id: "",
        method: "",
    };
    applyFilters(true);
};

watch(
    () => props.filters,
    (value) => {
        filters.value = { ...value };
    },
    { deep: true },
);

onUnmounted(() => clearTimeout(filterTimeout));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('expenses.title')" />
        <FlashMessage />

        <main class="expense-dashboard" :aria-busy="loading">
            <header class="dashboard-heading">
                <div class="heading-copy">
                    <h1>{{ label("permissions.groups.expenses", "Expense Management") }}</h1>
                    <p>{{ label("expenses.dashboard_subtitle", "Track, analyze, and reconcile showroom expenses across timeframes.") }}</p>
                </div>
                <div class="header-controls print:hidden">
                    <div class="period-tabs" role="group" :aria-label="label('dashboard.period_filter', 'Period filter')">
                        <button
                            v-for="option in periodOptions"
                            :key="option.key"
                            type="button"
                            class="period-tab"
                            :class="{ 'is-active': filters.period === option.key }"
                            :aria-pressed="filters.period === option.key"
                            @click="switchPeriod(option.key)"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                    <Link
                        v-if="canCreate"
                        :href="route('expenses.create')"
                        class="theme-btn-primary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ label("expenses.create_title", "Record New Expense") }}
                    </Link>
                    <Link
                        v-if="canCreateCategory"
                        :href="route('expense-categories.create')"
                        class="theme-btn-secondary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ label("expense_categories.create_title", "Add Expense Category") }}
                    </Link>
                    <a
                        v-if="canExport"
                        :href="exportUrl"
                        class="theme-btn-secondary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs"
                    >
                        {{ label("expenses.export_report", "Report (CSV)") }}
                    </a>
                </div>
            </header>

            <section class="summary-grid" :aria-label="label('expenses.summary', 'Expense summary')">
                <article v-for="card in summaryCards" :key="card.key" class="dashboard-card summary-card">
                    <div class="summary-top">
                        <h2>{{ card.title }}</h2>
                        <strong class="summary-value tabular-nums">{{ formatMoney(card.value) }}</strong>
                    </div>
                    <div class="summary-bottom">
                        <span class="summary-note">{{ card.note }}</span>
                        <span
                            v-if="card.change !== null && card.change !== undefined"
                            class="change-badge"
                            :class="{ 'is-up': card.change > 0, 'is-down': card.change < 0 }"
                        >
                            {{ changeText(card.change) }}
                        </span>
                        <span v-else-if="card.percent !== undefined" class="change-badge">
                            {{ card.percent }}% {{ label("expenses.of_total", "of total") }}
                        </span>
                    </div>
                </article>
            </section>

            <section class="charts-grid" :aria-label="label('expenses.breakdown_title', 'Expense Breakdown & Time Comparison')">
                <article class="dashboard-card chart-card">
                    <div class="panel-head">
                        <h2>{{ label("expenses.breakdown_chart", "Expense Breakdown") }}</h2>
                        <span class="panel-meta tabular-nums">{{ formatMoney(breakdown.total) }}</span>
                    </div>
                    <div class="chart-body breakdown-body">
                        <div class="donut-column">
                            <svg v-if="donutSegments.length" class="donut" viewBox="0 0 120 120" role="img" :aria-label="label('expenses.breakdown_chart', 'Expense Breakdown')">
                                <circle class="donut-track" cx="60" cy="60" :r="donutRadius" />
                                <circle
                                    v-for="segment in donutSegments"
                                    :key="segment.key"
                                    class="donut-segment"
                                    cx="60"
                                    cy="60"
                                    :r="donutRadius"
                                    :stroke="segment.color"
                                    :stroke-dasharray="segment.dasharray"
                                    :stroke-dashoffset="segment.dashoffset"
                                />
                                <text x="60" y="56" text-anchor="middle" class="donut-total">{{ compactMoney(breakdown.total) }}</text>
                                <text x="60" y="70" text-anchor="middle" class="donut-caption">{{ label("expenses.total_short", "Total") }}</text>
                            </svg>
                            <p v-else class="empty-chart">{{ label("expenses.no_totals", "No expenses for this period.") }}</p>
                        </div>
                        <ul v-if="legend.length" class="legend">
                            <li v-for="item in legend" :key="item.key">
                                <span class="legend-dot" :style="{ backgroundColor: item.color }" />
                                <span class="legend-name">{{ item.name }}</span>
                                <span class="legend-amount tabular-nums">{{ formatMoney(item.amount) }}</span>
                                <span class="legend-percent tabular-nums">{{ item.percent }}%</span>
                            </li>
                        </ul>
                    </div>
                </article>

                <article class="dashboard-card chart-card">
                    <div class="panel-head">
                        <h2>{{ label("expenses.comparison_chart", "Time Comparison") }}</h2>
                        <span class="panel-meta">{{ label("expenses.vs_previous", "vs previous period") }}</span>
                    </div>
                    <div class="chart-body comparison-body">
                        <div v-for="row in comparisonRows" :key="row.key" class="comparison-row">
                            <div class="comparison-label">
                                <span>{{ row.title }}</span>
                                <small>{{ row.count }} {{ voucherWord(row.count) }}</small>
                            </div>
                            <div class="bar-track">
                                <div
                                    class="bar-fill"
                                    :style="{ width: `${(Number(row.total || 0) / comparisonMax) * 100}%` }"
                                />
                            </div>
                            <div class="comparison-figure">
                                <strong class="tabular-nums">{{ formatMoney(row.total) }}</strong>
                                <em :class="{ 'is-up': row.change > 0, 'is-down': row.change < 0 }">{{ changeText(row.change) }}</em>
                            </div>
                        </div>
                    </div>
                </article>
            </section>

            <section class="dashboard-card table-panel" :aria-label="label('expenses.voucher_list', 'Expense Voucher List')">
                <div class="panel-head">
                    <h2>{{ label("expenses.voucher_list", "Expense Voucher List") }}</h2>
                    <span class="panel-meta tabular-nums">
                        {{ period.display_from }} – {{ period.display_to }} · {{ formatMoney(breakdown.total) }}
                    </span>
                </div>

                <div class="table-filters print:hidden" :aria-label="label('expenses.filters', 'Filters')">
                    <label class="field">
                        <span>{{ label("expenses.search_placeholder", "Search expense number or description") }}</span>
                        <input
                            v-model="filters.search"
                            type="search"
                            class="theme-form-input !h-8 !text-xs"
                            @input="applyFilters()"
                            @keydown.enter.prevent="applyFilters(true)"
                        />
                    </label>
                    <label class="field">
                        <span>{{ label("expenses.from", "From") }}</span>
                        <input
                            v-model="filters.from"
                            type="date"
                            class="theme-form-input !h-8 !text-xs"
                            @change="switchPeriod('custom')"
                        />
                    </label>
                    <label class="field">
                        <span>{{ label("expenses.to", "To") }}</span>
                        <input
                            v-model="filters.to"
                            type="date"
                            class="theme-form-input !h-8 !text-xs"
                            @change="switchPeriod('custom')"
                        />
                    </label>
                    <label class="field">
                        <span>{{ label("expenses.category", "Category") }}</span>
                        <select v-model="filters.category_id" class="theme-form-input !h-8 !text-xs" @change="applyFilters(true)">
                            <option value="">{{ label("expenses.all_categories", "All Categories") }}</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">
                                {{ category.name }} · {{ label(`expenses.${category.type}`, category.type) }}
                            </option>
                        </select>
                    </label>
                    <label class="field">
                        <span>{{ label("expenses.payment_mode", "Payment Mode") }}</span>
                        <select v-model="filters.method" class="theme-form-input !h-8 !text-xs" @change="applyFilters(true)">
                            <option value="">{{ label("common.all", "All") }}</option>
                            <option v-for="method in paymentMethods" :key="method" :value="method">
                                {{ methodLabel(method) }}
                            </option>
                        </select>
                    </label>
                    <label class="field">
                        <span>{{ label("expenses.type", "Expense type") }}</span>
                        <select v-model="filters.type" class="theme-form-input !h-8 !text-xs" @change="applyFilters(true)">
                            <option value="">{{ label("common.all", "All") }}</option>
                            <option value="vehicle">{{ label("expenses.vehicle", "Vehicle expense") }}</option>
                            <option value="general">{{ label("expenses.general", "General showroom expense") }}</option>
                        </select>
                    </label>
                    <label class="field vehicle-field">
                        <span>{{ label("expenses.vehicle_label", "Vehicle") }}</span>
                        <VehicleSearchSelect
                            id="expense-filter-vehicle"
                            :model-value="filters.vehicle_id"
                            :vehicles="vehicles"
                            :placeholder="label('expenses.vehicle_search_placeholder', 'Search vehicles with expenses')"
                            :no-results-text="label('expenses.no_expense_vehicles', 'No vehicles with recorded expenses.')"
                            :aria-label="label('expenses.vehicle_label', 'Vehicle')"
                            @update:model-value="onVehicleFilterChange"
                        />
                    </label>
                    <button type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs clear-btn" @click="clearFilters">
                        {{ label("common.clear", "Clear") }}
                    </button>
                </div>

                <div class="theme-table-wrap">
                    <table class="theme-table expense-vouchers-table">
                        <thead>
                            <tr class="theme-table-header">
                                <th class="theme-table-header-cell">{{ label("expenses.voucher_number", "Voucher #") }}</th>
                                <th class="theme-table-header-cell">{{ label("expenses.date_short", "Date") }}</th>
                                <th class="theme-table-header-cell">{{ label("expenses.category", "Expense Category") }}</th>
                                <th class="theme-table-header-cell">{{ label("expenses.description_payee", "Description / Payee") }}</th>
                                <th class="theme-table-header-cell text-end">{{ label("expenses.amount", "Amount") }}</th>
                                <th class="theme-table-header-cell">{{ label("expenses.paid_from", "Paid From") }}</th>
                                <th class="theme-table-header-cell">{{ label("expenses.approved_by", "Approved By") }}</th>
                                <th class="theme-table-header-cell">{{ label("expenses.status_label", "Status") }}</th>
                                <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-end">
                                    {{ t("common.actions") }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="theme-table-divide">
                            <tr v-for="expense in expenses.data || []" :key="expense.id" class="theme-table-row">
                                <td class="theme-table-cell whitespace-nowrap">
                                    <Link :href="route('expenses.show', expense.id)" class="font-semibold tabular-nums hover:text-sky-600">
                                        {{ expense.expense_number }}
                                    </Link>
                                </td>
                                <td class="theme-table-cell whitespace-nowrap tabular-nums">{{ expense.expense_at }}</td>
                                <td class="theme-table-cell">{{ expense.category?.name || "—" }}</td>
                                <td class="theme-table-cell expense-description">
                                    <span>{{ expense.description || expense.vehicle?.title || "—" }}</span>
                                    <small v-if="expense.vehicle?.title && expense.description">{{ expense.vehicle.title }}</small>
                                </td>
                                <td class="theme-table-cell text-end font-semibold tabular-nums">{{ formatMoney(expense.amount) }}</td>
                                <td class="theme-table-cell whitespace-nowrap">{{ paidFromLabel(expense.paid_from) }}</td>
                                <td class="theme-table-cell whitespace-nowrap">{{ expense.approved_by || "—" }}</td>
                                <td class="theme-table-cell whitespace-nowrap">
                                    <span class="status-badge" :class="`is-${expense.status}`">{{ statusLabel(expense.status) }}</span>
                                </td>
                                <td class="theme-table-cell theme-table-sticky-actions-cell text-end">
                                    <div class="theme-table-actions justify-end">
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
                            <tr v-if="!(expenses.data || []).length">
                                <td colspan="9" class="theme-table-empty">{{ label("expenses.empty", "No expenses found.") }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationFooter :paginator="expenses" noun="expenses" />
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.expense-dashboard {
    --ink: var(--color-heading);
    --accent: var(--color-info-text);
    --line: var(--color-border);
    --muted: var(--color-text-muted);
    --surface: var(--color-surface);
    --soft: var(--color-badge-bg);
    --gain: #0f7a55;
    --loss: #e0533d;
    padding: 0;
    color: var(--color-text);
    transition: opacity 140ms ease;
}
.expense-dashboard[aria-busy="true"] { opacity: 0.7; }
.dashboard-card {
    min-width: 0;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--surface);
    box-shadow: var(--shadow-card);
}

.dashboard-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.65rem;
    padding-bottom: 0.65rem;
    border-bottom: 1px solid var(--line);
}
.heading-copy h1 {
    margin: 0;
    color: var(--ink);
    font-size: clamp(1.2rem, 1.8vw, 1.5rem);
    font-weight: 700;
    letter-spacing: -0.02em;
    text-align: left;
}
.heading-copy p {
    margin: 0.2rem 0 0;
    font-size: 0.78rem;
    color: var(--muted);
    text-align: left;
}
.header-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.45rem;
}
.period-tabs {
    display: inline-flex;
    align-items: stretch;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--soft);
}
.period-tab {
    border: 0;
    background: transparent;
    color: var(--muted);
    cursor: pointer;
    font-size: 0.72rem;
    font-weight: 600;
    height: 2rem;
    padding: 0 0.7rem;
    white-space: nowrap;
    transition: background 150ms ease, color 150ms ease;
}
.period-tab + .period-tab { border-left: 1px solid var(--line); }
.period-tab:hover { color: var(--ink); }
.period-tab.is-active { background: var(--accent); color: #ffffff; }

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.65rem;
    margin-top: 0.7rem;
}
.summary-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.6rem;
    padding: 0.75rem 0.85rem;
    min-height: 92px;
}
.summary-top,
.summary-bottom {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem;
    min-width: 0;
}
.summary-top h2 {
    margin: 0;
    min-width: 0;
    color: var(--muted);
    font-size: 0.74rem;
    font-weight: 600;
    text-align: left;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.summary-value {
    flex: none;
    color: var(--accent);
    font-size: 1.16rem;
    font-weight: 800;
    line-height: 1.2;
    text-align: right;
    overflow-wrap: anywhere;
}
.summary-bottom {
    padding-top: 0.45rem;
    border-top: 1px solid var(--line);
    font-size: 0.66rem;
}
.summary-note {
    min-width: 0;
    color: var(--muted);
    text-align: left;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.change-badge {
    flex: none;
    font-weight: 700;
    text-align: right;
    color: var(--muted);
    white-space: nowrap;
}
.change-badge.is-up { color: var(--loss); }
.change-badge.is-down { color: var(--gain); }

.charts-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
    margin-top: 0.65rem;
    align-items: stretch;
}
.chart-card {
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    min-height: 2.2rem;
    padding: 0.45rem 0.75rem;
    border-bottom: 1px solid var(--line);
    background: var(--soft);
}
.panel-head h2 {
    margin: 0;
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--ink);
    text-align: left;
}
.panel-meta {
    flex: none;
    font-size: 0.68rem;
    color: var(--muted);
    text-align: right;
}
.chart-body {
    flex: 1;
    padding: 0.75rem;
    min-height: 210px;
}
.breakdown-body {
    display: grid;
    grid-template-columns: 124px minmax(0, 1fr);
    align-items: center;
    gap: 0.85rem;
}
.donut-column { display: flex; justify-content: center; }
.donut { width: 118px; height: 118px; transform: rotate(-90deg); }
.donut-track { fill: none; stroke: var(--line); stroke-width: 14; }
.donut-segment { fill: none; stroke-width: 14; }
.donut-total {
    transform: rotate(90deg);
    transform-origin: 60px 60px;
    fill: var(--ink);
    font-size: 10px;
    font-weight: 800;
}
.donut-caption {
    transform: rotate(90deg);
    transform-origin: 60px 60px;
    fill: var(--muted);
    font-size: 6px;
}
.empty-chart {
    margin: 0;
    text-align: center;
    font-size: 0.72rem;
    color: var(--muted);
}
.legend {
    display: grid;
    gap: 0.45rem;
    margin: 0;
    padding: 0;
    list-style: none;
}
.legend li {
    display: grid;
    grid-template-columns: 0.55rem minmax(0, 1fr) auto auto;
    align-items: baseline;
    gap: 0.45rem;
    font-size: 0.72rem;
}
.legend-dot { width: 0.55rem; height: 0.55rem; border-radius: 2px; align-self: center; }
.legend-name {
    color: var(--ink);
    text-align: left;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.legend-amount { color: var(--ink); text-align: right; white-space: nowrap; }
.legend-percent { color: var(--muted); min-width: 2.8rem; text-align: right; white-space: nowrap; }

.comparison-body {
    display: grid;
    align-content: space-evenly;
    gap: 0.85rem;
}
.comparison-row {
    display: grid;
    grid-template-columns: 112px minmax(0, 1fr) 130px;
    align-items: center;
    gap: 0.65rem;
}
.comparison-label { display: grid; gap: 0.1rem; text-align: left; }
.comparison-label span { font-size: 0.74rem; font-weight: 600; color: var(--ink); }
.comparison-label small { font-size: 0.64rem; color: var(--muted); }
.bar-track {
    height: 0.55rem;
    border-radius: 999px;
    background: var(--soft);
    overflow: hidden;
}
.bar-fill {
    height: 100%;
    border-radius: 999px;
    background: var(--accent);
    min-width: 0;
}
.comparison-figure { display: grid; justify-items: end; gap: 0.1rem; text-align: right; }
.comparison-figure strong { font-size: 0.78rem; color: var(--ink); }
.comparison-figure em {
    font-size: 0.64rem;
    font-style: normal;
    font-weight: 700;
    color: var(--muted);
}
.comparison-figure em.is-up { color: var(--loss); }
.comparison-figure em.is-down { color: var(--gain); }

.table-panel { margin-top: 0.65rem; overflow: hidden; }
.table-filters {
    display: grid;
    grid-template-columns: minmax(180px, 1.6fr) repeat(2, minmax(130px, 1fr)) minmax(150px, 1.2fr) repeat(3, minmax(125px, 1fr)) auto;
    gap: 0.5rem;
    align-items: end;
    padding: 0.65rem 0.75rem;
    border-bottom: 1px solid var(--line);
    background: var(--surface);
}
.field { display: grid; gap: 0.25rem; min-width: 0; }
.field > span {
    font-size: 0.66rem;
    font-weight: 600;
    color: var(--muted);
    text-align: left;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.vehicle-field :deep(.theme-form-input) { height: 2rem; font-size: 0.75rem; }
.clear-btn { height: 2rem; }

.expense-vouchers-table .theme-table-header-cell { padding: 0.45rem 0.6rem; font-size: 0.68rem; text-align: left; }
.expense-vouchers-table .theme-table-cell { padding: 0.38rem 0.6rem; font-size: 0.72rem; text-align: left; }
.expense-vouchers-table .text-end { text-align: right; }
.expense-description { max-width: 240px; overflow-wrap: anywhere; }
.expense-description small { display: block; color: var(--muted); font-size: 0.65rem; }
.status-badge {
    display: inline-block;
    padding: 0.1rem 0.42rem;
    border-radius: 999px;
    font-size: 0.65rem;
    font-weight: 700;
    white-space: nowrap;
}
.status-badge.is-paid { background: rgba(15, 122, 85, 0.12); color: var(--gain); }
.status-badge.is-partial { background: rgba(2, 132, 199, 0.12); color: var(--accent); }
.status-badge.is-unpaid { background: rgba(224, 83, 61, 0.12); color: var(--loss); }

@media (max-width: 1200px) {
    .table-filters { grid-template-columns: repeat(4, minmax(130px, 1fr)); }
    .clear-btn { justify-self: start; }
}
@media (max-width: 1023px) {
    .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 899px) {
    .charts-grid { grid-template-columns: 1fr; }
}
@media (max-width: 639px) {
    .summary-grid { grid-template-columns: 1fr; }
    .table-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .header-controls { width: 100%; }
    .breakdown-body { grid-template-columns: 1fr; }
    .comparison-row { grid-template-columns: 90px minmax(0, 1fr) 110px; gap: 0.4rem; }
}
@media print {
    .header-controls, .table-filters, .theme-table-sticky-actions-cell, .theme-table-sticky-actions-header { display: none; }
    .charts-grid { grid-template-columns: 1fr; }
}
</style>
