<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    reportTypes: { type: Array, required: true },
    report: { type: String, required: true },
    columns: { type: Array, required: true },
    rows: { type: Object, required: true },
    totals: { type: Object, required: true },
    stockAsOf: { type: String, default: null },
    filters: { type: Object, required: true },
    vehicles: { type: Array, default: () => [] },
    parties: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    vehicleCategories: { type: Array, default: () => [] },
    methods: { type: Array, default: () => [] },
});

const { t } = useI18n();
const page = usePage();
const filters = ref({ ...props.filters });
const vehicleQuery = ref("");
const vehicleOpen = ref(false);
const partyQuery = ref("");
const partyOpen = ref(false);

const syncSearchLabels = () => {
    const selectedVehicle = props.vehicles.find((v) => String(v.id) === String(filters.value.vehicle_id));
    vehicleQuery.value = selectedVehicle ? selectedVehicle.title : "";
    const selectedParty = props.parties.find((p) => String(p.id) === String(filters.value.party_id));
    partyQuery.value = selectedParty ? selectedParty.name : "";
};
watch(() => [props.filters.vehicle_id, props.filters.party_id, props.vehicles, props.parties], syncSearchLabels, { immediate: true });

const filteredVehicles = computed(() => {
    const q = vehicleQuery.value.trim().toLowerCase();
    if (!q) return props.vehicles;
    return props.vehicles.filter((v) =>
        `${v.title || ""} ${v.registration_number || ""}`.toLowerCase().includes(q),
    );
});
const filteredParties = computed(() => {
    const q = partyQuery.value.trim().toLowerCase();
    if (!q) return props.parties;
    return props.parties.filter((p) => (p.name || "").toLowerCase().includes(q));
});
const selectVehicleFilter = (vehicle) => {
    filters.value.vehicle_id = vehicle ? vehicle.id : "";
    vehicleQuery.value = vehicle ? vehicle.title : "";
    vehicleOpen.value = false;
    applyFilters(true);
};
const selectPartyFilter = (party) => {
    filters.value.party_id = party ? party.id : "";
    partyQuery.value = party ? party.name : "";
    partyOpen.value = false;
    applyFilters(true);
};
const onVehicleInput = () => {
    vehicleOpen.value = true;
    if (!vehicleQuery.value.trim() && filters.value.vehicle_id) {
        filters.value.vehicle_id = "";
        applyFilters(true);
    }
};
const onPartyInput = () => {
    partyOpen.value = true;
    if (!partyQuery.value.trim() && filters.value.party_id) {
        filters.value.party_id = "";
        applyFilters(true);
    }
};
const filterOptions = computed(() => {
    const report = props.report;
    return {
        status: ["stock", "sales"].includes(report),
        category: ["stock", "vehicle_expenses", "general_expenses"].includes(report),
        vehicle: ["stock", "purchases", "sales", "vehicle_profit", "vehicle_expenses", "general_expenses", "customer_receivables", "supplier_payables", "payment_history", "cash_book"].includes(report),
        party: ["purchases", "sales", "customer_receivables", "supplier_payables", "payment_history", "cash_book"].includes(report),
        method: ["payment_history", "cash_book"].includes(report),
    };
});
const changeReport = () => {
    router.get(route("reports.index"), {
        report: filters.value.report, from: filters.value.from || undefined, to: filters.value.to || undefined,
        period: filters.value.report === "overview" && filters.value.from && filters.value.to ? "custom" : undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
};
const countTotalKeys = ["vehicles", "available", "booked", "sold"];
const visibleTotals = computed(() =>
    Object.fromEntries(Object.entries(props.totals).filter(([key]) => key !== "unknown")),
);
const totalCardTone = (key, value) => {
    const num = Number(value || 0);
    if (["gross_profit", "net_profit"].includes(key)) {
        return num < 0
            ? { card: "border-rose-200 bg-rose-50/70 dark:border-rose-900/60 dark:bg-rose-950/20", icon: "bg-rose-600", text: "text-rose-700 dark:text-rose-300" }
            : { card: "border-emerald-200 bg-emerald-50/70 dark:border-emerald-900/60 dark:bg-emerald-950/20", icon: "bg-emerald-600", text: "text-emerald-700 dark:text-emerald-300" };
    }
    if (["money_in", "sales", "sales_total", "received", "paid"].includes(key)) {
        return { card: "border-emerald-200 bg-emerald-50/70 dark:border-emerald-900/60 dark:bg-emerald-950/20", icon: "bg-emerald-600", text: "text-emerald-700 dark:text-emerald-300" };
    }
    if (["money_out", "vehicle_expenses", "general_expenses", "expense_total"].includes(key)) {
        return { card: "border-rose-200 bg-rose-50/70 dark:border-rose-900/60 dark:bg-rose-950/20", icon: "bg-rose-600", text: "text-rose-700 dark:text-rose-300" };
    }
    if (["due", "payable", "payable_due", "receivable", "receivable_due"].includes(key)) {
        return { card: "border-amber-200 bg-amber-50/70 dark:border-amber-900/60 dark:bg-amber-950/20", icon: "bg-amber-500", text: "text-amber-700 dark:text-amber-300" };
    }
    return { card: "border-sky-200 bg-sky-50/70 dark:border-sky-900/60 dark:bg-sky-950/20", icon: "bg-sky-700", text: "text-sky-900 dark:text-sky-200" };
};
const totalsGridClass = computed(() => {
    const count = Object.keys(visibleTotals.value).length;
    if (count === 3) return "sm:grid-cols-2 lg:grid-cols-3";
    if (count === 9 || count === 6) return "sm:grid-cols-2 lg:grid-cols-3";
    return "sm:grid-cols-2 lg:grid-cols-4";
});
let filterTimeout = null;

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: page.props.showroom?.currency || "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const visit = () =>
        router.get(
            route("reports.index"),
            Object.fromEntries(Object.entries(filters.value).map(([key, value]) => [key, value || undefined])),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    if (immediate) visit();
    else filterTimeout = setTimeout(visit, 350);
};

const exportCsv = () => {
    const query = Object.fromEntries(Object.entries(filters.value).map(([key, value]) => [key, value || undefined]));
    window.location.assign(route("reports.export", query));
};

const printReport = () => window.print();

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
        <Head :title="t('reports.title')" />
        <PageHeader :title="t('reports.title')" :subtitle="t('reports.subtitle')" class="print:hidden">
            <div class="flex gap-2">
                <button type="button" class="theme-btn-secondary !h-8 !min-w-0 !px-3 !text-xs" @click="exportCsv">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ t("reports.export_csv") }}
                </button>
                <button type="button" class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs" @click="printReport">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                    </svg>
                    {{ t("reports.print") }}
                </button>
            </div>
        </PageHeader>
        <FlashMessage />

        <div class="theme-table-card report-detail print:border-0 print:shadow-none">
            <!-- Report title + totals -->
            <div class="border-b border-slate-200 p-3 dark:border-slate-800 sm:px-4 print:border-0">
                <h2 class="theme-form-section-title print:hidden">{{ t(`reports.types.${report}`) }}</h2>

                <div v-if="Object.keys(visibleTotals).length" class="mt-2 grid gap-2 print:mt-0" :class="totalsGridClass">
                    <article
                        v-for="(value, key) in visibleTotals"
                        :key="key"
                        class="flex items-center gap-2.5 rounded-md border px-3 py-2 shadow-sm transition-shadow hover:shadow"
                        :class="totalCardTone(key, value).card"
                    >
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-white print:hidden"
                            :class="totalCardTone(key, value).icon"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                <path
                                    v-if="countTotalKeys.includes(key)"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"
                                />
                                <path
                                    v-else-if="['money_in', 'received'].includes(key)"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M19.5 4.5l-15 15m0 0h11.25m-11.25 0V8.25"
                                />
                                <path
                                    v-else-if="['money_out', 'vehicle_expenses', 'general_expenses', 'expense_total'].includes(key)"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25"
                                />
                                <path
                                    v-else-if="['gross_profit', 'net_profit'].includes(key)"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"
                                />
                                <path
                                    v-else
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"
                                />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-[10px] font-semibold uppercase tracking-[0.05em] text-slate-500 dark:text-slate-400">
                                {{ t(`reports.totals.${key}`, key.replaceAll("_", " ")) }}
                            </p>
                            <p class="truncate text-base font-bold leading-snug tabular-nums" :class="totalCardTone(key, value).text">
                                {{ countTotalKeys.includes(key) ? value : formatMoney(value) }}
                            </p>
                        </div>
                    </article>
                </div>
                <p v-else class="mt-2 text-sm text-slate-500 print:hidden">{{ t("reports.no_totals") }}</p>
                <p v-if="report === 'stock' && stockAsOf" class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                    {{ t("reports.stock_snapshot", { date: stockAsOf }) }}
                </p>
            </div>

            <div class="print-report-heading hidden print:block">
                <h2>{{ t(`reports.types.${report}`) }}</h2>
                <p v-if="filters.from || filters.to">
                    {{ t("reports.from") }} {{ filters.from || "-" }} — {{ t("reports.to") }} {{ filters.to || "-" }}
                </p>
            </div>

            <!-- Compact filter bar -->
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4 print:hidden">
                <div class="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center 2xl:flex-nowrap">
                    <select v-if="filterOptions.status" v-model="filters.status" class="theme-form-input !h-8 text-xs" aria-label="Status" @change="applyFilters(true)">
                        <option value="">All statuses</option>
                        <option v-for="status in (report === 'stock' ? ['available', 'booked', 'sold', 'unknown'] : ['completed', 'cancelled'])" :key="status" :value="status">{{ status }}</option>
                    </select>
                    <select v-if="filterOptions.category" v-model="filters.category_id" class="theme-form-input !h-8 text-xs" aria-label="Category" @change="applyFilters(true)">
                        <option value="">All categories</option>
                        <option v-for="category in (report === 'stock' ? vehicleCategories : categories)" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <div v-if="filterOptions.vehicle" class="relative min-w-[190px] sm:w-56">
                        <input
                            v-model="vehicleQuery"
                            type="text"
                            autocomplete="off"
                            aria-label="Search vehicle"
                            placeholder="All vehicles (search...)"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @focus="vehicleOpen = true"
                            @blur="vehicleOpen = false"
                            @input="onVehicleInput"
                            @keydown.esc="vehicleOpen = false"
                        />
                        <button
                            v-if="filters.vehicle_id || vehicleQuery"
                            type="button"
                            class="absolute inset-y-0 end-0 flex items-center px-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            aria-label="Clear vehicle filter"
                            @mousedown.prevent="selectVehicleFilter(null)"
                        >
                            ×
                        </button>
                        <div
                            v-if="vehicleOpen"
                            class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800"
                        >
                            <button
                                type="button"
                                class="block w-full px-3 py-1.5 text-left text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700"
                                @mousedown.prevent="selectVehicleFilter(null)"
                            >
                                All vehicles
                            </button>
                            <button
                                v-for="vehicle in filteredVehicles"
                                :key="vehicle.id"
                                type="button"
                                class="block w-full px-3 py-1.5 text-left text-xs hover:bg-slate-100 dark:hover:bg-slate-700"
                                :class="String(filters.vehicle_id) === String(vehicle.id) ? 'bg-sky-50 font-semibold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' : ''"
                                @mousedown.prevent="selectVehicleFilter(vehicle)"
                            >
                                {{ vehicle.title }}<span v-if="vehicle.registration_number" class="ms-1 text-[10px] text-slate-400">({{ vehicle.registration_number }})</span>
                            </button>
                            <p v-if="!filteredVehicles.length" class="px-3 py-2 text-xs text-slate-400">No vehicles found</p>
                        </div>
                    </div>
                    <div v-if="filterOptions.party" class="relative min-w-[180px] sm:w-52">
                        <input
                            v-model="partyQuery"
                            type="text"
                            autocomplete="off"
                            aria-label="Search party"
                            placeholder="All parties (search...)"
                            class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                            @focus="partyOpen = true"
                            @blur="partyOpen = false"
                            @input="onPartyInput"
                            @keydown.esc="partyOpen = false"
                        />
                        <button
                            v-if="filters.party_id || partyQuery"
                            type="button"
                            class="absolute inset-y-0 end-0 flex items-center px-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            aria-label="Clear party filter"
                            @mousedown.prevent="selectPartyFilter(null)"
                        >
                            ×
                        </button>
                        <div
                            v-if="partyOpen"
                            class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800"
                        >
                            <button
                                type="button"
                                class="block w-full px-3 py-1.5 text-left text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700"
                                @mousedown.prevent="selectPartyFilter(null)"
                            >
                                All parties
                            </button>
                            <button
                                v-for="party in filteredParties"
                                :key="party.id"
                                type="button"
                                class="block w-full px-3 py-1.5 text-left text-xs hover:bg-slate-100 dark:hover:bg-slate-700"
                                :class="String(filters.party_id) === String(party.id) ? 'bg-sky-50 font-semibold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300' : ''"
                                @mousedown.prevent="selectPartyFilter(party)"
                            >
                                {{ party.name }}
                            </button>
                            <p v-if="!filteredParties.length" class="px-3 py-2 text-xs text-slate-400">No parties found</p>
                        </div>
                    </div>
                    <select v-if="filterOptions.method" v-model="filters.method" class="theme-form-input !h-8 text-xs" aria-label="Payment method" @change="applyFilters(true)">
                        <option value="">All methods</option>
                        <option v-for="method in methods" :key="method" :value="method">{{ method.replaceAll('_', ' ') }}</option>
                    </select>
                    <input
                        v-model="filters.search"
                        type="search"
                        class="theme-form-input !h-8 min-w-[180px] flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800"
                        :placeholder="t('reports.search')"
                        @input="applyFilters(false)"
                        @keydown.enter.prevent="applyFilters(true)"
                    />
                    <label class="sr-only" for="report-filter-from">{{ t("reports.from") }}</label>
                    <input
                        id="report-filter-from"
                        v-model="filters.from"
                        type="date"
                        :aria-label="t('reports.from')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                    <label class="sr-only" for="report-filter-to">{{ t("reports.to") }}</label>
                    <input
                        id="report-filter-to"
                        v-model="filters.to"
                        type="date"
                        :aria-label="t('reports.to')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th
                                v-for="column in columns"
                                :key="column.key"
                                class="theme-table-header-cell"
                                :class="column.align === 'right' ? 'text-end' : ''"
                            >
                                {{ column.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="(row, index) in rows.data" :key="index" class="theme-table-row">
                            <td
                                v-for="column in columns"
                                :key="column.key"
                                class="theme-table-cell"
                                :class="column.align === 'right' ? 'text-end tabular-nums' : ''"
                            >
                                {{ column.money ? formatMoney(row[column.key]) : (row[column.key] ?? "-") }}
                            </td>
                        </tr>
                        <tr v-if="rows.data.length === 0">
                            <td :colspan="columns.length" class="theme-table-empty">{{ t("reports.empty") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="print:hidden">
                <PaginationFooter :paginator="rows" noun="entries" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
@media print {
    body:has(.report-detail) * {
        visibility: hidden !important;
    }
    .report-detail,
    .report-detail * {
        visibility: visible !important;
    }
    .report-detail {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .print-report-heading {
        padding: 1rem;
    }
}
</style>
