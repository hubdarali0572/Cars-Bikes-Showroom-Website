<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { invoiceReceiptDocument, paymentReceiptDocument, useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    purchase: { type: Object, required: true },
    payments: { type: Object, default: () => ({ data: [] }) },
    paymentFilters: { type: Object, default: () => ({ payment_search: "" }) },
    paymentMethods: { type: Array, default: () => [] },
    defaultPaidAt: { type: String, required: true },
    showroom: { type: Object, default: () => ({}) },
    installments: { type: Array, default: () => [] },
    installmentSummary: { type: Object, default: null },
});

const { can } = usePermissions();
const { t } = useI18n();
const page = usePage();
const showPaymentModal = ref(false);
const showPrintConfirm = ref(false);
const printTarget = ref(null);
const paymentSearch = ref(props.paymentFilters.payment_search || "");
const form = useForm({ amount: "", method: "cash", paid_at: props.defaultPaidAt, notes: "", installment_schedule_id: "" });
const cancelForm = useForm({ reason: "", refund_method: "cash", refund_reference: "" });
const showCancelModal = ref(false);
const canCancelPurchase = computed(() => can("create purchase") && props.purchase.status !== "cancelled");
const openCancelModal = () => {
    cancelForm.clearErrors();
    cancelForm.reset();
    cancelForm.refund_method = "cash";
    showCancelModal.value = true;
};
const closeCancelModal = () => {
    if (cancelForm.processing) return;
    showCancelModal.value = false;
};
const submitCancelPurchase = () => {
    cancelForm.post(route("purchases.cancel", props.purchase.id), {
        preserveScroll: true,
        onSuccess: () => { showCancelModal.value = false; },
    });
};
const selectedInstallment = ref(null);
const viewingInstallment = ref(null);
const openInstallmentHistory = (row) => { viewingInstallment.value = row; };
const closeInstallmentHistory = () => { viewingInstallment.value = null; };
const installmentStatusLabel = (status) => {
    if (status === "partially_paid") return "Partial";
    if (!status) return "-";
    return status.charAt(0).toUpperCase() + status.slice(1);
};
const installmentStatusClass = (status) => {
    if (status === "paid") return "bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300";
    if (status === "partially_paid") return "bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300";
    if (status === "overdue") return "bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300";
    if (status === "due") return "bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300";
    return "bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300";
};
const formatAmountForInput = (value) => Number(value || 0).toFixed(2);

const toNumber = (v) => { const n = Number(v ?? 0); return Number.isFinite(n) ? n : 0; };
const formatMoney = (value) => new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(toNumber(value));
const totalAmount = computed(() => toNumber(props.purchase.total_amount));
const paidAmount = computed(() => toNumber(props.purchase.paid_amount));
const dueAmount = computed(() => toNumber(props.purchase.due_amount));
const canRecordPayment = computed(() => can("create purchase") && dueAmount.value > 0);

const { documentData, source, printing, printError, printDocument, fetchDocument } = useReceiptDocumentPrint();

let searchTimer = null;
const applyPaymentSearch = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route("purchases.show", props.purchase.id), { payment_search: paymentSearch.value || undefined }, { preserveScroll: true, preserveState: true, replace: true });
    }, 250);
};
const clearPaymentSearch = () => {
    paymentSearch.value = "";
    router.get(route("purchases.show", props.purchase.id), { payment_search: undefined }, { preserveScroll: true, preserveState: true, replace: true });
};

const openPaymentModal = (installment = null) => {
    if (!canRecordPayment.value) return;
    selectedInstallment.value = installment;
    form.clearErrors();
    form.reset();
    form.method = "cash";
    form.paid_at = props.defaultPaidAt;
    form.installment_schedule_id = installment ? installment.id : "";
    form.amount = installment ? formatAmountForInput(installment.remaining_amount) : "";
    showPaymentModal.value = true;
};
const closePaymentModal = () => { if (form.processing) return; showPaymentModal.value = false; selectedInstallment.value = null; form.clearErrors(); };


const askPrintReceipt = (target) => {
    printTarget.value = target;
    showPrintConfirm.value = true;
};

const cancelPrintReceipt = () => {
    showPrintConfirm.value = false;
    printTarget.value = null;
};

const confirmPrintReceipt = () => {
    const target = printTarget.value;
    showPrintConfirm.value = false;
    printTarget.value = null;
    if (!target) return;

    if (target.kind === "invoice") {
        printDocument(invoiceReceiptDocument("purchase", props.purchase, props.showroom, t));
        return;
    }

    printDocument(async () => paymentReceiptDocument("purchase", await fetchDocument(target.url), t));
};

watch(() => props.defaultPaidAt, (v) => { if (!showPaymentModal.value) form.paid_at = v; });

const submitPayment = () => {
    if (form.processing) return;
    form.clearErrors();
    const amount = toNumber(form.amount);
    if (!(amount > 0)) { form.setError("amount", t("sales.payment_amount_invalid")); return; }
    if (amount > (selectedInstallment.value ? toNumber(selectedInstallment.value.remaining_amount) : dueAmount.value) + 0.00001) { form.setError("amount", t("sales.payment_exceeds_due")); return; }
    form.post(route("purchases.payments.store", props.purchase.id), {
        preserveScroll: true,
        onSuccess: () => { showPaymentModal.value = false; selectedInstallment.value = null; form.reset("amount", "notes", "installment_schedule_id"); form.method = "cash"; form.paid_at = props.defaultPaidAt; },
    });
};
watch(() => page.props.flash?.payment_receipt_url, (url) => {
    if (url) askPrintReceipt({ kind: "payment", url });
}, { immediate: true });
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="purchase.invoice_number" />
        <PageHeader :title="purchase.invoice_number" :subtitle="t('purchases.details_subtitle')">
            <div class="flex flex-wrap items-center gap-2">
                <span
                    v-if="purchase.status === 'cancelled'"
                    class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-200"
                >
                    Cancelled
                </span>
                <button
                    v-if="canCancelPurchase"
                    type="button"
                    class="theme-btn-danger !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                    @click="openCancelModal"
                >
                    Cancel Purchase
                </button>
                <Link :href="route('purchases.index')" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">{{ t("common.back") }}</Link>
            </div>
        </PageHeader>
        <FlashMessage />
        <p v-if="printError" class="mb-3 text-sm text-red-600" role="alert">{{ printError }}</p>

        <div class="row g-4 print:hidden">
            <div class="col-12 col-md-4">
                <section class="theme-table-card overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/50"><h2 class="text-sm font-semibold">{{ t("sales.invoice_details") }}</h2><span class="text-xs text-slate-500">{{ purchase.invoice_number }}</span></div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div class="px-3 py-2.5"><p class="mb-1 text-[11px] font-semibold uppercase text-slate-500">{{ purchase.is_multi_vehicle ? "Vehicles" : t("purchases.vehicle") }}</p><template v-if="purchase.is_multi_vehicle && purchase.items?.length"><div v-for="(line, index) in purchase.items" :key="line.vehicle?.id || index" class="border-b border-slate-100 py-1.5 last:border-b-0 dark:border-slate-800"><p class="text-sm font-semibold">{{ line.vehicle?.title || "-" }}</p><p v-if="line.vehicle?.registration_number" class="text-xs text-slate-500">{{ t("vehicles.registration_number") }}: {{ line.vehicle.registration_number }}</p><div class="mt-0.5 flex justify-between text-xs text-slate-500"><span>Price: {{ formatMoney(line.purchase_price) }}<template v-if="Number(line.additional_charges) > 0"> · Charges: {{ formatMoney(line.additional_charges) }}</template></span><span class="font-medium">{{ formatMoney(line.line_total) }}</span></div></div></template><template v-else><p class="text-sm font-semibold">{{ purchase.vehicle?.title || "-" }}</p><p v-if="purchase.vehicle?.registration_number" class="text-xs text-slate-500">{{ t("vehicles.registration_number") }}: {{ purchase.vehicle.registration_number }}</p></template></div>
                        <div class="grid grid-cols-2 gap-3 px-3 py-2.5"><div><p class="text-[11px] text-slate-500">{{ t("sales.invoice_date") }}</p><p class="text-sm font-medium">{{ purchase.purchased_at_display || purchase.purchased_at }}</p></div><div><p class="text-[11px] text-slate-500">{{ t("purchases.supplier") }}</p><p class="text-sm font-medium">{{ purchase.party?.name || "-" }}</p><p class="text-xs text-slate-500">{{ purchase.party?.phone || "-" }}</p></div></div>
                        <div class="px-3 py-2.5">
                            <div class="flex justify-between text-xs"><span class="text-slate-500">{{ t("sales.total_amount") }}</span><span class="font-semibold">{{ formatMoney(totalAmount) }}</span></div>
                            <div class="mt-1.5 flex justify-between text-xs"><span class="text-slate-500">{{ t("sales.paid_amount") }}</span><span class="font-semibold text-emerald-700">{{ formatMoney(paidAmount) }}</span></div>
                            <div v-if="dueAmount > 0" class="mt-2 flex items-center justify-between gap-2 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 dark:border-amber-900/50 dark:bg-amber-950/30">
                                <div>
                                    <span class="block text-xs font-semibold text-amber-800 dark:text-amber-200">{{ t("sales.remaining_due") }}</span>
                                    <span class="text-base font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ formatMoney(dueAmount) }}</span>
                                </div>
                                <button v-if="canRecordPayment && purchase.payment_type !== 'installment'" type="button" class="theme-btn-primary !h-8 !min-w-0 shrink-0 !rounded-[3px] !px-3 !text-xs" @click="openPaymentModal()">+ {{ t("sales.add_payment") }}</button>
                            </div>
                            <div v-else class="mt-2 flex items-center justify-between rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-2 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                                <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">{{ t("sales.remaining_due") }}</span>
                                <span class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatMoney(0) }}</span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 px-3 py-2.5"><button type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="askPrintReceipt({ kind: 'invoice' })">{{ t("purchases.print_invoice") }}</button><a :href="route('purchases.invoice', purchase.id)" target="_blank" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">Invoice Page</a><a v-if="purchase.has_attachment" :href="route('purchases.attachment', purchase.id)" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">{{ t("purchases.download_attachment") }}</a></div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-md-8">
                <section class="theme-table-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700"><div><h2 class="text-sm font-semibold">{{ t("purchases.payment_history") }}</h2><p class="text-xs text-slate-500">{{ t("sales.payment_history_subtitle") }}</p></div><button v-if="canRecordPayment && purchase.payment_type !== 'installment'" type="button" class="theme-btn-primary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="openPaymentModal()">+ {{ t("sales.add_payment") }}</button></div>
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700"><input v-model="paymentSearch" type="search" class="theme-form-input !h-8 max-w-xs flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800" :placeholder="t('pagination.search_by_reference')" @input="applyPaymentSearch" @keydown.enter.prevent="applyPaymentSearch" /><button v-if="paymentSearch" type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="clearPaymentSearch">{{ t("common.clear") }}</button></div>
                    <div class="theme-table-wrap"><table class="theme-table"><thead><tr class="theme-table-header"><th class="theme-table-header-cell">{{ t("sales.date_time") }}</th><th class="theme-table-header-cell">{{ t("sales.reference_number") }}</th><th class="theme-table-header-cell">{{ t("purchases.payment_method") }}</th><th class="theme-table-header-cell text-end">{{ t("purchases.amount") }}</th><th class="theme-table-header-cell text-end">{{ t("sales.previous_due") }}</th><th class="theme-table-header-cell text-end">{{ t("sales.remaining_due") }}</th><th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">{{ t("common.actions") }}</th></tr></thead><tbody class="theme-table-divide"><tr v-for="payment in payments.data || []" :key="payment.id" class="theme-table-row"><td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at_display || payment.paid_at }}</td><td class="theme-table-cell"><div class="font-medium">{{ payment.payment_number || payment.reference || "-" }}</div><div class="text-xs text-slate-500">{{ t(`payments.types.${payment.payment_type}`) }}</div></td><td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td><td class="theme-table-cell text-end font-semibold text-emerald-700">{{ formatMoney(payment.amount) }}</td><td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.previous_due) }}</td><td class="theme-table-cell text-end tabular-nums font-medium">{{ formatMoney(payment.remaining_due) }}</td><td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                    <div class="theme-table-actions justify-center">
                                        <button type="button" class="theme-table-action-btn theme-table-action-view" :title="t('purchases.print_receipt')" :aria-label="t('purchases.print_receipt')" @click="askPrintReceipt({ kind: 'payment', url: route('purchases.payments.receipt', payment.id) })">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z" />
                                            </svg>
                                        </button>
                                    </div>
                                </td></tr><tr v-if="!(payments.data || []).length"><td colspan="7" class="theme-table-empty">{{ t("purchases.no_payments") }}</td></tr></tbody></table></div>
                    <PaginationFooter v-if="payments.total" :paginator="payments" noun="payments" />
                </section>
            </div>
        </div>

        <section v-if="purchase.payment_type === 'installment'" id="installments" class="theme-table-card mt-4 overflow-hidden print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/50">
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold">Installment Summary &amp; Schedule</h2>
                    <p class="text-xs text-slate-500">Each monthly supplier installment is shown separately with actual payment date and time (AM/PM).</p>
                </div>
            </div>
            <div v-if="installmentSummary" class="grid grid-cols-2 gap-2.5 border-b border-slate-200 bg-slate-50/50 p-3 text-xs dark:border-slate-700 dark:bg-slate-900/30 sm:grid-cols-3 lg:grid-cols-5">
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Total Purchase Price</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums">{{ formatMoney(installmentSummary.total_purchase_price) }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Down Payment Paid</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatMoney(installmentSummary.down_payment) }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Markup Amount</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums">{{ formatMoney(installmentSummary.markup_amount) }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Total Installment Payable</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums">{{ formatMoney(installmentSummary.total_installment_payable) }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Total Amount Paid</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatMoney(installmentSummary.total_amount_paid) }}</p>
                </div>
                <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-2.5 dark:border-amber-900/50 dark:bg-amber-950/30">
                    <p class="text-[11px] text-amber-800 dark:text-amber-300">Remaining Due</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ formatMoney(installmentSummary.outstanding_balance) }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Total Installments</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-sky-700 dark:text-sky-300">{{ installmentSummary.total_installments }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Paid Installments</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ installmentSummary.paid_installments }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Pending Installments</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-slate-700 dark:text-slate-200">{{ installmentSummary.pending_installments }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-slate-700 dark:bg-slate-800/70">
                    <p class="text-[11px] text-slate-500">Overdue Installments</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums" :class="installmentSummary.overdue_installments > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-700 dark:text-slate-200'">{{ installmentSummary.overdue_installments }}</p>
                </div>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">#</th>
                            <th class="theme-table-header-cell whitespace-nowrap">Due Date</th>
                            <th class="theme-table-header-cell text-end whitespace-nowrap">Installment Amount</th>
                            <th class="theme-table-header-cell text-end whitespace-nowrap">Total Paid</th>
                            <th class="theme-table-header-cell text-end whitespace-nowrap">Remaining</th>
                            <th class="theme-table-header-cell whitespace-nowrap">Last Payment Date</th>
                            <th class="theme-table-header-cell text-center">Status</th>
                            <th class="theme-table-header-cell text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="row in installments" :key="row.id" class="theme-table-row">
                            <td class="theme-table-cell tabular-nums font-semibold">{{ String(row.installment_number).padStart(2, '0') }}</td>
                            <td class="theme-table-cell whitespace-nowrap tabular-nums text-slate-600 dark:text-slate-300">{{ row.due_date_display || row.due_date }}</td>
                            <td class="theme-table-cell text-end tabular-nums font-medium whitespace-nowrap">{{ formatMoney(row.due_amount) }}</td>
                            <td class="theme-table-cell text-end tabular-nums text-emerald-700 dark:text-emerald-300 font-medium whitespace-nowrap">{{ formatMoney(row.paid_amount) }}</td>
                            <td class="theme-table-cell text-end tabular-nums whitespace-nowrap" :class="Number(row.remaining_amount) > 0 ? 'text-amber-700 dark:text-amber-300 font-semibold' : 'text-slate-500'">{{ formatMoney(row.remaining_amount) }}</td>
                            <td class="theme-table-cell whitespace-nowrap tabular-nums">{{ row.last_payment_date || "-" }} {{ row.last_payment_time || "-" }}</td>
                            <td class="theme-table-cell text-center">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="installmentStatusClass(row.status)">
                                    {{ installmentStatusLabel(row.status) }}
                                </span>
                            </td>
                            <td class="theme-table-cell text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button" class="theme-btn-secondary !h-7 !min-w-0 !rounded-[3px] !px-2 !text-[11px]" @click="openInstallmentHistory(row)">View</button>
                                    <button v-if="canRecordPayment && Number(row.remaining_amount) > 0" type="button" class="theme-btn-primary !h-7 !min-w-0 !rounded-[3px] !px-2 !text-[11px]" @click="openPaymentModal(row)">Pay</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!installments.length"><td colspan="10" class="theme-table-empty">No installment schedule found.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div v-if="viewingInstallment" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/60">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ viewingInstallment.due_month }} Installment (#{{ String(viewingInstallment.installment_number).padStart(2, '0') }})</h2>
                        <p class="text-xs text-slate-500">Original Due: {{ formatMoney(viewingInstallment.due_amount) }} | Due Date: {{ viewingInstallment.due_date_display || viewingInstallment.due_date }}</p>
                    </div>
                    <button type="button" class="theme-btn-secondary !h-7 !min-w-0 !rounded !px-2 !text-xs" @click="closeInstallmentHistory">Close</button>
                </div>
                <div class="p-4">
                    <div class="theme-table-wrap rounded-lg border border-slate-200 dark:border-slate-700">
                        <table class="theme-table">
                            <thead>
                                <tr class="theme-table-header">
                                    <th class="theme-table-header-cell">Transaction</th>
                                    <th class="theme-table-header-cell whitespace-nowrap">Payment Date</th>
                                    <th class="theme-table-header-cell">Method</th>
                                    <th class="theme-table-header-cell text-end whitespace-nowrap">Paid</th>
                                    <th class="theme-table-header-cell text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="theme-table-divide">
                                <tr v-for="(p, idx) in viewingInstallment.payments || []" :key="(p.id || idx) + '-' + (p.payment_number || '')" class="theme-table-row">
                                    <td class="theme-table-cell">
                                        <div class="font-semibold">Payment {{ String(idx + 1).padStart(2, '0') }}</div>
                                        <div class="text-[11px] text-slate-500">{{ p.payment_number || "-" }}</div>
                                    </td>
                                    <td class="theme-table-cell whitespace-nowrap tabular-nums">{{ p.payment_date || "-" }} {{ p.payment_time || "-" }}</td>
                                   
                                    <td class="theme-table-cell">{{ p.method ? t(`purchases.methods.${p.method}`) : "-" }}</td>
                                    <td class="theme-table-cell text-end tabular-nums font-semibold" :class="p.is_reversed ? 'line-through text-slate-400' : 'text-emerald-700 dark:text-emerald-300'">{{ formatMoney(p.is_reversed ? p.amount : (p.effective_amount ?? p.amount)) }}</td>
                                    <td class="theme-table-cell text-center">
                                        <span v-if="p.is_reversed" class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-300">Reversed</span>
                                        <span v-else-if="p.is_partially_reversed" class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">Partial Rev.</span>
                                        <span v-else class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">Success</span>
                                    </td>
                                </tr>
                                <tr v-if="!(viewingInstallment.payments || []).length">
                                    <td colspan="6" class="theme-table-empty">No supplier payment transactions recorded for this installment yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2.5 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-700 dark:bg-slate-800/60 sm:grid-cols-4">
                        <div>
                            <p class="text-slate-500">Original Installment</p>
                            <p class="font-bold tabular-nums">{{ formatMoney(viewingInstallment.due_amount) }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Total Paid</p>
                            <p class="font-bold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatMoney(viewingInstallment.paid_amount) }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Remaining Balance</p>
                            <p class="font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ formatMoney(viewingInstallment.remaining_amount) }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Status</p>
                            <span class="mt-0.5 inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="installmentStatusClass(viewingInstallment.status)">
                                {{ installmentStatusLabel(viewingInstallment.status) }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/50">
                    <button v-if="canRecordPayment && Number(viewingInstallment.remaining_amount) > 0" type="button" class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs" @click="const row = viewingInstallment; closeInstallmentHistory(); openPaymentModal(row);">Record Payment</button>
                    <button type="button" class="theme-btn-secondary !h-8 !min-w-0 !px-3 !text-xs" @click="closeInstallmentHistory">Close</button>
                </div>
            </div>
        </div>

        <div v-if="documentData" ref="source" class="hidden" aria-hidden="true">
            <TransactionReceipt :showroom="documentData.showroom" :receipt="documentData.receipt" />
        </div>

        <div v-if="showCancelModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden" role="dialog" aria-modal="true">
            <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-200 bg-rose-50 px-4 py-3 dark:border-slate-700 dark:bg-rose-950/30">
                    <h2 class="text-sm font-bold text-rose-800 dark:text-rose-200">Cancel Purchase {{ purchase.invoice_number }}</h2>
                    <p class="text-xs text-rose-700/80 dark:text-rose-300/80">This action cancels the purchase invoice and reverses supplier payment records.</p>
                </div>
                <form class="space-y-3 p-4" @submit.prevent="submitCancelPurchase">
                    <div>
                        <label class="theme-form-label">Reason *</label>
                        <textarea v-model="cancelForm.reason" rows="3" class="theme-form-input w-full" placeholder="Enter reason for cancelling this purchase..." required></textarea>
                        <InputError :message="cancelForm.errors.reason" class="mt-1" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="theme-form-label">Refund Method</label>
                            <select v-model="cancelForm.refund_method" class="theme-form-input w-full">
                                <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="theme-form-label">Refund Ref.</label>
                            <input v-model="cancelForm.refund_reference" type="text" class="theme-form-input w-full" placeholder="Optional" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                        <button type="button" class="theme-btn-secondary !h-8 !min-w-0 !px-3 !text-xs" :disabled="cancelForm.processing" @click="closeCancelModal">{{ t("common.cancel") }}</button>
                        <button type="submit" class="theme-btn-danger !h-8 !min-w-0 !px-3 !text-xs" :disabled="cancelForm.processing">{{ cancelForm.processing ? "Cancelling..." : "Confirm Cancel" }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div v-if="showPaymentModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden" role="dialog"><div class="w-full max-w-md rounded-xl bg-white shadow-2xl dark:bg-slate-900"><div class="border-b border-slate-200 px-4 py-3 text-center dark:border-slate-700"><h2 class="text-base font-semibold">{{ t("sales.add_payment") }}</h2></div><form class="space-y-3 p-4" @submit.prevent="submitPayment"><div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-900/50 dark:bg-amber-950/30"><p class="text-[11px] text-amber-700 dark:text-amber-300">{{ toNumber(form.amount) > 0 ? t("sales.due_after_payment") : t("sales.current_remaining_due") }}</p><p class="text-lg font-bold text-amber-700 dark:text-amber-300">{{ formatMoney(dueAmount - toNumber(form.amount)) }}</p></div><div><label class="theme-form-label">{{ t("sales.payment_amount") }}</label><input v-model="form.amount" type="number" min="0.01" :max="selectedInstallment ? selectedInstallment.remaining_amount : dueAmount" step="0.01" class="theme-form-input w-full" required /><InputError :message="form.errors.amount" /></div><div class="grid grid-cols-2 gap-3"><div><label class="theme-form-label">{{ t("purchases.payment_method") }}</label><select v-model="form.method" class="theme-form-input w-full"><option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option></select></div><div><label class="theme-form-label">{{ t("sales.payment_date") }}</label><input v-model="form.paid_at" type="datetime-local" class="theme-form-input w-full" required /></div></div><div><label class="theme-form-label">{{ t("sales.notes_optional") }}</label><textarea v-model="form.notes" rows="2" class="theme-form-input w-full"></textarea></div><div class="flex justify-center gap-2 border-t border-slate-200 pt-3"><button type="button" class="theme-btn-secondary" :disabled="form.processing" @click="closePaymentModal">{{ t("common.cancel") }}</button><button type="submit" class="theme-btn-primary" :disabled="form.processing">{{ form.processing ? t("common.saving") : t("sales.confirm_payment") }}</button></div></form></div></div>
        <div v-if="showPrintConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden" role="dialog" aria-modal="true">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="p-6 text-center">
                    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z" /></svg>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t("sales.print_receipt") }}</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ t("common.print_confirmation") }}</p>
                </div>
                <div class="flex justify-center gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/50">
                    <button type="button" class="theme-btn-secondary min-w-[110px]" @click="cancelPrintReceipt">{{ t("common.no") }}</button>
                    <button type="button" class="theme-btn-primary min-w-[110px]" :disabled="printing" @click="confirmPrintReceipt">{{ printing ? t("common.loading") : t("common.yes") }}</button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

