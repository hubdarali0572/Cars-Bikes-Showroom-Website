<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    showroom: { type: Object, default: () => ({}) },
    receipt: { type: Object, required: true },
});
const page = usePage();
const { t } = useI18n();
const showroom = computed(() => ({ ...(page.props.showroom || {}), ...(props.showroom || {}) }));

const icons = {
    phone: "M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z",
    pin: "M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z",
    mail: "M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75",
    calendar: "M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5",
    clock: "M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z",
    printer: "M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z",
    user: "M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z",
    car: "M4.5 12h15m0 0-2.633-4.266A2 2 0 0 0 15.089 6.75H8.911a2 2 0 0 0-1.778 1.107L4.5 12Zm0 0v3.75m15-3.75v3.75M6.75 15.75h-.008m10.516 0h.008M3 15.75h18v2.25a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1-.75-.75V15.75M6 15.75v2.25a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1-.75-.75V15.75",
    id: "M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z",
    card: "M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z",
    note: "M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z",
    shield: "M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z",
};

const invoiceTerms = computed(() => {
    const type = props.receipt?.termsType;
    if (type === "purchase") return showroom.value.purchase_terms || showroom.value.invoice_terms || "";
    if (type === "sale") return showroom.value.sale_terms || showroom.value.invoice_terms || "";
    if (type === "booking") return showroom.value.booking_terms || showroom.value.invoice_terms || "";
    return props.receipt?.terms || showroom.value.invoice_terms || "";
});
const termsLines = computed(() =>
    String(invoiceTerms.value || "")
        .split(/\r?\n/)
        .map((line) => line.trim().replace(/^\d+[\.\)]\s*/, ""))
        .filter(Boolean),
);
const currency = computed(() => showroom.value.currency || "PKR");
const tagline = computed(() => showroom.value.tagline || "AUTHORIZED DFSK DEALER - SHOWROOM & SALES");

const isNumeric = (value) =>
    value !== null && value !== undefined && value !== "" && /^-?\d+(?:,\d{3})*(?:\.\d+)?$/.test(String(value).trim());

const money = (value) => {
    const number = Number(String(value ?? 0).replace(/,/g, ""));
    return "Rs " + new Intl.NumberFormat("en-PK", {
        maximumFractionDigits: Number.isInteger(number) ? 0 : 2,
    }).format(Number.isFinite(number) ? number : 0);
};

const formattedAmount = (value) => (isNumeric(value) ? money(value) : String(value ?? "-"));

const dateParts = computed(() => {
    const raw = String(props.receipt.invoiceDate || "").trim();
    const match = raw.match(/^(.*?)\s+(\d{1,2}:\d{2}(?::\d{2})?\s*(?:AM|PM)?)$/i);
    if (match) return { date: match[1].replace(/[,|/]\s*$/, "").trim(), time: match[2].trim() };
    return { date: raw, time: "" };
});
const heading = computed(() => props.receipt.heading || ({
    purchase: "Purchase Receipt",
    sale: "Sale Receipt",
    booking: "Booking Receipt",
}[props.receipt.termsType] || "Receipt"));
const documentLabel = computed(() => props.receipt.referenceLabel || "Ref");
const vehicleImage = computed(
    () => props.receipt.vehicle?.image_url || props.receipt.vehicle?.image || props.receipt.vehicleImage || props.receipt.vehicle_image || "",
);

const vehicleBrand = computed(() => {
    const v = props.receipt.vehicle || {};
    if (v.brand) return v.brand;
    return String(v.title || "").trim().split(/\s+/)[0] || "-";
});
const vehicleModel = computed(() => {
    const v = props.receipt.vehicle || {};
    if (v.model) return v.model;
    return String(v.title || "").trim().split(/\s+/).slice(1).join(" ") || "-";
});
const extraVehicleLines = computed(() => {
    const v = props.receipt.vehicle || {};
    const lines = [];
    if (v.color) lines.push({ label: "Color:", value: v.color, icon: "card" });
    if (v.chassis_number) lines.push({ label: "Chassis:", value: v.chassis_number, icon: "id" });
    if (v.engine_number) lines.push({ label: "Engine:", value: v.engine_number, icon: "id" });
    for (const detail of props.receipt.details || []) {
        if (detail.label && detail.value != null && detail.value !== "") {
            lines.push({ label: `${detail.label}:`, value: detail.value, icon: "id" });
        }
    }
    return lines;
});
const partyFields = computed(() => {
    const party = props.receipt.party || {};
    return [
        { label: "Name:", value: party.name, icon: "user" },
        { label: "Phone:", value: party.phone, icon: "phone" },
        { label: "Address:", value: party.address, icon: "pin" },
        { label: "CNIC:", value: party.cnic, icon: "id" },
    ].filter((item) => item.value);
});
const vehicleFields = computed(() => [
    { label: "Brand:", value: vehicleBrand.value, icon: "car" },
    { label: "Model:", value: vehicleModel.value, icon: "car" },
    { label: "Year:", value: props.receipt.vehicle?.year || "-", icon: "calendar" },
    { label: "Reg No:", value: props.receipt.vehicle?.registration_number || "-", icon: "id" },
    ...extraVehicleLines.value,
]);
const tableRows = computed(() => {
    if (Array.isArray(props.receipt.lineItems) && props.receipt.lineItems.length) return props.receipt.lineItems;
    return [{
        description: props.receipt.vehicle?.title || heading.value,
        qty: 1,
        rate: props.receipt.rate != null ? props.receipt.rate : props.receipt.total,
        amount: props.receipt.total,
    }];
});
const amountFromInvoice = (label) => {
    const item = (props.receipt.invoiceAmounts || []).find((row) =>
        String(row.label || "").toLowerCase().includes(label),
    );
    return item ? item.value : null;
};
const paidAmount = computed(() => props.receipt.payment?.amount ?? props.receipt.paid ?? 0);
const summaryRows = computed(() => {
    const r = props.receipt;
    if (Array.isArray(r.summary) && r.summary.length) {
        return r.summary.map((row) => ({ ...row, value: formattedAmount(row.value) }));
    }
    const type = r.termsType;
    const rows = [];
    if (type === "booking") {
        const details = r.details || [];
        const expiry = details.find((item) => /expiry/i.test(item.label || ""));
        const status = details.find((item) => /status/i.test(item.label || ""));
        rows.push({ label: "Booking Date:", value: dateParts.value.date || "-" });
        if (expiry) rows.push({ label: "Expiry Date:", value: expiry.value });
        if (status) rows.push({ label: "Booking Status:", value: status.value });
        rows.push({ label: "Token Amount:", value: formattedAmount(r.total) });
        rows.push({ label: "Token Received:", value: formattedAmount(paidAmount.value), strong: true });
        if (r.remaining != null && Number(r.remaining) > 0) rows.push({ label: "Due Balance:", value: formattedAmount(r.remaining) });
        return rows;
    }
    if (type === "purchase") {
        const price = amountFromInvoice("purchase price") ?? r.subtotal ?? r.total;
        const charges = amountFromInvoice("additional charges") ?? r.withholding_tax ?? 0;
        rows.push({ label: "Purchase Price:", value: formattedAmount(price) });
        rows.push({ label: "Additional Charges:", value: formattedAmount(charges) });
    } else {
        const price = amountFromInvoice("sale price") ?? r.subtotal ?? r.total;
        const discount = amountFromInvoice("discount") ?? r.discountAmount ?? 0;
        rows.push({ label: "Sale Price:", value: formattedAmount(price) });
        rows.push({ label: "Discount:", value: formattedAmount(discount) });
    }
    rows.push({ label: "Total Amount:", value: formattedAmount(r.total), strong: true });
    rows.push({ label: "Paid Amount:", value: formattedAmount(paidAmount.value) });
    if (r.remaining != null) rows.push({ label: "Remaining Balance:", value: formattedAmount(r.remaining), strong: true });
    return rows;
});
const paymentMethod = computed(() => {
    const rawMethod = props.receipt.payment?.method || props.receipt.paymentMethod || "";
    if (!rawMethod) return "";
    const key = `purchases.methods.${String(rawMethod).toLowerCase().replace(/[\s-]+/g, "_")}`;
    const translated = t(key);
    const method = translated === key ? rawMethod : translated;
    const extra = [
        props.receipt.payment?.number ? `#${props.receipt.payment.number}` : "",
        props.receipt.payment?.reference ? `Ref: ${props.receipt.payment.reference}` : "",
    ].filter(Boolean).join(" · ");
    return `Payment Method: ${method}${extra ? ` (${extra})` : ""}`;
});
</script>

<template>
    <section class="transaction-receipt">
        <div class="receipt-top-bar"></div>
        <div class="receipt-body">
            <header class="receipt-brand">
                <div class="receipt-identity">
                    <div class="receipt-logo-box">
                        <img :src="showroom.logo || '/images/technofog.png'" alt="Showroom logo" />
                    </div>
                    <div class="receipt-brand-copy">
                        <h1>{{ showroom.name || "Showroom" }}</h1>
                        <p class="receipt-tagline">{{ tagline }}</p>
                    </div>
                </div>
                <div class="receipt-contact">
                    <p v-if="showroom.phone">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.phone" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span>{{ showroom.phone }}</span>
                    </p>
                    <p v-if="showroom.address">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.pin" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span>{{ showroom.address }}</span>
                    </p>
                    <p v-if="showroom.email">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.mail" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span>{{ showroom.email }}</span>
                    </p>
                </div>
            </header>

            <div class="receipt-title-banner">
                <div class="receipt-title-left">{{ heading }}</div>
                <div class="receipt-title-right">{{ documentLabel }}: {{ receipt.invoiceNumber || "-" }}</div>
            </div>

            <div class="receipt-meta-row">
                <div class="receipt-meta-info">
                    <p>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.calendar" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <strong>{{ receipt.dateLabel || "Date" }}:</strong> {{ dateParts.date || "-" }}
                    </p>
                    <p>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.clock" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <strong>Time:</strong> {{ dateParts.time || "-" }}
                    </p>
                    <p v-if="receipt.printedAt" class="receipt-printed">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.printer" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span>Printed: {{ receipt.printedAt }}</span>
                    </p>
                </div>
                <div class="receipt-vehicle-photo">
                    <img v-if="vehicleImage" :src="vehicleImage" :alt="receipt.vehicle?.title || 'Vehicle'" />
                    <span v-else>Vehicle Image</span>
                </div>
            </div>

            <div class="receipt-sections">
                <section class="receipt-card">
                    <h3>{{ receipt.partyLabel || "Supplier Details" }}</h3>
                    <div class="receipt-card-body">
                        <p v-for="(field, index) in partyFields" :key="index" class="receipt-info-line">
                            <span class="receipt-info-label">
                                <svg v-if="icons[field.icon]" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons[field.icon]" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                <strong>{{ field.label }}</strong>
                            </span>
                            <span class="receipt-info-value">{{ field.value }}</span>
                        </p>
                        <p v-if="!partyFields.length" class="receipt-info-line">-</p>
                    </div>
                </section>
                <section class="receipt-card">
                    <h3>Vehicle Details</h3>
                    <div class="receipt-card-body">
                        <p v-for="(field, index) in vehicleFields" :key="index" class="receipt-info-line">
                            <span class="receipt-info-label">
                                <svg v-if="icons[field.icon]" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons[field.icon]" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                <strong>{{ field.label }}</strong>
                            </span>
                            <span class="receipt-info-value">{{ field.value }}</span>
                        </p>
                    </div>
                </section>
            </div>

            <section class="receipt-financial">
                <table class="receipt-table">
                    <thead>
                        <tr>
                            <th class="receipt-col-description">Description</th>
                            <th class="receipt-col-qty">Qty</th>
                            <th class="receipt-col-rate">Rate ({{ currency }})</th>
                            <th class="receipt-col-amount">Amount ({{ currency }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in tableRows" :key="index">
                            <td>{{ item.description }}</td>
                            <td class="text-center">{{ item.qty ?? 1 }}</td>
                            <td class="text-end tabular-nums">{{ formattedAmount(item.rate ?? item.amount) }}</td>
                            <td class="text-end tabular-nums">{{ formattedAmount(item.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="receipt-summary">
                    <div
                        v-for="(row, index) in summaryRows"
                        :key="index"
                        class="receipt-summary-row"
                        :class="{ 'is-strong': row.strong }"
                    >
                        <span>{{ row.label }}</span>
                        <strong>{{ row.value }}</strong>
                    </div>
                </div>
            </section>

            <p v-if="paymentMethod" class="receipt-payment-method">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.card" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <span>{{ paymentMethod }}</span>
            </p>

            <section v-if="termsLines.length" class="receipt-terms">
                <h3>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.shield" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Terms &amp; Conditions
                </h3>
                <ul class="receipt-terms-list">
                    <li v-for="(line, index) in termsLines" :key="index">{{ line }}</li>
                </ul>
            </section>

            <section v-if="receipt.notes" class="receipt-notes">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path :d="icons.note" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <p><strong>{{ receipt.noteLabel || "Notes" }}:</strong> {{ receipt.notes }}</p>
            </section>

            <section v-if="receipt.checklist?.length" class="receipt-checklist">
                <strong>Handover Checklist:</strong>
                <span v-for="(item, index) in receipt.checklist" :key="index" class="receipt-checklist-item">[ ] {{ item }}</span>
            </section>

            <div class="receipt-signature">
                <div class="receipt-signature-rule"></div>
                <div class="receipt-signature-labels">
                    <span>Prepared By</span>
                    <span>Authorized Signature</span>
                </div>
            </div>
        </div>
        <footer class="receipt-footer">
            <span class="receipt-footer-accent"></span>
            <span class="receipt-footer-copy">Thank You for Your Business!</span>
            <span class="receipt-footer-accent"></span>
        </footer>
    </section>
</template>

<style scoped>
/* Exact A4 single-page geometry mapped from the reference:
   horizontal scale 210mm / 414px, vertical scale 297mm / 686px. */
.transaction-receipt {
    box-sizing: border-box;
    width: 210mm;
    height: 296.6mm;
    margin: 0 auto;
    background: #ffffff;
    color: #111827;
    border: 1px solid #d6dadd;
    font: 12px/1.35 "Inter", "Segoe UI", Arial, sans-serif;
    box-shadow: 0 6px 24px rgba(15, 28, 45, 0.08);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.receipt-top-bar { height: 5.2mm; flex: 0 0 5.2mm; background: #0f1c2d; }
.receipt-body {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    padding: 5.7mm 8.6mm 3.4mm;
}
.receipt-brand {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    height: 19.5mm;
    flex: 0 0 19.5mm;
}
.receipt-identity { display: flex; align-items: center; gap: 3mm; min-width: 0; }
.receipt-logo-box {
    width: 16mm;
    height: 18mm;
    background: #0f1c2d;
    border-radius: 2px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    padding: 2mm;
}
.receipt-logo-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
.receipt-brand-copy { min-width: 0; }
.receipt-identity h1 {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    letter-spacing: 0.01em;
    text-transform: uppercase;
    color: #0f1c2d;
    line-height: 1.2;
}
.receipt-tagline {
    margin: 1px 0 0;
    font-size: 8.5px;
    font-weight: 600;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #334155;
}
.receipt-contact { text-align: right; font-size: 10px; color: #334155; flex-shrink: 0; }
.receipt-contact p { margin: 0 0 1.5px; display: flex; align-items: center; justify-content: flex-end; gap: 1.5mm; }
.receipt-contact svg { width: 11px; height: 11px; flex: 0 0 11px; color: #cf1918; stroke-width: 1.9; }
.receipt-title-banner {
    display: flex;
    align-items: stretch;
    height: 14.7mm;
    flex: 0 0 14.7mm;
    margin: 7.3mm -8.6mm 0;
    border-radius: 2px;
    overflow: hidden;
}
.receipt-title-left {
    flex: 0 0 53.4%;
    background: #0f1c2d;
    color: #ffffff;
    font-size: 17px;
    font-weight: 800;
    display: flex;
    align-items: center;
    padding: 0 8.6mm;
    letter-spacing: 0.01em;
}
.receipt-title-right {
    flex: 1;
    background: #cf1918;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 0 6.6mm;
    letter-spacing: 0.01em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.receipt-meta-row {
    display: flex;
    align-items: stretch;
    justify-content: space-between;
    gap: 6mm;
    margin: 3.5mm 0 3mm;
    height: 33.3mm;
    flex: 0 0 33.3mm;
}
.receipt-meta-info { display: flex; flex-direction: column; justify-content: center; gap: 2.5mm; font-size: 12px; color: #1e293b; }
.receipt-meta-info p { margin: 0; display: flex; align-items: center; gap: 2mm; }
.receipt-meta-info strong { color: #0f1c2d; font-weight: 700; }
.receipt-meta-info svg { width: 13px; height: 13px; flex: 0 0 13px; color: #cf1918; stroke-width: 1.9; }
.receipt-printed { font-size: 10px; color: #64748b; }
.receipt-vehicle-photo {
    width: 50mm;
    height: 33.3mm;
    flex-shrink: 0;
    border: 1px solid #cbd5e1;
    border-radius: 2px;
    background: #f8fafc;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}
.receipt-vehicle-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
.receipt-vehicle-photo span { font-size: 10px; letter-spacing: 0.08em; text-transform: uppercase; color: #64748b; }
.receipt-sections {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6.6mm;
    height: 53mm;
    flex: 0 0 53mm;
}
.receipt-card { border: 1px solid #d6dadd; border-radius: 2px; overflow: hidden; break-inside: avoid; display: flex; flex-direction: column; }
.receipt-card h3 {
    margin: 0;
    background: #cf1918;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 2.8mm 4mm;
    line-height: 1.2;
}
.receipt-card-body { flex: 1; padding: 2.2mm 4mm; background: #fbfcfd; }
.receipt-info-line {
    margin: 0 0 1mm;
    font-size: 11.5px;
    color: #1e293b;
    display: flex;
    align-items: flex-start;
    gap: 1.5mm;
    word-break: break-word;
}
.receipt-info-label {
    flex: 0 0 22mm;
    display: inline-flex;
    align-items: center;
    gap: 1mm;
    color: #0f1c2d;
}
.receipt-info-label svg { width: 10px; height: 10px; flex: 0 0 10px; color: #0284c7; stroke-width: 2; }
.receipt-info-label strong { font-weight: 700; }
.receipt-info-value { flex: 1; min-width: 0; }
.receipt-financial { border: 1px solid #d6dadd; border-radius: 2px; overflow: hidden; break-inside: avoid; margin-top: 4.5mm; }
.receipt-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 11.5px; }
.receipt-table th {
    background: #e8ecef;
    color: #0f1c2d;
    font-size: 10.5px;
    font-weight: 700;
    text-align: left;
    padding: 2.4mm 4mm;
    border-bottom: 1px solid #d6dadd;
}
.receipt-table td { padding: 3mm 4mm; border-bottom: 1px solid #e5e9ee; color: #1e293b; }
.receipt-col-description { width: 45%; }
.receipt-col-qty { width: 8%; }
.receipt-col-rate { width: 23%; }
.receipt-col-amount { width: 24%; }
.text-center { text-align: center; }
.text-end { text-align: right; }
.tabular-nums { font-variant-numeric: tabular-nums; }
.receipt-summary {
    width: 53.5%;
    margin-left: auto;
    background: #f4f5f7;
    padding: 2mm 4mm;
}
.receipt-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 6px;
    padding: 1.4mm 0;
    font-size: 11.5px;
    line-height: 1.3;
    color: #1e293b;
}
.receipt-summary-row span { flex: 0 0 48%; }
.receipt-summary-row strong { flex: 1; font-weight: 700; color: #0f1c2d; font-variant-numeric: tabular-nums; text-align: right; }
.receipt-summary-row.is-strong, .receipt-summary-row.is-strong strong { font-weight: 800; }
.receipt-payment-method {
    margin: 4.5mm 0 0;
    padding: 3mm 4mm;
    height: 11.3mm;
    display: flex;
    align-items: center;
    gap: 2.5mm;
    border-top: 1px solid #d6dadd;
    border-bottom: 1px solid #d6dadd;
    background: #fafbfc;
    font-size: 11.5px;
    font-weight: 600;
    color: #0f1c2d;
}
.receipt-payment-method svg { width: 13px; height: 13px; flex: 0 0 13px; color: #cf1918; stroke-width: 1.9; }
.receipt-terms { margin-top: 4.5mm; break-inside: avoid; }
.receipt-terms h3 {
    display: inline-flex;
    align-items: center;
    gap: 1.8mm;
    margin: 0 0 1.8mm;
    background: #cf1918;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 700;
    padding: 2mm 4mm;
    border-radius: 2px;
}
.receipt-terms h3 svg { width: 11px; height: 11px; stroke-width: 2; }
.receipt-terms-list { margin: 0; padding-left: 5.5mm; color: #1e293b; font-size: 11.5px; line-height: 1.4; list-style: disc; }
.receipt-terms-list li { margin: 0 0 0.8mm; padding-left: 0.5mm; }
.receipt-notes, .receipt-checklist {
    margin-top: 2mm;
    font-size: 11px;
    color: #334155;
    display: flex;
    align-items: flex-start;
    gap: 2mm;
}
.receipt-notes svg { width: 12px; height: 12px; flex: 0 0 12px; color: #0284c7; stroke-width: 1.9; margin-top: 0.5mm; }
.receipt-notes p { margin: 0; }
.receipt-notes strong, .receipt-checklist strong { color: #0f1c2d; }
.receipt-checklist-item { margin-left: 3mm; white-space: nowrap; }
.receipt-signature { margin-top: auto; break-inside: avoid; }
.receipt-signature-rule { border-top: 1px solid #cbd5e1; }
.receipt-signature-labels {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    padding-top: 1.5mm;
    font-size: 11.5px;
    font-weight: 600;
    color: #0f1c2d;
}
.receipt-footer {
    display: flex;
    align-items: stretch;
    height: 13.4mm;
    flex: 0 0 13.4mm;
    background: #0f1c2d;
    color: #ffffff;
}
.receipt-footer-accent { flex: 0 0 24.8mm; background: #cf1715; }
.receipt-footer-copy {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.01em;
}
@media print {
    .transaction-receipt { width: 210mm; height: 296.6mm; border: none; box-shadow: none; }
}
</style>

<style>
@page { size: A4; margin: 0; }
.inline-transaction-receipt { display: none; }
@media print {
    body .transaction-receipt.transaction-receipt,
    body .transaction-receipt.transaction-receipt * { visibility: visible !important; }
    body.printing-transaction > :not(.inline-transaction-receipt) { display: none !important; }
    body.printing-transaction .inline-transaction-receipt {
        display: block !important;
        position: absolute;
        top: 0;
        left: 0;
        width: 210mm;
    }
}
</style>
