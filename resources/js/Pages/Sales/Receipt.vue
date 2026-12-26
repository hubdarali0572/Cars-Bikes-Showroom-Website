<script setup>
import { Head } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    sale: { type: Object, required: true },
    showroom: { type: Object, default: () => ({}) },
    printedAt: { type: String, default: "" },
    printedBy: { type: String, default: "" },
});
const { t } = useI18n();
const { source, printing, printError, printDocument } = useReceiptDocumentPrint();
const printPage = () => printDocument({});
const receipt = computed(() => ({
    termsType: "sale",
    heading: "Sale Receipt",
    invoiceNumber: props.sale.invoice_number,
    invoiceDate: props.sale.sold_at_display || props.sale.sold_at,
    printedAt: props.printedAt,
    partyLabel: "Customer Details",
    party: props.sale.party,
    vehicle: props.sale.vehicle,
    lineItems: props.sale.is_multi_vehicle && props.sale.items?.length
        ? props.sale.items.map((line) => ({
            description: [line.vehicle?.title, line.vehicle?.registration_number ? `(${line.vehicle.registration_number})` : null]
                .filter(Boolean)
                .join(" "),
            qty: 1,
            rate: Number(line.line_total || 0),
            amount: Number(line.line_total || 0),
        }))
        : null,
    invoiceAmounts: [
        { label: t("sales.sale_price"), value: props.sale.sale_price },
        { label: t("sales.discount"), value: props.sale.discount },
    ],
    total: props.sale.total_amount,
    paid: props.sale.paid_amount,
    remaining: props.sale.due_amount,
    notes: props.sale.notes,
    preparedBy: props.printedBy,
    paymentMethod: props.sale.payment_method ? t(`purchases.methods.${props.sale.payment_method}`) : "",
}));
onMounted(() => {
    if (window.self === window.top) printPage();
});
</script>

<template>
    <main class="sale-receipt-page mx-auto max-w-4xl bg-white p-4">
        <Head :title="`${t('sales.sale_receipt')} ${sale.invoice_number || ''}`" />
        <div class="mb-4 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">{{ t("sales.print_receipt") }}</button>
        </div>
        <p v-if="printError" class="mb-3 text-sm text-red-600" role="alert">{{ printError }}</p>
        <div ref="source"><TransactionReceipt :showroom="showroom" :receipt="receipt" /></div>
    </main>
</template>

<style>
@media print {
    .sale-receipt-page { max-width: none !important; padding: 0 !important; margin: 0 !important; }
}
</style>
