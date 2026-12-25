<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    stats: { type: Object, required: true },
    canView: { type: Object, required: true },
    quickActions: { type: Object, required: true },
    recent: { type: Object, required: true },
    financialMonth: { type: String, required: true },
    period: { type: Object, required: true },
    analytics: { type: Object, required: true },
});

const { t } = useI18n();
const page = usePage();
const locale = computed(() => page.props.locale || "en");

const loading = ref(false);
const activePeriod = ref(props.period.period);
const week = ref(props.period.week);
const month = ref(props.period.month);
const year = ref(props.period.year);
const from = ref(props.period.from);
const to = ref(props.period.to);
const chartView = ref(props.period.chart_view || "monthly");

watch(
    () => props.period,
    (period) => {
        activePeriod.value = period.period;
        week.value = period.week;
        month.value = period.month;
        year.value = period.year;
        from.value = period.from;
        to.value = period.to;
        chartView.value = period.chart_view || (period.period === "weekly" ? "weekly" : "monthly");
    },
);

const label = (key, fallback) => {
    const value = t(key);
    return value === key ? fallback : value;
};

const formatMoney = (value) => {
    const number = Number(value || 0);
    return "Rs " + new Intl.NumberFormat("en-PK", {
        maximumFractionDigits: Number.isInteger(number) ? 0 : 2,
    }).format(number);
};

const compactMoney = (value) => {
    const number = Number(value || 0);
    const abs = Math.abs(number);
    if (abs >= 1_000_000_000) return `Rs ${(number / 1_000_000_000).toFixed(abs >= 10_000_000_000 ? 0 : 1).replace(/\.0$/, "")}B`;
    if (abs >= 1_000_000) return `Rs ${(number / 1_000_000).toFixed(abs >= 10_000_000 ? 1 : 2).replace(/\.?0+$/, "")}M`;
    if (abs >= 1_000) return `Rs ${(number / 1_000).toFixed(abs >= 100_000 ? 0 : 1).replace(/\.0$/, "")}K`;
    return `Rs ${Math.round(number)}`;
};

const formatShortDate = (value) => {
    if (!value) return "—";
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat(locale.value, {
        month: "short",
        day: "numeric",
        year: "numeric",
    }).format(date);
};

const periodOptions = computed(() => [
    { key: "weekly", label: label("dashboard.period_weekly", "Weekly") },
    { key: "monthly", label: label("dashboard.period_monthly", "Monthly") },
    { key: "yearly", label: label("dashboard.period_yearly", "Yearly") },
    { key: "custom", label: label("dashboard.period_custom", "Custom") },
]);

const isoWeekOf = (dateStr) => {
    const date = new Date(`${dateStr}T00:00:00Z`);
    if (Number.isNaN(date.getTime())) return props.period.week;
    const day = date.getUTCDay() || 7;
    date.setUTCDate(date.getUTCDate() + 4 - day);
    const yearStart = new Date(Date.UTC(date.getUTCFullYear(), 0, 1));
    const week = Math.ceil((((date - yearStart) / 86400000) + 1) / 7);
    return `${date.getUTCFullYear()}-W${String(week).padStart(2, "0")}`;
};

const switchPeriod = (key) => {
    if (key === activePeriod.value) return;
    activePeriod.value = key;
    if (key === "weekly") week.value = isoWeekOf(props.period.to);
    if (key === "monthly") month.value = String(props.period.to).slice(0, 7);
    if (key === "yearly") year.value = Number(String(props.period.to).slice(0, 4));
    if (key === "custom") {
        from.value = props.period.from;
        to.value = props.period.to;
    }
    applyFilters();
};

const applyFilters = () => {
    const query = { period: activePeriod.value, chart_view: chartView.value };
    if (activePeriod.value === "weekly" && week.value) query.week = week.value;
    if (activePeriod.value === "monthly" && month.value) query.month = month.value;
    if (activePeriod.value === "yearly" && year.value) query.year = year.value;
    if (activePeriod.value === "custom") {
        if (from.value) query.from = from.value;
        if (to.value) query.to = to.value;
    }

    router.get(route("dashboard"), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => { loading.value = true; },
        onFinish: () => { loading.value = false; },
    });
};

const metrics = computed(() => props.analytics.metrics || {});
const chartRows = computed(() => props.analytics.chart?.[chartView.value] || []);
const stock = computed(() => props.analytics.stock || { total: 0, items: [] });
const incomeSources = computed(() => props.analytics.income_sources || { total: "0.00", items: [] });
const recentDeals = computed(() => props.analytics.recent_deals || []);
const quickIncome = computed(() => props.analytics.quick_income || {});

const dealUrl = (deal) => {
    if (!deal || !deal.id) return null;
    if (deal.type === "sale") return route("sales.show", deal.id);
    if (deal.type === "booking") return route("bookings.show", deal.id);
    return null;
};

const changeLabel = (change) => {
    if (change === null || change === undefined) return label("dashboard.change_new", "New");
    const value = Number(change);
    return `${value > 0 ? "+" : ""}${value}%`;
};

const cardIcons = {
    money: "M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 1 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z",
    profit: "M3 3.75v16.5h18M6 15l3.5-3.5 3 2.5L18 8",
    calendar: "M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5",
    check: "M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z",
};

const cardIconByKey = {
    total_revenue: "money",
    net_profit: "profit",
    vehicle_sales: "money",
    active_booking_advances: "calendar",
    converted_bookings: "check",
    cancelled_bookings: "calendar",
    total_refunds_paid: "money",
    retained_cancellation_income: "profit",
    workshop_revenue: "money",
    workshop_gross_profit: "profit",
    total_expenses: "money",
    customer_receivables: "money",
};

const financialCards = computed(() =>
    (props.analytics.financial_cards || []).map((card) => ({
        key: card.key,
        icon: cardIcons[cardIconByKey[card.key] || "money"],
        title: label(`dashboard.card_${card.key}`, card.title),
        tooltip: label(`dashboard.tooltip_${card.key}`, card.tooltip),
        value: formatMoney(card.value),
        hint: [
            `${label("dashboard.card_transactions", "Transactions")}: ${card.count ?? 0}`,
            `${label("dashboard.card_previous", "Previous")}: ${formatMoney(card.previous)}`,
        ].join("  ·  "),
        change: card.change,
    })),
);

const niceStep = (value) => {
    if (value <= 0) return 1;
    const magnitude = Math.pow(10, Math.floor(Math.log10(value)));
    const normalized = value / magnitude;
    const factor = normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 2.5 ? 2.5 : normalized <= 5 ? 5 : 10;
    return factor * magnitude;
};

const chartGeometry = computed(() => {
    const rows = chartRows.value;
    const width = 620;
    const height = 186;
    const padL = 52;
    const padR = 12;
    const padT = 18;
    const padB = 28;
    const plotW = width - padL - padR;
    const plotH = height - padT - padB;
    const maxData = Math.max(1, ...rows.flatMap((row) => [Number(row.sales || 0), Number(row.income || 0), Number(row.expenses || 0)]));
    const step = niceStep(maxData / 4);
    const axisMax = step * 4;
    const band = plotW / Math.max(rows.length, 1);
    const barWidth = Math.min(30, band * 0.55);
    const xAt = (index) => padL + band * index + band / 2;
    const yAt = (value) => padT + plotH - (Number(value || 0) / axisMax) * plotH;

    const bars = rows.map((row, index) => ({
        ...row,
        x: xAt(index) - barWidth / 2,
        y: yAt(row.sales),
        width: barWidth,
        height: Math.max(0, padT + plotH - yAt(row.sales)),
    }));
    const linePoints = (field) => rows.map((row, index) => `${xAt(index)},${yAt(row[field])}`).join(" ");
    const ticks = [0, 1, 2, 3, 4].map((multiplier) => ({
        value: step * multiplier,
        y: yAt(step * multiplier),
        label: multiplier === 0 ? "0" : compactMoney(step * multiplier).replace("Rs ", ""),
    }));
    const peak = bars.reduce((best, bar) => (!best || Number(bar.sales) > Number(best.sales) ? bar : best), null);

    return {
        width,
        height,
        padL,
        padR,
        band,
        bars,
        ticks,
        linePoints: {
            income: linePoints("income"),
            expenses: linePoints("expenses"),
        },
        points: rows.map((row, index) => ({
            row,
            x: xAt(index),
            incomeY: yAt(row.income),
            expensesY: yAt(row.expenses),
        })),
        peak,
        gridEnd: width - padR,
        baseline: padT + plotH,
    };
});

const donutSegments = computed(() => {
    const radius = 44;
    const circumference = 2 * Math.PI * radius;
    const total = Number(stock.value.total || 0);
    let offset = 0;

    return (stock.value.items || []).map((item) => {
        const length = total > 0 ? (item.count / total) * circumference : 0;
        const segment = {
            ...item,
            dasharray: `${length} ${circumference - length}`,
            dashoffset: -offset,
        };
        offset += length;
        return segment;
    });
});

const dealStatusLabel = (status) => {
    const key = `dashboard.deal_status_${status}`;
    const value = t(key);
    return value === key ? String(status || "—").replace(/_/g, " ") : value;
};
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <AuthenticatedLayout>
        <main class="dashboard-page" :class="{ 'is-loading': loading }">
            <header class="dashboard-heading">
                <div class="dashboard-heading-copy">
                    <h2>{{ t("dashboard.title") }}</h2>
                    <p>{{ label("dashboard.welcome_text", "Welcome back! Here is your showroom overview for the selected period.") }}</p>
                </div>

                <div class="dashboard-controls">
                    <div class="period-tabs" role="tablist" :aria-label="label('dashboard.period_filter', 'Period filter')">
                        <button
                            v-for="option in periodOptions"
                            :key="option.key"
                            type="button"
                            role="tab"
                            class="period-tab"
                            :class="{ 'is-active': activePeriod === option.key }"
                            :aria-selected="activePeriod === option.key"
                            @click="switchPeriod(option.key)"
                        >
                            {{ option.label }}
                        </button>
                    </div>

                    <div class="period-picker">
                        <input
                            v-if="activePeriod === 'weekly'"
                            v-model="week"
                            type="week"
                            class="theme-form-input period-input"
                            :aria-label="label('dashboard.select_week', 'Select week')"
                            @change="applyFilters"
                        />
                        <input
                            v-else-if="activePeriod === 'monthly'"
                            v-model="month"
                            type="month"
                            class="theme-form-input period-input"
                            :aria-label="label('dashboard.select_month', 'Select month')"
                            @change="applyFilters"
                        />
                        <input
                            v-else-if="activePeriod === 'yearly'"
                            v-model.number="year"
                            type="number"
                            min="2000"
                            max="2100"
                            class="theme-form-input period-input period-year"
                            :aria-label="label('dashboard.select_year', 'Select year')"
                            @change="applyFilters"
                        />
                        <template v-else>
                            <input
                                v-model="from"
                                type="date"
                                class="theme-form-input period-input"
                                :aria-label="label('dashboard.from_date', 'From date')"
                                @change="applyFilters"
                            />
                            <span class="period-separator">–</span>
                            <input
                                v-model="to"
                                type="date"
                                class="theme-form-input period-input"
                                :min="from || undefined"
                                :aria-label="label('dashboard.to_date', 'To date')"
                                @change="applyFilters"
                            />
                        </template>
                    </div>

                    <span class="date-range-chip" :title="`${label('dashboard.date_label', 'Date')}: ${analytics.period.display_from} ${label('dashboard.to_label', 'to')} ${analytics.period.display_to}`">
                        {{ label("dashboard.date_label", "Date") }}: {{ analytics.period.display_from }} {{ label("dashboard.to_label", "to") }} {{ analytics.period.display_to }}
                    </span>

                    <div class="header-actions">
                        <Link
                            v-if="quickActions.vehicles"
                            :href="route('vehicles.create')"
                            class="header-action-btn"
                        >
                            {{ label("dashboard.add_new_vehicle", "Add New Vehicle") }}
                        </Link>
                        <Link
                            v-if="quickActions.sales"
                            :href="route('sales.create')"
                            class="header-action-btn is-accent"
                        >
                            {{ label("dashboard.new_sale", "New Sale") }}
                        </Link>
                        <Link
                            v-if="quickActions.bookings"
                            :href="route('bookings.create')"
                            class="header-action-btn is-primary"
                        >
                            {{ label("dashboard.book_vehicle", "Book Vehicle") }}
                        </Link>
                    </div>
                </div>
            </header>

            <section class="kpi-grid" :aria-label="t('dashboard.financial_statistics')">
                <article
                    v-for="card in financialCards"
                    :key="card.key"
                    class="dashboard-card kpi-card"
                    :title="card.tooltip"
                >
                    <div class="kpi-top">
                        <span class="kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path :d="card.icon" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <div class="kpi-copy">
                            <span class="kpi-label">{{ card.title }}</span>
                            <strong class="kpi-value">{{ card.value }}</strong>
                        </div>
                    </div>
                    <p class="kpi-subtitle">{{ card.hint }}</p>
                    <p
                        class="kpi-change"
                        :class="{ 'is-positive': Number(card.change) > 0, 'is-negative': Number(card.change) < 0 }"
                    >
                        {{ changeLabel(card.change) }} {{ label("dashboard.vs_last_period", "vs last period") }}
                    </p>
                </article>
            </section>

            <section class="dashboard-mid-grid">
                <article class="dashboard-card panel-card">
                    <div class="panel-head">
                        <h3>{{ label("dashboard.income_sales_trend", "Income & Sales Trend") }}</h3>
                        <div class="segmented-toggle" :aria-label="label('dashboard.chart_view', 'Chart view')">
                            <button
                                type="button"
                                :class="{ 'is-active': chartView === 'weekly' }"
                                @click="chartView = 'weekly'"
                            >
                                {{ label("dashboard.weekly_view", "Weekly View") }}
                            </button>
                            <button
                                type="button"
                                :class="{ 'is-active': chartView === 'monthly' }"
                                @click="chartView = 'monthly'"
                            >
                                {{ label("dashboard.monthly_view", "Monthly View") }}
                            </button>
                        </div>
                    </div>

                    <div class="trend-body">
                        <div v-if="chartRows.length" class="chart-wrap">
                            <svg
                                class="trend-svg"
                                :viewBox="`0 0 ${chartGeometry.width} ${chartGeometry.height}`"
                                role="img"
                                :aria-label="label('dashboard.income_sales_trend', 'Income & Sales Trend')"
                            >
                                <g class="chart-grid">
                                    <line
                                        v-for="tick in chartGeometry.ticks"
                                        :key="tick.value"
                                        :x1="chartGeometry.padL"
                                        :x2="chartGeometry.gridEnd"
                                        :y1="tick.y"
                                        :y2="tick.y"
                                    />
                                    <text
                                        v-for="tick in chartGeometry.ticks"
                                        :key="`label-${tick.value}`"
                                        :x="chartGeometry.padL - 8"
                                        :y="tick.y + 3"
                                        text-anchor="end"
                                    >
                                        {{ tick.label }}
                                    </text>
                                </g>

                                <g class="chart-bars">
                                    <rect
                                        v-for="bar in chartGeometry.bars"
                                        :key="`bar-${bar.full_label}`"
                                        :x="bar.x"
                                        :y="bar.y"
                                        :width="bar.width"
                                        :height="bar.height"
                                        rx="2"
                                    >
                                        <title>{{ bar.full_label }} · {{ label("dashboard.sales_revenue", "Sales Revenue") }}: {{ formatMoney(bar.sales) }}</title>
                                    </rect>
                                </g>

                                <polyline class="chart-line-income" :points="chartGeometry.linePoints.income" />
                                <polyline class="chart-line-expenses" :points="chartGeometry.linePoints.expenses" />

                                <g class="chart-dots">
                                    <circle
                                        v-for="(point, index) in chartGeometry.points"
                                        :key="`dot-${index}`"
                                        :cx="point.x"
                                        :cy="point.incomeY"
                                        r="3.2"
                                    >
                                        <title>{{ point.row.full_label }} · {{ label("dashboard.total_income", "Total Income") }}: {{ formatMoney(point.row.income) }}</title>
                                    </circle>
                                </g>

                                <g class="chart-x-labels">
                                    <text
                                        v-for="(point, index) in chartGeometry.points"
                                        :key="`x-${index}`"
                                        :x="point.x"
                                        :y="chartGeometry.height - 8"
                                        text-anchor="middle"
                                    >
                                        {{ point.row.label }}
                                    </text>
                                </g>

                                <g v-if="chartGeometry.peak && Number(chartGeometry.peak.sales) > 0" class="chart-peak">
                                    <rect
                                        :x="chartGeometry.peak.x + chartGeometry.peak.width / 2 - 28"
                                        :y="Math.max(2, chartGeometry.peak.y - 17)"
                                        width="56"
                                        height="14"
                                        rx="3"
                                    />
                                    <text
                                        :x="chartGeometry.peak.x + chartGeometry.peak.width / 2"
                                        :y="Math.max(12, chartGeometry.peak.y - 7)"
                                        text-anchor="middle"
                                    >
                                        {{ compactMoney(chartGeometry.peak.sales) }}
                                    </text>
                                </g>
                            </svg>
                        </div>
                        <p v-else class="empty-state">{{ label("dashboard.no_trend_data", "No trend data for this period.") }}</p>

                        <div class="trend-legend">
                            <span class="legend-item">
                                <span class="legend-bar"></span>
                                {{ label("dashboard.monthly_sales_revenue", "Monthly Sales Revenue") }}
                            </span>
                            <span class="legend-stat">
                                <span class="legend-line"></span>
                                {{ label("dashboard.total_income", "Total Income") }}: <strong>{{ formatMoney(metrics.total_income) }}</strong>
                            </span>
                            <span class="legend-stat">
                                <span class="legend-line is-expense"></span>
                                {{ label("dashboard.total_expenses", "Total Expenses") }}: <strong>{{ formatMoney(metrics.total_expenses) }}</strong>
                            </span>
                            <span class="legend-stat">
                                <span class="legend-dot"></span>
                                {{ label("dashboard.net_profit", "Net Profit") }}: <strong>{{ formatMoney(metrics.net_profit) }}</strong>
                            </span>
                        </div>
                    </div>
                </article>

                <article class="dashboard-card panel-card">
                    <div class="panel-head">
                        <h3>{{ label("dashboard.stock_breakdown", "Vehicle Stock & Status Breakdown") }}</h3>
                    </div>

                    <div class="stock-body">
                        <div class="stock-donut-wrap">
                            <svg viewBox="0 0 120 120" class="stock-donut" role="img" :aria-label="label('dashboard.stock_breakdown', 'Vehicle Stock & Status Breakdown')">
                                <circle class="donut-track" cx="60" cy="60" r="44" />
                                <circle
                                    v-for="segment in donutSegments"
                                    :key="segment.key"
                                    class="donut-segment"
                                    :class="`is-${segment.color}`"
                                    cx="60"
                                    cy="60"
                                    r="44"
                                    :stroke-dasharray="segment.dasharray"
                                    :stroke-dashoffset="segment.dashoffset"
                                />
                                <text x="60" y="57" text-anchor="middle" class="donut-total">{{ stock.total }}</text>
                                <text x="60" y="70" text-anchor="middle" class="donut-caption">{{ label("dashboard.vehicles", "Vehicles") }}</text>
                            </svg>
                            <ul class="stock-legend">
                                <li v-for="item in stock.items" :key="item.key">
                                    <span class="stock-swatch" :class="`is-${item.color}`"></span>
                                    <span class="stock-name">{{ item.label }}: <strong>{{ item.count }}</strong></span>
                                    <span class="stock-percent">{{ item.percent }}%</span>
                                </li>
                            </ul>
                        </div>

                        <div class="income-sources">
                            <h4>{{ label("dashboard.income_sources", "Income Sources") }}</h4>
                            <div v-for="source in incomeSources.items" :key="source.key" class="source-row">
                                <div class="source-top">
                                    <span class="source-name">{{ source.label }}</span>
                                    <strong class="source-amount">{{ formatMoney(source.amount) }}</strong>
                                    <span class="source-percent">{{ source.percent }}%</span>
                                </div>
                                <div class="source-track">
                                    <span class="source-fill" :class="`is-${source.color}`" :style="{ width: `${Math.min(100, source.percent)}%` }"></span>
                                </div>
                                <p v-if="source.note" class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">{{ source.note }}</p>
                            </div>
                        </div>
                    </div>
                </article>
            </section>

            <section class="dashboard-bottom-grid">
                <article class="dashboard-card panel-card">
                    <div class="panel-head">
                        <h3>{{ label("dashboard.recent_deals", "Recent Vehicle Sales & Bookings") }}</h3>
                        <span class="panel-hint">{{ analytics.period.display_from }} – {{ analytics.period.display_to }}</span>
                    </div>
                    <div class="table-wrap">
                        <table class="deals-table">
                            <thead>
                                <tr>
                                    <th>{{ label("dashboard.customer", "Customer") }}</th>
                                    <th>{{ label("dashboard.vehicle", "Vehicle") }}</th>
                                    <th class="text-end">{{ label("dashboard.total_deal", "Total Deal") }}</th>
                                    <th class="text-end">{{ label("dashboard.advance_paid", "Advance Paid") }}</th>
                                    <th class="text-end">{{ label("dashboard.remaining_balance", "Remaining Balance") }}</th>
                                    <th class="text-end">{{ label("dashboard.vehicle_profit_loss", "Profit / Loss") }}</th>
                                    <!-- <th>{{ label("dashboard.booking_date", "Booking Date") }}</th> -->
                                    <th>{{ label("dashboard.status", "Status") }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(deal, index) in recentDeals" :key="`${deal.type}-${deal.reference}-${index}`">
                                    <td class="cell-strong">{{ deal.customer }}</td>
                                    <td>
                                        <Link
                                            v-if="dealUrl(deal)"
                                            :href="dealUrl(deal)"
                                            class="deal-vehicle-link"
                                            :title="label('dashboard.view_transaction', 'View original transaction')"
                                        >
                                            {{ deal.vehicle }}
                                        </Link>
                                        <span v-else>{{ deal.vehicle }}</span>
                                    </td>
                                    <td class="text-end tabular-nums">{{ formatMoney(deal.total_deal) }}</td>
                                    <td class="text-end tabular-nums">{{ formatMoney(deal.advance_paid) }}</td>
                                    <td class="text-end tabular-nums">{{ formatMoney(deal.remaining_balance) }}</td>
                                    <td class="text-end">
                                        <span
                                            class="profit-badge"
                                            :class="`is-${deal.profit_kind || 'pending'}`"
                                            :title="deal.profit_note"
                                        >
                                            <template v-if="deal.profit_kind === 'profit' || deal.profit_kind === 'loss' || deal.profit_kind === 'break_even'">
                                                {{ deal.profit_kind === 'profit' ? "Profit" : deal.profit_kind === 'loss' ? "Loss" : "Break Even" }}
                                                {{ deal.profit_display }}
                                            </template>
                                            <template v-else>Pending</template>
                                        </span>
                                    </td>
                                    <!-- <td class="tabular-nums">{{ formatShortDate(deal.date) }}</td> -->
                                    <td><span class="status-chip" :class="`is-${deal.status}`">{{ dealStatusLabel(deal.status) }}</span></td>
                                </tr>
                                <tr v-if="!recentDeals.length">
                                    <td colspan="7" class="empty-state">{{ label("dashboard.no_recent_deals", "No sales or bookings recorded in this period.") }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="dashboard-card panel-card">
                    <div class="panel-head">
                        <h3>{{ label("dashboard.quick_income_summary", "Quick Income Summary") }}</h3>
                    </div>
                    <ul class="quick-income-list">
                        <li>
                            <span>{{ label("dashboard.weekly_income", "Weekly Income") }}</span>
                            <strong>{{ formatMoney(quickIncome.weekly) }}</strong>
                        </li>
                        <li>
                            <span>{{ label("dashboard.monthly_income", "Monthly Income") }}</span>
                            <strong>{{ formatMoney(quickIncome.monthly) }}</strong>
                        </li>
                        <li>
                            <span>{{ label("dashboard.yearly_income", "Yearly Income") }}</span>
                            <strong>{{ formatMoney(quickIncome.yearly) }}</strong>
                        </li>
                    </ul>
                </article>
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-page {
    --ink: var(--color-heading);
    --accent: var(--color-info-text);
    --primary: var(--color-primary);
    --danger: var(--color-danger);
    --warning: var(--color-warning);
    --line: var(--color-border);
    --muted: var(--color-text-muted);
    --surface: var(--color-surface);
    --soft: var(--color-badge-bg);
    --bar: color-mix(in srgb, var(--accent) 30%, var(--surface));
    --bar-hover: color-mix(in srgb, var(--accent) 52%, var(--surface));
    padding: 0;
    color: var(--color-text);
    transition: opacity 140ms ease;
}
 
.dashboard-page.is-loading { opacity: 0.65; }
 
.dashboard-card {
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--surface);
    box-shadow: var(--shadow-card);
}
 
/* ---------- Heading + filter bar ---------- */
.dashboard-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: nowrap;
    gap: 0.75rem;
    padding-bottom: 0.6rem;
    border-bottom: 1px solid var(--line);
}

.dashboard-heading-copy {
    min-width: 0;
    flex: 0 1 320px;
}

.dashboard-heading h2 {
    margin: 0;
    color: var(--ink);
    font-size: clamp(1.1rem, 1.5vw, 1.45rem);
    font-weight: 700;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

.dashboard-heading p {
    margin: 0.15rem 0 0;
    font-size: 0.74rem;
    color: var(--muted);
    line-height: 1.3;
}

.dashboard-controls {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    justify-content: flex-end;
    gap: 0.4rem;
    min-width: 0;
    flex: 1 1 auto;
    overflow-x: auto;
    overflow-y: hidden;
    scrollbar-width: thin;
}
 
.period-tabs,
.segmented-toggle {
    display: inline-flex;
    align-items: stretch;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--soft);
}
 
.period-tab,
.segmented-toggle button {
    border: 0;
    background: transparent;
    color: var(--muted);
    cursor: pointer;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.32rem 0.5rem;
    transition: background 150ms ease, color 150ms ease;
    white-space: nowrap;
    flex: 0 0 auto;
}
 
.period-tab + .period-tab,
.segmented-toggle button + button { border-left: 1px solid var(--line); }
 
.period-tab:hover,
.segmented-toggle button:hover { color: var(--ink); }
 
.period-tab.is-active,
.segmented-toggle button.is-active {
    background: var(--accent);
    color: #ffffff;
}
 
.period-tabs {
    flex: 0 0 auto;
}

.period-picker {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    flex: 0 0 auto;
}

.period-input {
    width: auto;
    min-width: 0;
    min-height: 1.85rem;
    height: 1.85rem;
    padding: 0.15rem 0.35rem;
    font-size: 0.72rem;
}

.period-input[type="date"] { width: 8.4rem; }
.period-input[type="month"] { width: 9rem; }
.period-input[type="week"] { width: 10.5rem; }
.period-year { width: 4.6rem; }

.period-separator {
    color: var(--muted);
    font-size: 0.75rem;
    flex: 0 0 auto;
}

.date-range-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.3rem 0.5rem;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--surface);
    color: var(--ink);
    font-size: 0.7rem;
    font-weight: 600;
    white-space: nowrap;
    flex: 0 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 18rem;
}

.header-actions {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    margin-inline-start: 0.15rem;
    flex: 0 0 auto;
}

.header-action-btn {
    display: inline-flex;
    align-items: center;
    padding: 0.35rem 0.55rem;
    border: 1px solid var(--accent);
    border-radius: 6px;
    background: var(--accent);
    color: #ffffff;
    font-size: 0.7rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: filter 150ms ease, transform 150ms ease;
}
 
.header-action-btn.is-primary {
    background: var(--primary);
    border-color: var(--primary);
}
 
.header-action-btn.is-accent {
    background: var(--surface);
    color: var(--accent);
}
 
.header-action-btn:hover {
    filter: brightness(0.92);
    transform: translateY(-1px);
}
 
/* ---------- KPI row: 5 cards ---------- */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0.65rem;
    margin-top: 0.7rem;
}
 
.kpi-card {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    padding: 0.7rem 0.8rem;
    min-width: 0;
    min-height: 108px;
}
 
.kpi-top {
    display: flex;
    align-items: center;
    gap: 0.55rem;
}
 
.kpi-icon {
    display: grid;
    width: 1.9rem;
    height: 1.9rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 7px;
    background: var(--accent);
    color: #ffffff;
}
 
.kpi-icon svg {
    width: 1rem;
    height: 1rem;
    stroke-width: 1.8;
}
 
.kpi-copy {
    min-width: 0;
    display: grid;
    gap: 0.1rem;
}
 
.kpi-label {
    color: var(--muted);
    font-size: 0.7rem;
    font-weight: 600;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
 
.kpi-value {
    color: var(--accent);
    font-size: 1.22rem;
    font-weight: 800;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
 
.kpi-subtitle {
    margin: 0.15rem 0 0;
    color: var(--muted);
    font-size: 0.64rem;
    line-height: 1.35;
}
 
.kpi-change {
    margin: auto 0 0;
    color: var(--muted);
    font-size: 0.65rem;
    font-weight: 600;
}
 
.kpi-change.is-positive { color: var(--color-success-text); }
.kpi-change.is-negative { color: var(--danger); }
 
/* ---------- Mid row ---------- */
.dashboard-mid-grid {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
    gap: 0.65rem;
    margin-top: 0.65rem;
    align-items: stretch;
}
 
.dashboard-bottom-grid {
    display: grid;
    grid-template-columns: minmax(0, 3fr) minmax(0, 1fr);
    gap: 0.65rem;
    margin-top: 0.65rem;
    align-items: stretch;
}
 
.panel-card {
    min-width: 0;
    overflow: hidden;
}
 
.panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border-bottom: 1px solid var(--line);
    background: var(--soft);
}
 
.panel-head h3 {
    margin: 0;
    color: var(--ink);
    font-size: 0.86rem;
    font-weight: 700;
}
 
.panel-hint {
    color: var(--muted);
    font-size: 0.68rem;
    white-space: nowrap;
}
 
.trend-body {
    display: flex;
    flex-direction: column;
    padding: 0.55rem 0.7rem 0.6rem;
}
 
.chart-wrap { width: 100%; }
 
.trend-svg {
    display: block;
    width: 100%;
    height: auto;
}
 
.chart-grid line {
    stroke: var(--line);
    stroke-width: 1;
    stroke-dasharray: 3 3;
}
 
.chart-grid text,
.chart-x-labels text {
    fill: var(--muted);
    font-size: 9px;
}
 
.chart-bars rect {
    fill: var(--bar);
    transition: fill 150ms ease;
}
 
.chart-bars rect:hover { fill: var(--bar-hover); }
 
.chart-line-income {
    fill: none;
    stroke: var(--accent);
    stroke-width: 2.2;
    stroke-linejoin: round;
    stroke-linecap: round;
}
 
.chart-line-expenses {
    fill: none;
    stroke: var(--danger);
    stroke-width: 1.6;
    stroke-dasharray: 5 4;
    stroke-linejoin: round;
}
 
.chart-dots circle {
    fill: var(--surface);
    stroke: var(--accent);
    stroke-width: 2;
}
 
.chart-peak rect { fill: var(--primary); }
 
.chart-peak text {
    fill: #ffffff;
    font-size: 8.5px;
    font-weight: 700;
}
 
.trend-legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.35rem 0.85rem;
    padding-top: 0.45rem;
    border-top: 1px solid var(--line);
    margin-top: 0.35rem;
    font-size: 0.68rem;
    color: var(--muted);
}
 
.legend-item,
.legend-stat {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    white-space: nowrap;
}
 
.legend-stat strong {
    color: var(--ink);
    font-weight: 700;
}
 
.legend-bar {
    width: 10px;
    height: 10px;
    border-radius: 2px;
    background: var(--bar-hover);
}
 
.legend-line {
    width: 14px;
    height: 2px;
    background: var(--accent);
}
 
.legend-line.is-expense { background: var(--danger); }
 
.legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--surface);
    border: 2px solid var(--accent);
}
 
/* ---------- Stock donut + income sources ---------- */
.stock-body { padding: 0.55rem 0.7rem 0.65rem; }
 
.stock-donut-wrap {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}
 
.stock-donut {
    width: 108px;
    height: 108px;
    flex: 0 0 108px;
}
 
.donut-track {
    fill: none;
    stroke: var(--soft);
    stroke-width: 15;
}
 
.donut-segment {
    fill: none;
    stroke-width: 15;
    transform: rotate(-90deg);
    transform-origin: 60px 60px;
}
 
.donut-segment.is-info { stroke: var(--accent); }
.donut-segment.is-primary { stroke: var(--primary); }
.donut-segment.is-warning { stroke: var(--warning); }
 
.donut-total {
    fill: var(--ink);
    font-size: 17px;
    font-weight: 800;
}
 
.donut-caption {
    fill: var(--muted);
    font-size: 7px;
    font-weight: 600;
    text-transform: uppercase;
}
 
.stock-legend {
    display: grid;
    gap: 0.3rem;
    margin: 0;
    padding: 0;
    list-style: none;
    flex: 1;
    min-width: 0;
}
 
.stock-legend li {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.7rem;
    color: var(--muted);
}
 
.stock-swatch {
    width: 8px;
    height: 8px;
    border-radius: 2px;
    flex: 0 0 auto;
}
 
.stock-swatch.is-info { background: var(--accent); }
.stock-swatch.is-primary { background: var(--primary); }
.stock-swatch.is-warning { background: var(--warning); }
 
.stock-name {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
 
.stock-name strong { color: var(--ink); }
 
.stock-percent {
    color: var(--ink);
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
 
.income-sources {
    margin-top: 0.7rem;
    padding-top: 0.55rem;
    border-top: 1px solid var(--line);
}
 
.income-sources h4 {
    margin: 0 0 0.4rem;
    color: var(--ink);
    font-size: 0.76rem;
    font-weight: 700;
}
 
.source-row + .source-row { margin-top: 0.35rem; }
 
.source-top {
    display: flex;
    align-items: baseline;
    gap: 0.4rem;
    font-size: 0.68rem;
}
 
.source-name {
    flex: 1;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
 
.source-amount {
    color: var(--ink);
    font-variant-numeric: tabular-nums;
}
 
.source-percent {
    color: var(--muted);
    font-size: 0.64rem;
    min-width: 2.4rem;
    text-align: right;
}
 
.source-track {
    height: 4px;
    margin-top: 0.15rem;
    border-radius: 999px;
    background: var(--soft);
    overflow: hidden;
}
 
.source-fill {
    display: block;
    height: 100%;
    border-radius: 999px;
}
 
.source-fill.is-primary { background: var(--primary); }
.source-fill.is-info { background: var(--accent); }
.source-fill.is-warning { background: var(--warning); }
 
/* ---------- Recent deals table + quick income ---------- */
.table-wrap { overflow-x: auto; }
 
.deals-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.7rem;
}
 
.deals-table th {
    padding: 0.45rem 0.48rem;
    background: var(--soft);
    border-bottom: 1px solid var(--line);
    color: var(--muted);
    font-size: 0.66rem;
    font-weight: 700;
    text-align: left;
    white-space: nowrap;
}
 
.deals-table td {
    padding: 0.45rem 0.48rem;
    border-bottom: 1px solid var(--line);
    color: var(--color-text);
    white-space: nowrap;
}
 
.deals-table tr:last-child td { border-bottom: 0; }
 
.cell-strong {
    color: var(--ink);
    font-weight: 600;
}

.deal-vehicle-link {
    color: var(--accent);
    font-weight: 600;
    text-decoration: none;
}

.deal-vehicle-link:hover {
    text-decoration: underline;
}
 
/* .deals-table prefix keeps right-aligned headings right-aligned */
.text-end,
.deals-table th.text-end { text-align: right; }
.tabular-nums { font-variant-numeric: tabular-nums; }
 
.status-chip {
    display: inline-flex;
    padding: 0.1rem 0.45rem;
    border-radius: 999px;
    background: var(--soft);
    color: var(--ink);
    font-size: 0.64rem;
    font-weight: 700;
    text-transform: capitalize;
}
 
.status-chip.is-completed,
.status-chip.is-converted {
    background: var(--color-success-bg);
    color: var(--color-success-text);
}
 
.status-chip.is-active {
    background: color-mix(in srgb, var(--accent) 15%, var(--surface));
    color: var(--accent);
}
 
.status-chip.is-cancelled,
.status-chip.is-expired {
    background: var(--color-danger-bg);
    color: var(--danger);
}
 
.profit-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    padding: 0.12rem 0.45rem;
    border-radius: 999px;
    font-size: 0.64rem;
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
 
.profit-badge.is-profit,
.profit-badge.is-break_even {
    background: var(--color-success-bg);
    color: var(--color-success-text);
}
 
.profit-badge.is-loss {
    background: var(--color-danger-bg);
    color: var(--danger);
}
 
.profit-badge.is-pending {
    background: var(--soft);
    color: var(--muted);
}
 
.quick-income-list {
    margin: 0;
    padding: 0;
    list-style: none;
}
 
.quick-income-list li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.75rem 0.8rem;
    font-size: 0.74rem;
}
 
.quick-income-list li + li { border-top: 1px solid var(--line); }
 
.quick-income-list span { color: var(--muted); }
 
.quick-income-list strong {
    color: var(--ink);
    font-size: 0.82rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    text-align: right;
}
 
.empty-state {
    padding: 1rem;
    color: var(--muted);
    font-size: 0.76rem;
    text-align: center;
}
 
/* ---------- Responsive ---------- */
@media (max-width: 1499.98px) {
    .kpi-card { padding: 0.6rem; }
    .kpi-top { gap: 0.4rem; }
    .kpi-icon { width: 1.6rem; height: 1.6rem; }
    .kpi-value { font-size: 1rem; }
    .kpi-label { white-space: normal; line-height: 1.25; }
    .dashboard-heading { gap: 0.5rem; }
    .dashboard-heading-copy { flex: 0 1 220px; }
    .dashboard-heading p { display: none; }
    .date-range-chip { max-width: 12rem; }
}

@media (max-width: 1199.98px) {
    .dashboard-heading { flex-wrap: wrap; }
    .dashboard-heading-copy { flex: 1 1 100%; }
    .dashboard-heading p { display: block; }
    .dashboard-controls { width: 100%; justify-content: flex-start; flex-wrap: wrap; }
    .date-range-chip { max-width: none; }
    .header-actions { margin-inline-start: auto; }
    .kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .dashboard-mid-grid,
    .dashboard-bottom-grid { grid-template-columns: 1fr; }
}
 
@media (max-width: 767.98px) {
    .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .header-actions { margin-inline-start: 0; }
}
 
@media (max-width: 479.98px) {
    .kpi-grid { grid-template-columns: 1fr; }
}
</style>
