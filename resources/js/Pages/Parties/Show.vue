<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

defineProps({
    party: { type: Object, required: true },
    purchaseHistory: { type: Object, default: null },
    saleHistory: { type: Object, default: null },
    totalPayable: { type: String, default: null },
    totalReceivable: { type: String, default: null },
});

const { t } = useI18n();
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="party.name" />

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="theme-page-title">{{ party.name }}</h1>
                <p class="theme-page-subtitle">{{ t("parties.details") }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link :href="route('parties.ledger', party.id)" class="theme-btn-primary">
                    Ledger Statement
                </Link>
                <Link :href="route('parties.index')" class="theme-btn-secondary">
                    {{ t("common.back") }}
                </Link>
            </div>
        </div>

        <section class="theme-table-card p-5">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div>
                    <dt class="theme-form-label">{{ t("parties.phone") }}</dt>
                    <dd class="mt-1 text-sm">{{ party.phone }}</dd>
                </div>
                <div>
                    <dt class="theme-form-label">{{ t("parties.cnic") }}</dt>
                    <dd class="mt-1 text-sm">{{ party.cnic || "-" }}</dd>
                </div>
                <div>
                    <dt class="theme-form-label">{{ t("parties.type") }}</dt>
                    <dd class="mt-1 text-sm">
                        <span v-if="party.is_customer">{{ t("parties.customer") }}</span>
                        <span v-if="party.is_customer && party.is_supplier"> / </span>
                        <span v-if="party.is_supplier">{{ t("parties.supplier") }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="theme-form-label">{{ t("parties.created_at") }}</dt>
                    <dd class="mt-1 text-sm">{{ party.created_at || "-" }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="theme-form-label">{{ t("parties.address") }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm">{{ party.address || "-" }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="theme-form-label">{{ t("parties.notes") }}</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm">{{ party.notes || "-" }}</dd>
                </div>
            </dl>
        </section>

        <section v-if="totalReceivable !== null || totalPayable !== null" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div v-if="totalReceivable !== null" class="theme-table-card p-5">
                <p class="theme-form-label">{{ t("parties.total_receivable") }}</p>
                <p class="mt-2 text-xl font-bold tabular-nums">{{ formatMoney(totalReceivable) }}</p>
            </div>
            <div v-if="totalPayable !== null" class="theme-table-card p-5">
                <p class="theme-form-label">{{ t("parties.total_payable") }}</p>
                <p class="mt-2 text-xl font-bold tabular-nums">{{ formatMoney(totalPayable) }}</p>
            </div>
        </section>

        <section v-if="saleHistory" class="theme-table-card mt-4">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("parties.sales_history") }}</h2>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("sales.invoice") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.vehicle") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("sales.total") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("sales.due") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.status") }}</th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="sale in saleHistory.data" :key="sale.id" class="theme-table-row">
                            <td class="theme-table-cell">
                                <Link :href="route('sales.show', sale.id)" class="font-semibold hover:text-sky-600">{{ sale.invoice_number }}</Link>
                            </td>
                            <td class="theme-table-cell whitespace-nowrap">{{ sale.date }}</td>
                            <td class="theme-table-cell">{{ sale.vehicle || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(sale.total_amount) }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(sale.due_amount) }}</td>
                            <td class="theme-table-cell">{{ t(`sales.${sale.status}`) }}</td>
                        </tr>
                        <tr v-if="saleHistory.data.length === 0">
                            <td colspan="6" class="theme-table-empty">{{ t("parties.no_sales") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationFooter :paginator="saleHistory" noun="sales" />
        </section>

        <section v-if="purchaseHistory" class="theme-table-card mt-4">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("parties.purchases_history") }}</h2>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("purchases.invoice") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.vehicle") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("purchases.total") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("purchases.due") }}</th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="purchase in purchaseHistory.data" :key="purchase.id" class="theme-table-row">
                            <td class="theme-table-cell">
                                <Link :href="route('purchases.show', purchase.id)" class="font-semibold hover:text-sky-600">{{ purchase.invoice_number }}</Link>
                            </td>
                            <td class="theme-table-cell whitespace-nowrap">{{ purchase.date }}</td>
                            <td class="theme-table-cell">{{ purchase.vehicle || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(purchase.total_amount) }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(purchase.due_amount) }}</td>
                        </tr>
                        <tr v-if="purchaseHistory.data.length === 0">
                            <td colspan="5" class="theme-table-empty">{{ t("parties.no_purchases") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationFooter :paginator="purchaseHistory" noun="purchases" />
        </section>
    </AuthenticatedLayout>
</template>
