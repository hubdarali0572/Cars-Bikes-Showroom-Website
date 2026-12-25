<script setup>
import {
    computed,
    defineAsyncComponent,
    onMounted,
    onUnmounted,
    ref,
    watch,
} from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { useDarkMode } from "@/composables/useDarkMode";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const LanguageSwitcher = defineAsyncComponent(
    () => import("@/Components/LanguageSwitcher.vue"),
);
const ConfirmModal = defineAsyncComponent(
    () => import("@/Components/ConfirmModal.vue"),
);

const { isDark, toggleDarkMode } = useDarkMode();
const { can, roleName, isSuperAdmin } = usePermissions();
const { t } = useI18n();
const page = usePage();

const isSidebarOpen = ref(false);
const isProfileMenuOpen = ref(false);
const openNavGroup = ref("");
const profileMenuRef = ref(null);
const isLogoutModalOpen = ref(false);
const isLoggingOut = ref(false);

const openLogoutModal = () => {
    isProfileMenuOpen.value = false;
    isLogoutModalOpen.value = true;
};

const closeLogoutModal = () => {
    if (isLoggingOut.value) {
        return;
    }
    isLogoutModalOpen.value = false;
};

const confirmLogout = () => {
    isLoggingOut.value = true;
    router.post(
        route("logout"),
        {},
        {
            onFinish: () => {
                isLoggingOut.value = false;
                isLogoutModalOpen.value = false;
            },
        },
    );
};

const closeProfileMenuOnOutsideClick = (event) => {
    if (!isProfileMenuOpen.value) {
        return;
    }

    if (profileMenuRef.value?.contains(event.target)) {
        return;
    }

    isProfileMenuOpen.value = false;
};

onMounted(() => {
    document.addEventListener("mousedown", closeProfileMenuOnOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener("mousedown", closeProfileMenuOnOutsideClick);
});

watch(
    () => page.url,
    () => {
        isSidebarOpen.value = false;
        isProfileMenuOpen.value = false;
    },
);

watch(
    () => route().current(),
    () => {
        if (
            route().current("categories.*")
            || route().current("brands.*")
            || route().current("vehicle_models.*")
            || route().current("vehicles.*")
        ) {
            openNavGroup.value = "vehicles";
        } else if (
            route().current("expenses.*")
            || route().current("expense-categories.*")
        ) {
            openNavGroup.value = "expenses";
        } else if (route().current("reports.*")) {
            openNavGroup.value = "reports";
        } else if (
            route().current("roles.*")
            || route().current("activity.*")
            || route().current("settings.*")
        ) {
            openNavGroup.value = "settings";
        }
    },
    { immediate: true },
);

const userInitials = () => {
    const name = page.props.auth.user.name;
    return name
        .split(" ")
        .map((part) => part[0])
        .join("")
        .slice(0, 2)
        .toUpperCase();
};

const isProfileActive = () => route().current("profile.edit");

const currentReport = computed(() => {
    if (!route().current("reports.*")) return "";
    const queryString = page.url.includes("?") ? page.url.split("?")[1] : "";
    const params = new URLSearchParams(queryString);
    return params.get("report") || "overview";
});

const allNavItems = computed(() => [
    {
        name: t("nav.dashboard"),
        icon: "M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6",
        route: "dashboard",
        active: route().current("dashboard"),
        show: true,
    },
    {
        name: t("nav.vehicles"),
        group: "vehicles",
        icon: "M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
        active:
            route().current("categories.*")
            || route().current("brands.*")
            || route().current("vehicle_models.*")
            || route().current("vehicles.*"),
        show:
            can("view category")
            || can("view brand")
            || can("view vehicle model")
            || can("view vehicle"),
        children: [
            {
                name: t("nav.categories"),
                route: "categories.index",
                active: route().current("categories.*"),
                show: can("view category"),
            },
            {
                name: t("nav.brands"),
                route: "brands.index",
                active: route().current("brands.*"),
                show: can("view brand"),
            },
            {
                name: t("nav.vehicle_models"),
                route: "vehicle_models.index",
                active: route().current("vehicle_models.*"),
                show: can("view vehicle model"),
            },
            {
                name: t("nav.vehicles"),
                route: "vehicles.index",
                active: route().current("vehicles.*"),
                show: can("view vehicle"),
            },
        ],
    },
     {
         name: t("nav.parties"),
         icon: "M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z",
         route: "parties.index",
         active: route().current("parties.*"),
         show: can("view customer") || can("view supplier"),
     },
     {
         name: t("nav.purchases"),
         icon: "M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5.4 5M7 13l-2 2.3A1 1 0 006 17h12m-9 4a1 1 0 100-2 1 1 0 000 2Zm8 0a1 1 0 100-2 1 1 0 000 2Z",
         route: "purchases.index",
         active: route().current("purchases.*"),
         show: can("view purchase"),
     },
     {
         name: t("nav.sales"),
         icon: "M3 3v18h18M7 14l4-4 4 4 6-7M17 7h4v4",
         route: "sales.index",
         active: route().current("sales.*"),
         show: can("view sale"),
     },
     {
         name: t("nav.bookings"),
         icon: "M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1Z",
         route: "bookings.index",
         active: route().current("bookings.*"),
         show: can("view booking"),
     },
     {
         name: t("nav.expenses"),
         group: "expenses",
         icon: "M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0Z",
         active: route().current("expenses.*") || route().current("expense-categories.*"),
         show: can("view expense") || can("view expense category"),
         children: [
             {
                 name: t("nav.expenses"),
                 route: "expenses.index",
                 active:
                     route().current("expenses.index") ||
                     route().current("expenses.create") ||
                     route().current("expenses.show"),
                 show: can("view expense"),
             },
             {
                 name: t("nav.expense_categories"),
                 route: "expense-categories.index",
                 active: route().current("expense-categories.*"),
                 show: can("view expense category"),
             },
         ],
     },
     {
         name: t("nav.payments"),
         icon: "M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 3h6m-7.5 3h15A2.25 2.25 0 0021 18V6a2.25 2.25 0 00-2.25-2.25h-15A2.25 2.25 0 001.5 6v12A2.25 2.25 0 003.75 20.25Z",
         route: "payments.index",
         active: route().current("payments.*"),
         show: can("view payment"),
     },
    //  {
    //      name: "Cash & Bank Accounts",
    //      icon: "M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z",
    //      route: "accounts.index",
    //      active: route().current("accounts.*"),
    //      show: isSuperAdmin.value || can("view payment"),
    //  },
     {
         name: t("nav.reports"),
         group: "reports",
         icon: "M3 3h18v18H3V3Zm4 14V9m4 8V6m4 11v-5m4 5V8",
         active: route().current("reports.*"),
         show: can("view financial report"),
         children: [
             { key: "report-overview", name: "Reports Overview", route: "reports.index", params: { report: "overview" }, active: currentReport.value === "overview", show: true },
             { key: "report-stock", name: "Stock Report", route: "reports.index", params: { report: "stock" }, active: currentReport.value === "stock", show: true },
             { key: "report-purchases", name: "Purchase Report", route: "reports.index", params: { report: "purchases" }, active: currentReport.value === "purchases", show: true },
             { key: "report-sales", name: "Sales Report", route: "reports.index", params: { report: "sales" }, active: currentReport.value === "sales", show: true },
             { key: "report-vehicle-profit", name: "Vehicle Profit & Loss", route: "reports.index", params: { report: "vehicle_profit" }, active: currentReport.value === "vehicle_profit", show: true },
             { key: "report-monthly-pl", name: "Monthly Profit & Loss", route: "reports.index", params: { report: "monthly_pl" }, active: currentReport.value === "monthly_pl", show: true },
             { key: "report-vehicle-expenses", name: "Vehicle Expenses", route: "reports.index", params: { report: "vehicle_expenses" }, active: currentReport.value === "vehicle_expenses", show: true },
             { key: "report-general-expenses", name: "General Expenses", route: "reports.index", params: { report: "general_expenses" }, active: currentReport.value === "general_expenses", show: true },
             { key: "report-customer-receivables", name: "Customer Receivables", route: "reports.index", params: { report: "customer_receivables" }, active: currentReport.value === "customer_receivables", show: true },
             { key: "report-supplier-payables", name: "Supplier Payables", route: "reports.index", params: { report: "supplier_payables" }, active: currentReport.value === "supplier_payables", show: true },
            { key: "report-cash-book", name: "Cash Book", route: "reports.index", params: { report: "cash_book" }, active: currentReport.value === "cash_book", show: true },
             { key: "report-monthly-summary", name: "Monthly Summary", route: "reports.index", params: { report: "monthly_summary" }, active: currentReport.value === "monthly_summary", show: true },
         ],
     },
     {
         name: "Workshop Jobs",
         icon: "M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26",
         route: "workshop-jobs.index",
         active: route().current("workshop-jobs.*"),
         show: isSuperAdmin.value || can("view service"),
     },
    {
        name: t("sidebar.our_services"),
        icon: "M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z",
        route: "services.index",
        active: route().current("services.*"),
        show: can("view service"),
    },
     {
        name: t("sidebar.galleries"),
        icon: "M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z",
        route: "galleries.index",
        active: route().current("galleries.*"),
        show: can("view gallery"),
    },
    {
        name: t("nav.clients"),
        icon: "M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z",
        route: "clients.index",
        active: route().current("clients.*"),
        show: can("view client"),
    },
    {
        name: t("sidebar.our_team"),
        icon: "M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z",
        route: "teams.index",
        active: route().current("teams.*"),
        show: can("view team"),
    },
    {
        name: t("nav.faqs"),
        icon: "M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z",
        route: "faqs.index",
        active: route().current("faqs.*"),
        show: can("view faq"),
    },
   {
    name: t("sidebar.settings"),
    group: "settings",
    icon: "M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z",
    active:
        route().current("users.*") ||
        route().current("roles.*") ||
        route().current("activity.*") ||
        route().current("settings.*"),
    show: can("view user") || can("view role") || isSuperAdmin.value,
    children: [
        {
            name: t("nav.users"),
            route: "users.index",
            active: route().current("users.*"),
            show: can("view user"),
        },
        {
            name: t("sidebar.access_control"),
            route: "roles.index",
            active: route().current("roles.*"),
            show: can("view role"),
        },
        {
            name: t("sidebar.system_logs"),
            route: "activity.index",
            active: route().current("activity.*"),
            show: isSuperAdmin.value,
        },
        {
            name: t("sidebar.system_configuration"),
            route: "settings.index",
            active: route().current("settings.*"),
            show: isSuperAdmin.value,
        },
    ],
},
]);

const navItems = computed(() => {
    const visible = allNavItems.value.filter((item) => item.show);
    const sections = [
        {
            title: t("sidebar.showroom_management"),
            items: ["vehicles", "parties.index", "purchases.index", "bookings.index", "sales.index", "workshop-jobs.index"],
        },
        {
            title: t("sidebar.financial_management"),
            items: ["expenses", "payments.index", "reports"],
        },
        {
            title: t("sidebar.website_management"),
            items: ["services.index", "galleries.index", "clients.index", "teams.index", "faqs.index"],
        },
        {
            title: t("sidebar.system_management"),
            items: ["settings"],
        },
    ];
    const byKey = new Map(visible.map((item) => [item.group || item.route, item]));
    const result = [byKey.get("dashboard")].filter(Boolean);
    const included = new Set(["dashboard"]);

    for (const section of sections) {
        const entries = section.items.map((key) => {
            included.add(key);
            return byKey.get(key);
        }).filter(Boolean);
        if (entries.length) result.push({ category: section.title }, ...entries);
    }

    // Keep any future navigation entries visible until they are assigned a section.
    const remaining = visible.filter((item) => !included.has(item.group || item.route));
    if (remaining.length) result.push({ category: t("nav.main_modules") }, ...remaining);
    return result;
});

const pageTitle = computed(() => {
    const activeModule = allNavItems.value.find(
        (item) => !item.category && item.show && item.active,
    );

    if (activeModule) {
        return activeModule.children?.find((child) => child.show && child.active)?.name || activeModule.name;
    }

    if (route().current("profile.*")) {
        return t("nav.profile");
    }

    return t("nav.dashboard");
});
</script>

<template>
    <div
        class="theme-app-bg flex h-screen overflow-hidden font-sans transition-colors"
    >
        <!-- MOBILE OVERLAY -->
        <transition
            enter-active-class="transition-opacity ease-linear duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity ease-linear duration-300"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isSidebarOpen"
                class="fixed inset-0 z-40 bg-black/60 lg:hidden"
                @click="isSidebarOpen = false"
            ></div>
        </transition>

        <!-- SIDEBAR -->
        <aside
            class="theme-sidebar fixed inset-y-0 start-0 z-50 flex w-72 flex-col transition-transform duration-300 ease-in-out lg:static lg:inset-auto lg:w-64 lg:translate-x-0"
            :class="
                isSidebarOpen
                    ? 'max-lg:translate-x-0'
                    : 'max-lg:-translate-x-full max-lg:rtl:translate-x-full'
            "
        >
            <div class="theme-sidebar-brand relative flex items-center">
                <Link
                    :href="route('dashboard')"
                    class="flex min-w-0 flex-1 items-center gap-3 pe-8 transition-opacity hover:opacity-90 lg:pe-0"
                >
                    <div class="theme-sidebar-brand-logo-wrap">
                        <img
                            :src="page.props.showroom?.logo || '/images/technofog.png'"
                            :alt="page.props.showroom?.name || 'Showroom'"
                            width="40"
                            height="40"
                            class="theme-sidebar-brand-logo"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="theme-sidebar-brand-name truncate">
                            {{ page.props.showroom?.name || "Showroom" }}
                        </p>
                    </div>
                </Link>
                <button
                    type="button"
                    class="theme-sidebar-close absolute end-2 lg:hidden"
                    :aria-label="t('header.close_menu')"
                    @click="isSidebarOpen = false"
                >
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        stroke-width="2"
                    >
                        <path d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="custom-scrollbar flex-1 overflow-y-auto py-3">
                <template
                    v-for="item in navItems"
                    :key="item.name || item.category"
                >
                    <div
                        v-if="item.category"
                        class="theme-sidebar-category mx-3 mt-3 border-t border-slate-300/70 px-2 pb-1.5 pt-3 text-[10px] font-semibold uppercase tracking-[0.12em] dark:border-slate-700"
                    >
                        {{ item.category }}
                    </div>

                    <div v-else class="px-2.5">
                        <button
                            v-if="item.children"
                            type="button"
                            class="theme-sidebar-nav-item w-full"
                            :class="
                                item.active
                                    ? 'theme-sidebar-nav-active'
                                    : 'theme-sidebar-nav-inactive'
                            "
                            @click="
                                openNavGroup =
                                    openNavGroup === item.group ? '' : item.group
                            "
                        >
                            <svg
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                            >
                                <path
                                    :d="item.icon"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            <span class="flex-1 text-start">{{ item.name }}</span>
                            <svg
                                class="h-4 w-4 shrink-0 transition-transform duration-200"
                                :class="openNavGroup === item.group ? 'rotate-180' : ''"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                            >
                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                        <div
                            v-if="item.children && openNavGroup === item.group"
                            class="mt-1 space-y-0.5 border-s-[1px] border-slate-300/70 ps-2 dark:border-slate-700"
                        >
                            <Link
                                v-for="child in item.children.filter((entry) => entry.show)"
                                :key="child.key || child.route"
                                :href="route(child.route, child.params || {})"
                                class="theme-sidebar-nav-item ps-3"
                                :class="
                                    child.active
                                        ? 'theme-sidebar-nav-active'
                                        : 'theme-sidebar-nav-inactive'
                                "
                            >
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full border border-current opacity-70"></span>
                                <span>{{ child.name }}</span>
                            </Link>
                        </div>
                        <Link
                            v-else-if="!item.children"
                            :href="route(item.route)"
                            class="theme-sidebar-nav-item"
                            :class="
                                item.active
                                    ? 'theme-sidebar-nav-active'
                                    : 'theme-sidebar-nav-inactive'
                            "
                        >
                            <svg
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                            >
                                <path
                                    :d="item.icon"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            <span>{{ item.name }}</span>
                        </Link>
                    </div>
                </template>
            </nav>

            <div
                ref="profileMenuRef"
                class="theme-sidebar-footer relative shrink-0"
            >
                <transition
                    enter-active-class="transition ease-out duration-200"
                    enter-from-class="opacity-0 translate-y-2 scale-95"
                    enter-to-class="opacity-100 translate-y-0 scale-100"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="opacity-100 translate-y-0 scale-100"
                    leave-to-class="opacity-0 translate-y-2 scale-95"
                >
                    <div
                        v-if="isProfileMenuOpen"
                        class="theme-dropdown-panel absolute bottom-full left-2 right-2 z-[60] mb-1"
                    >
                        <div class="theme-dropdown-header">
                            <p
                                class="theme-text-muted text-[9px] font-bold uppercase tracking-wider"
                            >
                                {{ t("header.signed_in_as") }}
                            </p>
                            <p
                                class="theme-heading truncate text-[11px] font-semibold leading-tight"
                            >
                                {{ $page.props.auth.user.name }}
                            </p>
                            <p
                                class="theme-text-muted truncate text-[10px] leading-tight"
                            >
                                {{ $page.props.auth.user.email }}
                            </p>
                        </div>

                        <div class="p-1">
                            <Link
                                :href="route('profile.edit')"
                                class="theme-dropdown-item"
                                :class="{ 'is-active': isProfileActive() }"
                            >
                                <span class="theme-dropdown-icon">
                                    <svg
                                        class="h-3.5 w-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                                        />
                                    </svg>
                                </span>
                                {{ t("header.my_profile") }}
                            </Link>

                            <button
                                type="button"
                                class="theme-dropdown-item mt-0.5"
                                :title="
                                    isDark
                                        ? t('header.light_mode')
                                        : t('header.dark_mode')
                                "
                                :aria-label="
                                    isDark
                                        ? t('header.light_mode')
                                        : t('header.dark_mode')
                                "
                                @click="toggleDarkMode"
                            >
                                <span class="theme-dropdown-icon">
                                    <svg
                                        v-if="isDark"
                                        class="h-3.5 w-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        class="h-3.5 w-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"
                                        />
                                    </svg>
                                </span>
                                {{
                                    isDark
                                        ? t("header.light_mode")
                                        : t("header.dark_mode")
                                }}
                            </button>

                            <LanguageSwitcher variant="dropdown" />

                            <button
                                type="button"
                                class="theme-dropdown-item mt-0.5"
                                @click="openLogoutModal"
                            >
                                <span class="theme-dropdown-icon">
                                    <svg
                                        class="h-3.5 w-3.5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"
                                        />
                                    </svg>
                                </span>
                                {{ t("header.log_out") }}
                            </button>
                        </div>
                    </div>
                </transition>

                <button
                    type="button"
                    class="theme-sidebar-profile-btn"
                    :class="{ 'is-open': isProfileMenuOpen }"
                    @click="isProfileMenuOpen = !isProfileMenuOpen"
                >
                    <div class="theme-sidebar-avatar">
                        {{ userInitials() }}
                    </div>
                    <div class="min-w-0 flex-1 overflow-hidden text-left">
                        <p
                            class="truncate text-[10px] font-semibold leading-none text-white"
                        >
                            {{ $page.props.auth.user.name }}
                        </p>
                        <p
                            class="mt-px truncate text-[9px] capitalize leading-none text-slate-400"
                        >
                            {{ roleName }}
                        </p>
                    </div>
                    <svg
                        class="h-3 w-3 shrink-0 text-slate-400 transition-transform duration-200"
                        :class="{ 'rotate-180': isProfileMenuOpen }"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        stroke-width="2"
                    >
                        <path d="M5 15l7-7 7 7" />
                    </svg>
                </button>
            </div>
        </aside>

        <!-- MAIN CONTENT AREA -->
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <header class="theme-header">
                <div class="flex min-w-0 flex-1 items-center">
                    <button
                        type="button"
                        class="theme-header-menu-btn -ms-2 lg:hidden"
                        :aria-label="t('header.open_menu')"
                        @click="isSidebarOpen = true"
                    >
                        <svg
                            class="h-7 w-7"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2.5"
                        >
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="theme-header-title">
                            {{ pageTitle }}
                        </h1>
                    </div>
                </div>
            </header>

            <main
                class="theme-content-bg custom-scrollbar relative min-h-0 flex-1 overflow-x-hidden overflow-y-auto transition-colors"
            >
                <div class="theme-page-shell">
                    <slot />
                </div>
            </main>

            <footer class="theme-page-footer">
                <div>{{ t("app.footer") }}</div>
            </footer>
        </div>

        <ConfirmModal
            v-if="isLogoutModalOpen"
            :show="isLogoutModalOpen"
            :title="t('header.logout_modal_title')"
            :message="t('header.logout_modal_message')"
            :confirm-label="t('header.logout_confirm')"
            :cancel-label="t('header.logout_cancel')"
            :badge="$page.props.auth?.user?.name"
            :badge-initial="userInitials()"
            :warning="t('header.logout_warning')"
            icon="logout"
            :loading="isLoggingOut"
            @close="closeLogoutModal"
            @confirm="confirmLogout"
        />
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
    height: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(0, 0, 0, 0.05);
    border-radius: 10px;
}
aside .custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.3);
}
</style>
