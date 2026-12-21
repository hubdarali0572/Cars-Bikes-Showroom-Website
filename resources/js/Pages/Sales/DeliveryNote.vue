<script setup>
import { Head } from "@inertiajs/vue3";

defineProps({
    sale: { type: Object, required: true },
    showroom: { type: Object, required: true },
    printedAt: { type: String, required: true },
});

const printDoc = () => window.print();
</script>

<template>
    <div class="mx-auto max-w-3xl bg-white p-8 text-slate-900">
        <Head :title="`Delivery Note — ${sale.invoice_number}`" />
        <div class="mb-6 flex items-start justify-between border-b pb-4">
            <div>
                <img v-if="showroom.logo" :src="showroom.logo" alt="Logo" class="mb-2 h-12 object-contain" />
                <h1 class="text-xl font-bold">{{ showroom.name }}</h1>
                <p class="text-xs text-slate-600">{{ showroom.address }}</p>
                <p class="text-xs text-slate-600">{{ showroom.phone }}</p>
            </div>
            <div class="text-right">
                <h2 class="text-lg font-bold uppercase">Delivery Note / Gate Pass</h2>
                <p class="text-sm font-semibold">Invoice: {{ sale.invoice_number }}</p>
                <p class="text-xs text-slate-500">Sale Date: {{ sale.sold_at_display || sale.sold_at }}</p>
                <p class="text-xs text-slate-500">Printed: {{ printedAt }}</p>
            </div>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 text-sm">
            <div class="rounded border p-3">
                <h3 class="text-xs font-bold uppercase text-slate-500">Delivered To</h3>
                <p class="font-semibold">{{ sale.party?.name }}</p>
                <p>{{ sale.party?.phone }}</p>
            </div>
            <div class="rounded border p-3">
                <h3 class="text-xs font-bold uppercase text-slate-500">Vehicle Details</h3>
                <p class="font-semibold">{{ sale.vehicle?.title }}</p>
                <p>Reg: {{ sale.vehicle?.registration_number || '-' }}</p>
                <p>Year: {{ sale.vehicle?.year || '-' }}</p>
            </div>
        </div>

        <div class="mb-6 rounded border p-3 text-sm">
            <p class="font-semibold">Handover Checklist</p>
            <div class="mt-2 grid grid-cols-2 gap-2 text-xs">
                <label>[ ] Vehicle Keys Handed Over</label>
                <label>[ ] Registration Book / Smart Card</label>
                <label>[ ] Excise File / Transfer Deed</label>
                <label>[ ] Spare Tyre / Tools / Accessories</label>
            </div>
        </div>

        <p v-if="showroom.invoice_terms" class="mb-8 text-xs text-slate-600">{{ showroom.invoice_terms }}</p>

        <div class="mt-10 flex justify-between text-xs">
            <div class="w-40 border-t pt-1 text-center">Receiver Signature</div>
            <div class="w-40 border-t pt-1 text-center">Gate Security / Staff</div>
            <div class="w-40 border-t pt-1 text-center">Authorized Signature</div>
        </div>

        <div class="mt-6 text-center print:hidden">
            <button type="button" class="rounded bg-slate-900 px-4 py-2 text-sm text-white" @click="printDoc">Print Gate Pass</button>
        </div>
    </div>
</template>
