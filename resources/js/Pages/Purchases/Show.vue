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
});

const { can } = usePermissions();
const { t } = useI18n();
const page = usePage();
const showPaymentModal = ref(false);
const showPrintConfirm = ref(false);
const printTarget = ref(null);
const paymentSearch = ref(props.paymentFilters.payment_search || "");
const form = useForm({ amount: "", method: "cash", paid_at: props.defaultPaidAt, notes: "" });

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

const openPaymentModal = () => {
    if (!canRecordPayment.value) return;
    form.clearErrors();
    form.reset();
    form.method = "cash";
    form.paid_at = props.defaultPaidAt;
    form.amount = "";
    showPaymentModal.value = true;
};
const closePaymentModal = () => { if (form.processing) return; showPaymentModal.value = false; form.clearErrors(); };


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
    if (amount > dueAmount.value + 0.00001) { form.setError("amount", t("sales.payment_exceeds_due")); return; }
    form.post(route("purchases.payments.store", props.purchase.id), {
        preserveScroll: true,
        onSuccess: () => { showPaymentModal.value = false; form.reset("amount", "notes"); form.method = "cash"; form.paid_at = props.defaultPaidAt; },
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
            <Link :href="route('purchases.index')" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">{{ t("common.back") }}</Link>
        </PageHeader>
        <FlashMessage />
        <p v-if="printError" class="mb-3 text-sm text-red-600" role="alert">{{ printError }}</p>

        <div class="row g-4 print:hidden">
            <div class="col-12 col-md-4">
                <section class="theme-table-card overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/50"><h2 class="text-sm font-semibold">{{ t("sales.invoice_details") }}</h2><span class="text-xs text-slate-500">{{ purchase.invoice_number }}</span></div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div class="px-3 py-2.5"><p class="mb-1 text-[11px] font-semibold uppercase text-slate-500">{{ t("purchases.vehicle") }}</p><p class="text-sm font-semibold">{{ purchase.vehicle?.title || "-" }}</p><p v-if="purchase.vehicle?.registration_number" class="text-xs text-slate-500">{{ t("vehicles.registration_number") }}: {{ purchase.vehicle.registration_number }}</p></div>
                        <div class="grid grid-cols-2 gap-3 px-3 py-2.5"><div><p class="text-[11px] text-slate-500">{{ t("sales.invoice_date") }}</p><p class="text-sm font-medium">{{ purchase.purchased_at_display || purchase.purchased_at }}</p></div><div><p class="text-[11px] text-slate-500">{{ t("purchases.supplier") }}</p><p class="text-sm font-medium">{{ purchase.party?.name || "-" }}</p><p class="text-xs text-slate-500">{{ purchase.party?.phone || "-" }}</p></div></div>
                        <div class="px-3 py-2.5"><div class="flex justify-between text-xs"><span class="text-slate-500">{{ t("sales.total_amount") }}</span><span class="font-semibold">{{ formatMoney(totalAmount) }}</span></div><div class="mt-1.5 flex justify-between text-xs"><span class="text-slate-500">{{ t("sales.paid_amount") }}</span><span class="font-semibold text-emerald-700">{{ formatMoney(paidAmount) }}</span></div><div class="mt-2 flex justify-between rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 dark:border-amber-900/50 dark:bg-amber-950/30"><span class="text-xs font-semibold text-amber-800 dark:text-amber-200">{{ t("sales.remaining_due") }}</span><span class="text-base font-bold text-amber-700 dark:text-amber-300">{{ formatMoney(dueAmount) }}</span></div></div>
                        <div class="flex flex-wrap gap-2 px-3 py-2.5"><button type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="askPrintReceipt({ kind: 'invoice' })">{{ t("purchases.print_invoice") }}</button><a :href="route('purchases.invoice', purchase.id)" target="_blank" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">Invoice Page</a><a v-if="purchase.has_attachment" :href="route('purchases.attachment', purchase.id)" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">{{ t("purchases.download_attachment") }}</a></div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-md-8">
                <section class="theme-table-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700"><div><h2 class="text-sm font-semibold">{{ t("purchases.payment_history") }}</h2><p class="text-xs text-slate-500">{{ t("sales.payment_history_subtitle") }}</p></div><button v-if="canRecordPayment" type="button" class="theme-btn-primary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="openPaymentModal">+ {{ t("sales.add_payment") }}</button></div>
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700"><input v-model="paymentSearch" type="search" class="theme-form-input !h-8 max-w-xs flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800" :placeholder="t('pagination.search_by_reference')" @input="applyPaymentSearch" @keydown.enter.prevent="applyPaymentSearch" /><button v-if="paymentSearch" type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="clearPaymentSearch">{{ t("common.clear") }}</button></div>
                    <div class="theme-table-wrap"><table class="theme-table"><thead><tr class="theme-table-header"><th class="theme-table-header-cell">{{ t("sales.date_time") }}</th><th class="theme-table-header-cell">{{ t("sales.reference_number") }}</th><th class="theme-table-header-cell">{{ t("purchases.payment_method") }}</th><th class="theme-table-header-cell text-end">{{ t("purchases.amount") }}</th><th class="theme-table-header-cell text-end">{{ t("sales.previous_due") }}</th><th class="theme-table-header-cell text-end">{{ t("sales.remaining_due") }}</th><th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">{{ t("common.actions") }}</th></tr></thead><tbody class="theme-table-divide"><tr v-for="payment in payments.data || []" :key="payment.id" class="theme-table-row"><td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at }}</td><td class="theme-table-cell"><div class="font-medium">{{ payment.payment_number || payment.reference || "-" }}</div><div class="text-xs text-slate-500">{{ t(`payments.types.${payment.payment_type}`) }}</div></td><td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td><td class="theme-table-cell text-end font-semibold text-emerald-700">{{ formatMoney(payment.amount) }}</td><td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.previous_due) }}</td><td class="theme-table-cell text-end tabular-nums font-medium">{{ formatMoney(payment.remaining_due) }}</td><td class="theme-table-cell theme-table-sticky-actions-cell text-center">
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

        <div v-if="documentData" ref="source" class="hidden" aria-hidden="true">
            <TransactionReceipt :showroom="documentData.showroom" :receipt="documentData.receipt" />
        </div>

        <div v-if="showPaymentModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden" role="dialog"><div class="w-full max-w-md rounded-xl bg-white shadow-2xl dark:bg-slate-900"><div class="border-b border-slate-200 px-4 py-3 text-center dark:border-slate-700"><h2 class="text-base font-semibold">{{ t("sales.add_payment") }}</h2></div><form class="space-y-3 p-4" @submit.prevent="submitPayment"><div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-900/50 dark:bg-amber-950/30"><p class="text-[11px] text-amber-700 dark:text-amber-300">{{ toNumber(form.amount) > 0 ? t("sales.due_after_payment") : t("sales.current_remaining_due") }}</p><p class="text-lg font-bold text-amber-700 dark:text-amber-300">{{ formatMoney(dueAmount - toNumber(form.amount)) }}</p></div><div><label class="theme-form-label">{{ t("sales.payment_amount") }}</label><input v-model="form.amount" type="number" min="0.01" :max="dueAmount" step="0.01" class="theme-form-input w-full" required /><InputError :message="form.errors.amount" /></div><div class="grid grid-cols-2 gap-3"><div><label class="theme-form-label">{{ t("purchases.payment_method") }}</label><select v-model="form.method" class="theme-form-input w-full"><option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option></select></div><div><label class="theme-form-label">{{ t("sales.payment_date") }}</label><input v-model="form.paid_at" type="datetime-local" class="theme-form-input w-full" required /></div></div><div><label class="theme-form-label">{{ t("sales.notes_optional") }}</label><textarea v-model="form.notes" rows="2" class="theme-form-input w-full"></textarea></div><div class="flex justify-center gap-2 border-t border-slate-200 pt-3"><button type="button" class="theme-btn-secondary" :disabled="form.processing" @click="closePaymentModal">{{ t("common.cancel") }}</button><button type="submit" class="theme-btn-primary" :disabled="form.processing">{{ form.processing ? t("common.saving") : t("sales.confirm_payment") }}</button></div></form></div></div>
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

