<script setup>
import { Head } from "@inertiajs/vue3";
import { computed } from "vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    purchase: { type: Object, required: true },
    showroom: { type: Object, required: true },
    printedAt: { type: String, required: true },
});
const { t } = useI18n();
const { source, printError, printDocument } = useReceiptDocumentPrint();
const printPage = () => printDocument({});

const receipt = computed(() => ({
    termsType: "purchase",
    heading: "Purchase Receipt",
    invoiceNumber: props.purchase.invoice_number,
    invoiceDate: props.purchase.purchased_at_display || props.purchase.purchased_at,
    printedAt: props.printedAt,
    partyLabel: "Supplier Details",
    party: props.purchase.party,
    vehicle: props.purchase.vehicle,
    lineItems: props.purchase.is_multi_vehicle && props.purchase.items?.length
        ? props.purchase.items.map((line) => ({
            description: [line.vehicle?.title, line.vehicle?.registration_number ? `(${line.vehicle.registration_number})` : null]
                .filter(Boolean)
                .join(" "),
            qty: 1,
            rate: Number(line.line_total || 0),
            amount: Number(line.line_total || 0),
        }))
        : null,
    invoiceAmounts: [
        { label: t("purchases.purchase_price"), value: props.purchase.purchase_price },
        { label: t("purchases.additional_charges"), value: props.purchase.additional_charges },
    ].filter((item) => item.value != null),
    total: props.purchase.total_amount,
    paid: props.purchase.paid_amount,
    remaining: props.purchase.due_amount,
    notes: props.purchase.notes,
    paymentMethod: props.purchase.payment_method ? t(`purchases.methods.${props.purchase.payment_method}`) : "",
}));
</script>

<template>
    <main class="receipt-page mx-auto max-w-4xl bg-white p-4">
        <Head :title="`${t('purchases.print_invoice')} ${purchase.invoice_number || ''}`" />
        <div class="mb-4 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">{{ t("purchases.print_invoice") }}</button>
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
