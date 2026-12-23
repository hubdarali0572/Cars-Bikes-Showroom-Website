<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    booking: { type: Object, required: true },
    payment: { type: Object, default: null },
    showroom: { type: Object, required: true },
});
const { t } = useI18n();
const { source, printError, printDocument } = useReceiptDocumentPrint();
const printPage = () => printDocument({});

const receipt = computed(() => ({
    termsType: "booking",
    heading: props.payment ? "Payment Receipt" : "Booking Receipt",
    referenceLabel: t("bookings.number"),
    invoiceNumber: props.booking.booking_number,
    dateLabel: t("bookings.date"),
    invoiceDate: props.booking.booked_at_display || props.booking.booked_at,
    partyLabel: "Customer Details",
    party: props.booking.party,
    vehicle: props.booking.vehicle,
    totalLabel: t("bookings.token_amount"),
    total: props.booking.token_amount,
    paidLabel: t("bookings.token_received"),
    paid: props.booking.token_received,
    details: [
        { label: t("bookings.expiry"), value: props.booking.expires_at_display || props.booking.expires_at },
        { label: "Booking Status", value: t(`bookings.statuses.${props.booking.status}`) },
    ],
    payment: props.payment ? {
        number: props.payment.payment_number,
        type: t(`payments.types.${props.payment.payment_type}`),
        date: props.payment.paid_at_display || props.payment.paid_at,
        method: t(`purchases.methods.${props.payment.method}`),
        reference: props.payment.reference,
        amount: props.payment.amount,
    } : null,
    notes: props.booking.notes,
    paymentMethod: props.booking.payment_method ? t(`purchases.methods.${props.booking.payment_method}`) : "",
}));
onMounted(() => {
    if (window.self === window.top) printPage();
});
</script>

<template>
    <main class="receipt-page mx-auto max-w-4xl bg-white p-4">
        <Head :title="`${t('bookings.receipt')} ${booking.booking_number || ''}`" />
        <div class="mb-4 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">{{ t("bookings.print_receipt") }}</button>
        </div>
        <p v-if="printError" class="mb-3 text-sm text-red-600" role="alert">{{ printError }}</p>
        <div ref="source"><TransactionReceipt :showroom="showroom" :receipt="receipt" /></div>
    </main>
</template>

<style>
@page { size: A4; margin: 0; }
@media print {
    html, body { background: white !important; }
    .receipt-page { max-width: none !important; padding: 0 !important; margin: 0 !important; }
}
</style>
