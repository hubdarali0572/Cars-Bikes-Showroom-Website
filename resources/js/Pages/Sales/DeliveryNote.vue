<script setup>
import { Head } from "@inertiajs/vue3";
import { computed } from "vue";
import TransactionReceipt from "@/Components/TransactionReceipt.vue";
import { useReceiptDocumentPrint } from "@/composables/useReceiptDocumentPrint";

const props = defineProps({
    sale: { type: Object, required: true },
    showroom: { type: Object, required: true },
    printedAt: { type: String, required: true },
});
const { source, printError, printDocument } = useReceiptDocumentPrint();
const printPage = () => printDocument({});

const receipt = computed(() => ({
    termsType: "sale",
    heading: "Delivery Note / Gate Pass",
    invoiceNumber: props.sale.invoice_number,
    invoiceDate: props.sale.sold_at_display || props.sale.sold_at,
    printedAt: props.printedAt,
    partyLabel: "DELIVERED TO",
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
    total: props.sale.total_amount,
    paid: props.sale.paid_amount,
    remaining: props.sale.due_amount,
    checklist: [
        "Vehicle Keys Handed Over",
        "Registration Book / Smart Card",
        "Excise File / Transfer Deed",
        "Spare Tyre / Tools / Accessories",
    ],
    notes: props.sale.notes,
}));
</script>

<template>
    <main class="receipt-page mx-auto max-w-4xl bg-white p-4">
        <Head :title="`Delivery Note — ${sale.invoice_number || ''}`" />
        <div class="mb-4 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">Print Gate Pass</button>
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
