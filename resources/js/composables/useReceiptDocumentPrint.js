import { nextTick, ref } from "vue";
import { printReceiptDocument } from "@/printing/receiptDocument";

export function useReceiptDocumentPrint() {
    const documentData = ref(null);
    const source = ref(null);
    const printing = ref(false);
    const printError = ref("");

    const printDocument = async (data) => {
        if (printing.value) return;
        printing.value = true;
        printError.value = "";
        try {
            const payload = typeof data === "function" ? await data() : data;
            documentData.value = payload;
            await nextTick();
            await printReceiptDocument(source.value?.querySelector(".transaction-receipt"));
        } catch {
            printError.value = "Unable to load or print the receipt. Please try again.";
        } finally {
            printing.value = false;
        }
    };
    const fetchDocument = async (url) => {
        const response = await fetch(url, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        });
        if (!response.ok) throw new Error("Receipt unavailable.");
        return response.json();
    };
    return { documentData, source, printing, printError, printDocument, fetchDocument };
}

export function paymentReceiptDocument(kind, data, t) {
    const transaction = data[kind];
    const payment = data.payment;
    const purchase = kind === "purchase";
    return {
        showroom: data.showroom,
        receipt: {
            termsType: purchase ? "purchase" : "sale",
            heading: "Payment Receipt",
            invoiceNumber: transaction.invoice_number,
            invoiceDate: purchase ? transaction.purchased_at_display : transaction.sold_at_display,
            partyLabel: purchase ? "Supplier Details" : "Customer Details",
            party: {
                name: purchase ? transaction.supplier : transaction.customer,
                phone: purchase ? transaction.supplier_phone : transaction.customer_phone,
                address: purchase ? transaction.supplier_address : transaction.customer_address,
            },
            vehicle: {
                title: transaction.vehicle,
                brand: transaction.vehicle_brand,
                model: transaction.vehicle_model,
                registration_number: purchase ? transaction.vehicle_registration : transaction.registration_number,
                year: purchase ? transaction.vehicle_year : transaction.vehicle_year,
                color: transaction.vehicle_color,
                chassis_number: transaction.vehicle_chassis_number,
                engine_number: transaction.vehicle_engine_number,
                image_url: transaction.vehicle_image,
            },
            total: transaction.total_amount,
            payment: {
                number: payment.payment_number,
                type: payment.payment_type ? t(`payments.types.${payment.payment_type}`) : "",
                date: payment.paid_at_display || payment.paid_at,
                method: t(`purchases.methods.${payment.method}`),
                reference: payment.reference,
                previousDue: transaction.previous_due,
                amount: payment.amount,
            },
            remaining: purchase ? transaction.remaining_due : transaction.remaining_due_after_payment,
            notes: [payment.notes, payment.reversal_reason].filter(Boolean).join("\n"),
            preparedBy: payment.created_by,
        },
    };
}

export function invoiceReceiptDocument(kind, transaction, showroom, t) {
    const purchase = kind === "purchase";
    const amounts = purchase
        ? [["purchases.purchase_price", transaction.purchase_price], ["purchases.additional_charges", transaction.additional_charges]]
        : [["sales.sale_price", transaction.sale_price], ["sales.discount", transaction.discount]];
    return {
        showroom,
        receipt: {
            termsType: purchase ? "purchase" : "sale",
            heading: purchase ? "Purchase Receipt" : "Sale Receipt",
            invoiceNumber: transaction.invoice_number,
            invoiceDate: purchase
                ? transaction.purchased_at_display || transaction.purchased_at
                : transaction.sold_at_display || transaction.sold_at,
            partyLabel: purchase ? "Supplier Details" : "Customer Details",
            party: transaction.party,
            vehicle: transaction.vehicle,
            invoiceAmounts: amounts.filter(([, value]) => value != null).map(([label, value]) => ({ label: t(label), value })),
            total: transaction.total_amount,
            paid: transaction.paid_amount,
            remaining: transaction.due_amount,
            notes: transaction.notes,
            paymentMethod: transaction.payment_method ? t(`purchases.methods.${transaction.payment_method}`) : "",
        },
    };
}
