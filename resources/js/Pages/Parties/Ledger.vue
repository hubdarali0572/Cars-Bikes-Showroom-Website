<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({
    party: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    totals: { type: Object, required: true },
    filters: { type: Object, default: () => ({ from: "", to: "" }) },
    showroom: { type: Object, required: true },
    printedAt: { type: String, required: true },
});

const from = ref(props.filters.from || "");
const to = ref(props.filters.to || "");

const applyFilter = () => {
    router.get(route("parties.ledger", props.party.id), { from: from.value, to: to.value }, { preserveState: true });
};

const printPage = () => window.print();

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: props.showroom.currency || "PKR", maximumFractionDigits: 2 }).format(Number(value || 0));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Ledger — ${party.name}`" />

        <div class="print:hidden">
            <PageHeader :title="`Ledger Statement: ${party.name}`" :subtitle="party.phone">
                <div class="flex gap-2">
                    <button type="button" class="theme-btn-primary !h-8 !px-3 !text-xs" @click="printPage">Print Ledger</button>
                    <Link :href="route('parties.show', party.id)" class="theme-btn-secondary !h-8 !px-3 !text-xs">Back</Link>
                </div>
            </PageHeader>
            <div class="mb-4 flex flex-wrap gap-2">
                <input v-model="from" type="date" class="theme-form-input" />
                <input v-model="to" type="date" class="theme-form-input" />
                <button type="button" class="theme-btn-secondary" @click="applyFilter">Filter</button>
            </div>
        </div>

        <section class="rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-900">
            <div class="mb-4 flex items-start justify-between border-b pb-4">
                <div>
                    <img v-if="showroom.logo" :src="showroom.logo" alt="Logo" class="mb-2 h-10 object-contain" />
                    <h2 class="text-xl font-bold">{{ showroom.name }}</h2>
                    <p class="text-xs text-slate-500">{{ showroom.address }} | {{ showroom.phone }}</p>
                </div>
                <div class="text-right text-sm">
                    <h3 class="font-bold">Party Account Statement</h3>
                    <p>{{ party.name }} ({{ party.phone }})</p>
                    <p v-if="party.cnic">CNIC: {{ party.cnic }}</p>
                    <p class="text-xs text-slate-500">Printed: {{ printedAt }}</p>
                </div>
            </div>

            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b bg-slate-50 text-left text-xs uppercase dark:bg-slate-800">
                        <th class="p-2">Date</th>
                        <th class="p-2">Reference</th>
                        <th class="p-2">Description</th>
                        <th class="p-2 text-right">Debit</th>
                        <th class="p-2 text-right">Credit</th>
                        <th class="p-2 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, i) in rows" :key="i" class="border-b">
                        <td class="p-2">{{ row.date_display }}</td>
                        <td class="p-2 font-medium">{{ row.reference }}</td>
                        <td class="p-2">{{ row.description }}</td>
                        <td class="p-2 text-right">{{ Number(row.debit) > 0 ? formatMoney(row.debit) : '-' }}</td>
                        <td class="p-2 text-right">{{ Number(row.credit) > 0 ? formatMoney(row.credit) : '-' }}</td>
                        <td class="p-2 text-right font-semibold">{{ formatMoney(row.balance) }}</td>
                    </tr>
                    <tr v-if="!rows.length"><td colspan="6" class="p-6 text-center text-slate-500">No transactions in selected period.</td></tr>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 font-bold dark:bg-slate-800">
                        <td colspan="3" class="p-2 text-right">Totals ({{ totals.label.toUpperCase() }})</td>
                        <td class="p-2 text-right">{{ formatMoney(totals.debit) }}</td>
                        <td class="p-2 text-right">{{ formatMoney(totals.credit) }}</td>
                        <td class="p-2 text-right">{{ formatMoney(totals.net_balance) }}</td>
                    </tr>
                </tfoot>
            </table>
            <p v-if="showroom.invoice_terms" class="mt-6 border-t border-dashed border-slate-300 pt-3 text-xs text-slate-600 whitespace-pre-line">
                <strong class="block uppercase tracking-wide text-slate-500 mb-1">Terms &amp; Conditions</strong>
                {{ showroom.invoice_terms }}
            </p>
        </section>
    </AuthenticatedLayout>
</template>
