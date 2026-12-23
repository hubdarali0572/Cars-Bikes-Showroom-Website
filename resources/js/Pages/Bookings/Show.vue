<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { printConfirmedBookingReceipt } from "@/printing/receiptDocument";
import { computed, nextTick, onBeforeUnmount, ref, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    booking: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    canCancel: { type: Boolean, default: false },
    canResolveToken: { type: Boolean, default: false },
    canIssueRefund: { type: Boolean, default: false },
    canConvert: { type: Boolean, default: false },
    paymentFilters: { type: Object, default: () => ({ payment_search: "" }) },
});

const { t } = useI18n();
const printTarget = ref(null);
const showPrintConfirm = ref(false);
const printing = ref(false);
const printError = ref("");
const receiptData = ref(null);
const receiptSource = ref(null);
const paymentSearch = ref(props.paymentFilters.payment_search || "");
let searchTimer = null;
const applyPaymentSearch = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route("bookings.show", props.booking.id), { payment_search: paymentSearch.value || undefined }, {
            preserveScroll: true, preserveState: true, replace: true,
        });
    }, 250);
};
const clearPaymentSearch = () => {
    clearTimeout(searchTimer);
    paymentSearch.value = "";
    router.get(route("bookings.show", props.booking.id), {}, { preserveScroll: true, preserveState: true, replace: true });
};
watch(() => props.paymentFilters.payment_search, (value) => { paymentSearch.value = value || ""; });
onBeforeUnmount(() => clearTimeout(searchTimer));
const receipt = computed(() => {
    if (!receiptData.value) return null;
    const booking = receiptData.value.booking;
    const payment = receiptData.value.payment;
    return {
        termsType: "booking",
        heading: payment ? "Payment Receipt" : "Booking Receipt",
        referenceLabel: t("bookings.number"),
        invoiceNumber: booking.booking_number,
        dateLabel: t("bookings.date"),
        invoiceDate: booking.booked_at_display || booking.booked_at,
        partyLabel: "Customer Details",
        party: booking.party,
        vehicle: booking.vehicle,
        totalLabel: t("bookings.token_amount"),
        total: booking.token_amount,
        paidLabel: t("bookings.token_received"),
        paid: booking.token_received,
        details: [
            { label: t("bookings.expiry"), value: booking.expires_at_display || booking.expires_at },
            { label: "Booking Status", value: t(`bookings.statuses.${booking.status}`) },
            ...(payment?.reverses_payment_number ? [{
                label: t("payments.reverses_payment"), value: payment.reverses_payment_number,
            }] : []),
        ],
        payment: payment ? {
            number: payment.payment_number,
            type: t(`payments.types.${payment.payment_type}`),
            date: payment.paid_at_display || payment.paid_at,
            method: t(`purchases.methods.${payment.method}`),
            reference: payment.reference,
            amount: payment.amount,
        } : null,
        notes: payment
            ? [payment.notes, payment.reversal_reason].filter(Boolean).join("\n")
            : booking.notes,
        preparedBy: payment?.created_by || booking.created_by,
        paymentMethod: booking.payment_method ? t(`purchases.methods.${booking.payment_method}`) : "",
    };
});
const askPrint = (payment = null) => {
    printTarget.value = { payment };
    printError.value = "";
    showPrintConfirm.value = true;
};
const confirmPrint = async () => {
    if (printing.value || !printTarget.value) return;
    printing.value = true;
    printError.value = "";
    try {
        await printConfirmedBookingReceipt({
            url: route("bookings.receipt", props.booking.id),
            bookingId: props.booking.id,
            paymentId: printTarget.value.payment?.id ?? null,
            renderReceipt: async (data) => { receiptData.value = data; await nextTick(); },
            getSource: () => receiptSource.value?.querySelector(".transaction-receipt"),
        });
        showPrintConfirm.value = false;
    } catch {
        printError.value = "Unable to load or print this receipt. Please try again.";
    } finally {
        printing.value = false;
    }
};
const cancelPrint = () => {
    if (printing.value) return;
    showPrintConfirm.value = false;
    printTarget.value = null;
    printError.value = "";
};
const cancelForm = useForm({ reason: "", refund_method: "cash", refund_amount: "" });
const showCancelModal = ref(false);
const resolutionForm = useForm({ resolution: "refund", reason: "", method: "cash", amount: "" });
const refundForm = useForm({ amount: "", method: "cash", reason: "" });
const refundableBalance = computed(() =>
    Math.max(0, Number(props.booking.refundable_balance ?? props.booking.token_received ?? 0)));
const formatAmountForInput = (value) => Number(value || 0).toFixed(2);
const setCancelAmount = (fraction) => {
    cancelForm.refund_amount = formatAmountForInput(refundableBalance.value * fraction);
};
const setResolutionAmount = (fraction) => {
    resolutionForm.amount = formatAmountForInput(refundableBalance.value * fraction);
};
const setRefundAmount = (fraction) => {
    refundForm.amount = formatAmountForInput(refundableBalance.value * fraction);
};
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(Number(value || 0));
const openCancelModal = () => {
    cancelForm.clearErrors();
    cancelForm.reset();
    cancelForm.refund_method = "cash";
    setCancelAmount(1);
    showCancelModal.value = true;
};
const closeCancelModal = () => {
    if (cancelForm.processing) return;
    showCancelModal.value = false;
    cancelForm.clearErrors();
};
const cancelBooking = () => {
    if (cancelForm.processing) return;
    cancelForm.post(route("bookings.cancel", props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
            cancelForm.reset();
        },
    });
};
const resolveToken = () => resolutionForm.post(route("bookings.resolve-token", props.booking.id), { preserveScroll: true });
const issueRefund = () => {
    if (refundForm.processing) return;
    refundForm.post(route("bookings.refunds.store", props.booking.id), {
        preserveScroll: true,
        onSuccess: () => refundForm.reset(),
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="booking.booking_number" />
        <PageHeader :title="booking.booking_number" :subtitle="t(`bookings.statuses.${booking.status}`)" class="print:hidden">
            <div class="flex flex-wrap gap-2">
                <Link :href="route('bookings.index')" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">{{ t("common.back") }}</Link>
                <Link v-if="canConvert && booking.status === 'active'" :href="route('sales.create', { booking: booking.id })" class="theme-btn-primary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs">{{ t("bookings.convert_to_sale") }}</Link>
                <button v-if="canCancel" type="button" class="theme-btn-danger !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="openCancelModal">{{ t("bookings.confirm_cancel") }}</button>
            </div>
        </PageHeader>
        <FlashMessage />

        <div class="row g-4 print:hidden">
            <div class="col-12 col-md-4">
                <section class="theme-table-card overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/50">
                        <h2 class="text-sm font-semibold">{{ t("bookings.number") }}</h2>
                        <span class="text-xs text-slate-500">{{ booking.booking_number }}</span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div class="px-3 py-2.5">
                            <p class="mb-1 text-[11px] font-semibold uppercase text-slate-500">{{ t("bookings.vehicle") }}</p>
                            <p class="text-sm font-semibold">{{ booking.vehicle?.title || "-" }}</p>
                            <p v-if="booking.vehicle?.registration_number" class="text-xs text-slate-500">{{ t("vehicles.registration_number") }}: {{ booking.vehicle.registration_number }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3 px-3 py-2.5">
                            <div><p class="text-[11px] text-slate-500">{{ t("bookings.date") }}</p><p class="text-sm font-medium">{{ booking.booked_at_display || booking.booked_at }}</p></div>
                            <div><p class="text-[11px] text-slate-500">{{ t("bookings.customer") }}</p><p class="text-sm font-medium">{{ booking.party?.name || "-" }}</p><p class="text-xs text-slate-500">{{ booking.party?.phone || "-" }}</p></div>
                        </div>
                        <div class="px-3 py-2.5">
                            <p class="text-[11px] text-slate-500">{{ t("bookings.expiry") }}</p>
                            <p class="text-sm font-medium">{{ booking.expires_at_display || booking.expires_at }}</p>
                            <div class="mt-2 flex justify-between gap-2 text-xs"><span class="text-slate-500">{{ t("bookings.token_amount") }}</span><span class="font-semibold">{{ formatMoney(booking.token_amount) }}</span></div>
                            <div class="mt-1.5 flex justify-between gap-2 text-xs"><span class="text-slate-500">{{ t("bookings.token_received") }}</span><span class="font-semibold text-emerald-700 dark:text-emerald-300">{{ formatMoney(booking.token_received) }}</span></div>
                            <div v-if="Number(booking.total_refunded || 0) > 0" class="mt-1.5 flex justify-between gap-2 text-xs"><span class="text-slate-500">{{ t("bookings.total_refunded") }}</span><span class="font-semibold text-red-600 dark:text-red-400">{{ formatMoney(booking.total_refunded) }}</span></div>
                            <div class="mt-1.5 flex justify-between gap-2 text-xs"><span class="text-slate-500">{{ t("bookings.refundable_balance") }}</span><span class="font-semibold text-amber-700 dark:text-amber-300">{{ formatMoney(booking.refundable_balance ?? booking.token_received) }}</span></div>
                        </div>
                        <div v-if="booking.sale_invoice || booking.notes" class="px-3 py-2.5 text-sm">
                            <p v-if="booking.sale_invoice">{{ t("bookings.converted_sale") }}: {{ booking.sale_invoice }}</p>
                            <p v-if="booking.notes" class="whitespace-pre-line">{{ booking.notes }}</p>
                        </div>
                        <div class="px-3 py-2.5">
                            <button type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="askPrint()">{{ t("bookings.print_receipt") }}</button>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-md-8">
                <section class="theme-table-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700">
                        <h2 class="text-sm font-semibold">{{ t("bookings.payment_history") }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700">
                        <input v-model="paymentSearch" type="search" class="theme-form-input !h-8 max-w-xs flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800" :placeholder="t('pagination.search_by_reference')" :aria-label="t('pagination.search_by_reference')" @input="applyPaymentSearch" @keydown.enter.prevent="applyPaymentSearch" />
                        <button v-if="paymentSearch" type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="clearPaymentSearch">{{ t("common.clear") }}</button>
                    </div>
                    <div class="theme-table-wrap">
                        <table class="theme-table">
                            <thead><tr class="theme-table-header">
                                <th class="theme-table-header-cell">{{ t("bookings.date") }}</th>
                                <th class="theme-table-header-cell">{{ t("bookings.payment_number") }}</th>
                                <th class="theme-table-header-cell">{{ t("bookings.reference") }}</th>
                                <th class="theme-table-header-cell">{{ t("bookings.payment_method") }}</th>
                                <th class="theme-table-header-cell text-end">{{ t("bookings.amount") }}</th>
                                <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">{{ t("common.actions") }}</th>
                            </tr></thead>
                            <tbody class="theme-table-divide">
                                <tr v-for="payment in booking.payments || []" :key="payment.id" class="theme-table-row">
                                    <td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at_display || payment.paid_at }}</td>
                                    <td class="theme-table-cell"><div class="font-medium">{{ payment.payment_number }}</div><div class="text-xs text-slate-500">{{ t(`payments.types.${payment.payment_type}`) }}</div></td>
                                    <td class="theme-table-cell whitespace-nowrap">{{ payment.reference || "-" }}</td>
                                    <td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td>
                                    <td class="theme-table-cell text-end font-semibold" :class="payment.direction === 'out' ? 'text-red-600' : 'text-emerald-700'">{{ formatMoney(payment.amount) }}</td>
                                    <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                        <div class="theme-table-actions justify-center">
                                            <button type="button" class="theme-table-action-btn theme-table-action-view" :title="t('bookings.print_receipt')" :aria-label="t('bookings.print_receipt')" @click="askPrint(payment)">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!booking.payments?.length"><td colspan="6" class="theme-table-empty">{{ t("bookings.no_payments") }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <section v-if="booking.token_resolution" class="theme-table-card mt-4 p-5">
            <h2 class="theme-form-section-title">{{ t("bookings.token_resolution") }}</h2>
            <p class="mt-2 text-sm">{{ t(`bookings.token_resolutions.${booking.token_resolution}`) }}</p>
            <p v-if="booking.token_resolution_reason" class="mt-2 whitespace-pre-line text-sm">{{ booking.token_resolution_reason }}</p>
            <p v-if="booking.token_resolved_at" class="mt-2 text-xs text-slate-500">{{ booking.token_resolved_at }} · {{ booking.token_resolved_by || "-" }}</p>
        </section>

        <section v-if="booking.status === 'cancelled'" class="theme-table-card mt-4 p-5">
            <h2 class="theme-form-section-title">{{ t("bookings.statuses.cancelled") }}</h2>
            <p class="mt-2 text-sm">{{ booking.cancelled_at }} · {{ booking.cancelled_by || "-" }}</p>
            <p class="mt-2 whitespace-pre-line text-sm">{{ booking.cancellation_reason }}</p>
        </section>

        <section v-if="booking.refunds?.length" class="theme-table-card mt-4 overflow-hidden print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-3 py-2 dark:border-slate-700">
                <h2 class="text-sm font-semibold">{{ t("bookings.refund_history") }}</h2>
                <span class="text-xs text-slate-500">{{ t("bookings.total_refunded") }}: {{ formatMoney(booking.total_refunded) }}</span>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead><tr class="theme-table-header">
                        <th class="theme-table-header-cell">{{ t("bookings.date") }}</th>
                        <th class="theme-table-header-cell">{{ t("bookings.refund_reference") }}</th>
                        <th class="theme-table-header-cell">{{ t("bookings.payment_method") }}</th>
                        <th class="theme-table-header-cell text-end">{{ t("bookings.amount") }}</th>
                    </tr></thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="refund in booking.refunds" :key="refund.id" class="theme-table-row">
                            <td class="theme-table-cell whitespace-nowrap">{{ refund.paid_at_display || refund.paid_at }}</td>
                            <td class="theme-table-cell whitespace-nowrap font-medium">{{ refund.reference || refund.payment_number }}</td>
                            <td class="theme-table-cell">{{ t(`purchases.methods.${refund.method}`) }}</td>
                            <td class="theme-table-cell text-end font-semibold text-red-600 dark:text-red-400">{{ formatMoney(refund.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="canIssueRefund" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("bookings.issue_refund") }}</h2></div>
            <form class="theme-form-body grid gap-3 sm:grid-cols-2" @submit.prevent="issueRefund">
                <div class="sm:col-span-2 text-sm">
                    {{ t("bookings.refundable_balance") }}:
                    <strong class="text-amber-700 dark:text-amber-300">{{ formatMoney(booking.refundable_balance) }}</strong>
                </div>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="booking-issue-amount" class="theme-form-label">{{ t("bookings.refund_amount") }}</label>
                        <div class="flex gap-1">
                            <button type="button" class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]" @click="setRefundAmount(1)">{{ t("bookings.refund_full") }}</button>
                            <button type="button" class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]" @click="setRefundAmount(0.5)">{{ t("bookings.refund_half") }}</button>
                        </div>
                    </div>
                    <input id="booking-issue-amount" v-model="refundForm.amount" type="number" step="0.01" min="0.01" :max="refundableBalance" class="theme-form-input w-full" required />
                    <InputError :message="refundForm.errors.amount || refundForm.errors.booking" class="mt-1" />
                </div>
                <div>
                    <label for="booking-issue-method" class="theme-form-label">{{ t("bookings.refund_method") }}</label>
                    <select id="booking-issue-method" v-model="refundForm.method" class="theme-form-input w-full" required>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                    </select>
                    <InputError :message="refundForm.errors.method" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="booking-issue-reason" class="theme-form-label">{{ t("bookings.resolution_reason") }}</label>
                    <textarea id="booking-issue-reason" v-model="refundForm.reason" rows="2" class="theme-form-input w-full" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="theme-btn-primary" :disabled="refundForm.processing">{{ t("bookings.issue_refund") }}</button>
                </div>
            </form>
        </section>

        <section v-if="canResolveToken" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("bookings.resolve_token") }}</h2></div>
            <form class="theme-form-body grid gap-3 sm:grid-cols-2" @submit.prevent="resolveToken">
                <div>
                    <label for="booking-resolution" class="theme-form-label">{{ t("bookings.resolution_action") }}</label>
                    <select id="booking-resolution" v-model="resolutionForm.resolution" class="theme-form-input w-full" required>
                        <option value="refund">{{ t("bookings.refund_token") }}</option>
                        <option value="retain">{{ t("bookings.retain_token") }}</option>
                    </select>
                </div>
                <div v-if="resolutionForm.resolution === 'refund'">
                    <label for="booking-refund-method" class="theme-form-label">{{ t("bookings.refund_method") }}</label>
                    <select id="booking-refund-method" v-model="resolutionForm.method" class="theme-form-input w-full" required>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                    </select>
                    <InputError :message="resolutionForm.errors.method" class="mt-1" />
                </div>
                <div v-if="resolutionForm.resolution === 'refund'">
                    <div class="flex items-center justify-between gap-2">
                        <label for="booking-refund-amount" class="theme-form-label">{{ t("bookings.refund_amount") }}</label>
                        <div class="flex gap-1">
                            <button type="button" class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]" @click="setResolutionAmount(1)">{{ t("bookings.refund_full") }}</button>
                            <button type="button" class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]" @click="setResolutionAmount(0.5)">{{ t("bookings.refund_half") }}</button>
                        </div>
                    </div>
                    <input id="booking-refund-amount" v-model="resolutionForm.amount" type="number" step="0.01" min="0.01" :max="refundableBalance" class="theme-form-input w-full" />
                    <p class="mt-1 text-xs text-slate-500">{{ t("bookings.refundable_balance") }}: {{ formatMoney(booking.refundable_balance) }}</p>
                    <InputError :message="resolutionForm.errors.amount" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="booking-resolution-reason" class="theme-form-label">{{ t("bookings.resolution_reason") }}</label>
                    <textarea id="booking-resolution-reason" v-model="resolutionForm.reason" rows="2" class="theme-form-input w-full" required />
                    <InputError :message="resolutionForm.errors.reason || resolutionForm.errors.booking" class="mt-1" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="theme-btn-primary" :disabled="resolutionForm.processing">{{ t("bookings.save_resolution") }}</button>
                </div>
            </form>
        </section>

        <div v-if="showCancelModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden" role="dialog" aria-modal="true" aria-labelledby="cancel-booking-title">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="border-b border-slate-200 px-4 py-3 text-center dark:border-slate-700">
                    <h2 id="cancel-booking-title" class="text-base font-semibold">{{ t("bookings.confirm_cancel") }}</h2>
                </div>
            <form class="space-y-3 p-4" @submit.prevent="cancelBooking">
               <div class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800/50">
                    {{ t("bookings.refundable_balance") }}: <strong>{{ formatMoney(booking.refundable_balance ?? booking.token_received) }}</strong>
                </div>
                <div v-if="refundableBalance > 0" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="booking-cancel-amount" class="theme-form-label">{{ t("bookings.refund_amount") }}</label>
                            <div class="flex gap-1">
                                <button type="button" class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]" @click="setCancelAmount(1)">{{ t("bookings.refund_full") }}</button>
                                <button type="button" class="theme-btn-secondary !h-6 !min-w-0 !rounded !px-2 !text-[11px]" @click="setCancelAmount(0.5)">{{ t("bookings.refund_half") }}</button>
                            </div>
                        </div>
                        <input id="booking-cancel-amount" v-model="cancelForm.refund_amount" type="number" step="0.01" min="0.01" :max="refundableBalance" class="theme-form-input w-full" required />
                        <InputError :message="cancelForm.errors.refund_amount" class="mt-1" />
                    </div>
                    <div>
                        <label for="booking-cancel-method" class="theme-form-label">{{ t("bookings.refund_method") }}</label>
                        <select id="booking-cancel-method" v-model="cancelForm.refund_method" class="theme-form-input w-full" required>
                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                        </select>
                        <InputError :message="cancelForm.errors.refund_method" class="mt-1" />
                    </div>
                </div>
                <div>
                    <label for="booking-cancel-reason" class="theme-form-label">{{ t("bookings.cancel_reason") }}</label>
                    <textarea id="booking-cancel-reason" v-model="cancelForm.reason" rows="2" class="theme-form-input w-full" required />
                    <InputError :message="cancelForm.errors.reason || cancelForm.errors.booking" class="mt-1" />
                </div>
                <div class="flex justify-center gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                    <button type="button" class="theme-btn-secondary" :disabled="cancelForm.processing" @click="closeCancelModal">{{ t("common.cancel") }}</button>
                    <button type="submit" class="theme-btn-danger" :disabled="cancelForm.processing">{{ t("bookings.confirm_cancel") }}</button>
                </div>
            </form>
            </div>
        </div>
        <div v-if="receipt" ref="receiptSource" class="hidden" aria-hidden="true">
            <TransactionReceipt :showroom="receiptData.showroom" :receipt="receipt" />
        </div>

        <div v-if="showPrintConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm print:hidden" role="dialog" aria-modal="true">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
                <div class="p-6 text-center">
                    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7Z" /></svg>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t("bookings.print_receipt") }}</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ t("common.print_confirmation") }}</p>
                    <p v-if="printError" class="mt-2 text-sm text-red-600" role="alert">{{ printError }}</p>
                </div>
                <div class="flex justify-center gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-800/50">
                    <button type="button" class="theme-btn-secondary min-w-[110px]" :disabled="printing" @click="cancelPrint">{{ t("common.no") }}</button>
                    <button type="button" class="theme-btn-primary min-w-[110px]" :disabled="printing" @click="confirmPrint">{{ printing ? t("common.loading") : t("common.yes") }}</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
