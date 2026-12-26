<script setup>
import { Head } from "@inertiajs/vue3";
import { computed } from "vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    payment: { type: Object, required: true },
    purchase: { type: Object, required: true },
    showroom: { type: Object, default: () => ({}) },
});
const { t } = useI18n();
const { source, printing, printError, printDocument } = useReceiptDocumentPrint();
const printPage = () => printDocument({});
const receipt = computed(() => ({
    termsType: "purchase",
    heading: "Payment Receipt",
    invoiceNumber: props.purchase.invoice_number,
    invoiceDate: props.purchase.purchased_at_display || props.purchase.purchased_at,
    partyLabel: "Supplier Details",
    party: { name: props.purchase.supplier, phone: props.purchase.supplier_phone, address: props.purchase.supplier_address },
    vehicle: {
        title: props.purchase.is_multi_vehicle && props.purchase.vehicles?.length
            ? props.purchase.vehicles.map((line) => line.vehicle?.title).filter(Boolean).join(", ")
            : props.purchase.vehicle,
        brand: props.purchase.vehicle_brand,
        model: props.purchase.vehicle_model,
        registration_number: props.purchase.vehicle_registration,
        year: props.purchase.vehicle_year,
        color: props.purchase.vehicle_color,
        chassis_number: props.purchase.vehicle_chassis_number,
        engine_number: props.purchase.vehicle_engine_number,
        image_url: props.purchase.vehicle_image,
    },
    lineItems: props.purchase.is_multi_vehicle && props.purchase.vehicles?.length
        ? props.purchase.vehicles.map((line) => ({
            description: [line.vehicle?.title, line.vehicle?.registration_number ? `(${line.vehicle.registration_number})` : null]
                .filter(Boolean)
                .join(" "),
            qty: 1,
            rate: Number(line.line_total || 0),
            amount: Number(line.line_total || 0),
        }))
        : null,
    total: props.purchase.total_amount,
    payment: {
        number: props.payment.payment_number,
        type: props.payment.payment_type ? t(`payments.types.${props.payment.payment_type}`) : "",
        date: props.payment.paid_at_display || props.payment.paid_at,
        method: t(`purchases.methods.${props.payment.method}`),
        reference: props.payment.reference,
        previousDue: props.purchase.previous_due,
        amount: props.payment.amount,
    },
    remaining: props.purchase.remaining_due,
    notes: [props.payment.notes, props.payment.reversal_reason].filter(Boolean).join("\n"),
    preparedBy: props.payment.created_by,
}));
</script>

<template>
    <main class="receipt-page mx-auto max-w-4xl bg-white p-4">
        <Head :title="`${t('sales.payment_receipt')} ${payment.payment_number || ''}`" />
        <div class="mb-4 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">{{ t("sales.print_receipt") }}</button>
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

