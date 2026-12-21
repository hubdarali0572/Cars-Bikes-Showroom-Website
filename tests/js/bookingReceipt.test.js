import test from "node:test";
import assert from "node:assert/strict";
import { fetchBookingReceipt, printReceiptDocument, printConfirmedBookingReceipt } from "../../resources/js/printing/receiptDocument.js";

function createPrintDocument() {
    const events = {};
    const printed = [];
    const body = { children: [], appendChild(node) { this.children.push(node); } };
    const target = {
        head: { appendChild() {} },
        body,
        images: [{ decode: async () => {} }],
        open() {},
        write() {},
        close() {},
        createElement: () => ({}),
        importNode: (node) => ({ ...node }),
    };
    const frame = {
        style: {},
        contentDocument: target,
        contentWindow: {
            addEventListener(name, handler) { events[name] = handler; },
            focus() {},
            print() { printed.push(body.children[0]); },
        },
        remove() { this.removed = true; },
    };
    return {
        host: { body: { appendChild() {} }, createElement: () => frame },
        frame, printed, events,
    };
}

for (const paymentId of [null, 42]) {
    test(`prints the ${paymentId === null ? "booking" : "selected payment"} receipt`, async () => {
        const requests = [];
        const data = { booking: { id: 7 }, showroom: { name: "Showroom" }, payment: paymentId ? { id: paymentId } : null };
        const document = createPrintDocument();
        let rendered;
        await printConfirmedBookingReceipt({
            url: "/bookings/7/receipt", bookingId: 7, paymentId,
            fetcher: async (url) => {
                requests.push(url);
                return { ok: true, json: async () => data };
            },
            renderReceipt: async (receipt) => { rendered = receipt; },
            getSource: () => ({ bookingId: rendered.booking.id, paymentId: rendered.payment?.id ?? null }),
            printDocument: (source) => printReceiptDocument(source, document.host),
        });
        assert.deepEqual(requests, [paymentId ? "/bookings/7/receipt?payment=42" : "/bookings/7/receipt"]);
        assert.deepEqual(document.printed, [{ bookingId: 7, paymentId }]);
        document.events.afterprint();
        assert.equal(document.frame.removed, true);
    });
}

test("rejects a mismatched payment response", async () => {
    await assert.rejects(fetchBookingReceipt("/bookings/7/receipt", 42, async () => ({
        ok: true, json: async () => ({ booking: { id: 7 }, showroom: {}, payment: { id: 43 } }),
    })));
});
