<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    showroom: { type: Object, default: () => ({}) },
    receipt: { type: Object, required: true },
});
const { t } = useI18n();
const page = usePage();
const invoiceTerms = computed(() =>
    props.showroom?.invoice_terms || page.props.showroom?.invoice_terms || "",
);
const taxNumber = computed(() =>
    props.showroom?.tax_number || page.props.showroom?.tax_number || "",
);
const currency = computed(() =>
    props.showroom?.currency || page.props.showroom?.currency || "PKR",
);
const phoneLabel = computed(() => {
    const label = t("common.phone");
    return label === "common.phone" ? "Phone" : label;
});
const money = (value) => new Intl.NumberFormat("en-PK", {
    style: "currency", currency: currency.value, maximumFractionDigits: 2,
}).format(Number(value || 0));
const vehicleName = computed(() => props.receipt.vehicle?.title || "-");
</script>

<template>
    <section class="transaction-receipt">
        <div class="receipt-accent-bar"></div>

        <header class="receipt-brand">
            <div class="receipt-identity">
                <div class="receipt-logo-box">
                    <img :src="showroom.logo || page.props.showroom?.logo || '/images/technofog.png'" alt="Showroom logo" />
                </div>
                <div>
                    <h1>{{ showroom.name || page.props.showroom?.name || "Showroom" }}</h1>
                    <p v-if="showroom.address" class="receipt-meta">{{ showroom.address }}</p>
                    <p v-if="showroom.phone || showroom.email" class="receipt-meta">
                        {{ [showroom.phone, showroom.email].filter(Boolean).join("  •  ") }}
                    </p>
                </div>
            </div>
            <div class="receipt-reference">
                <span class="receipt-badge">{{ receipt.heading || (receipt.payment ? t("sales.payment_receipt_title") : t("sales.invoice")) }}</span>
                <p v-if="receipt.payment" class="receipt-ref-row">
                    <span>{{ t("sales.receipt_no") }}</span>
                    <strong>{{ receipt.payment.number || "-" }}</strong>
                </p>
                <p class="receipt-ref-row">
                    <span>{{ receipt.referenceLabel || t("sales.invoice_number") }}</span>
                    <strong>{{ receipt.invoiceNumber || "-" }}</strong>
                </p>
            </div>
        </header>

        <div class="receipt-sections">
            <section class="receipt-card">
                <h2>{{ receipt.partyLabel || t("sales.customer") }}</h2>
                <p class="receipt-emphasis">{{ receipt.party?.name || "-" }}</p>
                <p v-if="receipt.party?.phone" class="receipt-meta">{{ phoneLabel }}: {{ receipt.party.phone }}</p>
                <p v-if="receipt.party?.address" class="receipt-meta">{{ receipt.party.address }}</p>
            </section>
            <section class="receipt-card">
                <h2>{{ t("sales.vehicle_details") }}</h2>
                <p class="receipt-emphasis">{{ vehicleName }}</p>
                <p v-if="receipt.vehicle?.registration_number" class="receipt-meta">{{ t("vehicles.registration_number") }}: {{ receipt.vehicle.registration_number }}</p>
                <p v-if="receipt.vehicle?.year" class="receipt-meta">{{ t("vehicles.year") }}: {{ receipt.vehicle.year }}</p>
            </section>
        </div>

        <section class="receipt-data">
            <div class="receipt-data-header">
                <h2>{{ t("sales.payment_details") }}</h2>
            </div>
            <dl>
                <div><dt>{{ receipt.dateLabel || t("sales.invoice_date") }}</dt><dd>{{ receipt.invoiceDate || "-" }}</dd></div>
                <div v-for="item in receipt.details || []" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ item.value }}</dd></div>
                <div v-for="item in receipt.invoiceAmounts || []" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ money(item.value) }}</dd></div>
                <div class="receipt-total-row"><dt>{{ receipt.totalLabel || t("sales.total_amount") }}</dt><dd>{{ money(receipt.total) }}</dd></div>
                <template v-if="receipt.payment">
                    <div v-if="receipt.payment.type"><dt>{{ t("payments.type") }}</dt><dd>{{ receipt.payment.type }}</dd></div>
                    <div><dt>{{ t("sales.payment_date") }}</dt><dd>{{ receipt.payment.date || "-" }}</dd></div>
                    <div><dt>{{ t("sales.payment_method") }}</dt><dd>{{ receipt.payment.method || "-" }}</dd></div>
                    <div v-if="receipt.payment.reference"><dt>{{ t("sales.payment_reference") }}</dt><dd>{{ receipt.payment.reference }}</dd></div>
                    <div v-if="receipt.payment.previousDue != null"><dt>{{ t("sales.previous_due") }}</dt><dd>{{ money(receipt.payment.previousDue) }}</dd></div>
                    <div class="receipt-amount"><dt>{{ t("sales.payment_amount") }}</dt><dd>{{ money(receipt.payment.amount) }}</dd></div>
                </template>
                <template v-else>
                    <div class="receipt-amount"><dt>{{ receipt.paidLabel || t("sales.paid_amount") }}</dt><dd>{{ money(receipt.paid) }}</dd></div>
                </template>
                <div v-if="receipt.remaining != null" class="receipt-balance">
                    <dt>{{ t("sales.remaining_balance") }}</dt>
                    <dd>{{ money(receipt.remaining) }}</dd>
                </div>
            </dl>
        </section>

        <section v-if="receipt.notes" class="receipt-notes">
            <h2>{{ t("sales.notes") }}</h2>
            <p>{{ receipt.notes }}</p>
        </section>

        <section v-if="invoiceTerms" class="receipt-terms">
            <h2>Terms &amp; Conditions</h2>
            <p>{{ invoiceTerms }}</p>
        </section>

        <footer class="receipt-footer">
            <div class="receipt-footer-left">
                <p v-if="receipt.preparedBy">{{ t("sales.prepared_by") }}: <strong>{{ receipt.preparedBy }}</strong></p>
                <p class="receipt-thanks">Thank you for your business!</p>
            </div>
            <div class="receipt-signature">
                <div class="receipt-signature-line"></div>
                <span>{{ t("sales.authorized_signature") }}</span>
            </div>
        </footer>
    </section>
</template>

<style scoped>
.transaction-receipt {
    box-sizing: border-box;
    background: #ffffff;
    color: #0f172a;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    padding: 0 32px 28px;
    font: 13.5px/1.55 "Inter", "Segoe UI", Arial, sans-serif;
    box-shadow: 0 8px 30px rgba(15, 23, 42, 0.06);
}
.receipt-accent-bar {
    height: 6px;
    margin: 0 -32px 24px;
    background: linear-gradient(90deg, #0f172a 0%, #0e7490 60%, #0284c7 100%);
}
.receipt-brand {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    flex-wrap: wrap;
    padding-bottom: 22px;
    border-bottom: 1px solid #e2e8f0;
}
.receipt-identity {
    display: flex;
    align-items: center;
    gap: 16px;
}
.receipt-logo-box {
    width: 72px;
    height: 72px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 6px;
    flex-shrink: 0;
}
.receipt-logo-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}
.receipt-identity h1 {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: #0f172a;
    margin: 0 0 4px;
    line-height: 1.2;
}
.receipt-meta {
    margin: 2px 0;
    font-size: 12px;
    color: #475569;
}
.receipt-reference {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 16px;
    min-width: 220px;
    text-align: right;
}
.receipt-badge {
    display: inline-block;
    background: #0f172a;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    padding: 3px 10px;
    border-radius: 999px;
    margin-bottom: 8px;
}
.receipt-ref-row {
    display: flex;
    justify-content: space-between;
    gap: 14px;
    font-size: 12px;
    margin: 3px 0;
    color: #475569;
}
.receipt-ref-row strong {
    color: #0f172a;
    font-weight: 700;
}
.receipt-sections {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-top: 22px;
}
.receipt-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
}
.transaction-receipt h2 {
    margin: 0 0 6px;
    color: #0e7490;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.09em;
}
.receipt-emphasis {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 4px;
}
.receipt-data {
    margin-top: 24px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
}
.receipt-data-header {
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 16px;
}
.receipt-data-header h2 {
    margin: 0;
}
.receipt-data dl {
    margin: 0;
    padding: 6px 16px 14px;
}
.receipt-data dl > div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 9px 2px;
    border-bottom: 1px solid #f1f5f9;
}
.receipt-data dt {
    color: #475569;
    font-size: 13px;
}
.receipt-data dd {
    margin: 0;
    text-align: right;
    font-weight: 600;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.receipt-data .receipt-total-row dt,
.receipt-data .receipt-total-row dd {
    font-weight: 700;
    color: #0f172a;
}
.receipt-data .receipt-amount dt,
.receipt-data .receipt-amount dd {
    color: #047857;
    font-weight: 700;
}
.receipt-data .receipt-balance {
    margin-top: 10px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #f8fafc;
    padding: 12px 14px;
}
.receipt-data .receipt-balance dt,
.receipt-data .receipt-balance dd {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
}
.receipt-notes,
.receipt-terms {
    margin-top: 20px;
    padding: 12px 16px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    white-space: pre-line;
}
.receipt-terms p,
.receipt-notes p {
    margin: 0;
    font-size: 11.5px;
    color: #475569;
    line-height: 1.5;
}
.receipt-footer {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 20px;
    margin-top: 32px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
    color: #475569;
    font-size: 12px;
}
.receipt-footer-left p {
    margin: 2px 0;
}
.receipt-thanks {
    color: #0e7490;
    font-weight: 600;
    font-size: 12px;
}
.receipt-signature {
    text-align: center;
    min-width: 170px;
}
.receipt-signature-line {
    border-top: 1.5px solid #334155;
    margin-bottom: 6px;
}
@media print {
    .transaction-receipt {
        width: 100%;
        border: none;
        border-radius: 0;
        box-shadow: none;
        padding: 0 4mm 4mm;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .receipt-accent-bar {
        margin: 0 -4mm 18px;
    }
    .receipt-sections,
    .receipt-brand,
    .receipt-footer,
    .receipt-terms,
    .receipt-data dl > div {
        break-inside: avoid;
    }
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
