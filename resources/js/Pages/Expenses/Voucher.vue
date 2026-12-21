<script setup>
import { Head } from "@inertiajs/vue3";

const props = defineProps({
    expense: { type: Object, required: true },
    showroom: { type: Object, required: true },
    printedAt: { type: String, required: true },
});

const printDoc = () => window.print();
const formatMoney = (v) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: props.showroom.currency || "PKR", maximumFractionDigits: 2 }).format(Number(v || 0));
</script>

<template>
    <div class="mx-auto max-w-2xl bg-white p-8 text-slate-900">
        <Head :title="`Expense Voucher — ${expense.expense_number}`" />
        <div class="mb-6 flex items-start justify-between border-b pb-4">
            <div>
                <img v-if="showroom.logo" :src="showroom.logo" alt="Logo" class="mb-2 h-12 object-contain" />
                <h1 class="text-xl font-bold">{{ showroom.name }}</h1>
                <p class="text-xs text-slate-600">{{ showroom.address }}</p>
            </div>
            <div class="text-right">
                <h2 class="text-lg font-bold uppercase">Expense Voucher</h2>
                <p class="text-sm font-semibold">{{ expense.expense_number }}</p>
                <p class="text-xs text-slate-500">Date: {{ expense.expense_at }}</p>
                <p class="text-xs text-slate-500">Printed: {{ printedAt }}</p>
            </div>
        </div>

        <table class="mb-6 w-full border text-sm">
            <tbody>
                <tr class="border-b"><td class="p-2 font-medium">Category</td><td class="p-2 text-right">{{ expense.category?.name }} ({{ expense.category?.type }})</td></tr>
                <tr v-if="expense.vehicle" class="border-b"><td class="p-2 font-medium">Vehicle</td><td class="p-2 text-right">{{ expense.vehicle.title }}</td></tr>
                <tr class="border-b"><td class="p-2 font-medium">Description</td><td class="p-2 text-right">{{ expense.description || '-' }}</td></tr>
                <tr class="border-b bg-slate-50 font-bold"><td class="p-2">Total Amount</td><td class="p-2 text-right">{{ formatMoney(expense.amount) }}</td></tr>
                <tr class="border-b"><td class="p-2">Paid</td><td class="p-2 text-right">{{ formatMoney(expense.paid_amount) }}</td></tr>
                <tr class="font-bold"><td class="p-2">Due</td><td class="p-2 text-right">{{ formatMoney(expense.due_amount) }}</td></tr>
            </tbody>
        </table>

        <p v-if="showroom.invoice_terms" class="mb-6 border-t border-dashed border-slate-300 pt-3 text-xs text-slate-600 whitespace-pre-line">
            <strong class="block uppercase tracking-wide text-slate-500 mb-1">Terms &amp; Conditions</strong>
            {{ showroom.invoice_terms }}
        </p>

        <div class="mt-10 flex justify-between text-xs">
            <div class="w-40 border-t pt-1 text-center">Paid To / Receiver</div>
            <div class="w-40 border-t pt-1 text-center">Approved By</div>
        </div>

        <div class="mt-6 text-center print:hidden">
            <button type="button" class="rounded bg-slate-900 px-4 py-2 text-sm text-white" @click="printDoc">Print Voucher</button>
        </div>
    </div>
</template>
