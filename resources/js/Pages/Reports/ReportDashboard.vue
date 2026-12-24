<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import ReportDonut from "./ReportDonut.vue";

const props = defineProps({
    dashboard: { type: Object, required: true }, filters: { type: Object, required: true },
    vehicleCategories: { type: Array, default: () => [] }, reportTypes: { type: Array, default: () => [] },
});
const { t, locale } = useI18n();
const page = usePage();
const data = ref(props.dashboard);
const period = ref(props.filters.period || "monthly");
const categoryPeriod = ref(period.value === "custom" ? "monthly" : period.value);
const from = ref(props.filters.from || props.dashboard.from);
const to = ref(props.filters.to || props.dashboard.to);
const category = ref(props.filters.vehicle_category_id || "");
const status = ref(props.filters.status || "");
const bookingStatus = ref(props.filters.booking_status || "");
const detailReport = ref("overview");
const chartMode = ref("dates");
const loading = ref(false);
const error = ref("");
const periods = ["weekly", "monthly", "yearly"];
const palette = ["#2563eb", "#0891b2", "#d97706", "#ef6464", "#f59e0b", "#64748b", "#7c3aed"];
let controller, timer, poll;
const currency = computed(() => page.props.showroom?.currency || "PKR");
const label = (key) => {
    const value = t("report_dashboard." + key);
    return value === "report_dashboard." + key ? data.value.labels?.[key] || key.replaceAll("_", " ") : value;
};
const money = (minor, compact = false) => {
    if (minor == null) return "—";
    const value = new Intl.NumberFormat(locale.value, {
        notation: compact ? "compact" : "standard", maximumFractionDigits: compact ? 1 : 2,
    }).format(minor / 100);
    return (currency.value === "PKR" ? "Rs. " : currency.value + " ") + value;
};
const count = (n) => new Intl.NumberFormat(locale.value).format(n || 0);
const dateLabel = (date) => {
    if (!date) return "";
    const [year, month, day] = date.split("-");
    return day + "-" + month + "-" + year;
};
const rangeLabel = computed(() => dateLabel(data.value.from) + " to " + dateLabel(data.value.to));
const summary = computed(() => data.value.summary);
const margin = (row) => row.profit == null || !row.revenue ? "—" : (row.profit / row.revenue * 100).toFixed(1) + "%";
const change = (key) => {
    const previous = data.value.previous?.[key];
    const current = summary.value[key];
    if (previous == null || current == null || previous === 0) return null;
    const delta = (current - previous) / Math.abs(previous) * 100;
    return (delta >= 0 ? "+" : "") + delta.toFixed(1) + "%";
};
const cards = computed(() => [
    { key: "revenue", title: label("gross_income"), value: money(summary.value.revenue), badge: change("revenue"), badgeLabel: label("vs_previous") },
    { key: "expenses", title: label("expenses"), value: money(summary.value.expenses), badge: change("expenses"), badgeLabel: label("vs_previous") },
    { key: "profit", title: label("profit"), value: money(summary.value.profit), badge: margin(summary.value), badgeLabel: label("net_margin") },
    { key: "sold", title: label("sold"), value: count(summary.value.sold), badge: count(summary.value.bookings), badgeLabel: label("bookings") },
]);
const categoryRows = computed(() => data.value.categories || []);
const activeRevenue = (row) => row.periods[categoryPeriod.value].revenue;
const maxRevenue = computed(() => Math.max(1, ...categoryRows.value.map(activeRevenue)));
const incomeSegments = computed(() => categoryRows.value.filter((row) => row.revenue > 0)
    .map((row, i) => ({ name: row.name, amount: row.revenue, color: palette[i % palette.length] })));
const expenseSegments = computed(() => (data.value.expenseBreakdown || []).filter((row) => row.amount > 0)
    .map((row, i) => ({ ...row, color: ["#ef6464", "#f97316", "#f59e0b", "#fb7185", "#94a3b8", "#a78bfa"][i % 6] })));
const chartRows = computed(() => chartMode.value === "periods"
    ? periods.map((key) => ({ label: label(key), ...data.value.periods[key] }))
    : data.value.trend || []);
const chartMax = computed(() => Math.max(1, ...chartRows.value.flatMap((row) => [row.revenue, row.expenses])));
const tableRows = computed(() => categoryRows.value.flatMap((categoryRow) => {
    const keys = period.value === "custom" ? ["custom", ...periods] : periods;
    return keys.map((key, index) => ({
        category: categoryRow.name, id: categoryRow.id + "-" + key, first: index === 0,
        span: keys.length, key, values: key === "custom" ? categoryRow : categoryRow.periods[key],
        range: key === "custom" ? { from: data.value.from, to: data.value.to } : data.value.periodRanges[key],
    }));
}));
const performance = (row) => row.sold === 0 ? label("no_sales")
    : row.profit == null ? label("cost_unavailable") : row.profit < 0 ? label("loss") : label("profitable");
const query = () => ({
    report: "overview", period: period.value, vehicle_category_id: category.value || undefined,
    status: status.value || undefined, booking_status: bookingStatus.value || undefined,
    ...(period.value === "custom" ? { from: from.value, to: to.value } : {}),
});
const refresh = async () => {
    if (period.value === "custom" && (!from.value || !to.value || from.value > to.value)) {
        error.value = label("invalid_range"); return;
    }
    controller?.abort();
    controller = new AbortController();
    const current = controller;
    loading.value = true; error.value = "";
    try {
        const response = await fetch(route("reports.index", query()), {
            headers: { Accept: "application/json" }, credentials: "same-origin", signal: current.signal,
        });
        if (!response.ok) throw new Error("Report unavailable");
        const result = await response.json();
        if (current === controller) data.value = result;
    } catch (exception) {
        if (exception.name !== "AbortError" && current === controller) error.value = label("load_error");
    } finally {
        if (current === controller) loading.value = false;
    }
};
watch(period, (value) => { if (value !== "custom") categoryPeriod.value = value; });
watch([period, from, to, category, status, bookingStatus], () => {
    clearTimeout(timer); controller?.abort(); timer = setTimeout(refresh, 180);
});
watch(() => props.dashboard, (value) => { if (value) data.value = value; });
const exportCsv = () => window.location.assign(route("reports.export", query()));
const print = () => window.print();
const selectReport = () => {
    if (detailReport.value !== "overview") router.get(route("reports.index", { report: detailReport.value }));
};
const onVisible = () => { if (document.visibilityState === "visible") refresh(); };
onMounted(() => {
    poll = setInterval(() => { if (document.visibilityState === "visible") refresh(); }, 30000);
    document.addEventListener("visibilitychange", onVisible);
});
onUnmounted(() => {
    clearTimeout(timer); clearInterval(poll); controller?.abort();
    document.removeEventListener("visibilitychange", onVisible);
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('reports.title')" />
        <main class="report-dashboard" :aria-busy="loading">
            <header class="dashboard-header">
                <div class="heading-copy">
                    <h1>{{ label("reports_analytics") }}</h1>
                    <p>{{ label("subtitle") }}</p>
                </div>
                <div class="header-controls print:hidden">
                    <div class="period-switch" role="group" :aria-label="label('period')">
                        <button v-for="option in periods" :key="option" type="button"
                            :class="{ selected: period === option }" :aria-pressed="period === option" @click="period = option">
                            {{ label(option) }}
                        </button>
                    </div>
                    <details class="control-popover">
                        <summary class="control-button"><span aria-hidden="true">▦</span> {{ rangeLabel }}</summary>
                        <div class="popover-panel">
                            <strong>{{ label("custom") }}</strong>
                            <label>{{ t("reports.from") }}<input v-model="from" type="date" class="theme-form-input" @change="period = 'custom'" /></label>
                            <label>{{ t("reports.to") }}<input v-model="to" type="date" class="theme-form-input" @change="period = 'custom'" /></label>
                        </div>
                    </details>
                    <select v-model="category" class="control-select" :aria-label="label('vehicle_category')">
                        <option value="">{{ label("all_vehicle_categories") }}</option>
                        <option v-for="item in vehicleCategories" :key="item.id" :value="item.id">{{ item.name }}</option>
                    </select>
                    <details class="control-popover">
                        <summary class="control-button">{{ label("filters") }}</summary>
                        <div class="popover-panel">
                            <label>{{ label("sale_status") }}
                                <select v-model="status" class="theme-form-input">
                                    <option value="">{{ label("all_sale_statuses") }}</option>
                                    <option value="completed">{{ label("completed") }}</option>
                                    <option value="cancelled">{{ label("cancelled") }}</option>
                                </select>
                            </label>
                            <label>{{ label("booking_status") }}
                                <select v-model="bookingStatus" class="theme-form-input">
                                    <option value="">{{ label("all_booking_statuses") }}</option>
                                    <option v-for="value in ['active', 'converted', 'expired', 'cancelled']" :key="value" :value="value">{{ label(value) }}</option>
                                </select>
                            </label>
                            <label>{{ label("detailed_reports") }}
                                <select v-model="detailReport" class="theme-form-input" @change="selectReport">
                                    <option value="overview">{{ label("detailed_reports") }}</option>
                                    <option v-for="type in reportTypes.filter((type) => type !== 'overview')" :key="type" :value="type">{{ t("reports.types." + type) }}</option>
                                </select>
                            </label>
                        </div>
                    </details>
                    <button type="button" class="control-button" @click="exportCsv"><span aria-hidden="true">⇩</span> {{ t("reports.export_csv") }}</button>
                    <button type="button" class="control-button" @click="print"><span aria-hidden="true">▣</span> {{ t("reports.print") }} / PDF</button>
                </div>
            </header>
            <p v-if="error" class="error-message" role="alert">{{ error }}</p>
            <p v-if="loading" class="update-message" aria-live="polite">{{ label("updating") }}</p>

            <section class="metric-grid">
                <article v-for="card in cards" :key="card.key" class="panel metric-card">
                    <div class="metric-heading">
                        <h2>{{ card.title }}</h2>
                        <span v-if="card.badge != null && card.badge !== '—'" class="metric-badge" :class="card.key">{{ card.badge }} {{ card.badgeLabel }}</span>
                    </div>
                    <div class="metric-main">
                        <strong class="metric-value">{{ card.value }}</strong>
                        <span v-if="card.key === 'profit' && summary.profit != null" class="cost-line">
                            Vehicle cost: {{ money(summary.revenue - summary.profit - summary.expenses) }}
                        </span>
                    </div>
                    <div class="metric-periods">
                        <span v-for="key in periods" :key="key">{{ label(key) }}: <b>{{ card.key === 'sold' ? count(data.periods[key].sold) : money(data.periods[key][card.key], true) }}</b></span>
                    </div>
                </article>
            </section>
            <p v-if="summary.missingCosts" class="note">{{ label("missing_cost") }}</p>

            <section class="panel category-section">
                <div class="section-heading">
                    <div><h2>{{ label("category_performance") }}</h2><p>{{ label("category_description") }}</p></div>
                    <div class="period-switch print:hidden" role="group" :aria-label="label('period')">
                        <button v-for="option in periods" :key="option" type="button"
                            :class="{ selected: categoryPeriod === option }" :aria-pressed="categoryPeriod === option" @click="categoryPeriod = option">{{ label(option) }}</button>
                    </div>
                </div>
                <div v-if="categoryRows.length" class="category-grid">
                    <article v-for="(row, i) in categoryRows" :key="row.id" class="category-card"
                        :class="{ idle: !row.periods[categoryPeriod].sold }" :style="{ '--accent': palette[i % palette.length] }">
                        <div class="category-heading">
                            <span class="category-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 13l2-6h14l2 6v5h-2v-2H5v2H3zM3 13h18M7 14h2m6 0h2" /></svg>
                            </span>
                            <h3>{{ row.name }}</h3>
                            <span class="units">{{ label("sold") }}: <b>{{ count(row.periods[categoryPeriod].sold) }}</b></span>
                        </div>
                        <div class="category-values">
                            <div><small>{{ label("gross_income") }}</small><b>{{ money(row.periods[categoryPeriod].revenue) }}</b></div>
                            <div><small>{{ label("profit") }}</small><b>{{ money(row.periods[categoryPeriod].profit) }}</b></div>
                        </div>
                        <div class="progress-track"><span :style="{ width: activeRevenue(row) / maxRevenue * 100 + '%' }"></span></div>
                        <div class="category-periods">
                            <div v-for="key in periods" :key="key"><small>{{ label(key) }}: {{ count(row.periods[key].sold) }}</small><b>{{ money(row.periods[key].revenue, true) }}</b></div>
                        </div>
                    </article>
                </div>
                <p v-else class="note">{{ label("no_data") }}</p>
            </section>

            <div class="chart-grid">
                <section class="panel chart-panel">
                    <div class="section-heading">
                        <h2>{{ label("income_expense_trend") }}</h2>
                        <select v-model="chartMode" class="chart-select print:hidden" :aria-label="label('period')">
                            <option value="periods">{{ label("periods") }}</option>
                            <option value="dates">{{ label("date_wise") }}</option>
                        </select>
                    </div>
                    <div class="chart-plot">
                        <div class="chart-axis"><span v-for="fraction in [1, .75, .5, .25, 0]" :key="fraction">{{ money(chartMax * fraction, true) }}</span></div>
                        <div class="plot-area">
                            <div class="plot-grid"><i v-for="n in 5" :key="n"></i></div>
                            <div class="plot-groups">
                                <div v-for="(row, index) in chartRows" :key="index" class="plot-group" :title="row.label + ': ' + money(row.revenue) + ' / ' + money(row.expenses)">
                                    <div class="bar-pair">
                                        <span class="bar income" :style="{ height: row.revenue / chartMax * 100 + '%' }"><em v-if="chartMode === 'periods' && row.revenue">{{ money(row.revenue, true) }}</em></span>
                                        <span class="bar expense" :style="{ height: row.expenses / chartMax * 100 + '%' }"><em v-if="chartMode === 'periods' && row.expenses">{{ money(row.expenses, true) }}</em></span>
                                    </div>
                                    <small v-if="chartRows.length <= 10 || index % Math.ceil(chartRows.length / 10) === 0">{{ row.label }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="chart-legend"><span><i class="income"></i>{{ label("gross_income") }}</span><span><i class="expense"></i>{{ label("expenses") }}</span></div>
                </section>
                <section class="panel chart-panel">
                    <h2>{{ label("income_expense_breakdown") }}</h2>
                    <div class="donut-grid">
                        <ReportDonut :title="label('income_sources')" :segments="incomeSegments" :format="money" />
                        <ReportDonut :title="label('expense_categories')" :segments="expenseSegments" :format="money" />
                    </div>
                </section>
            </div>

            <section class="panel table-panel">
                <h2>{{ label("detailed_performance") }}</h2>
                <div class="dashboard-table-wrap">
                    <table>
                        <thead><tr>
                            <th>{{ label("vehicle_category") }}</th><th>{{ label("timeframe") }}</th>
                            <th>{{ label("sold") }}</th><th>{{ label("gross_income") }}</th>
                            <th>{{ label("expenses") }}</th><th>{{ label("profit") }}</th>
                            <th>{{ label("margin") }}</th><th>{{ label("performance") }}</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="row in tableRows" :key="row.id" :class="{ idle: !row.values.sold }">
                                <th v-if="row.first" scope="rowgroup" :rowspan="row.span">{{ row.category }}</th>
                                <td>{{ label(row.key) }} · {{ dateLabel(row.range.from) }} – {{ dateLabel(row.range.to) }}</td>
                                <td>{{ count(row.values.sold) }} {{ label("units") }}</td><td>{{ money(row.values.revenue) }}</td>
                                <td>{{ money(row.values.expenses) }}</td><td>{{ money(row.values.profit) }}</td>
                                <td>{{ margin(row.values) }}</td><td><span class="performance-badge" :class="{ loss: row.values.profit < 0 }">{{ performance(row.values) }}</span></td>
                            </tr>
                            <tr v-if="!tableRows.length"><td colspan="8">{{ label("no_data") }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="note">{{ label("profit_basis") }} {{ label("category_note") }}</p>
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.report-dashboard { --surface: #fff; --ink: #132238; --muted: #5b6b82; --line: #dfe5ee; --soft: #f4f6fa; --in: #1d5fd1; --out: #e0533d; --gain: #0f7a55;
    display: grid; gap: .85rem; color: var(--ink); font-size: .8125rem; font-variant-numeric: tabular-nums; }
:global(.dark .report-dashboard) { --surface: #0f1a2b; --ink: #e8eef7; --muted: #9aabc2; --line: #26354c; --soft: #15233a; --in: #5b93f5; --gain: #4ccf9b; }

.dashboard-header, .section-heading, .metric-heading, .category-heading, .category-values, .header-controls { display: flex; align-items: center; gap: .6rem; }
.dashboard-header, .section-heading, .metric-heading, .category-values { justify-content: space-between; flex-wrap: wrap; }
.dashboard-header { align-items: flex-start; }
.heading-copy { flex: 1 1 260px; }
h1 { font-size: 1.6rem; font-weight: 750; letter-spacing: -.025em; }
h2 { font-size: 1rem; font-weight: 700; }
h3 { font-size: .95rem; font-weight: 700; }
h2::first-letter, small::first-letter, th::first-letter, .performance-badge::first-letter { text-transform: uppercase; }
.heading-copy p, .section-heading p, .note, small { color: var(--muted); font-size: .75rem; }

.header-controls { flex-wrap: wrap; justify-content: flex-end; gap: .45rem; }
.control-button, .control-select { display: inline-flex; align-items: center; gap: .35rem; min-height: 2.25rem; padding: .35rem .75rem; border: 1px solid var(--line); border-radius: .5rem; background-color: var(--surface); color: inherit; font-size: .78rem; font-weight: 600; white-space: nowrap; cursor: pointer; }
.control-select { padding-inline-end: 2rem; max-width: 14rem; }
.control-button:hover, .control-select:hover { border-color: var(--in); }
button:focus-visible, summary:focus-visible, select:focus-visible { outline: 2px solid var(--in); outline-offset: 2px; }
.control-popover { position: relative; }
.control-popover summary { list-style: none; }
.control-popover summary::-webkit-details-marker { display: none; }
.popover-panel { position: absolute; inset-inline-end: 0; top: calc(100% + .35rem); z-index: 20; display: grid; gap: .6rem; width: 240px; padding: .9rem; background: var(--surface); border: 1px solid var(--line); border-radius: .6rem; box-shadow: 0 12px 30px #0f172a26; }
.popover-panel label { display: grid; gap: .25rem; font-size: .75rem; }
.period-switch { display: inline-flex; padding: .2rem; background: var(--soft); border: 1px solid var(--line); border-radius: .55rem; }
.period-switch button { padding: .35rem .75rem; border-radius: .4rem; font-size: .76rem; font-weight: 650; }
.period-switch .selected { background: var(--in); color: #fff; }

.panel { min-width: 0; background: var(--surface); border: 1px solid var(--line); border-radius: .75rem; }
.metric-grid, .category-grid, .chart-grid, .donut-grid { display: grid; gap: .9rem; }
.metric-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.metric-card { display: flex; flex-direction: column; padding: 1.1rem; }
.metric-heading h2 { font-size: .82rem; font-weight: 600; color: var(--muted); }
.metric-value { margin: .5rem 0 .9rem; font-size: clamp(1.4rem, 2.2vw, 2rem); font-weight: 750; letter-spacing: -.03em; overflow-wrap: anywhere; }
.metric-periods { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; margin-top: auto; padding-top: .65rem; border-top: 1px solid var(--line); color: var(--muted); font-size: .7rem; }
.metric-periods b { display: block; color: var(--ink); font-size: .85rem; }
.metric-badge, .performance-badge { padding: .2rem .55rem; border-radius: 1rem; font-size: .7rem; font-weight: 650; white-space: nowrap; background: #16a34a1f; color: var(--gain); }
.metric-badge.expenses { background: #f59e0b24; color: #a16207; }
.metric-badge.sold { background: #0284c71f; color: var(--in); }

.category-section, .chart-panel, .table-panel { padding: 1.1rem; }
.category-grid { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); margin-top: .9rem; }
.category-card { min-width: 0; padding: .9rem; border: 1px solid var(--line); border-top: 3px solid var(--accent); border-radius: .6rem; }
.category-card.idle { background: var(--soft); border-top-color: var(--line); }
.category-card.idle .category-values b { color: var(--muted); }
.category-heading h3 { flex: 1; min-width: 0; overflow-wrap: anywhere; }
.category-icon { display: grid; place-items: center; flex: none; width: 1.9rem; height: 1.9rem; border-radius: .45rem; background: var(--accent); color: #fff; }
.category-icon svg { width: 1.2rem; height: 1.2rem; }
.units { font-size: .72rem; color: var(--muted); white-space: nowrap; }
.category-values { align-items: flex-end; margin: .85rem 0 .5rem; }
.category-values > div:last-child { text-align: end; }
.category-values b, .category-values small, .category-periods b, .category-periods small { display: block; }
.category-values b { font-size: 1.15rem; }
.progress-track { height: 6px; background: var(--line); border-radius: 8px; }
.progress-track span { display: block; height: 100%; background: var(--accent); border-radius: inherit; }
.category-periods { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; margin-top: .7rem; }
.category-periods b { font-size: .8rem; }

.chart-grid, .donut-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.chart-select { padding-block: .2rem; border: 1px solid var(--line); border-radius: .4rem; background-color: transparent; color: var(--muted); font-size: .75rem; }
.chart-plot { display: flex; gap: .6rem; height: 226px; margin-top: 1.5rem; }
.chart-axis { display: flex; flex-direction: column; justify-content: space-between; height: 200px; text-align: end; font-size: .68rem; color: var(--muted); white-space: nowrap; }
.plot-area { position: relative; flex: 1; min-width: 0; }
.plot-grid { position: absolute; inset: 0 0 26px; display: flex; flex-direction: column; justify-content: space-between; pointer-events: none; }
.plot-grid i { border-top: 1px dashed var(--line); }
.plot-groups { position: absolute; inset: 0; display: flex; gap: .2rem; }
.plot-group { flex: 1; min-width: 0; text-align: center; }
.plot-group small { display: block; margin-top: .4rem; }
.bar-pair { display: flex; align-items: flex-end; justify-content: center; gap: 3px; height: 200px; }
.bar { position: relative; width: 38%; max-width: 34px; border-radius: 4px 4px 0 0; }
.bar em { position: absolute; bottom: 100%; inset-inline-start: 50%; transform: translateX(-50%); font-size: .65rem; font-style: normal; white-space: nowrap; }
.income { background: var(--in); }
.expense { background: var(--out); }
.chart-legend { display: flex; justify-content: center; gap: 1rem; margin-top: .4rem; font-size: .72rem; }
.chart-legend span { display: flex; align-items: center; gap: .3rem; }
.chart-legend i { width: .65rem; height: .65rem; border-radius: 2px; }
.donut-grid { margin-top: .9rem; }

.dashboard-table-wrap { max-height: 30rem; margin-top: .8rem; overflow: auto; border: 1px solid var(--line); border-radius: .6rem; }
table { width: 100%; border-collapse: collapse; font-size: .8rem; white-space: nowrap; }
th, td { padding: .65rem .8rem; border-bottom: 1px solid var(--line); text-align: start; }
thead th { position: sticky; top: 0; z-index: 1; background: var(--soft); color: var(--muted); font-size: .74rem; }
tr > :nth-last-child(n+2):nth-last-child(-n+6) { text-align: end; }
tbody th { vertical-align: top; font-size: .9rem; }
tbody tr:has(th) > * { border-top: 2px solid var(--line); }
tbody tr.idle td { color: var(--muted); }
tbody tr:hover td { background: var(--soft); }
tr.idle .performance-badge { background: var(--soft); color: var(--muted); }
.performance-badge.loss { background: #ef444421; color: var(--out); }
.note, .error-message, .update-message { font-size: .75rem; }
.note { margin-top: .6rem; }
.error-message { color: var(--out); }

/* compact cards */
h1 { font-size: 1.3rem; }
h2 { font-size: .875rem; }
h3 { font-size: .82rem; }
.panel { border-radius: .5rem; }
.metric-grid, .category-grid, .chart-grid, .donut-grid { gap: .65rem; }
.metric-card { padding: .7rem .85rem; }
.metric-card:nth-child(3) { border-inline-start: 3px solid var(--gain); }
.metric-heading { flex-wrap: nowrap; min-height: 1.35rem; }
.metric-heading h2 { font-size: .75rem; }
.metric-badge { padding: .08rem .45rem; font-size: .65rem; }
.metric-main { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0 .5rem; margin: .25rem 0 .55rem; }
.metric-value { margin: 0; font-size: 1.35rem; line-height: 1.3; }
.cost-line { font-size: .68rem; color: var(--muted); }
.metric-periods { padding-top: .45rem; font-size: .66rem; }
.metric-periods b { font-size: .76rem; }
.category-section, .chart-panel, .table-panel { padding: .85rem; }
.period-switch button { padding: .22rem .6rem; font-size: .7rem; }
.category-grid { margin-top: .65rem; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
.category-card { padding: .65rem .75rem; border-top-width: 2px; border-radius: .4rem; }
.category-icon { width: 1.4rem; height: 1.4rem; border-radius: .3rem; }
.category-icon svg { width: .95rem; height: .95rem; }
.units { font-size: .68rem; }
.category-values { flex-wrap: nowrap; margin: .5rem 0 .4rem; }
.category-values b { font-size: .95rem; }
.category-values small, .category-periods small { font-size: .65rem; }
.progress-track { height: 3px; }
.category-periods { margin-top: .45rem; gap: 0; }
.category-periods > div:nth-child(2) { text-align: center; }
.category-periods > div:nth-child(3) { text-align: end; }
.category-periods b { font-size: .73rem; }
.metric-periods span:nth-child(2) { text-align: center; }
.metric-periods span:nth-child(3) { text-align: end; }

@media (max-width: 1150px) { .header-controls { justify-content: flex-start; } .chart-grid { grid-template-columns: 1fr; } .metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 550px) { .metric-grid, .donut-grid { grid-template-columns: 1fr; } .header-controls { width: 100%; } }
@media print {
    .report-dashboard { display: block; }
    .panel { margin-bottom: .7rem; break-inside: avoid; }
    .header-controls { display: none; }
    .dashboard-table-wrap { max-height: none; overflow: visible; }
}
</style>

<style>
@media print {
    body:has(.report-dashboard) * { visibility: hidden !important; }
    .report-dashboard, .report-dashboard * { visibility: visible !important; }
    body:has(.report-dashboard) :is(.theme-sidebar, .theme-header, .theme-page-footer) { display: none !important; }
    body:has(.report-dashboard) :is(.theme-app-bg, .theme-app-bg > div, .theme-content-bg, .theme-page-shell) {
        display: block !important; height: auto !important; overflow: visible !important; position: static !important; padding: 0 !important;
    }
    .report-dashboard .print\:hidden { display: none !important; }
}
</style>