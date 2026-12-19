<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    sale: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    defaultPaidAt: { type: String, required: true },
    canCancel: { type: Boolean, default: false },
    canRecordPayment: { type: Boolean, default: false },
});

const { t } = useI18n();
const paymentForm = useForm({
    amount: "",
    method: "cash",
    paid_at: props.defaultPaidAt,
    reference: "",
    notes: "",
});
const cancelForm = useForm({
    reason: "",
    refund_method: "cash",
    refund_reference: "",
});

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const printPage = () => window.print();
const submitPayment = () => {
    paymentForm.post(route("sales.payments.store", props.sale.id), {
        preserveScroll: true,
        onSuccess: () => paymentForm.reset("amount", "reference", "notes"),
    });
};
const cancelSale = () => {
    if (window.confirm(t("sales.cancel_warning"))) {
        cancelForm.post(route("sales.cancel", props.sale.id), { preserveScroll: true });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="sale.invoice_number" />
        <FlashMessage />

        <div class="print:hidden mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="theme-page-title">{{ t("sales.invoice") }} {{ sale.invoice_number }}</h1>
                <p class="theme-page-subtitle">{{ t("sales.subtitle") }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('sales.index')" class="theme-btn-secondary">{{ t("common.back") }}</Link>
                <button type="button" class="theme-btn-primary" @click="printPage">{{ t("sales.print_invoice") }}</button>
            </div>
        </div>

        <section class="sale-invoice-print-area theme-table-card p-5 print:border-0 print:shadow-none">
            <div class="mb-5 flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4 dark:border-slate-700 print:border-slate-400">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ t("sales.invoice") }}</p>
                    <h2 class="mt-1 text-xl font-bold">{{ sale.invoice_number }}</h2>
                    <p class="mt-1 text-sm">{{ t(`sales.${sale.status}`) }}</p>
                </div>
                <div class="text-sm">
                    <p><strong>{{ t("sales.date") }}:</strong> {{ sale.sold_at }}</p>
                    <p class="mt-1"><strong>{{ t("sales.customer") }}:</strong> {{ sale.party?.name }} · {{ sale.party?.phone }}</p>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="theme-form-label">{{ t("sales.vehicle") }}</p>
                    <p class="mt-1 font-semibold">{{ sale.vehicle?.title }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        {{ [sale.vehicle?.category, sale.vehicle?.brand, sale.vehicle?.model, sale.vehicle?.year, sale.vehicle?.registration_number].filter(Boolean).join(" · ") }}
                    </p>
                </div>
                <div class="space-y-2 text-sm sm:text-end">
                    <p><span>{{ t("sales.sale_price") }}:</span> <strong>{{ formatMoney(sale.sale_price) }}</strong></p>
                    <p><span>{{ t("sales.discount") }}:</span> <strong>{{ formatMoney(sale.discount) }}</strong></p>
                    <p><span>{{ t("sales.total") }}:</span> <strong>{{ formatMoney(sale.total_amount) }}</strong></p>
                    <p><span>{{ t("sales.paid") }}:</span> <strong>{{ formatMoney(sale.paid_amount) }}</strong></p>
                    <p><span>{{ t("sales.due") }}:</span> <strong>{{ formatMoney(sale.due_amount) }}</strong></p>
                </div>
            </div>

            <div v-if="sale.notes" class="mt-5 border-t border-slate-200 pt-4 dark:border-slate-700 print:border-slate-400">
                <p class="theme-form-label">{{ t("sales.notes") }}</p>
                <p class="mt-1 whitespace-pre-line text-sm">{{ sale.notes }}</p>
            </div>
        </section>

        <section v-if="sale.profit !== undefined" class="theme-table-card mt-4 p-5">
            <h2 class="theme-form-section-title">{{ t("sales.cost_and_profit") }}</h2>
            <div v-if="sale.profit !== null" class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <p>{{ t("sales.vehicle_cost") }}: <strong>{{ formatMoney(sale.vehicle_cost) }}</strong></p>
                <p>{{ t("sales.vehicle_expenses") }}: <strong>{{ formatMoney(sale.vehicle_expenses) }}</strong></p>
                <p>{{ t("sales.gross_profit") }}: <strong>{{ formatMoney(sale.profit) }}</strong></p>
                <p class="text-xs text-slate-500 sm:col-span-2">{{ t(`sales.cost_source_${sale.cost_source}`) }}</p>
            </div>
            <p v-else class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ t("sales.profit_unavailable") }}</p>
        </section>

        <section v-if="sale.status === 'cancelled'" class="theme-table-card mt-4 p-5">
            <h2 class="theme-form-section-title">{{ t("sales.cancelled") }}</h2>
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="theme-form-label">{{ t("sales.cancelled_at") }}</dt><dd class="mt-1">{{ sale.cancelled_at }}</dd></div>
                <div><dt class="theme-form-label">{{ t("sales.cancelled_by") }}</dt><dd class="mt-1">{{ sale.cancelled_by || "-" }}</dd></div>
                <div class="sm:col-span-2"><dt class="theme-form-label">{{ t("sales.cancellation_reason") }}</dt><dd class="mt-1 whitespace-pre-line">{{ sale.cancellation_reason }}</dd></div>
            </dl>
        </section>

        <section class="theme-table-card print:hidden mt-4">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("sales.payment_history") }}</h2>
            </div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("sales.payment_number") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.status") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.payment_method") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.payment_reference") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("sales.amount") }}</th>
                            <th class="theme-table-header-cell">{{ t("sales.receipt") }}</th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="payment in sale.payments" :key="payment.id" class="theme-table-row">
                            <td class="theme-table-cell">{{ payment.payment_number }}</td>
                            <td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at }}</td>
                            <td class="theme-table-cell">
                                {{ t(`payments.types.${payment.payment_type}`) }}
                                <p v-if="payment.reverses_payment_number" class="mt-1 text-xs text-amber-700">{{ t("payments.reverses_payment") }} {{ payment.reverses_payment_number }}</p>
                                <p v-if="payment.reversal_reason" class="mt-1 text-xs text-slate-500">{{ payment.reversal_reason }}</p>
                            </td>
                            <td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td>
                            <td class="theme-table-cell">{{ payment.reference || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.amount) }}</td>
                            <td class="theme-table-cell">
                                <Link :href="route('payments.receipt', payment.id)" class="theme-table-action-btn hover:text-sky-600">
                                    {{ t("sales.print_receipt") }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="sale.payments.length === 0">
                            <td colspan="7" class="theme-table-empty">{{ t("sales.no_payments") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="canRecordPayment" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("sales.record_payment") }}</h2>
            </div>
            <form class="theme-form-body grid gap-3 sm:grid-cols-2" @submit.prevent="submitPayment">
                <div>
                    <label for="sale-payment-amount" class="theme-form-label">{{ t("sales.amount") }}</label>
                    <input id="sale-payment-amount" v-model="paymentForm.amount" type="number" min="0.01" step="0.01" :max="sale.due_amount" class="theme-form-input w-full" required />
                    <InputError :message="paymentForm.errors.amount" class="mt-1" />
                </div>
                <div>
                    <label for="sale-payment-method" class="theme-form-label">{{ t("sales.payment_method") }}</label>
                    <select id="sale-payment-method" v-model="paymentForm.method" class="theme-form-input w-full" required>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                    </select>
                    <InputError :message="paymentForm.errors.method" class="mt-1" />
                </div>
                <div>
                    <label for="sale-payment-date" class="theme-form-label">{{ t("sales.date") }}</label>
                    <input id="sale-payment-date" v-model="paymentForm.paid_at" type="datetime-local" class="theme-form-input w-full" required />
                    <InputError :message="paymentForm.errors.paid_at" class="mt-1" />
                </div>
                <div>
                    <label for="sale-payment-reference" class="theme-form-label">{{ t("sales.payment_reference") }}</label>
                    <input id="sale-payment-reference" v-model="paymentForm.reference" class="theme-form-input w-full" maxlength="255" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="theme-btn-primary" :disabled="paymentForm.processing">{{ t("sales.save_payment") }}</button>
                </div>
            </form>
        </section>

        <section v-if="canCancel && sale.status === 'completed'" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header">
                <h2 class="theme-form-section-title">{{ t("sales.cancel_sale") }}</h2>
            </div>
            <form class="theme-form-body space-y-3" @submit.prevent="cancelSale">
                <p class="text-sm text-amber-700 dark:text-amber-300">{{ t("sales.cancel_warning") }}</p>
                <p v-if="Number(sale.paid_amount) > 0" class="text-sm">
                    {{ t("sales.refund_amount") }}: <strong>{{ formatMoney(sale.paid_amount) }}</strong>
                </p>
                <div v-if="Number(sale.paid_amount) > 0" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="sale-refund-method" class="theme-form-label">{{ t("sales.refund_method") }}</label>
                        <select id="sale-refund-method" v-model="cancelForm.refund_method" class="theme-form-input w-full" required>
                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                        </select>
                        <InputError :message="cancelForm.errors.refund_method" class="mt-1" />
                    </div>
                    <div>
                        <label for="sale-refund-reference" class="theme-form-label">{{ t("sales.refund_reference") }}</label>
                        <input id="sale-refund-reference" v-model="cancelForm.refund_reference" class="theme-form-input w-full" maxlength="255" />
                    </div>
                </div>
                <div>
                    <label for="sale-cancel-reason" class="theme-form-label">{{ t("sales.cancel_reason") }}</label>
                    <textarea id="sale-cancel-reason" v-model="cancelForm.reason" rows="2" class="theme-form-input w-full" required />
                    <InputError :message="cancelForm.errors.reason || cancelForm.errors.sale" class="mt-1" />
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="theme-btn-danger" :disabled="cancelForm.processing">{{ t("sales.confirm_cancel") }}</button>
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

    .sale-invoice-print-area,
    .sale-invoice-print-area * {
        visibility: visible !important;
    }

    .sale-invoice-print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0 !important;
    }
}
</style>
