<script setup>
import { Head } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

defineProps({
    payment: { type: Object, required: true },
    sale: { type: Object, required: true },
});

const { t } = useI18n();
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));
const printPage = () => window.print();
</script>

<template>
    <main class="mx-auto max-w-2xl p-6 text-slate-900">
        <Head :title="`${t('sales.receipt')} ${payment.payment_number}`" />
        <div class="mb-5 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">
                {{ t("sales.print_receipt") }}
            </button>
        </div>
        <section class="rounded-lg border border-slate-300 p-6">
            <h1 class="text-center text-2xl font-bold">{{ t("sales.receipt") }}</h1>
            <p class="mt-1 text-center text-sm">{{ payment.payment_number }}</p>
            <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
                <dt>{{ t("sales.date") }}</dt><dd class="text-end">{{ payment.paid_at }}</dd>
                <dt>{{ t("sales.customer") }}</dt><dd class="text-end">{{ sale.customer || "-" }}</dd>
                <dt>{{ t("sales.invoice") }}</dt><dd class="text-end">{{ sale.invoice_number }}</dd>
                <dt>{{ t("sales.vehicle") }}</dt><dd class="text-end">{{ sale.vehicle || "-" }}</dd>
                <dt>{{ t("sales.status") }}</dt>
                <dd class="text-end">{{ t(`sales.${payment.direction === "in" ? "direction_in" : "direction_out"}`) }}</dd>
                <dt>{{ t("sales.payment_method") }}</dt><dd class="text-end">{{ t(`purchases.methods.${payment.method}`) }}</dd>
                <dt>{{ t("sales.payment_reference") }}</dt><dd class="text-end">{{ payment.reference || "-" }}</dd>
                <dt class="border-t border-slate-300 pt-3 font-semibold">{{ t("sales.amount") }}</dt>
                <dd class="border-t border-slate-300 pt-3 text-end font-semibold">{{ formatMoney(payment.amount) }}</dd>
            </dl>
            <p v-if="payment.notes" class="mt-5 whitespace-pre-line border-t border-slate-300 pt-3 text-sm">{{ payment.notes }}</p>
            <p class="mt-8 border-t border-slate-300 pt-3 text-xs text-slate-500">{{ t("sales.receipt_footer") }}</p>
        </section>
    </main>
</template>

<style>
@media print {
    body {
        background: #fff !important;
    }
}
</style>
