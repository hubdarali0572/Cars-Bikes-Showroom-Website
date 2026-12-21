<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    stats: { type: Object, required: true },
    canView: { type: Object, required: true },
    quickActions: { type: Object, required: true },
    recent: { type: Object, required: true },
    financialMonth: { type: String, required: true },
});

const { t } = useI18n();
const page = usePage();
const locale = computed(() => page.props.locale || "en");
const financialMonth = computed(() => props.financialMonth);

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const changeFinancialMonth = (event) => {
    const month = event.target.value;
    router.get(
        route("dashboard"),
        month ? { month } : {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const financialCards = computed(() => [
    { key: "vehicles", title: t("dashboard.financial_total_vehicles"), subtitle: t("dashboard.financial_stock_count"), icon: "M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124" },
    { key: "total_purchases", title: t("dashboard.financial_total_purchases"), subtitle: t("dashboard.financial_purchase_value"), icon: "M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5.4 5M7 13l-2 2.3A1 1 0 006 17h12m-9 4a1 1 0 100-2 1 1 0 000 2Zm8 0a1 1 0 100-2 1 1 0 000 2Z" },
    { key: "total_sales", title: t("dashboard.financial_total_sales"), subtitle: t("dashboard.financial_sales_value"), icon: "M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" },
    { key: "vehicles_available", title: t("dashboard.financial_available_stock"), subtitle: t("dashboard.financial_unsold_vehicles"), icon: "M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 0 0-1.883 2.542l.857 6a2.25 2.25 0 0 0 2.227 1.932H19.05a2.25 2.25 0 0 0 2.227-1.932l.857-6a2.25 2.25 0 0 0-1.883-2.542m-16.501 0V6A2.25 2.25 0 0 1 5.25 3.75h13.5A2.25 2.25 0 0 1 21 6v3.776" },
    { key: "total_receivable", title: t("dashboard.financial_total_receivable"), subtitle: t("dashboard.financial_customer_dues"), icon: "M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m-10-6h10" },
    { key: "total_payable", title: t("dashboard.financial_total_payable"), subtitle: t("dashboard.financial_supplier_dues"), icon: "M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72" },
    { key: "monthly_expenses", title: t("dashboard.financial_monthly_expenses"), subtitle: t("dashboard.financial_expense_amount"), icon: "M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" },
    { key: "monthly_gross_profit", title: t("dashboard.financial_monthly_gross_profit"), subtitle: t("dashboard.financial_gross_profit_hint"), icon: "M3 3v18h18M7 16l4-4 3 3 5-7" },
    { key: "monthly_net_profit", title: t("dashboard.financial_monthly_net_profit"), subtitle: t("dashboard.financial_net_profit_hint"), icon: "M3 3v18h18M7 15l3-3 3 2 5-6" },
].filter((card) => props.canView[card.key]));

// Returns the first rich-text value that has real content (ignores empty tags like <p></p>)
const pick = (...values) => values.find((value) => !!plainText(value)) ?? null;

const statCards = computed(() => [
    { key: "users", title: t("dashboard.total_users"), icon: "M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-3a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm11 10v-2a4 4 0 0 0-3-3.87" },
    { key: "categories", title: t("dashboard.total_categories"), icon: "M3 7h18M3 12h18M3 17h18" },
    { key: "brands", title: t("dashboard.total_brands"), icon: "M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581a1.5 1.5 0 0 0 2.122 0l5.657-5.657a1.5 1.5 0 0 0 0-2.122l-9.581-9.581A2.25 2.25 0 0 0 9.568 3ZM6.75 7.5h.008v.008H6.75V7.5Z" },
    { key: "vehicle_models", title: t("dashboard.total_vehicle_models"), icon: "M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" },
    { key: "vehicles", title: t("dashboard.total_vehicles"), icon: "M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" },
    { key: "vehicles_sold", title: t("dashboard.total_vehicles_sold"), icon: "M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" },
    { key: "vehicles_available", title: t("dashboard.total_vehicles_available"), icon: "M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" },
    { key: "vehicles_booked", title: t("dashboard.total_vehicles_booked"), icon: "M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" },
    { key: "clients", title: t("dashboard.total_clients"), icon: "M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm-12 10a8 8 0 0 1 16 0M3 4h4m-2-2v4" },
    { key: "teams", title: t("dashboard.total_team_members"), icon: "M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0m-1-12a3 3 0 0 0 0-6m3 18a6 6 0 0 0-3-5.2" },
].filter((stat) =>
    props.canView[stat.key] &&
    (stat.key !== "users" || page.props.auth?.is_superadmin),
));

const statusLabel = (status) => {
    const key = `dashboard.status_${status}`;
    const label = t(key);
    return label === key ? status : label;
};

const activitySections = computed(() => [
    {
        key: "blogs",
        label: t("nav.contents"),
        detail: (item) => pick(item.category) ?? t("dashboard.uncategorized"),
        icon: "M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25",
        available: props.canView.blogs,
        route: "contents.index",
    },
    {
        key: "faqs",
        label: t("nav.faqs"),
        detail: (item) => statusLabel(item.status),
        icon: "M8.25 6.75h7.5m-7.5 3h7.5m-7.5 3h4.5M6 3.75h12A2.25 2.25 0 0 1 20.25 6v12A2.25 2.25 0 0 1 18 20.25H6A2.25 2.25 0 0 1 3.75 18V6A2.25 2.25 0 0 1 6 3.75Z",
        available: props.canView.faqs,
        route: "faqs.index",
    },
    {
        key: "brands",
        label: t("nav.brands"),
        detail: (item) =>
            item.status_checking === "inactive" ? t("brands.inactive") : t("brands.active"),
        icon: "M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581a1.5 1.5 0 0 0 2.122 0l5.657-5.657a1.5 1.5 0 0 0 0-2.122l-9.581-9.581A2.25 2.25 0 0 0 9.568 3ZM6.75 7.5h.008v.008H6.75V7.5Z",
        available: props.canView.brands,
        route: "brands.index",
    },
    {
        key: "vehicles",
        label: t("nav.vehicles"),
        detail: (item) => {
            const key = `vehicles.status_${item.status}`;
            const label = t(key);
            return label === key ? statusLabel(item.status) : label;
        },
        icon: "M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
        available: props.canView.vehicles,
        route: "vehicles.index",
    },
    {
        key: "services",
        label: t("nav.services"),
        detail: (item) =>
            pick(item.category, item.short_description) ?? statusLabel(item.status),
        icon: "M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z",
        available: props.canView.services,
        route: "services.index",
    },
    {
        key: "clients",
        label: t("nav.clients"),
        detail: (item) =>
            pick(item.industry, item.person_role) ?? statusLabel(item.status),
        icon: "M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z",
        available: props.canView.clients,
        route: "clients.index",
    },
    {
        key: "teams",
        label: t("nav.team"),
        detail: (item) =>
            pick(item.designation, item.department) ?? statusLabel(item.status),
        icon: "M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0m-1-12a3 3 0 0 0 0-6m3 18a6 6 0 0 0-3-5.2",
        available: props.canView.teams,
        route: "teams.index",
    },
    {
        key: "sales",
        label: t("nav.sales"),
        detail: (item) => [item.party, item.vehicle].filter(Boolean).join(" · "),
        icon: "M3 3v18h18M7 14l4-4 4 4 6-7",
        available: props.canView.total_sales,
        route: "sales.index",
    },
    {
        key: "purchases",
        label: t("nav.purchases"),
        detail: (item) => [item.party, item.vehicle].filter(Boolean).join(" · "),
        icon: "M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5.4 5M7 13l-2 2.3A1 1 0 006 17h12",
        available: props.canView.total_purchases,
        route: "purchases.index",
    },
    {
        key: "payments",
        label: t("nav.payments"),
        detail: (item) => [item.party, item.vehicle, item.direction ? t(`payments.${item.direction}`) : null].filter(Boolean).join(" · "),
        icon: "M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 3h6",
        available: props.canView.payments,
        route: "payments.index",
    },
].filter((section) => section.available));

const toDate = (value) => new Date(String(value || 0).replace(" ", "T"));

const recentActivity = computed(() =>
    activitySections.value
        .flatMap((section) =>
            (props.recent[section.key] || []).map((item, index) => ({
                key: `${section.key}-${index}-${plainText(item.title || item.name)}`,
                typeLabel: section.label,
                icon: section.icon,
                title: item.title || item.name,
                detail: section.detail(item),
                date: item.published_at || item.created_at,
                route: section.route,
            })),
        )
        .sort((a, b) => toDate(b.date) - toDate(a.date)),
);

const quickActionItems = computed(() => {
    const modules = [
        ["users", t("dashboard.add_user"), t("nav.users"), "users.create", "users.index"],
        ["roles", t("dashboard.add_role"), t("nav.roles"), "roles.create", "roles.index"],
        ["categories", t("dashboard.add_category"), t("nav.categories"), "categories.create", "categories.index"],
        ["brands", t("dashboard.add_brand"), t("nav.brands"), "brands.create", "brands.index"],
        ["vehicle_models", t("dashboard.add_vehicle_model"), t("nav.vehicle_models"), "vehicle_models.create", "vehicle_models.index"],
        ["vehicles", t("dashboard.add_vehicle"), t("nav.vehicles"), "vehicles.create", "vehicles.index"],
        ["purchases", t("dashboard.add_purchase"), t("nav.purchases"), "purchases.create", "purchases.index"],
        ["sales", t("dashboard.add_sale"), t("nav.sales"), "sales.create", "sales.index"],
        ["expenses", t("dashboard.add_expense"), t("nav.expenses"), "expenses.create", "expenses.index"],
        ["payments", t("dashboard.view_payments"), t("nav.payments"), "payments.index", "payments.index"],
        ["blogs", t("dashboard.add_blog"), t("nav.contents"), "contents.create", "contents.index"],
        ["services", t("dashboard.add_service"), t("nav.services"), "services.create", "services.index"],
        ["galleries", t("dashboard.add_gallery"), t("nav.galleries"), "galleries.create", "galleries.index"],
        ["clients", t("dashboard.add_client"), t("nav.clients"), "clients.create", "clients.index"],
        ["teams", t("dashboard.add_team_member"), t("nav.team"), "teams.create", "teams.index"],
        ["faqs", t("dashboard.add_faq"), t("nav.faqs"), "faqs.create", "faqs.index"],
    ];

    return modules.flatMap(([key, addLabel, viewLabel, createRoute, indexRoute]) => {
        if (props.quickActions[key]) return [[key, addLabel, createRoute]];
        if (props.canView[key]) return [[key, viewLabel, indexRoute]];
        return [];
    });
});

const formatDate = (value) => {
    if (!value) return "—";
    const date = toDate(value);
    if (Number.isNaN(date.getTime())) return value;

    return new Intl.DateTimeFormat(locale.value, {
        timeZone: page.props.timezone,
        month: "short",
        day: "numeric",
        hour: "numeric",
        minute: "2-digit",
        hour12: true,
    }).format(date);
};
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <AuthenticatedLayout>
        <main class="dashboard-page">
            <header class="dashboard-heading">
                <div>
                    <h2>{{ t("dashboard.overview") }}</h2>
                    <p>{{ t("dashboard.overview_text") }}</p>
                </div>
                <label class="text-xs text-slate-500 print:hidden">
                    {{ t("dashboard.financial_month") }}
                    <input
                        :value="financialMonth"
                        type="month"
                        class="theme-form-input ml-2"
                        @change="changeFinancialMonth"
                    />
                </label>
            </header>

            <section v-if="financialCards.length" class="dashboard-stats dashboard-financial-grid" :aria-label="t('dashboard.financial_statistics')">
                <article v-for="card in financialCards" :key="card.key" class="dashboard-card stat-card">
                    <span class="stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path :d="card.icon" />
                        </svg>
                    </span>
                    <div class="stat-copy">
                        <strong class="stat-value">
                            {{ props.canView[card.key] ? (["vehicles", "vehicles_available"].includes(card.key) ? (stats[card.key] ?? "—") : formatMoney(stats[card.key])) : "—" }}
                        </strong>
                        <p class="stat-label">{{ card.title }}</p>
                    </div>
                </article>
            </section>

            <!-- ROW 1: compact stat cards -->
            <section
                class="dashboard-stats"
                :aria-label="t('dashboard.statistics')"
            >
                <article v-for="stat in statCards" :key="stat.key" class="dashboard-card stat-card">
                    <span class="stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path :d="stat.icon" />
                        </svg>
                    </span>
                    <div class="stat-copy">
                        <strong class="stat-value">{{ stats[stat.key] ?? "—" }}</strong>
                        <p class="stat-label" :title="stat.title">{{ stat.title }}</p>
                    </div>
                </article>
            </section>

            <!-- ROW 2: quick links (50%) + recent activity (50%) -->
            <section class="dashboard-bottom-grid">
                <article class="dashboard-card panel-card">
                    <header class="panel-head">
                        <h3>{{ t("dashboard.quick_actions") }}</h3>
                    </header>

                    <ul v-if="quickActionItems.length" class="row-list">
                        <li v-for="[key, label, routeName] in quickActionItems" :key="key">
                            <Link :href="route(routeName)" class="list-row quick-action">
                                <span class="row-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path d="M12 5v14m-7-7h14" />
                                    </svg>
                                </span>
                                <span class="row-title">{{ label }}</span>
                                <span class="row-arrow" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path d="m9 6 6 6-6 6" />
                                    </svg>
                                </span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="empty-state">{{ t("dashboard.no_quick_actions") }}</p>
                </article>

                <article class="dashboard-card panel-card">
                    <header class="panel-head">
                        <h3>{{ t("dashboard.recent_activity") }}</h3>
                    </header>

                    <ul v-if="recentActivity.length" class="row-list">
                        <li v-for="item in recentActivity" :key="item.key">
                            <div class="list-row activity-row">
                                <span class="row-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                        <path :d="item.icon" />
                                    </svg>
                                </span>
                                <div class="row-main">
                                    <!-- stored HTML tags render here -->
                                    <strong class="row-title rich-content" v-html="item.title"></strong>
                                    <span class="row-sub rich-content" v-html="item.detail"></span>
                                </div>
                                <div class="row-meta">
                                    <span class="type-chip">{{ item.typeLabel }}</span>
                                    <time :datetime="item.date ? item.date.replace(' ', 'T') : undefined">
                                        {{ formatDate(item.date) }}
                                    </time>
                                </div>
                                <Link
                                    :href="route(item.route)"
                                    class="view-action"
                                    :aria-label="`${t('dashboard.view')} ${item.typeLabel}`"
                                    :title="`${t('dashboard.view')} ${item.typeLabel}`"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Zm7-1a3 3 0 1 0 6 0 3 3 0 0 0-6 0Z" />
                                    </svg>
                                </Link>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="empty-state">{{ t("dashboard.no_recent_records") }}</p>
                </article>
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Theme: sidebar palette only — ink, cyan accent, cool greys */
.dashboard-page {
    --ink: var(--color-heading);
    --accent: var(--color-info-text);
    --bg-soft: var(--color-badge-bg);
    --row-hover: var(--color-row-hover);
    --line: var(--color-border);
    --muted: var(--color-text-muted);
    --surface: var(--color-surface);

    padding: 0;
    color: var(--color-text);
}

/* ---------- Heading ---------- */
.dashboard-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.4rem;
}

.dashboard-heading h2 {
    margin: 0;
    color: var(--ink);
    font-size: clamp(1.3rem, 2vw, 1.7rem);
    font-weight: 700;
    letter-spacing: -0.02em;
}

.dashboard-heading p {
    margin: 0.15rem 0 0;
    font-size: 0.82rem;
}


@keyframes live-pulse {
    0% { box-shadow: 0 0 0 0 rgb(41 182 246 / 45%); }
    100% { box-shadow: 0 0 0 7px rgb(41 182 246 / 0%); }
}

/* ---------- Card base ---------- */
.dashboard-card {
    border: 1px solid var(--line);
    border-radius: 5px;
    background: var(--surface);
    box-shadow: var(--shadow-card);
    transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
}

/* ---------- ROW 1: small stat cards ---------- */
.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0.3rem;
}

.dashboard-financial-grid {
    margin: 0.75rem 0 0.3rem;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    min-height: 52px;
    padding: 0.4rem 0.55rem;
    border: 1px solid var(--accent);
}

.stat-card:hover {
    border-color: var(--accent);
    box-shadow: var(--shadow-modal);
    transform: translateY(-2px);
}

.stat-icon {
    display: grid;
    width: 1.8rem;
    height: 1.8rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 10px;
    background: var(--bg-soft);
    color: var(--ink);
    transition: background 180ms ease, color 180ms ease;
}

.stat-card .stat-icon {
    background: var(--accent);
    color: white;
}

.stat-card:hover .stat-icon {
    background: var(--ink);
    color: var(--accent);
}

.stat-icon svg {
    width: 1rem;
    height: 1rem;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.stat-copy {
    min-width: 0;
}

.stat-value {
    display: block;
    color: #075985;
    font-size: 1.15rem;
    font-weight: 700;
    line-height: 1.05;
    font-variant-numeric: tabular-nums;
}

:global(.dark) .stat-value {
    color: #ffffff;
}

.stat-label {
    margin: 0.1rem 0 0;
    overflow: hidden;
    font-size: 0.64rem;
    font-weight: 500;
    line-height: 1.2;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* ---------- ROW 2: two equal panels ---------- */
.dashboard-bottom-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.4rem;
    margin-top: 0.4rem;
    align-items: stretch;
}

.panel-card {
    min-width: 0;
    overflow: hidden;
    padding: 0;
}

.panel-head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.4rem 0.5rem;
    border-bottom: 1px solid var(--line);
    background: var(--bg-soft);
}

.panel-head h3 {
    margin: 0;
    color: var(--ink);
    font-size: 0.92rem;
    font-weight: 700;
}

.panel-head p {
    margin: 0;
    overflow: hidden;
    font-size: 0.72rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Flush, full-width rows separated by hairlines */
.row-list {
    margin: 0;
    padding: 0;
    list-style: none;
}

.row-list li + li {
    border-top: 1px solid var(--line);
}

.list-row {
    position: relative;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    min-height: 50px;
    padding: 0.45rem 0.9rem;
    color: inherit;
    text-decoration: none;
    transition: background 150ms ease;
}

/* cyan indicator on the left edge, revealed on hover */
.list-row::before {
    content: "";
    position: absolute;
    inset: 0 auto 0 0;
    width: 3px;
    background: var(--accent);
    transform: scaleY(0);
    transition: transform 160ms ease;
}

a.list-row:hover {
    background: var(--row-hover);
}

.list-row:hover::before,
.activity-row:hover::before {
    transform: scaleY(1);
}

.activity-row:hover {
    background: var(--row-hover);
}

.row-badge {
    display: grid;
    width: 1.9rem;
    height: 1.9rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 10px;
    background: var(--accent);
    color:white;
    font-size: 0.78rem;
    font-weight: 700;
    transition: background 150ms ease, color 150ms ease;
}

a.list-row:hover .row-badge {
    background: var(--ink);
    color: var(--accent);
}

.row-badge svg {
    width: 1rem;
    height: 1rem;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.row-main {
    display: grid;
    min-width: 0;
    flex: 1;
    gap: 0.1rem;
}

.row-title {
    overflow: hidden;
    color: var(--ink);
    font-size: 0.84rem;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/*
 * Rich text in a compact row: keep the SAME tags and their formatting
 * (bold, italic, underline, colors, links, headings stay bold), but lay
 * block tags out inline so each row stays on one line.
 */
.row-title :deep(h1),
.row-title :deep(h2),
.row-title :deep(h3),
.row-title :deep(h4),
.row-title :deep(h5),
.row-title :deep(h6),
.row-title :deep(p),
.row-title :deep(div),
.row-title :deep(li),
.row-sub :deep(h1),
.row-sub :deep(h2),
.row-sub :deep(h3),
.row-sub :deep(h4),
.row-sub :deep(h5),
.row-sub :deep(h6),
.row-sub :deep(p),
.row-sub :deep(div),
.row-sub :deep(li) {
    display: inline;
    margin: 0;
    padding: 0;
    font-size: inherit;
    line-height: inherit;
}

.row-title :deep(ul),
.row-title :deep(ol),
.row-sub :deep(ul),
.row-sub :deep(ol) {
    display: inline;
    margin: 0;
    padding: 0;
    list-style: none;
}

.row-title :deep(strong),
.row-title :deep(b),
.row-title :deep(h1),
.row-title :deep(h2),
.row-title :deep(h3),
.row-title :deep(h4),
.row-title :deep(h5),
.row-title :deep(h6),
.row-sub :deep(strong),
.row-sub :deep(b),
.row-sub :deep(h1),
.row-sub :deep(h2),
.row-sub :deep(h3),
.row-sub :deep(h4),
.row-sub :deep(h5),
.row-sub :deep(h6) {
    font-weight: 700;
}

.row-title :deep(em),
.row-title :deep(i),
.row-sub :deep(em),
.row-sub :deep(i) {
    font-style: italic;
}

.row-title :deep(u),
.row-sub :deep(u) {
    text-decoration: underline;
}

.row-title :deep(a),
.row-sub :deep(a) {
    color: var(--accent);
    text-decoration: underline;
    pointer-events: none;
}

.row-title :deep(br),
.row-sub :deep(br) {
    display: none;
}

.quick-action .row-title {
    flex: 1;
}

.row-sub {
    overflow: hidden;
    font-size: 0.72rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.row-meta {
    display: grid;
    flex: 0 0 auto;
    justify-items: end;
    gap: 0.15rem;
}

.row-meta time {
    font-size: 0.68rem;
    white-space: nowrap;
}

.type-chip {
    padding: 0.05rem 0.5rem;
    border: 1px solid var(--line);
    border-radius: 999px;
    background: var(--accent);
    color: white;
    font-size: 0.64rem;
    font-weight: 600;
    white-space: nowrap;
}

.view-action {
    display: grid;
    width: 2rem;
    height: 2rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 8px;
    background: var(--accent);
    color: white;
    transition: background 150ms ease, color 150ms ease;
}

.view-action:hover {
    background: var(--ink);
    color: white;
}

.view-action:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
}

.view-action svg {
    width: 1.05rem;
    height: 1.05rem;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.row-arrow {
    display: grid;
    color: var(--muted);
    transition: color 150ms ease, transform 150ms ease;
}

.row-arrow svg {
    width: 1rem;
    height: 1rem;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.quick-action .row-arrow {
    background: var(--accent);
    color: white;
}

.quick-action:hover .row-arrow {
    color: var(--ink);
    transform: translateX(3px);
}

.empty-state {
    margin: 1.5rem 0;
    font-size: 0.82rem;
    text-align: center;
}

/* ---------- Focus + motion ---------- */
.list-row:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: -2px;
}
/* ---------- Responsive ---------- */
@media (max-width: 991.98px) {
    .dashboard-bottom-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 767.98px) {
    .dashboard-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575.98px) {
    .panel-head p {
        display: none;
    }
}
</style>
