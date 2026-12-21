const receiptStyles = `
@page { size: A4; margin: 12mm; }
* { box-sizing: border-box; }
body { margin: 0; color: #172b3d; background: white; font: 14px/1.5 Arial, sans-serif; }
.transaction-receipt { padding: 6mm; border: 1px solid #cbd5e1; }
.receipt-brand, .receipt-identity, .receipt-footer { display: flex; align-items: center; gap: 16px; }
.receipt-brand { justify-content: space-between; flex-wrap: wrap; border-bottom: 3px solid #176b87; padding-bottom: 20px; }
.receipt-identity img { width: 72px; height: 72px; object-fit: contain; }
h1 { font-size: 26px; margin: 3px 0; }
h2, .receipt-caption { color: #476477; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .09em; }
h2 { margin: 0 0 8px; }
p, dl, dd { margin: 0; }
.receipt-reference, .receipt-sections section, .receipt-data, .receipt-notes { border: 1px solid #cbd5e1; padding: 14px; }
.receipt-reference strong { margin-right: 5px; }
.receipt-sections { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 20px 0; }
.receipt-emphasis { font-size: 16px; font-weight: 700; }
.receipt-data dl > div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 4px; border-bottom: 1px solid #e2e8f0; break-inside: avoid; }
dd { text-align: right; font-weight: 600; }
.receipt-amount { color: #126247; }
.receipt-notes { margin-top: 14px; white-space: pre-line; }
.receipt-footer { justify-content: space-between; margin-top: 36px; color: #475569; font-size: 12px; }
.receipt-footer span:last-child { border-top: 1px solid #94a3b8; min-width: 150px; padding-top: 5px; text-align: center; }
.receipt-brand, .receipt-sections, .receipt-footer { break-inside: avoid; }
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
