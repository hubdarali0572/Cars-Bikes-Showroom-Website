<script setup>
import { Head } from "@inertiajs/vue3";

const props = defineProps({
    purchase: { type: Object, required: true },
    showroom: { type: Object, required: true },
    printedAt: { type: String, required: true },
});

const printDoc = () => window.print();
const formatMoney = (v) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: props.showroom.currency || "PKR", maximumFractionDigits: 2 }).format(Number(v || 0));
</script>

<template>
    <div class="mx-auto max-w-3xl bg-white p-8 text-slate-900">
        <Head :title="`Purchase Invoice — ${purchase.invoice_number}`" />
        <div class="mb-6 flex items-start justify-between border-b pb-4">
            <div>
                <img v-if="showroom.logo" :src="showroom.logo" alt="Logo" class="mb-2 h-12 object-contain" />
                <h1 class="text-xl font-bold">{{ showroom.name }}</h1>
                <p class="text-xs text-slate-600">{{ showroom.address }}</p>
                <p class="text-xs text-slate-600">{{ showroom.phone }} | {{ showroom.email }}</p>
            </div>
            <div class="text-right">
                <h2 class="text-lg font-bold uppercase">Purchase Invoice</h2>
                <p class="text-sm font-semibold">{{ purchase.invoice_number }}</p>
                <p class="text-xs text-slate-500">Date: {{ purchase.purchased_at_display || purchase.purchased_at }}</p>
                <p class="text-xs text-slate-500">Printed: {{ printedAt }}</p>
            </div>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 text-sm">
            <div>
                <h3 class="text-xs font-bold uppercase text-slate-500">Supplier / Seller</h3>
                <p class="font-semibold">{{ purchase.party?.name }}</p>
                <p>{{ purchase.party?.phone }}</p>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase text-slate-500">Vehicle</h3>
                <p class="font-semibold">{{ purchase.vehicle?.title }}</p>
                <p>Reg: {{ purchase.vehicle?.registration_number || '-' }}</p>
            </div>
        </div>

        <table class="mb-6 w-full border text-sm">
            <tbody>
                <tr class="border-b"><td class="p-2">Purchase Price</td><td class="p-2 text-right">{{ formatMoney(purchase.purchase_price) }}</td></tr>
                <tr class="border-b"><td class="p-2">Additional Charges</td><td class="p-2 text-right">{{ formatMoney(purchase.additional_charges) }}</td></tr>
                <tr class="border-b bg-slate-50 font-bold"><td class="p-2">Total Amount</td><td class="p-2 text-right">{{ formatMoney(purchase.total_amount) }}</td></tr>
                <tr class="border-b"><td class="p-2">Paid Amount</td><td class="p-2 text-right">{{ formatMoney(purchase.paid_amount) }}</td></tr>
                <tr class="font-bold"><td class="p-2">Balance Due</td><td class="p-2 text-right">{{ formatMoney(purchase.due_amount) }}</td></tr>
            </tbody>
        </table>

        <p v-if="showroom.invoice_terms" class="mb-6 border-t border-dashed border-slate-300 pt-3 text-xs text-slate-600 whitespace-pre-line">
            <strong class="block uppercase tracking-wide text-slate-500 mb-1">Terms &amp; Conditions</strong>
            {{ showroom.invoice_terms }}
        </p>

        <div class="mt-10 flex justify-between text-xs">
            <div class="w-40 border-t pt-1 text-center">Seller Signature</div>
            <div class="w-40 border-t pt-1 text-center">Authorized Signature</div>
        </div>

        <div class="mt-6 text-center print:hidden">
            <button type="button" class="rounded bg-slate-900 px-4 py-2 text-sm text-white" @click="printDoc">Print Invoice</button>
        </div>
    </div>
</template>
