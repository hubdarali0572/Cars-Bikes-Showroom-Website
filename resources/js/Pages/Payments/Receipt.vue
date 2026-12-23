<script setup>
import { Head } from "@inertiajs/vue3";
import { computed } from "vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    payment: { type: Object, required: true },
    transaction: { type: Object, required: true },
    party: { type: Object, default: null },
    vehicle: { type: Object, default: null },
    showroom: { type: Object, default: () => ({}) },
    printedAt: { type: String, default: "" },
});

const { t } = useI18n();
const { source, printError, printDocument } = useReceiptDocumentPrint();
const printPage = () => printDocument({});

const receipt = computed(() => ({
    termsType: "payment",
    heading: t("payments.receipt_title"),
    invoiceNumber: props.payment.payment_number,
    invoiceDate: props.payment.paid_at_display || props.payment.paid_at,
    printedAt: props.printedAt,
    partyLabel: "Party Details",
    party: props.party?.name ? props.party : { name: props.transaction?.party || "-" },
    vehicle: props.vehicle?.title
        ? props.vehicle
        : { title: props.transaction?.vehicle || "-" },
    lineItems: [{
        description: props.payment.type ? t(`payments.types.${props.payment.type}`) : t("payments.receipt_title"),
        qty: 1,
        rate: props.payment.amount,
        amount: props.payment.amount,
    }],
    summary: [
        { label: "Amount:", value: props.payment.amount, strong: true },
        { label: "Direction:", value: t(`payments.${props.payment.direction}`) },
        { label: "Related Transaction:", value: props.transaction?.number || "-" },
    ],
    payment: {
        number: props.payment.payment_number,
        method: props.payment.method,
        reference: props.payment.reference,
    },
    notes: [
        props.payment.reverses_payment_number ? `Reverses: ${props.payment.reverses_payment_number}` : "",
        props.payment.reversal_reason,
        props.payment.notes,
        props.payment.created_by ? `Recorded By: ${props.payment.created_by}` : "",
    ].filter(Boolean).join("\n"),
}));
</script>

<template>
    <main class="receipt-page mx-auto max-w-4xl bg-white p-4">
        <Head :title="`${t('payments.receipt_title')} ${payment.payment_number || ''}`" />
        <div class="mb-4 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">{{ t("purchases.print_receipt") }}</button>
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
