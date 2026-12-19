<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    purchase: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    defaultPaidAt: { type: String, required: true },
});

const { can } = usePermissions();
const { t } = useI18n();
const form = useForm({
    amount: "",
    method: "cash",
    paid_at: props.defaultPaidAt,
    reference: "",
    notes: "",
});
const canRecordPayment = computed(
    () => can("create purchase") && Number(props.purchase.due_amount) > 0,
);
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));
const printPage = () => window.print();

const submitPayment = () => {
    form.post(route("purchases.payments.store", props.purchase.id), {
        preserveScroll: true,
        onSuccess: () => form.reset("amount", "reference", "notes"),
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="purchase.invoice_number" />
        <FlashMessage />

        <div class="print:hidden mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="theme-page-title">{{ t("purchases.invoice") }} {{ purchase.invoice_number }}</h1>
                <p class="theme-page-subtitle">{{ t("purchases.details_subtitle") }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('purchases.index')" class="theme-btn-secondary">{{ t("common.back") }}</Link>
                <button type="button" class="theme-btn-primary" @click="printPage">{{ t("purchases.print_invoice") }}</button>
            </div>
        </div>

        <section class="purchase-invoice-print-area theme-table-card p-5 print:border-0 print:shadow-none">
            <div class="mb-5 flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4 dark:border-slate-700 print:border-slate-400">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ t("purchases.invoice") }}</p>
                    <h2 class="mt-1 text-xl font-bold">{{ purchase.invoice_number }}</h2>
                </div>
                <div class="text-sm">
                    <p><strong>{{ t("purchases.date") }}:</strong> {{ purchase.purchased_at }}</p>
                    <p class="mt-1"><strong>{{ t("purchases.supplier") }}:</strong> {{ purchase.party?.name }} · {{ purchase.party?.phone }}</p>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="theme-form-label">{{ t("purchases.vehicle") }}</p>
                    <p class="mt-1 font-semibold">{{ purchase.vehicle?.title }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        {{ [purchase.vehicle?.category, purchase.vehicle?.brand, purchase.vehicle?.model, purchase.vehicle?.year, purchase.vehicle?.registration_number].filter(Boolean).join(" · ") }}
                    </p>
                </div>
                <div class="space-y-2 text-sm sm:text-end">
                    <p><span>{{ t("purchases.purchase_price") }}:</span> <strong>{{ formatMoney(purchase.purchase_price) }}</strong></p>
                    <p><span>{{ t("purchases.additional_charges") }}:</span> <strong>{{ formatMoney(purchase.additional_charges) }}</strong></p>
                    <p><span>{{ t("purchases.total") }}:</span> <strong>{{ formatMoney(purchase.total_amount) }}</strong></p>
                    <p><span>{{ t("purchases.paid") }}:</span> <strong>{{ formatMoney(purchase.paid_amount) }}</strong></p>
                    <p><span>{{ t("purchases.due") }}:</span> <strong>{{ formatMoney(purchase.due_amount) }}</strong></p>
                </div>
            </div>

            <div v-if="purchase.notes" class="mt-5 border-t border-slate-200 pt-4 dark:border-slate-700 print:border-slate-400">
                <p class="theme-form-label">{{ t("purchases.notes") }}</p>
                <p class="mt-1 whitespace-pre-line text-sm">{{ purchase.notes }}</p>
            </div>

            <div v-if="purchase.has_attachment" class="print:hidden mt-4">
                <a :href="route('purchases.attachment', purchase.id)" class="theme-btn-secondary">
                    {{ t("purchases.download_attachment") }}
                </a>
            </div>
        </section>

        <section class="theme-table-card mt-4 print:hidden">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("purchases.payment_history") }}</h2>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("purchases.payment_number") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.type") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.payment_method") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.payment_reference") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("purchases.amount") }}</th>
                            <th class="theme-table-header-cell">{{ t("purchases.receipt") }}</th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="payment in purchase.payments" :key="payment.id" class="theme-table-row">
                            <td class="theme-table-cell">
                                {{ payment.payment_number }}
                                <p v-if="payment.reverses_payment_number" class="mt-1 text-xs text-amber-700">{{ t("payments.reverses_payment") }} {{ payment.reverses_payment_number }}</p>
                                <p v-if="payment.reversal_reason" class="mt-1 text-xs text-slate-500">{{ payment.reversal_reason }}</p>
                            </td>
                            <td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at }}</td>
                            <td class="theme-table-cell">{{ t(`payments.types.${payment.payment_type}`) }}</td>
                            <td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td>
                            <td class="theme-table-cell">{{ payment.reference || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.amount) }}</td>
                            <td class="theme-table-cell">
                                <Link :href="route('payments.receipt', payment.id)" class="theme-table-action-btn hover:text-sky-600">
                                    {{ t("purchases.print_receipt") }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="purchase.payments.length === 0">
                            <td colspan="7" class="theme-table-empty">{{ t("purchases.no_payments") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="canRecordPayment" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("purchases.record_payment") }}</h2>
            </div>
            <form class="theme-form-body grid gap-3 sm:grid-cols-2" @submit.prevent="submitPayment">
                <div>
                    <label for="purchase-payment-amount" class="theme-form-label">{{ t("purchases.amount") }}</label>
                    <input id="purchase-payment-amount" v-model="form.amount" type="number" min="0.01" step="0.01" :max="purchase.due_amount" class="theme-form-input w-full" required />
                    <InputError :message="form.errors.amount" class="mt-1" />
                </div>
                <div>
                    <label for="purchase-payment-method" class="theme-form-label">{{ t("purchases.payment_method") }}</label>
                    <select id="purchase-payment-method" v-model="form.method" class="theme-form-input w-full" required>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                    </select>
                    <InputError :message="form.errors.method" class="mt-1" />
                </div>
                <div>
                    <label for="purchase-payment-date" class="theme-form-label">{{ t("purchases.date") }}</label>
                    <input id="purchase-payment-date" v-model="form.paid_at" type="datetime-local" class="theme-form-input w-full" required />
                    <InputError :message="form.errors.paid_at" class="mt-1" />
                </div>
                <div>
                    <label for="purchase-payment-reference" class="theme-form-label">{{ t("purchases.payment_reference") }}</label>
                    <input id="purchase-payment-reference" v-model="form.reference" class="theme-form-input w-full" maxlength="255" />
                    <InputError :message="form.errors.reference" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="purchase-payment-notes" class="theme-form-label">{{ t("purchases.notes") }}</label>
                    <textarea id="purchase-payment-notes" v-model="form.notes" rows="2" class="theme-form-input w-full" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="theme-btn-primary" :disabled="form.processing">{{ t("purchases.save_payment") }}</button>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>

<style>
@media print {
    body * {
        visibility: hidden !important;
    }

    .purchase-invoice-print-area,
    .purchase-invoice-print-area * {
        visibility: visible !important;
    }

    .purchase-invoice-print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0 !important;
    }
}
</style>
