<script setup>
import { Head } from "@inertiajs/vue3";

const props = defineProps({
    booking: { type: Object, required: true },
    payment: { type: Object, default: null },
    showroom: { type: Object, required: true },
});

const printDoc = () => window.print();
const formatMoney = (v) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: props.showroom.currency || "PKR", maximumFractionDigits: 2 }).format(Number(v || 0));
</script>

<template>
    <div class="mx-auto max-w-2xl bg-white p-8 text-slate-900">
        <Head :title="`Booking Receipt — ${booking.booking_number}`" />
        <div class="mb-6 flex items-start justify-between border-b pb-4">
            <div>
                <img v-if="showroom.logo" :src="showroom.logo" alt="Logo" class="mb-2 h-12 object-contain" />
                <h1 class="text-xl font-bold">{{ showroom.name }}</h1>
                <p class="text-xs text-slate-600">{{ showroom.address }}</p>
                <p class="text-xs text-slate-600">{{ showroom.phone }} | {{ showroom.email }}</p>
            </div>
            <div class="text-right">
                <h2 class="text-lg font-bold uppercase">Booking Token Receipt</h2>
                <p class="text-sm font-semibold">{{ booking.booking_number }}</p>
                <p class="text-xs text-slate-500">Booked: {{ booking.booked_at_display || booking.booked_at }}</p>
                <p class="text-xs text-slate-500">Expires: {{ booking.expires_at_display || booking.expires_at }}</p>
            </div>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 text-sm">
            <div>
                <h3 class="text-xs font-bold uppercase text-slate-500">Customer</h3>
                <p class="font-semibold">{{ booking.party?.name }}</p>
                <p>{{ booking.party?.phone }}</p>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase text-slate-500">Vehicle</h3>
                <p class="font-semibold">{{ booking.vehicle?.title }}</p>
                <p>Reg: {{ booking.vehicle?.registration_number || '-' }}</p>
            </div>
        </div>

        <table class="mb-6 w-full border text-sm">
            <tbody>
                <tr class="border-b"><td class="p-2 font-medium">Token Amount</td><td class="p-2 text-right font-bold">{{ formatMoney(booking.token_amount) }}</td></tr>
                <tr class="border-b"><td class="p-2 font-medium">Token Received</td><td class="p-2 text-right">{{ formatMoney(booking.token_received) }}</td></tr>
                <tr v-if="payment"><td class="p-2 font-medium">Payment # / Method</td><td class="p-2 text-right">{{ payment.payment_number }} ({{ payment.method }})</td></tr>
                <tr><td class="p-2 font-medium">Status</td><td class="p-2 text-right uppercase">{{ booking.status }}</td></tr>
            </tbody>
        </table>

        <p v-if="showroom.invoice_terms" class="mb-8 text-xs text-slate-600">{{ showroom.invoice_terms }}</p>

        <div class="mt-10 flex justify-between text-xs">
            <div class="w-40 border-t pt-1 text-center">Customer Signature</div>
            <div class="w-40 border-t pt-1 text-center">Authorized Signature</div>
        </div>

        <div class="mt-6 text-center print:hidden">
            <button type="button" class="rounded bg-slate-900 px-4 py-2 text-sm text-white" @click="printDoc">Print Receipt</button>
        </div>
    </div>
</template>
