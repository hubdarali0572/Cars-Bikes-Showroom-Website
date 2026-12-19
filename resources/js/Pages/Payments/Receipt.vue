<script setup>
import { Head } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

defineProps({
    payment: { type: Object, required: true },
    transaction: { type: Object, required: true },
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
        <Head :title="`${t('payments.receipt_title')} ${payment.payment_number}`" />
        <div class="mb-5 flex justify-end print:hidden">
            <button type="button" class="theme-btn-primary" @click="printPage">{{ t("purchases.print_receipt") }}</button>
        </div>
        <section class="rounded-lg border border-slate-300 p-6">
            <h1 class="text-center text-2xl font-bold">{{ t("payments.receipt_title") }}</h1>
            <p class="mt-1 text-center text-sm">{{ payment.payment_number }}</p>
            <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
                <dt>{{ t("payments.date") }}</dt><dd class="text-end">{{ payment.paid_at }}</dd>
                <dt>{{ t("payments.direction_label") }}</dt><dd class="text-end">{{ t(`payments.${payment.direction}`) }}</dd>
                <dt>{{ t("payments.type") }}</dt><dd class="text-end">{{ t(`payments.types.${payment.type}`) }}</dd>
                <dt>{{ t("payments.transaction") }}</dt><dd class="text-end">{{ transaction.number || "-" }}</dd>
                <dt>{{ t("payments.party") }}</dt><dd class="text-end">{{ transaction.party || "-" }}</dd>
                <dt>{{ t("payments.vehicle") }}</dt><dd class="text-end">{{ transaction.vehicle || "-" }}</dd>
                <dt>{{ t("payments.method") }}</dt><dd class="text-end">{{ t(`purchases.methods.${payment.method}`) }}</dd>
                <dt>{{ t("payments.reference") }}</dt><dd class="text-end">{{ payment.reference || "-" }}</dd>
                <template v-if="payment.reverses_payment_number">
                    <dt>{{ t("payments.reverses_payment") }}</dt><dd class="text-end">{{ payment.reverses_payment_number }}</dd>
                </template>
                <dt class="border-t border-slate-300 pt-3 font-semibold">{{ t("payments.amount") }}</dt>
                <dd class="border-t border-slate-300 pt-3 text-end font-semibold">{{ formatMoney(payment.amount) }}</dd>
            </dl>
            <p v-if="payment.reversal_reason" class="mt-5 whitespace-pre-line border-t border-slate-300 pt-3 text-sm">
                <strong>{{ t("payments.reversal_reason") }}:</strong> {{ payment.reversal_reason }}
            </p>
            <p v-if="payment.notes" class="mt-5 whitespace-pre-line border-t border-slate-300 pt-3 text-sm">{{ payment.notes }}</p>
            <p class="mt-8 border-t border-slate-300 pt-3 text-xs text-slate-500">
                {{ t("payments.created_by") }}: {{ payment.created_by || "-" }}
            </p>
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
