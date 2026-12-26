<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import {
    invoiceReceiptDocument,
    paymentReceiptDocument,
    useReceiptDocumentPrint,
} from "@/composables/useReceiptDocumentPrint";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    sale: { type: Object, required: true },
    payments: { type: Object, default: () => ({ data: [] }) },
    paymentFilters: {
        type: Object,
        default: () => ({ payment_search: "", payment_category: "" }),
    },
    paymentCategories: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    defaultPaidAt: { type: String, required: true },
    canCancel: { type: Boolean, default: false },
    canIssueRefund: { type: Boolean, default: false },
    canRecordPayment: { type: Boolean, default: false },
    showroom: { type: Object, default: () => ({}) },
    installments: { type: Array, default: () => [] },
    installmentSummary: { type: Object, default: null },
});

const { t } = useI18n();
const page = usePage();
const showPrintPrompt = ref(false);
const showPasswordModal = ref(false);
const showPaymentModal = ref(false);
const showPrintConfirm = ref(false);
const printTarget = ref(null);
const paymentSearch = ref(props.paymentFilters.payment_search || "");
const paymentCategory = ref(props.paymentFilters.payment_category || "");
const allPaymentCount = computed(() =>
    props.paymentCategories.reduce(
        (sum, item) => sum + Number(item.total || 0),
        0,
    ),
);

const paymentForm = useForm({
    amount: "",
    method: "cash",
    paid_at: props.defaultPaidAt,
    notes: "",
    installment_schedule_id: "",
});
const selectedInstallment = ref(null);
const expandedInstallments = ref({});
const viewingInstallment = ref(null);
const openInstallmentHistory = (row) => {
    viewingInstallment.value = row;
};
const closeInstallmentHistory = () => {
    viewingInstallment.value = null;
};
const installmentStatusLabel = (status) => {
    if (status === "partially_paid") return "Partial";
    if (!status) return "-";
    return status.charAt(0).toUpperCase() + status.slice(1);
};
const installmentStatusClass = (status) => {
    if (status === "paid")
        return "bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300";
    if (status === "partially_paid")
        return "bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300";
    if (status === "overdue")
        return "bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300";
    if (status === "due")
        return "bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300";
    return "bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300";
};
const cancelForm = useForm({
    reason: "",
    refund_method: "cash",
    refund_amount: "",
});
const refundForm = useForm({ amount: "", method: "cash", reason: "" });
const receiptForm = useForm({ password: "" });

const toNumber = (value) => {
    const n = Number(value ?? 0);
    return Number.isFinite(n) ? n : 0;
};
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(toNumber(value));

const totalAmount = computed(() => toNumber(props.sale.total_amount));
const paidAmount = computed(() => toNumber(props.sale.paid_amount));
const dueAmount = computed(() => toNumber(props.sale.due_amount));
const refundableBalance = computed(() =>
    Math.max(0, toNumber(props.sale.refundable_balance)),
);
const formatAmountForInput = (value) => Number(value || 0).toFixed(2);
const setCancelAmount = (fraction) => {
    cancelForm.refund_amount = formatAmountForInput(
        refundableBalance.value * fraction,
    );
};
const setRefundAmount = (fraction) => {
    refundForm.amount = formatAmountForInput(
        refundableBalance.value * fraction,
    );
};
watch(
    refundableBalance,
    (balance) => {
        if (
            props.sale.status === "completed" &&
            balance > 0 &&
            !cancelForm.refund_amount
        ) {
            setCancelAmount(1);
        }
    },
    { immediate: true },
);

const paymentQuery = () => ({
    payment_search: paymentSearch.value || undefined,
    payment_category: paymentCategory.value || undefined,
});
const visitPayments = () => {
    router.get(route("sales.show", props.sale.id), paymentQuery(), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};
const selectPaymentCategory = (key) => {
    if (paymentCategory.value === key) return;
    paymentCategory.value = key;
    visitPayments();
};
watch(
    () => props.paymentFilters,
    (value) => {
        paymentSearch.value = value.payment_search || "";
        paymentCategory.value = value.payment_category || "";
    },
);
let searchTimer = null;
const applyPaymentSearch = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(visitPayments, 250);
};
const clearPaymentSearch = () => {
    paymentSearch.value = "";
    visitPayments();
};

const {
    documentData,
    source,
    printing,
    printError,
    printDocument,
    fetchDocument,
} = useReceiptDocumentPrint();
const openPrintPrompt = () => {
    showPrintPrompt.value = true;
};
const closePrintPrompt = () => {
    showPrintPrompt.value = false;
};
const confirmPrintPrompt = () => {
    showPrintPrompt.value = false;
    receiptForm.clearErrors();
    receiptForm.reset("password");
    showPasswordModal.value = true;
};
const closePasswordModal = () => {
    if (receiptForm.processing) return;
    showPasswordModal.value = false;
    receiptForm.clearErrors();
    receiptForm.reset("password");
};

const askPrintReceipt = (target) => {
    receiptForm.clearErrors();
    receiptForm.reset("password");
    printTarget.value = target;
    showPrintConfirm.value = true;
};

const cancelPrintReceipt = () => {
    showPrintConfirm.value = false;
    printTarget.value = null;
    receiptForm.clearErrors();
    receiptForm.reset("password");
};

const confirmPrintReceipt = () => {
    const target = printTarget.value;
    if (target?.kind === "sale") {
        submitReceiptPassword();
        return;
    }
    showPrintConfirm.value = false;
    printTarget.value = null;
    if (!target) return;

    if (target.kind === "invoice") {
        printDocument(
            invoiceReceiptDocument("sale", props.sale, props.showroom, t),
        );
        return;
    }

    printDocument(async () =>
        paymentReceiptDocument("sale", await fetchDocument(target.url), t),
    );
};

const openPaymentModal = (installment = null) => {
    if (!props.canRecordPayment) return;
    paymentForm.clearErrors();
    paymentForm.reset();
    selectedInstallment.value = installment;
    paymentForm.installment_schedule_id = installment ? installment.id : "";
    paymentForm.method = "cash";
    paymentForm.paid_at = props.defaultPaidAt;
    paymentForm.amount = installment
        ? formatAmountForInput(installment.remaining_amount)
        : "";
    showPaymentModal.value = true;
};
const closePaymentModal = () => {
    if (paymentForm.processing) return;
    showPaymentModal.value = false;
    selectedInstallment.value = null;
    paymentForm.clearErrors();
};

watch(
    () => props.defaultPaidAt,
    (value) => {
        if (!showPaymentModal.value) paymentForm.paid_at = value;
    },
);

const submitReceiptPassword = () => {
    if (receiptForm.processing) return;
    receiptForm.post(route("sales.receipt.verify", props.sale.id), {
        preserveScroll: true,
        onSuccess: () => {
            showPasswordModal.value = false;
            showPrintConfirm.value = false;
            printTarget.value = null;
            printDocument(async () => {
                const data = await fetchDocument(
                    route("sales.receipt", props.sale.id),
                );
                return invoiceReceiptDocument(
                    "sale",
                    data.sale,
                    data.showroom,
                    t,
                );
            });
            receiptForm.reset("password");
        },
    });
};

onMounted(() => {
    const flash = page.props.flash || {};
    if (
        flash.print_sale_id &&
        Number(flash.print_sale_id) === Number(props.sale.id)
    )
        showPrintPrompt.value = true;
});
watch(
    () => page.props.flash?.payment_receipt_url,
    (url) => {
        if (url) askPrintReceipt({ kind: "payment", url });
    },
    { immediate: true },
);

const submitPayment = () => {
    if (paymentForm.processing) return;
    paymentForm.clearErrors();
    const amount = toNumber(paymentForm.amount);
    if (!(amount > 0)) {
        paymentForm.setError("amount", t("sales.payment_amount_invalid"));
        return;
    }
    if (
        amount >
        (selectedInstallment.value
            ? toNumber(selectedInstallment.value.remaining_amount)
            : dueAmount.value) +
            0.00001
    ) {
        paymentForm.setError("amount", t("sales.payment_exceeds_due"));
        return;
    }
    paymentForm.post(route("sales.payments.store", props.sale.id), {
        preserveScroll: true,
        onSuccess: () => {
            showPaymentModal.value = false;
            selectedInstallment.value = null;
            paymentForm.reset("amount", "notes", "installment_schedule_id");
            paymentForm.method = "cash";
            paymentForm.paid_at = props.defaultPaidAt;
        },
    });
};

const cancelSale = () => {
    if (!window.confirm(t("sales.confirm_cancel"))) return;
    cancelForm.post(route("sales.cancel", props.sale.id), {
        preserveScroll: true,
    });
};
const issueRefund = () => {
    if (refundForm.processing) return;
    refundForm.post(route("sales.refunds.store", props.sale.id), {
        preserveScroll: true,
        onSuccess: () => refundForm.reset(),
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="sale.invoice_number" />
        <PageHeader
            :title="sale.invoice_number"
            :subtitle="t('sales.details_subtitle')"
        >
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    :class="
                        sale.status === 'cancelled'
                            ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-200'
                            : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200'
                    "
                    >{{ t(`sales.${sale.status}`) }}</span
                >
                <Link
                    :href="route('sales.index')"
                    class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                    >{{ t("common.back") }}</Link
                >
            </div>
        </PageHeader>
        <FlashMessage />
        <p v-if="printError" class="mb-3 text-sm text-red-600" role="alert">
            {{ printError }}
        </p>

        <div class="row g-4 print:hidden">
            <div class="col-12 col-md-4">
                <section class="theme-table-card overflow-hidden">
                    <div
                        class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/50"
                    >
                        <h2 class="text-sm font-semibold">
                            {{ t("sales.invoice_details") }}
                        </h2>
                        <span class="text-xs text-slate-500">{{
                            sale.invoice_number
                        }}</span>
                    </div>
                    <div
                        class="divide-y divide-slate-100 dark:divide-slate-800"
                    >
                        <div class="px-3 py-2.5">
                            <p
                                class="mb-1 text-[11px] font-semibold uppercase text-slate-500"
                            >
                                {{ sale.is_multi_vehicle ? "Vehicles" : t("sales.vehicle") }}
                            </p>
                            <template v-if="sale.is_multi_vehicle && sale.items?.length">
                                <div
                                    v-for="(line, index) in sale.items"
                                    :key="line.vehicle?.id || index"
                                    class="border-b border-slate-100 py-1.5 last:border-b-0 dark:border-slate-800"
                                >
                                    <p class="text-sm font-semibold">
                                        {{ line.vehicle?.title || "-" }}
                                    </p>
                                    <p
                                        v-if="line.vehicle?.registration_number"
                                        class="text-xs text-slate-500"
                                    >
                                        {{ t("vehicles.registration_number") }}:
                                        {{ line.vehicle.registration_number }}
                                    </p>
                                    <div class="mt-0.5 flex justify-between text-xs text-slate-500">
                                        <span>Price: {{ formatMoney(line.sale_price) }}<template v-if="Number(line.discount) > 0"> · Discount: {{ formatMoney(line.discount) }}</template></span>
                                        <span class="font-medium">{{ formatMoney(line.line_total) }}</span>
                                    </div>
                                </div>
                            </template>
                            <template v-else>
                                <p class="text-sm font-semibold">
                                    {{ sale.vehicle?.title || "-" }}
                                </p>
                                <p
                                    v-if="sale.vehicle?.registration_number"
                                    class="text-xs text-slate-500"
                                >
                                    {{ t("vehicles.registration_number") }}:
                                    {{ sale.vehicle.registration_number }}
                                </p>
                            </template>
                        </div>
                        <div class="grid grid-cols-2 gap-3 px-3 py-2.5">
                            <div>
                                <p class="text-[11px] text-slate-500">
                                    {{ t("sales.invoice_date") }}
                                </p>
                                <p class="text-sm font-medium">
                                    {{ sale.sold_at_display || sale.sold_at }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-500">
                                    {{ t("sales.customer") }}
                                </p>
                                <p class="text-sm font-medium">
                                    {{ sale.party?.name || "-" }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ sale.party?.phone || "-" }}
                                </p>
                            </div>
                        </div>
                        <div class="px-3 py-2.5">
                            <div
                                class="flex items-center justify-between text-xs"
                            >
                                <span class="text-slate-500">{{
                                    t("sales.total_amount")
                                }}</span
                                ><span class="font-semibold">{{
                                    formatMoney(totalAmount)
                                }}</span>
                            </div>
                            <div
                                class="mt-1.5 flex items-center justify-between text-xs"
                            >
                                <span class="text-slate-500">{{
                                    t("sales.paid_amount")
                                }}</span
                                ><span
                                    class="font-semibold text-emerald-700 dark:text-emerald-300"
                                    >{{ formatMoney(paidAmount) }}</span
                                >
                            </div>
                            <div
                                v-if="dueAmount > 0"
                                class="mt-2 flex items-center justify-between gap-2 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 dark:border-amber-900/50 dark:bg-amber-950/30"
                            >
                                <div>
                                    <span
                                        class="block text-xs font-semibold text-amber-800 dark:text-amber-200"
                                        >{{ t("sales.remaining_due") }}</span
                                    >
                                    <span
                                        class="text-base font-bold tabular-nums text-amber-700 dark:text-amber-300"
                                        >{{ formatMoney(dueAmount) }}</span
                                    >
                                </div>
                                <button
                                    v-if="
                                        canRecordPayment &&
                                        sale.payment_type !== 'installment'
                                    "
                                    type="button"
                                    class="theme-btn-primary !h-8 !min-w-0 shrink-0 !rounded-[3px] !px-3 !text-xs"
                                    @click="openPaymentModal()"
                                >
                                    + {{ t("sales.add_payment") }}
                                </button>
                            </div>
                            <div
                                v-else
                                class="mt-2 flex items-center justify-between rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-2 dark:border-emerald-900/50 dark:bg-emerald-950/30"
                            >
                                <span
                                    class="text-xs font-semibold text-emerald-800 dark:text-emerald-200"
                                    >{{ t("sales.remaining_due") }}</span
                                >
                                <span
                                    class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300"
                                    >{{ formatMoney(0) }}</span
                                >
                            </div>
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-2 px-3 py-2.5"
                        >
                            <button
                                type="button"
                                class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                                @click="
                                    askPrintReceipt({
                                        kind: 'sale',
                                        url: route('sales.receipt', sale.id),
                                    })
                                "
                            >
                                {{ t("sales.print_receipt") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                                @click="askPrintReceipt({ kind: 'invoice' })"
                            >
                                {{ t("sales.print_invoice") }}
                            </button>
                            <a
                                :href="route('sales.delivery-note', sale.id)"
                                target="_blank"
                                class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                                >Delivery Note</a
                            >
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-md-8">
                <section class="theme-table-card overflow-hidden">
                    <div class="sale-section-head">
                        <div class="min-w-0">
                            <h2>{{ t("sales.payment_history") }}</h2>
                            <p>{{ t("sales.payment_history_subtitle") }}</p>
                        </div>
                    </div>
                    <div
                        v-if="paymentCategories.length"
                        class="sale-category-tabs"
                        role="group"
                        :aria-label="t('sales.payment_history')"
                    >
                        <button
                            type="button"
                            class="sale-category-tab"
                            :class="{ active: !paymentCategory }"
                            @click="selectPaymentCategory('')"
                        >
                            <span>{{ t("sales.all_transactions") }}</span>
                            <em>{{ allPaymentCount }}</em>
                        </button>
                        <button
                            v-for="category in paymentCategories"
                            :key="category.key"
                            type="button"
                            class="sale-category-tab"
                            :class="{
                                active: paymentCategory === category.key,
                            }"
                            @click="selectPaymentCategory(category.key)"
                        >
                            <span>{{
                                t(`sales.payment_categories.${category.key}`)
                            }}</span>
                            <em>{{ category.total }}</em>
                        </button>
                    </div>
                    <div class="sale-filter-bar">
                        <input
                            v-model="paymentSearch"
                            type="search"
                            class="theme-form-input !h-8 max-w-xs flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800"
                            :placeholder="t('pagination.search_by_reference')"
                            @input="applyPaymentSearch"
                            @keydown.enter.prevent="applyPaymentSearch"
                        />
                        <button
                            v-if="paymentSearch"
                            type="button"
                            class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                            @click="clearPaymentSearch"
                        >
                            {{ t("common.clear") }}
                        </button>
                    </div>
                    <template v-if="(payments.data || []).length">
                        <div class="theme-table-wrap">
                            <table class="theme-table sale-payments-table">
                                <thead>
                                    <tr class="theme-table-header">
                                        <th class="theme-table-header-cell">
                                            {{ t("sales.date_time") }}
                                        </th>
                                        <th class="theme-table-header-cell">
                                            {{ t("sales.reference_number") }}
                                        </th>
                                      
                                        <th class="theme-table-header-cell">
                                            {{ t("sales.payment_method") }}
                                        </th>
                                        <th
                                            class="theme-table-header-cell text-end"
                                        >
                                            {{ t("sales.amount") }}
                                        </th>
                                        <th
                                            class="theme-table-header-cell text-end"
                                        >
                                            {{ t("sales.previous_due") }}
                                        </th>
                                        <th
                                            class="theme-table-header-cell text-end"
                                        >
                                            {{ t("sales.remaining_due") }}
                                        </th>
                                        <th
                                            class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center"
                                        >
                                            {{ t("common.actions") }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="theme-table-divide">
                                    <tr
                                        v-for="payment in payments.data || []"
                                        :key="payment.id"
                                        class="theme-table-row"
                                    >
                                        <td
                                            class="theme-table-cell whitespace-nowrap tabular-nums"
                                        >
                                            {{ payment.paid_at_display || payment.paid_at }}
                                        </td>
                                        <td class="theme-table-cell">
                                            <div
                                                class="font-semibold tabular-nums"
                                            >
                                                {{
                                                    payment.payment_number ||
                                                    "-"
                                                }}
                                            </div>
                                            <div
                                                class="text-[11px] text-slate-500"
                                            >
                                                {{
                                                    t(
                                                        `payments.types.${payment.payment_type}`,
                                                    )
                                                }}
                                            </div>
                                        </td>
                                      
                                        <td class="theme-table-cell">
                                            {{
                                                t(
                                                    `purchases.methods.${payment.method}`,
                                                )
                                            }}
                                        </td>
                                        <td
                                            class="theme-table-cell text-end font-semibold tabular-nums"
                                            :class="
                                                payment.direction === 'out'
                                                    ? 'text-red-600 dark:text-red-400'
                                                    : 'text-emerald-700 dark:text-emerald-300'
                                            "
                                        >
                                            {{
                                                payment.direction === "out"
                                                    ? "-"
                                                    : ""
                                            }}{{ formatMoney(payment.amount) }}
                                        </td>
                                        <td
                                            class="theme-table-cell text-end tabular-nums"
                                        >
                                            {{
                                                formatMoney(
                                                    payment.previous_due,
                                                )
                                            }}
                                        </td>
                                        <td
                                            class="theme-table-cell text-end tabular-nums font-medium"
                                        >
                                            {{
                                                formatMoney(
                                                    payment.remaining_due,
                                                )
                                            }}
                                        </td>
                                        <td
                                            class="theme-table-cell theme-table-sticky-actions-cell text-center"
                                        >
                                            <div
                                                class="theme-table-actions justify-center"
                                            >
                                                <button
                                                    type="button"
                                                    class="theme-table-action-btn theme-table-action-view"
                                                    :title="
                                                        t('sales.print_receipt')
                                                    "
                                                    :aria-label="
                                                        t('sales.print_receipt')
                                                    "
                                                    @click="
                                                        askPrintReceipt({
                                                            kind: 'payment',
                                                            url: route(
                                                                'sales.payments.receipt',
                                                                payment.id,
                                                            ),
                                                        })
                                                    "
                                                >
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
                                                            d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z"
                                                        />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <PaginationFooter
                            v-if="payments.total"
                            :paginator="payments"
                            noun="payments"
                        />
                    </template>
                    <p v-else class="sale-empty">
                        {{ t("sales.no_transactions_found") }}
                    </p>
                </section>
            </div>
        </div>

        <section
            v-if="sale.payment_type === 'installment'"
            id="installments"
            class="theme-table-card mt-4 overflow-hidden print:hidden"
        >
            <div class="sale-section-head">
                <div class="min-w-0">
                    <h2>Installment Summary &amp; Schedule</h2>
                    <p>
                        Each monthly installment is shown separately with actual
                        payment date and time (AM/PM).
                    </p>
                </div>
            </div>
            <div
                v-if="installmentSummary"
                class="grid grid-cols-2 gap-2.5 border-b border-slate-200 bg-slate-50/50 p-3 text-xs dark:border-slate-700 dark:bg-slate-900/30 sm:grid-cols-3 lg:grid-cols-5"
            >
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">Total Sale Price</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums">
                        {{ formatMoney(installmentSummary.total_sale_price) }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">
                        Down Payment Received
                    </p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300"
                    >
                        {{ formatMoney(installmentSummary.down_payment) }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">Markup Amount</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums">
                        {{ formatMoney(installmentSummary.markup_amount) }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">
                        Total Installment Payable
                    </p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums">
                        {{
                            formatMoney(
                                installmentSummary.total_installment_payable,
                            )
                        }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">
                        Total Amount Received
                    </p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300"
                    >
                        {{
                            formatMoney(
                                installmentSummary.total_amount_received,
                            )
                        }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-amber-200 bg-amber-50/70 p-2.5 dark:border-amber-900/50 dark:bg-amber-950/30"
                >
                    <p class="text-[11px] text-amber-800 dark:text-amber-300">
                        Remaining Due
                    </p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums text-amber-700 dark:text-amber-300"
                    >
                        {{
                            formatMoney(installmentSummary.outstanding_balance)
                        }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">Total Installments</p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums text-sky-700 dark:text-sky-300"
                    >
                        {{ installmentSummary.total_installments }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">Paid Installments</p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300"
                    >
                        {{ installmentSummary.paid_installments }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">
                        Pending Installments
                    </p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums text-slate-700 dark:text-slate-200"
                    >
                        {{ installmentSummary.pending_installments }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70"
                >
                    <p class="text-[11px] text-slate-500">
                        Overdue Installments
                    </p>
                    <p
                        class="mt-0.5 text-sm font-bold tabular-nums"
                        :class="
                            installmentSummary.overdue_installments > 0
                                ? 'text-red-600 dark:text-red-400'
                                : 'text-slate-700 dark:text-slate-200'
                        "
                    >
                        {{ installmentSummary.overdue_installments }}
                    </p>
                </div>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">#</th>
                            <th
                                class="theme-table-header-cell whitespace-nowrap"
                            >
                                Due Date
                            </th>
                            <th
                                class="theme-table-header-cell text-end whitespace-nowrap"
                            >
                                Installment Amount
                            </th>
                            <th
                                class="theme-table-header-cell text-end whitespace-nowrap"
                            >
                                Total Received
                            </th>
                            <th
                                class="theme-table-header-cell text-end whitespace-nowrap"
                            >
                                Remaining
                            </th>
                            <th
                                class="theme-table-header-cell whitespace-nowrap"
                            >
                                Last Payment Date
                            </th>
                            <th class="theme-table-header-cell text-center">
                                Status
                            </th>
                            <th class="theme-table-header-cell text-center">
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr
                            v-for="row in installments"
                            :key="row.id"
                            class="theme-table-row"
                        >
                            <td
                                class="theme-table-cell tabular-nums font-semibold"
                            >
                                {{
                                    String(row.installment_number).padStart(
                                        2,
                                        "0",
                                    )
                                }}
                            </td>
                            <td
                                class="theme-table-cell whitespace-nowrap tabular-nums text-slate-600 dark:text-slate-300"
                            >
                                {{ row.due_date_display || row.due_date }}
                            </td>
                            <td
                                class="theme-table-cell text-end tabular-nums font-medium whitespace-nowrap"
                            >
                                {{ formatMoney(row.due_amount) }}
                            </td>
                            <td
                                class="theme-table-cell text-end tabular-nums text-emerald-700 dark:text-emerald-300 font-medium whitespace-nowrap"
                            >
                                {{ formatMoney(row.paid_amount) }}
                            </td>
                            <td
                                class="theme-table-cell text-end tabular-nums whitespace-nowrap"
                                :class="
                                    Number(row.remaining_amount) > 0
                                        ? 'text-amber-700 dark:text-amber-300 font-semibold'
                                        : 'text-slate-500'
                                "
                            >
                                {{ formatMoney(row.remaining_amount) }}
                            </td>
                            <td
                                class="theme-table-cell whitespace-nowrap tabular-nums"
                            >
                                {{ row.last_payment_date || "-" }}
                                {{ row.last_payment_time || "-" }}
                            </td>
                            <td class="theme-table-cell text-center">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="installmentStatusClass(row.status)"
                                    >{{
                                        installmentStatusLabel(row.status)
                                    }}</span
                                >
                            </td>
                            <td
                                class="theme-table-cell text-center whitespace-nowrap"
                            >
                                <div
                                    class="inline-flex items-center justify-center gap-1.5"
                                >
                                    <button
                                        type="button"
                                        class="theme-btn-secondary !h-7 !min-w-0 !rounded-[3px] !px-2 !text-[11px]"
                                        @click="openInstallmentHistory(row)"
                                    >
                                        View
                                    </button>
                                    <button
                                        v-if="
                                            canRecordPayment &&
                                            Number(row.remaining_amount) > 0
                                        "
                                        type="button"
                                        class="theme-btn-primary !h-7 !min-w-0 !rounded-[3px] !px-2 !text-[11px]"
                                        @click="openPaymentModal(row)"
                                    >
                                        Receive
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!installments.length">
                            <td colspan="10" class="theme-table-empty">
                                No installment schedule found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div
            v-if="viewingInstallment"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden"
            role="dialog"
            aria-modal="true"
        >
            <div
                class="w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/60"
                >
                    <div>
                        <h2
                            class="text-sm font-bold text-slate-900 dark:text-white"
                        >
                            {{ viewingInstallment.due_month }} Installment (#{{
                                String(
                                    viewingInstallment.installment_number,
                                ).padStart(2, "0")
                            }})
                        </h2>
                        <p class="text-xs text-slate-500">
                            Original Due:
                            {{ formatMoney(viewingInstallment.due_amount) }} |
                            Due Date:
                            {{
                                viewingInstallment.due_date_display ||
                                viewingInstallment.due_date
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="theme-btn-secondary !h-7 !min-w-0 !rounded !px-2 !text-xs"
                        @click="closeInstallmentHistory"
                    >
                        Close
                    </button>
                </div>
                <div class="p-4">
                    <div
                        class="theme-table-wrap rounded-lg border border-slate-200 dark:border-slate-700"
                    >
                        <table class="theme-table">
                            <thead>
                                <tr class="theme-table-header">
                                    <th class="theme-table-header-cell">
                                        Transaction
                                    </th>
                                    <th
                                        class="theme-table-header-cell whitespace-nowrap"
                                    >
                                        Payment Date
                                    </th>
                                    <th class="theme-table-header-cell">
                                        Method
                                    </th>
                                    <th
                                        class="theme-table-header-cell text-end whitespace-nowrap"
                                    >
                                        Received
                                    </th>
                                    <th
                                        class="theme-table-header-cell text-center"
                                    >
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="theme-table-divide">
                                <tr
                                    v-for="(
                                        p, idx
                                    ) in viewingInstallment.payments || []"
                                    :key="
                                        (p.id || idx) +
                                        '-' +
                                        (p.payment_number || '')
                                    "
                                    class="theme-table-row"
                                >
                                    <td class="theme-table-cell">
                                        <div class="font-semibold">
                                            Payment
                                            {{
                                                String(idx + 1).padStart(2, "0")
                                            }}
                                        </div>
                                        <div class="text-[11px] text-slate-500">
                                            {{ p.payment_number || "-" }}
                                        </div>
                                    </td>
                                    <td
                                        class="theme-table-cell whitespace-nowrap tabular-nums"
                                    >
                                        {{ p.payment_date || "-" }}  {{ p.payment_time || "-" }}
                                    </td>
                                    
                                    <td class="theme-table-cell">
                                        {{
                                            p.method
                                                ? t(
                                                      `purchases.methods.${p.method}`,
                                                  )
                                                : "-"
                                        }}
                                    </td>
                                    <td
                                        class="theme-table-cell text-end tabular-nums font-semibold"
                                        :class="
                                            p.is_reversed
                                                ? 'line-through text-slate-400'
                                                : 'text-emerald-700 dark:text-emerald-300'
                                        "
                                    >
                                        {{
                                            formatMoney(
                                                p.is_reversed
                                                    ? p.amount
                                                    : (p.effective_amount ??
                                                          p.amount),
                                            )
                                        }}
                                    </td>
                                    <td class="theme-table-cell text-center">
                                        <span
                                            v-if="p.is_reversed"
                                            class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-300"
                                            >Reversed</span
                                        >
                                        <span
                                            v-else-if="p.is_partially_reversed"
                                            class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300"
                                            >Partial Rev.</span
                                        >
                                        <span
                                            v-else
                                            class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300"
                                            >Success</span
                                        >
                                    </td>
                                </tr>
                                <tr
                                    v-if="
                                        !(viewingInstallment.payments || [])
                                            .length
                                    "
                                >
                                    <td colspan="6" class="theme-table-empty">
                                        No payment transactions recorded for
                                        this installment yet.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div
                        class="mt-4 grid grid-cols-2 gap-2.5 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-700 dark:bg-slate-800/60 sm:grid-cols-4"
                    >
                        <div>
                            <p class="text-slate-500">Original Installment</p>
                            <p class="font-bold tabular-nums">
                                {{ formatMoney(viewingInstallment.due_amount) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-500">Total Received</p>
                            <p
                                class="font-bold tabular-nums text-emerald-700 dark:text-emerald-300"
                            >
                                {{
                                    formatMoney(viewingInstallment.paid_amount)
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-500">Remaining Balance</p>
                            <p
                                class="font-bold tabular-nums text-amber-700 dark:text-amber-300"
                            >
                                {{
                                    formatMoney(
                                        viewingInstallment.remaining_amount,
                                    )
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-500">Status</p>
                            <span
                                class="mt-0.5 inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                :class="
                                    installmentStatusClass(
                                        viewingInstallment.status,
                                    )
                                "
                            >
                                {{
                                    installmentStatusLabel(
                                        viewingInstallment.status,
                                    )
                                }}
                            </span>
                        </div>
                    </div>
                </div>
                <div
                    class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/50"
                >
                    <button
                        v-if="
                            canRecordPayment &&
                            Number(viewingInstallment.remaining_amount) > 0
                        "
                        type="button"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs"
                        @click="
                            const row = viewingInstallment;
                            closeInstallmentHistory();
                            openPaymentModal(row);
                        "
                    >
                        Receive Payment
                    </button>
                    <button
                        type="button"
                        class="theme-btn-secondary !h-8 !min-w-0 !px-3 !text-xs"
                        @click="closeInstallmentHistory"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>

        <div v-if="documentData" ref="source" class="hidden" aria-hidden="true">
            <TransactionReceipt
                :showroom="documentData.showroom"
                :receipt="documentData.receipt"
            />
        </div>
        <section
            v-if="canIssueRefund"
            class="theme-form-card mt-4 print:hidden"
        >
            <div class="sale-section-head">
                <div class="min-w-0">
                    <h2>{{ t("sales.issue_refund") }}</h2>
                    <p>
                        {{ t("sales.refundable_balance") }}:
                        {{ formatMoney(refundableBalance) }}
                    </p>
                </div>
            </div>
            <form
                class="theme-form-body grid gap-3 sm:grid-cols-2"
                @submit.prevent="issueRefund"
            >
                <div class="sm:col-span-2 text-sm">
                    {{ t("sales.refundable_balance") }}:
                    <strong class="text-amber-700 dark:text-amber-300">{{
                        formatMoney(refundableBalance)
                    }}</strong>
                </div>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label
                            for="sale-issue-amount"
                            class="theme-form-label"
                            >{{ t("sales.refund_amount") }}</label
                        >
                        <div class="flex gap-1">
                            <button
                                type="button"
                                class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]"
                                @click="setRefundAmount(1)"
                            >
                                {{ t("sales.refund_full") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]"
                                @click="setRefundAmount(0.5)"
                            >
                                {{ t("sales.refund_half") }}
                            </button>
                        </div>
                    </div>
                    <input
                        id="sale-issue-amount"
                        v-model="refundForm.amount"
                        type="number"
                        step="0.01"
                        min="0.01"
                        :max="refundableBalance"
                        class="theme-form-input w-full"
                        required
                    />
                    <InputError
                        :message="
                            refundForm.errors.amount || refundForm.errors.sale
                        "
                        class="mt-1"
                    />
                </div>
                <div>
                    <label for="sale-issue-method" class="theme-form-label">{{
                        t("sales.refund_method")
                    }}</label>
                    <select
                        id="sale-issue-method"
                        v-model="refundForm.method"
                        class="theme-form-input w-full"
                        required
                    >
                        <option
                            v-for="method in paymentMethods"
                            :key="method"
                            :value="method"
                        >
                            {{ t(`purchases.methods.${method}`) }}
                        </option>
                    </select>
                    <InputError
                        :message="refundForm.errors.method"
                        class="mt-1"
                    />
                </div>
                <div class="sm:col-span-2">
                    <label for="sale-issue-reason" class="theme-form-label">{{
                        t("sales.cancel_reason")
                    }}</label>
                    <textarea
                        id="sale-issue-reason"
                        v-model="refundForm.reason"
                        rows="2"
                        class="theme-form-input w-full"
                    />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button
                        type="submit"
                        class="theme-btn-primary"
                        :disabled="refundForm.processing"
                    >
                        {{ t("sales.issue_refund") }}
                    </button>
                </div>
            </form>
        </section>

        <div
            v-if="showPaymentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden"
            role="dialog"
        >
            <div
                class="w-full max-w-md rounded-xl bg-white shadow-2xl dark:bg-slate-900"
            >
                <div
                    class="border-b border-slate-200 px-4 py-3 text-center dark:border-slate-700"
                >
                    <h2 class="text-base font-semibold">
                        {{ t("sales.add_payment") }}
                    </h2>
                </div>
                <form class="space-y-3 p-4" @submit.prevent="submitPayment">
                    <div
                        class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-900/50 dark:bg-amber-950/30"
                    >
                        <p
                            class="text-[11px] text-amber-700 dark:text-amber-300"
                        >
                            {{
                                toNumber(paymentForm.amount) > 0
                                    ? t("sales.due_after_payment")
                                    : t("sales.current_remaining_due")
                            }}
                        </p>
                        <p
                            class="text-lg font-bold text-amber-700 dark:text-amber-300"
                        >
                            {{
                                formatMoney(
                                    dueAmount - toNumber(paymentForm.amount),
                                )
                            }}
                        </p>
                    </div>
                    <div>
                        <label class="theme-form-label">{{
                            t("sales.payment_amount")
                        }}</label
                        ><input
                            v-model="paymentForm.amount"
                            type="number"
                            min="0.01"
                            :max="
                                selectedInstallment
                                    ? selectedInstallment.remaining_amount
                                    : dueAmount
                            "
                            step="0.01"
                            class="theme-form-input w-full"
                            :placeholder="t('sales.enter_payment_amount')"
                            required
                        /><InputError :message="paymentForm.errors.amount" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="theme-form-label">{{
                                t("sales.payment_method")
                            }}</label
                            ><select
                                v-model="paymentForm.method"
                                class="theme-form-input w-full"
                            >
                                <option
                                    v-for="method in paymentMethods"
                                    :key="method"
                                    :value="method"
                                >
                                    {{ t(`purchases.methods.${method}`) }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="theme-form-label">{{
                                t("sales.payment_date")
                            }}</label
                            ><input
                                v-model="paymentForm.paid_at"
                                type="datetime-local"
                                class="theme-form-input w-full"
                                required
                            />
                        </div>
                    </div>
                    <div>
                        <label class="theme-form-label">{{
                            t("sales.notes_optional")
                        }}</label
                        ><textarea
                            v-model="paymentForm.notes"
                            rows="2"
                            class="theme-form-input w-full"
                        ></textarea>
                    </div>
                    <div
                        class="flex justify-center gap-2 border-t border-slate-200 pt-3 dark:border-slate-700"
                    >
                        <button
                            type="button"
                            class="theme-btn-secondary"
                            :disabled="paymentForm.processing"
                            @click="closePaymentModal"
                        >
                            {{ t("common.cancel") }}</button
                        ><button
                            type="submit"
                            class="theme-btn-primary"
                            :disabled="paymentForm.processing"
                        >
                            {{
                                paymentForm.processing
                                    ? t("common.saving")
                                    : t("sales.confirm_payment")
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="showPrintPrompt"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden"
            role="dialog"
            aria-modal="true"
        >
            <div
                class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
            >
                <div class="p-6 text-center">
                    <div
                        class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300"
                    >
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="1.8"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z"
                            />
                        </svg>
                    </div>
                    <h2
                        class="text-lg font-bold text-slate-900 dark:text-white"
                    >
                        {{ t("sales.print_receipt") }}
                    </h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        {{ t("sales.print_receipt_prompt") }}
                    </p>
                </div>
                <div
                    class="flex justify-center gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/50"
                >
                    <button
                        type="button"
                        class="theme-btn-secondary min-w-[110px]"
                        @click="closePrintPrompt"
                    >
                        {{ t("common.no") }}
                    </button>
                    <button
                        type="button"
                        class="theme-btn-primary min-w-[110px]"
                        @click="confirmPrintPrompt"
                    >
                        {{ t("common.yes") }}
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="showPasswordModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden"
            role="dialog"
            aria-modal="true"
        >
            <div
                class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
            >
                <div class="p-6 pb-4">
                    <div
                        class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300"
                    >
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="1.8"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"
                            />
                        </svg>
                    </div>
                    <h2
                        class="text-center text-lg font-bold text-slate-900 dark:text-white"
                    >
                        {{ t("sales.verify_password_title") }}
                    </h2>
                    <p
                        class="mt-1.5 text-center text-sm text-slate-500 dark:text-slate-400"
                    >
                        {{ t("sales.verify_password_message") }}
                    </p>
                    <form
                        id="sale-receipt-verify-form"
                        class="mt-4 space-y-3"
                        @submit.prevent="submitReceiptPassword"
                    >
                        <div>
                            <label class="theme-form-label">{{
                                t("auth.password")
                            }}</label>
                            <input
                                v-model="receiptForm.password"
                                type="password"
                                class="theme-form-input w-full"
                                autocomplete="current-password"
                                required
                            />
                            <InputError
                                :message="receiptForm.errors.password"
                                class="mt-1"
                            />
                        </div>
                    </form>
                </div>
                <div
                    class="flex justify-center gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/50"
                >
                    <button
                        type="button"
                        class="theme-btn-secondary min-w-[110px]"
                        :disabled="receiptForm.processing"
                        @click="closePasswordModal"
                    >
                        {{ t("common.cancel") }}
                    </button>
                    <button
                        type="submit"
                        form="sale-receipt-verify-form"
                        class="theme-btn-primary min-w-[130px]"
                        :disabled="receiptForm.processing"
                    >
                        {{ t("sales.verify_and_print") }}
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="showPrintConfirm"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden"
            role="dialog"
            aria-modal="true"
        >
            <div
                class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
            >
                <div class="p-6 text-center">
                    <div
                        class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300"
                    >
                        <svg
                            class="h-6 w-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="1.8"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z"
                            />
                        </svg>
                    </div>
                    <h2
                        class="text-lg font-bold text-slate-900 dark:text-white"
                    >
                        {{ t("sales.print_receipt") }}
                    </h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        {{ t("common.print_confirmation") }}
                    </p>
                    <div
                        v-if="printTarget?.kind === 'sale'"
                        class="mt-4 text-left"
                    >
                        <p
                            class="mb-2 text-xs text-slate-500 dark:text-slate-400"
                        >
                            {{ t("sales.verify_password_message") }}
                        </p>
                        <label class="theme-form-label">{{
                            t("auth.password")
                        }}</label>
                        <input
                            v-model="receiptForm.password"
                            type="password"
                            class="theme-form-input w-full"
                            autocomplete="current-password"
                        />
                        <InputError
                            :message="receiptForm.errors.password"
                            class="mt-1"
                        />
                    </div>
                </div>
                <div
                    class="flex justify-center gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/50"
                >
                    <button
                        type="button"
                        class="theme-btn-secondary min-w-[110px]"
                        :disabled="receiptForm.processing"
                        @click="cancelPrintReceipt"
                    >
                        {{ t("common.no") }}
                    </button>
                    <button
                        type="button"
                        class="theme-btn-primary min-w-[110px]"
                        :disabled="receiptForm.processing || printing"
                        @click="confirmPrintReceipt"
                    >
                        {{ printing ? t("common.loading") : t("common.yes") }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.sale-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border-bottom: 1px solid var(--color-border);
    background: var(--color-badge-bg);
}
.sale-section-head h2 {
    margin: 0;
    font-size: 0.8125rem;
    font-weight: 700;
    color: var(--color-heading);
}
.sale-section-head p {
    margin: 0.1rem 0 0;
    font-size: 0.7rem;
    line-height: 1.35;
    color: var(--color-text-muted);
}
.sale-category-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    padding: 0.45rem 0.75rem;
    border-bottom: 1px solid var(--color-border);
}
.sale-category-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.25rem 0.6rem;
    border: 1px solid var(--color-border);
    border-radius: 6px;
    background: var(--color-surface);
    color: var(--color-text-muted);
    font-size: 0.7rem;
    font-weight: 600;
    cursor: pointer;
    transition:
        border-color 0.15s,
        background-color 0.15s,
        color 0.15s;
}
.sale-category-tab:hover,
.sale-category-tab.active {
    border-color: var(--color-info-text);
    color: var(--color-heading);
}
.sale-category-tab.active {
    background: var(--color-accent-soft);
}
.sale-category-tab em {
    font-style: normal;
    font-size: 0.65rem;
    padding: 0 0.3rem;
    border-radius: 9999px;
    background: var(--color-badge-bg);
    color: var(--color-text-muted);
}
.sale-category-tab.active em {
    background: var(--color-info-text);
    color: #fff;
}
.sale-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem 0.75rem;
    border-bottom: 1px solid var(--color-border);
}
.sale-empty {
    padding: 2rem 0.75rem;
    text-align: center;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--color-text-muted);
}
.sale-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
}
.sale-detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    padding: 0.65rem 0.75rem;
    border-inline-end: 1px solid var(--color-border);
}
.sale-detail-item:last-child {
    border-inline-end: 0;
}
.sale-detail-label {
    font-size: 0.7rem;
    color: var(--color-text-muted);
}
.sale-detail-value {
    font-size: 0.875rem;
    font-weight: 700;
    color: var(--color-heading);
}
.sale-profit-badge {
    align-self: flex-start;
    padding: 0.15rem 0.45rem;
    border-radius: 6px;
    font-size: 0.8125rem;
}
.sale-profit-badge.is-profit {
    color: #0f7a55;
    background: rgba(15, 122, 85, 0.1);
}
.sale-profit-badge.is-loss {
    color: #e0533d;
    background: rgba(224, 83, 61, 0.1);
}
.sale-profit-badge.is-neutral {
    color: var(--color-text-muted);
    background: var(--color-badge-bg);
}
.sale-form-body {
    padding: 0.75rem;
}
.sale-balance-strip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.45rem 0.65rem;
    border: 1px solid var(--color-border);
    border-radius: 6px;
    background: var(--color-badge-bg);
    font-size: 0.75rem;
    color: var(--color-text-muted);
}
.sale-balance-strip strong {
    font-size: 0.8125rem;
    color: var(--color-heading);
}
.sale-payments-table .theme-table-header-cell {
    padding: 0.45rem 0.65rem;
    font-size: 0.7rem;
}
.sale-payments-table .theme-table-cell {
    padding: 0.3rem 0.65rem;
    font-size: 0.75rem;
}
@media (max-width: 640px) {
    .sale-section-head {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
