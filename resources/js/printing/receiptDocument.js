const receiptStyles = `
* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { margin: 0; padding: 0; background: #fff; }
p, ul { margin: 0; }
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

`;

export async function printReceiptDocument(source, hostDocument = document) {
    if (!source) throw new Error("Receipt content is unavailable.");
    const frame = hostDocument.createElement("iframe");
    frame.title = "Receipt print document";
    frame.style.cssText = "position:fixed;left:-10000px;top:0;width:210mm;height:297mm;border:0";
    hostDocument.body.appendChild(frame);
    const remove = () => frame.remove();
    try {
        const target = frame.contentDocument;
        if (!target || !frame.contentWindow) throw new Error("Print document is unavailable.");
        target.open();
        target.write("<!doctype html><html><head><meta charset=\"utf-8\"><title>Showroom receipt</title></head><body></body></html>");
        target.close();
        const style = target.createElement("style");
        style.textContent = receiptStyles;
        target.head.appendChild(style);
        target.body.appendChild(target.importNode(source, true));
        await Promise.all(Array.from(target.images, (image) => image.decode?.().catch(() => {}) || Promise.resolve()));
        frame.contentWindow.addEventListener("afterprint", remove, { once: true });
        frame.contentWindow.focus();
        frame.contentWindow.print();
    } catch (error) {
        remove();
        throw error;
    }
}

export async function fetchBookingReceipt(url, paymentId = null, fetcher = fetch) {
    const query = paymentId == null ? "" : `?payment=${encodeURIComponent(paymentId)}`;
    const response = await fetcher(url + query, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
    });
    if (!response.ok) throw new Error("Unable to load the booking receipt.");
    const data = await response.json();
    if (!data.booking || !data.showroom || (paymentId != null && Number(data.payment?.id) !== Number(paymentId))) {
        throw new Error("The requested booking receipt is unavailable.");
    }
    return data;
}

export async function printConfirmedBookingReceipt({
    url, bookingId, paymentId = null, renderReceipt, getSource,
    fetcher = fetch, printDocument = printReceiptDocument,
}) {
    const data = await fetchBookingReceipt(url, paymentId, fetcher);
    if (Number(data.booking.id) !== Number(bookingId)) throw new Error("Booking receipt mismatch.");
    await renderReceipt(data);
    await printDocument(getSource());
}
