<script setup>
import { computed } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    showroom: { type: Object, default: () => ({}) },
    receipt: { type: Object, required: true },
});
const { t } = useI18n();
const money = (value) => new Intl.NumberFormat("en-PK", {
    style: "currency", currency: "PKR", maximumFractionDigits: 2,
}).format(Number(value || 0));
const vehicleName = computed(() => props.receipt.vehicle?.title || "-");
</script>

<template>
    <section class="transaction-receipt">
        <header class="receipt-brand">
            <div class="receipt-identity">
                <img :src="showroom.logo || '/images/technofog.png'" alt="Showroom logo" />
                <div>
                    <h1>{{ showroom.name || "Showroom" }}</h1>
                    <p v-if="showroom.address">{{ showroom.address }}</p>
                    <p v-if="showroom.phone || showroom.email">{{ [showroom.phone, showroom.email].filter(Boolean).join(" | ") }}</p>
                </div>
            </div>
            <div class="receipt-reference">
                <p class="receipt-caption">{{ receipt.heading || (receipt.payment ? t("sales.payment_receipt_title") : t("sales.invoice")) }}</p>
                <p v-if="receipt.payment"><strong>{{ t("sales.receipt_no") }}</strong> {{ receipt.payment.number || "-" }}</p>
                <p><strong>{{ receipt.referenceLabel || t("sales.invoice_number") }}</strong> {{ receipt.invoiceNumber || "-" }}</p>
            </div>
        </header>

        <div class="receipt-sections">
            <section>
                <h2>{{ receipt.partyLabel || t("sales.customer") }}</h2>
                <p class="receipt-emphasis">{{ receipt.party?.name || "-" }}</p>
                <p v-if="receipt.party?.phone">{{ t("common.phone") }}: {{ receipt.party.phone }}</p>
                <p v-if="receipt.party?.address">{{ receipt.party.address }}</p>
            </section>
            <section>
                <h2>{{ t("sales.vehicle_details") }}</h2>
                <p class="receipt-emphasis">{{ vehicleName }}</p>
                <p v-if="receipt.vehicle?.registration_number">{{ t("vehicles.registration_number") }}: {{ receipt.vehicle.registration_number }}</p>
                <p v-if="receipt.vehicle?.year">{{ t("vehicles.year") }}: {{ receipt.vehicle.year }}</p>
            </section>
        </div>

        <section class="receipt-data">
            <h2>{{ t("sales.payment_details") }}</h2>
            <dl>
                <div><dt>{{ receipt.dateLabel || t("sales.invoice_date") }}</dt><dd>{{ receipt.invoiceDate || "-" }}</dd></div>
                <div v-for="item in receipt.details || []" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ item.value }}</dd></div>
                <div v-for="item in receipt.invoiceAmounts || []" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ money(item.value) }}</dd></div>
                <div><dt>{{ receipt.totalLabel || t("sales.total_amount") }}</dt><dd>{{ money(receipt.total) }}</dd></div>
                <template v-if="receipt.payment">
                    <div v-if="receipt.payment.type"><dt>{{ t("payments.type") }}</dt><dd>{{ receipt.payment.type }}</dd></div>
                    <div><dt>{{ t("sales.payment_date") }}</dt><dd>{{ receipt.payment.date || "-" }}</dd></div>
                    <div><dt>{{ t("sales.payment_method") }}</dt><dd>{{ receipt.payment.method || "-" }}</dd></div>
                    <div v-if="receipt.payment.reference"><dt>{{ t("sales.payment_reference") }}</dt><dd>{{ receipt.payment.reference }}</dd></div>
                    <div v-if="receipt.payment.previousDue != null"><dt>{{ t("sales.previous_due") }}</dt><dd>{{ money(receipt.payment.previousDue) }}</dd></div>
                    <div class="receipt-amount"><dt>{{ t("sales.payment_amount") }}</dt><dd>{{ money(receipt.payment.amount) }}</dd></div>
                </template>
                <template v-else>
                    <div><dt>{{ receipt.paidLabel || t("sales.paid_amount") }}</dt><dd>{{ money(receipt.paid) }}</dd></div>
                </template>
                <div v-if="receipt.remaining != null" class="receipt-balance"><dt>{{ t("sales.remaining_balance") }}</dt><dd>{{ money(receipt.remaining) }}</dd></div>
            </dl>
        </section>
        <section v-if="receipt.notes" class="receipt-notes"><h2>{{ t("sales.notes") }}</h2><p>{{ receipt.notes }}</p></section>
        <footer class="receipt-footer">
            <span>{{ receipt.preparedBy ? `${t("sales.prepared_by")}: ${receipt.preparedBy}` : "" }}</span>
            <span>{{ t("sales.authorized_signature") }}</span>
        </footer>
    </section>
</template>

<style scoped>
.transaction-receipt { box-sizing: border-box; background: white; color: #172b3d; border: 1px solid #cbd5e1; padding: 28px; font: 14px/1.5 Arial, sans-serif; }
.receipt-brand, .receipt-identity, .receipt-footer { display: flex; align-items: center; gap: 16px; }
.receipt-brand { justify-content: space-between; flex-wrap: wrap; border-bottom: 3px solid #176b87; padding-bottom: 20px; }
.receipt-identity img { width: 72px; height: 72px; object-fit: contain; }
.receipt-identity h1 { font-size: 26px; font-weight: 700; line-height: 1.2; margin: 3px 0; }
.receipt-caption, .transaction-receipt h2 { color: #476477; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .09em; }
.receipt-reference { border: 1px solid #cbd5e1; padding: 10px 14px; }
.receipt-reference strong { margin-right: 5px; }
.receipt-sections { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 20px 0; }
.receipt-sections section, .receipt-data, .receipt-notes { border: 1px solid #cbd5e1; padding: 14px; }
.transaction-receipt h2 { margin: 0 0 8px; }
.receipt-emphasis { font-size: 16px; font-weight: 700; }
.receipt-data dl > div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 4px; border-bottom: 1px solid #e2e8f0; }
.receipt-data dd { text-align: right; font-weight: 600; }
.receipt-data .receipt-amount { color: #126247; }
.receipt-data .receipt-balance { margin-top: 8px; border: 1px solid #94a3b8; padding: 10px; font-size: 16px; font-weight: 700; }
.receipt-notes { margin-top: 14px; white-space: pre-line; }
.receipt-footer { justify-content: space-between; margin-top: 36px; color: #475569; font-size: 12px; }
.receipt-footer span:last-child { border-top: 1px solid #94a3b8; min-width: 150px; padding-top: 5px; text-align: center; }
@media print {
    .transaction-receipt { width: 100%; padding: 6mm; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .receipt-sections, .receipt-brand, .receipt-footer, .receipt-data dl > div { break-inside: avoid; }
}
</style>

<style>
@page { size: A4; margin: 12mm; }
.inline-transaction-receipt { display: none; }
@media print {
    body .transaction-receipt.transaction-receipt,
    body .transaction-receipt.transaction-receipt * {
        visibility: visible !important;
    }
    body.printing-transaction > :not(.inline-transaction-receipt) { display: none !important; }
    body.printing-transaction .inline-transaction-receipt {
        display: block !important;
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
    }
}
</style>
