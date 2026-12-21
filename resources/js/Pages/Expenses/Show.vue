<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    expense: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    defaultPaidAt: { type: String, required: true },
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
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));
const submitPayment = () =>
    paymentForm.post(route("expenses.payments.store", props.expense.id), {
        preserveScroll: true,
    });
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="expense.expense_number" />
        <FlashMessage />

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="theme-page-title">{{ expense.expense_number }}</h1>
                <p class="theme-page-subtitle">{{ t("expenses.details") }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a :href="route('expenses.voucher', expense.id)" target="_blank" class="theme-btn-primary">
                    Print Voucher
                </a>
                <Link :href="route('expenses.index')" class="theme-btn-secondary">{{ t("common.back") }}</Link>
            </div>
        </div>

        <section class="theme-table-card p-5">
            <dl class="grid gap-5 sm:grid-cols-2">
                <div><dt class="theme-form-label">{{ t("expenses.date") }}</dt><dd class="mt-1 text-sm">{{ expense.expense_at }}</dd></div>
                <div><dt class="theme-form-label">{{ t("expenses.type") }}</dt><dd class="mt-1 text-sm">{{ t(`expenses.${expense.category?.type}`) }}</dd></div>
                <div><dt class="theme-form-label">{{ t("expenses.category") }}</dt><dd class="mt-1 text-sm">{{ expense.category?.name }}</dd></div>
                <div v-if="expense.vehicle"><dt class="theme-form-label">{{ t("expenses.vehicle_label") }}</dt><dd class="mt-1 text-sm">{{ expense.vehicle.title }}{{ expense.vehicle.registration_number ? ` · ${expense.vehicle.registration_number}` : "" }}</dd></div>
                <div><dt class="theme-form-label">{{ t("expenses.amount") }}</dt><dd class="mt-1 text-lg font-semibold">{{ formatMoney(expense.amount) }}</dd></div>
                <div><dt class="theme-form-label">{{ t("expenses.paid") }}</dt><dd class="mt-1 text-sm">{{ formatMoney(expense.paid_amount) }}</dd></div>
                <div><dt class="theme-form-label">{{ t("expenses.due") }}</dt><dd class="mt-1 text-sm">{{ formatMoney(expense.due_amount) }}</dd></div>
                <div v-if="expense.description" class="sm:col-span-2"><dt class="theme-form-label">{{ t("expenses.description") }}</dt><dd class="mt-1 whitespace-pre-line text-sm">{{ expense.description }}</dd></div>
            </dl>
            <div v-if="expense.has_attachment" class="mt-5">
                <a :href="route('expenses.attachment', expense.id)" class="theme-btn-secondary">{{ t("expenses.download_attachment") }}</a>
            </div>
        </section>

        <section v-if="canRecordPayment && expense.due_amount > 0" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("expenses.record_payment") }}</h2></div>
            <form class="theme-form-body grid gap-3 sm:grid-cols-2" @submit.prevent="submitPayment">
                <div>
                    <label for="expense-payment-amount" class="theme-form-label">{{ t("expenses.amount") }}</label>
                    <input id="expense-payment-amount" v-model="paymentForm.amount" type="number" min="0.01" step="0.01" :max="expense.due_amount" class="theme-form-input w-full" required />
                    <InputError :message="paymentForm.errors.amount" class="mt-1" />
                </div>
                <div>
                    <label for="expense-payment-method" class="theme-form-label">{{ t("expenses.payment_method") }}</label>
                    <select id="expense-payment-method" v-model="paymentForm.method" class="theme-form-input w-full" required>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                    </select>
                    <InputError :message="paymentForm.errors.method" class="mt-1" />
                </div>
                <div>
                    <label for="expense-payment-date" class="theme-form-label">{{ t("expenses.date") }}</label>
                    <input id="expense-payment-date" v-model="paymentForm.paid_at" type="datetime-local" class="theme-form-input w-full" />
                    <InputError :message="paymentForm.errors.paid_at" class="mt-1" />
                </div>
                <div>
                    <label for="expense-payment-reference" class="theme-form-label">{{ t("expenses.reference") }}</label>
                    <input id="expense-payment-reference" v-model="paymentForm.reference" maxlength="255" class="theme-form-input w-full" />
                    <InputError :message="paymentForm.errors.reference" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="expense-payment-notes" class="theme-form-label">{{ t("payments.notes") }}</label>
                    <textarea id="expense-payment-notes" v-model="paymentForm.notes" rows="2" class="theme-form-input w-full" />
                    <InputError :message="paymentForm.errors.notes" class="mt-1" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="theme-btn-primary" :disabled="paymentForm.processing">{{ t("expenses.save_payment") }}</button>
                </div>
            </form>
        </section>

        <section class="theme-table-card mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("expenses.payment_history") }}</h2></div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("expenses.payment_number") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.type") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.payment_method") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.reference") }}</th>
                            <th class="theme-table-header-cell">{{ t("expenses.created_by") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("expenses.amount") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.receipt") }}</th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="payment in expense.payments" :key="payment.payment_number" class="theme-table-row">
                            <td class="theme-table-cell">
                                {{ payment.payment_number }}
                                <p v-if="payment.reverses_payment_number" class="mt-1 text-xs text-amber-700">{{ t("payments.reverses_payment") }} {{ payment.reverses_payment_number }}</p>
                                <p v-if="payment.reversal_reason" class="mt-1 text-xs text-slate-500">{{ payment.reversal_reason }}</p>
                            </td>
                            <td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at }}</td>
                            <td class="theme-table-cell">{{ t(`payments.types.${payment.payment_type}`) }}</td>
                            <td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td>
                            <td class="theme-table-cell">{{ payment.reference || "-" }}</td>
                            <td class="theme-table-cell">{{ payment.created_by || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.amount) }}</td>
                            <td class="theme-table-cell">
                                <a :href="route('payments.receipt', payment.id)" class="theme-table-action-btn hover:text-sky-600">{{ t("payments.receipt") }}</a>
                            </td>
                        </tr>
                        <tr v-if="expense.payments.length === 0">
                            <td colspan="8" class="theme-table-empty">{{ t("expenses.no_payment") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
