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
const tableView = ref(period.value);
watch(period, (value) => { tableView.value = value; });

const tableOptions = computed(() => [
    ...(period.value === "custom" ? ["custom"] : []),
    "weekly", "monthly", "yearly",
]);
const tableRange = computed(() => tableView.value === "custom"
    ? { from: data.value.from, to: data.value.to }
    : data.value.periodRanges[tableView.value] || {});

const ratio = (v) => (v.profit == null || !v.revenue ? null : (v.profit / v.revenue) * 100);

const rowState = (v) => {
    if (!v.sold) return { key: "no_sales", tone: "idle" };
    if (v.profit == null) return { key: "cost_unavailable", tone: "warn" };
    return v.profit < 0 ? { key: "loss", tone: "loss" } : { key: "profitable", tone: "gain" };
};

const perfRows = computed(() => categoryRows.value.map((c) => {
    const values = tableView.value === "custom" ? c : c.periods[tableView.value];
    return { id: c.id, name: c.name, values, margin: ratio(values), state: rowState(values) };
}));

const totalRow = computed(() => {
    const sum = (key) => perfRows.value.reduce((n, r) => n + (r.values[key] || 0), 0);
    const unknown = perfRows.value.some((r) => r.values.sold && r.values.profit == null);
    const values = {
        sold: sum("sold"), revenue: sum("revenue"), expenses: sum("expenses"),
        profit: unknown ? null : sum("profit"),
    };
    return { id: "total", name: label("total"), values, margin: ratio(values), state: rowState(values), isTotal: true };
});

// Bar length is capped at 100% so a very large loss stays inside its track.
const barWidth = (m) => Math.min(100, Math.abs(m || 0)) + "%";
const percent = (m) => (m == null ? "—" : m.toFixed(1) + "%");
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
                        <span v-if="card.key === 'revenue' && summary.revenue != null" class="cost-line">
                            Collected: {{ money(summary.received) }} · Pending: {{ money(summary.receivable) }}
                        </span>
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

            <section class="category-section">
                <div class="section-head">
                    <div><h2>{{ label("category_performance") }}</h2><p>{{ label("category_description") }}</p></div>
                    <div class="period-switch print:hidden" role="group" :aria-label="label('period')">
                        <button v-for="option in periods" :key="option" type="button"
                            :class="{ selected: categoryPeriod === option }" :aria-pressed="categoryPeriod === option" @click="categoryPeriod = option">{{ label(option) }}</button>
                    </div>
                </div>
                <div v-if="categoryRows.length" class="category-grid">
                    <article v-for="(row, i) in categoryRows" :key="row.id" class="panel category-card"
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
                    <div class="panel-head">
                        <h2>{{ label("income_expense_trend") }}</h2>
                        <select v-model="chartMode" class="chart-select print:hidden" :aria-label="label('period')">
                            <option value="periods">{{ label("periods") }}</option>
                            <option value="dates">{{ label("date_wise") }}</option>
                        </select>
                    </div>
                    <div class="chart-body">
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
                    </div>
                </section>
                <section class="panel chart-panel">
                    <div class="panel-head"><h2>{{ label("income_expense_breakdown") }}</h2></div>
                    <div class="donut-grid">
                        <ReportDonut :title="label('income_sources')" :segments="incomeSegments" :format="money" />
                        <ReportDonut :title="label('expense_categories')" :segments="expenseSegments" :format="money" />
                    </div>
                </section>
            </div>

            <section class="perf">
                <header class="perf-head">
                    <div>
                        <h2>{{ label("detailed_performance") }}</h2>
                        <p v-if="tableRange.from">{{ dateLabel(tableRange.from) }} to {{ dateLabel(tableRange.to) }}</p>
                    </div>
                    <div class="tabs print:hidden" role="group" :aria-label="label('period')">
                        <button v-for="key in tableOptions" :key="key" type="button"
                            :class="{ on: tableView === key }" :aria-pressed="tableView === key" @click="tableView = key">
                            {{ label(key) }}
                        </button>
                    </div>
                </header>

                <div class="scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">{{ label("vehicle_category") }}</th>
                                <th scope="col" class="num">{{ label("sold") }}</th>
                                <th scope="col" class="num">{{ label("gross_income") }}</th>
                                <th scope="col" class="num">{{ label("expenses") }}</th>
                                <th scope="col" class="num">{{ label("profit") }}</th>
                                <th scope="col" class="num">{{ label("margin") }}</th>
                                <th scope="col">{{ label("performance") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in (perfRows.length ? [...perfRows, totalRow] : [])" :key="row.id"
                                :class="[row.state.tone, { total: row.isTotal }]">
                                <th scope="row">{{ row.name }}</th>
                                <td class="num" :data-label="label('sold')">{{ count(row.values.sold) }}</td>
                                <td class="num" :data-label="label('gross_income')">{{ money(row.values.revenue) }}</td>
                                <td class="num" :data-label="label('expenses')">{{ money(row.values.expenses) }}</td>
                                <td class="num profit" :data-label="label('profit')">{{ money(row.values.profit) }}</td>
                                <td class="num" :data-label="label('margin')">
                                    <span>{{ percent(row.margin) }}</span>
                                    <span class="meter" aria-hidden="true"><i :style="{ width: barWidth(row.margin) }"></i></span>
                                </td>
                                <td :data-label="label('performance')">
                                    <span class="badge">{{ label(row.state.key) }}</span>
                                </td>
                            </tr>
                            <tr v-if="!perfRows.length"><td colspan="7" class="empty">{{ label("no_data") }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.report-dashboard {
    --ink: var(--color-heading);
    --accent: var(--color-info-text);
    --line: var(--color-border);
    --muted: var(--color-text-muted);
    --surface: var(--color-surface);
    --soft: var(--color-badge-bg);
    --report-surface: var(--surface);
    /* Preserved chart / badge colours */
    --in: #1d5fd1;
    --out: #e0533d;
    --gain: #0f7a55;
    display: grid;
    gap: 0.65rem;
    color: var(--color-text);
    font-size: 0.78rem;
    font-variant-numeric: tabular-nums;
}

h1, h2, h3, p { margin: 0; }
.dashboard-header, .section-head, .metric-heading, .category-heading, .category-values, .header-controls {
    display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;
}
.dashboard-header, .section-head { align-items: flex-start; justify-content: space-between; padding-bottom: 0.6rem; border-bottom: 1px solid var(--line); }
.heading-copy { flex: 1 1 260px; }
h1 { font-size: clamp(1.2rem, 1.8vw, 1.5rem); font-weight: 700; letter-spacing: -0.02em; color: var(--ink); }
h2 { font-size: 0.86rem; font-weight: 700; color: var(--ink); }
h3 { font-size: 0.82rem; font-weight: 700; color: var(--ink); }
.heading-copy p, .section-head p, .note, small { color: var(--muted); font-size: 0.72rem; }

.header-controls { flex-wrap: wrap; justify-content: flex-end; gap: 0.45rem; }
.control-button, .control-select {
    display: inline-flex; align-items: center; gap: 0.35rem; min-height: 1.85rem;
    padding: 0.25rem 0.6rem; border: 1px solid var(--line); border-radius: 6px;
    background: var(--surface); color: var(--ink); font-size: 0.72rem; font-weight: 600;
    white-space: nowrap; cursor: pointer;
}
.control-select { padding-inline-end: 1.5rem; max-width: 13rem; }
.control-button:hover, .control-select:hover { border-color: var(--accent); }
button:focus-visible, summary:focus-visible, select:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.control-popover { position: relative; }
.control-popover summary { list-style: none; }
.control-popover summary::-webkit-details-marker { display: none; }
.popover-panel {
    position: absolute; inset-inline-end: 0; top: calc(100% + 0.35rem); z-index: 20;
    display: grid; gap: 0.55rem; width: 235px; padding: 0.75rem;
    background: var(--surface); border: 1px solid var(--line); border-radius: 6px;
    box-shadow: var(--shadow-card);
}
.popover-panel label { display: grid; gap: 0.2rem; font-size: 0.72rem; }
.period-switch {
    display: inline-flex; align-items: stretch; overflow: hidden;
    border: 1px solid var(--line); border-radius: 6px; background: var(--soft);
}
.period-switch button {
    padding: 0.35rem 0.62rem; border: 0; background: transparent; color: var(--muted);
    font-size: 0.72rem; font-weight: 600; white-space: nowrap; cursor: pointer;
}
.period-switch button + button { border-left: 1px solid var(--line); }
.period-switch button:hover { color: var(--ink); }
.period-switch .selected { background: var(--accent); color: #ffffff; }

.panel {
    min-width: 0; border: 1px solid var(--line); border-radius: 6px;
    background: var(--surface); box-shadow: var(--shadow-card);
}
.panel-head {
    display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;
    padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--line); background: var(--soft);
}
.panel-head h2 { font-size: 0.86rem; font-weight: 700; }

.metric-grid, .category-grid, .chart-grid, .donut-grid { display: grid; gap: 0.65rem; }
.metric-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); align-items: stretch; }
.metric-card { display: flex; flex-direction: column; gap: 0.3rem; padding: 0.7rem 0.8rem; min-height: 108px; }
.metric-heading { flex-wrap: nowrap; justify-content: space-between; }
.metric-heading h2 { color: var(--muted); font-size: 0.7rem; font-weight: 600; }
.metric-main { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0 0.5rem; }
.metric-value { color: var(--accent); font-size: 1.22rem; font-weight: 800; line-height: 1.15; letter-spacing: -0.02em; overflow-wrap: anywhere; }
.cost-line { font-size: 0.64rem; color: var(--muted); }
.metric-periods {
    display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.35rem;
    margin-top: auto; padding-top: 0.45rem; border-top: 1px solid var(--line);
    color: var(--muted); font-size: 0.65rem;
}
.metric-periods span:nth-child(2) { text-align: center; }
.metric-periods span:nth-child(3) { text-align: end; }
.metric-periods b { display: block; color: var(--ink); font-size: 0.76rem; }
.metric-badge {
    padding: 0.1rem 0.45rem; border-radius: 999px; font-size: 0.64rem; font-weight: 700;
    white-space: nowrap; background: #16a34a1f; color: var(--gain);
}
.metric-badge.expenses { background: #f59e0b24; color: #a16207; }
.metric-badge.sold { background: #0284c71f; color: var(--in); }

.category-grid { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); align-items: stretch; }
.category-card {
    display: flex; flex-direction: column; padding: 0.7rem 0.8rem;
    border-top: 2px solid var(--accent);
}
.category-card.idle { background: var(--soft); border-top-color: var(--line); }
.category-card.idle .category-values b { color: var(--muted); }
.category-heading { gap: 0.45rem; }
.category-heading h3 { flex: 1; min-width: 0; font-size: 0.82rem; overflow-wrap: anywhere; }
.category-icon {
    display: grid; place-items: center; flex: none; width: 1.5rem; height: 1.5rem;
    border-radius: 6px; background: var(--accent); color: #ffffff;
}
.category-icon svg { width: 0.95rem; height: 0.95rem; }
.units { font-size: 0.68rem; color: var(--muted); white-space: nowrap; }
.category-values { flex-wrap: nowrap; justify-content: space-between; margin: 0.5rem 0 0.4rem; }
.category-values > div:last-child { text-align: end; }
.category-values b, .category-values small, .category-periods b, .category-periods small { display: block; }
.category-values b { font-size: 0.95rem; }
.category-values small, .category-periods small { font-size: 0.65rem; }
.progress-track { height: 3px; background: var(--line); border-radius: 8px; }
.progress-track span { display: block; height: 100%; background: var(--accent); border-radius: inherit; }
.category-periods {
    display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0; margin-top: auto; padding-top: 0.45rem;
}
.category-periods > div:nth-child(2) { text-align: center; }
.category-periods > div:nth-child(3) { text-align: end; }
.category-periods b { font-size: 0.73rem; }

.chart-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: stretch; }
.chart-panel { display: flex; flex-direction: column; height: 100%; }
.chart-select {
    padding: 0.2rem 0.35rem; border: 1px solid var(--line); border-radius: 6px;
    background: var(--surface); color: var(--muted); font-size: 0.7rem; font-weight: 600;
}
.chart-body {
    flex: 1; display: flex; flex-direction: column; justify-content: center;
    padding: 0.55rem 0.7rem 0.6rem;
}
.chart-plot { display: flex; gap: 0.6rem; height: 226px; }
.chart-axis {
    display: flex; flex-direction: column; justify-content: space-between; height: 200px;
    text-align: end; font-size: 0.66rem; color: var(--muted); white-space: nowrap;
}
.plot-area { position: relative; flex: 1; min-width: 0; }
.plot-grid { position: absolute; inset: 0 0 26px; display: flex; flex-direction: column; justify-content: space-between; pointer-events: none; }
.plot-grid i { border-top: 1px dashed var(--line); }
.plot-groups { position: absolute; inset: 0; display: flex; gap: 0.2rem; }
.plot-group { flex: 1; min-width: 0; text-align: center; }
.plot-group small { display: block; margin-top: 0.4rem; color: var(--muted); font-size: 0.66rem; overflow: hidden; text-overflow: ellipsis; }
.bar-pair { display: flex; align-items: flex-end; justify-content: center; gap: 3px; height: 200px; }
.bar { position: relative; width: 38%; max-width: 34px; border-radius: 4px 4px 0 0; }
.bar em { position: absolute; bottom: 100%; inset-inline-start: 50%; transform: translateX(-50%); font-size: 0.65rem; font-style: normal; white-space: nowrap; }
.income { background: var(--in); }
.expense { background: var(--out); }
.chart-legend { display: flex; justify-content: center; gap: 1rem; margin-top: 0.25rem; font-size: 0.7rem; color: var(--muted); }
.chart-legend span { display: flex; align-items: center; gap: 0.3rem; }
.chart-legend i { width: 0.65rem; height: 0.65rem; border-radius: 2px; }
.donut-grid { flex: 1; align-content: center; gap: 0.65rem; padding: 0.55rem 0.7rem 0.6rem; }
:deep(.donut h3) { font-size: 0.75rem; font-weight: 700; color: var(--ink); }
:deep(.donut li small) { color: var(--muted); }

.note, .error-message, .update-message { font-size: 0.7rem; }
.note { padding: 0 0.1rem; }
.error-message { color: var(--out); }

@media (max-width: 1150px) {
    .header-controls { justify-content: flex-start; }
    .chart-grid { grid-template-columns: 1fr; }
    .metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 550px) {
    .metric-grid, .donut-grid { grid-template-columns: 1fr; }
    .header-controls { width: 100%; }
    .section-head, .panel-head { flex-wrap: wrap; }
}
@media print {
    .report-dashboard { display: block; }
    .panel, .category-section { margin-bottom: 0.65rem; break-inside: avoid; }
    .header-controls { display: none; }
}

/* Detailed performance table */
.perf {
    --gain: #0f7a55;
    --loss: #c93c28;
    --warn: #a16207;
    min-width: 0; overflow: hidden;
    border: 1px solid var(--color-border); border-radius: 12px;
    background: var(--color-surface); box-shadow: var(--shadow-card);
    color: var(--color-text); font-variant-numeric: tabular-nums;
}
.perf h2, .perf p { margin: 0; }
.perf .perf-head {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: 0.75rem; padding: 0.9rem 1rem;
}
.perf h2 { font-size: 1rem; font-weight: 700; color: var(--color-heading); }
.perf h2::first-letter, .perf th::first-letter, .perf button::first-letter, .perf .badge::first-letter { text-transform: uppercase; }
.perf .perf-head p { margin-top: 0.15rem; font-size: 0.75rem; color: var(--color-text-muted); }

.perf .tabs { display: inline-flex; gap: 2px; padding: 3px; border-radius: 9px; background: var(--color-badge-bg); }
.perf .tabs button {
    display: inline-block; padding: 0.35rem 0.8rem; border: 0; border-radius: 7px;
    background: transparent; color: var(--color-text-muted);
    font-size: 0.75rem; font-weight: 600; cursor: pointer;
}
.perf .tabs button.on { background: var(--color-surface); color: var(--color-heading); box-shadow: 0 1px 3px #0000001f; }
.perf .tabs button:focus-visible { outline: 2px solid var(--color-info-text); outline-offset: 1px; }

.perf .scroll { overflow-x: auto; }
.perf table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
.perf th, .perf td {
    padding: 0.8rem 1rem; text-align: start; white-space: nowrap;
    border-top: 1px solid var(--color-border);
}
.perf thead th { background: var(--color-badge-bg); color: var(--color-text-muted); font-size: 0.72rem; font-weight: 600; padding-block: 0.55rem; }
.perf .num { text-align: end; }
.perf tbody th { font-weight: 700; color: var(--color-heading); }
/* Status stripe on the leading edge */
.perf tbody th { box-shadow: inset 3px 0 0 var(--tone, transparent); }
[dir="rtl"] .perf tbody th { box-shadow: inset -3px 0 0 var(--tone, transparent); }
.perf tr.gain { --tone: var(--gain); }
.perf tr.loss { --tone: var(--loss); }
.perf tr.warn { --tone: var(--warn); }
.perf tbody tr:hover > * { background: var(--color-badge-bg); }
.perf tr.idle td { color: var(--color-text-muted); }

.perf .profit { font-weight: 700; color: var(--tone, inherit); }
.perf .meter {
    display: block; width: 72px; height: 4px; margin-block-start: 0.3rem; margin-inline-start: auto;
    overflow: hidden; border-radius: 4px; background: var(--color-border);
}
.perf .meter i { display: block; height: 100%; margin-inline-start: auto; background: var(--tone, transparent); }

.perf .badge {
    display: inline-block; padding: 0.18rem 0.6rem; border-radius: 999px;
    font-size: 0.7rem; font-weight: 700;
    color: var(--tone, var(--color-text-muted));
    background: color-mix(in srgb, var(--tone, var(--color-text-muted)) 12%, transparent);
}
.perf tr.total > * { border-top: 2px solid var(--color-heading); font-weight: 700; }
.perf .empty { text-align: center; color: var(--color-text-muted); }
.perf .basis {
    padding: 0.75rem 1rem; border-top: 1px solid var(--color-border);
    font-size: 0.72rem; line-height: 1.6; color: var(--color-text-muted);
}

@media screen and (max-width: 700px) {
    .perf thead { display: none; }
    .perf table, .perf tbody, .perf tr, .perf th, .perf td { display: block; }
    .perf tr { border-top: 1px solid var(--color-border); padding-block: 0.4rem; }
    .perf th, .perf td { border-top: 0; padding: 0.3rem 1rem; }
    .perf tr.total > * { border-top: 0; }
    .perf tr.total { border-top: 2px solid var(--color-heading); }
    .perf td[data-label] { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
    .perf td[data-label]::before { content: attr(data-label); color: var(--color-text-muted); font-size: 0.72rem; }
    .perf td[data-label]::first-letter { text-transform: uppercase; }
    .perf .meter { display: none; }
}
@media print {
    .perf { overflow: visible; box-shadow: none; }
    .perf .scroll { overflow: visible; }
    .perf th, .perf td { padding: 0.4rem; font-size: 0.7rem; }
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