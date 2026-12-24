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

        <main class="expense-detail">
            <header class="detail-heading">
                <div class="heading-copy">
                    <h1>{{ expense.expense_number }}</h1>
                    <p>{{ t("expenses.details") }}</p>
                </div>
                <div class="detail-actions print:hidden">
                    <a :href="route('expenses.voucher', expense.id)" target="_blank" class="theme-btn-primary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs">
                        Print Voucher
                    </a>
                    <Link :href="route('expenses.index')" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs">
                        {{ t("common.back") }}
                    </Link>
                </div>
            </header>

            <section class="detail-card">
                <div class="panel-head">
                    <h2>{{ t("expenses.details") }}</h2>
                    <span class="panel-meta">{{ expense.expense_at }}</span>
                </div>
                <dl class="detail-grid">
                    <div class="detail-item">
                        <dt>{{ t("expenses.date") }}</dt>
                        <dd>{{ expense.expense_at }}</dd>
                    </div>
                    <div class="detail-item">
                        <dt>{{ t("expenses.type") }}</dt>
                        <dd>{{ t(`expenses.${expense.category?.type}`) }}</dd>
                    </div>
                    <div class="detail-item">
                        <dt>{{ t("expenses.category") }}</dt>
                        <dd>{{ expense.category?.name }}</dd>
                    </div>
                    <div v-if="expense.vehicle" class="detail-item">
                        <dt>{{ t("expenses.vehicle_label") }}</dt>
                        <dd>{{ expense.vehicle.title }}{{ expense.vehicle.registration_number ? ` · ${expense.vehicle.registration_number}` : "" }}</dd>
                    </div>
                    <div class="detail-item is-money">
                        <dt>{{ t("expenses.amount") }}</dt>
                        <dd>{{ formatMoney(expense.amount) }}</dd>
                    </div>
                    <div class="detail-item is-money">
                        <dt>{{ t("expenses.paid") }}</dt>
                        <dd>{{ formatMoney(expense.paid_amount) }}</dd>
                    </div>
                    <div class="detail-item is-money">
                        <dt>{{ t("expenses.due") }}</dt>
                        <dd>{{ formatMoney(expense.due_amount) }}</dd>
                    </div>
                    <div v-if="expense.description" class="detail-item is-wide">
                        <dt>{{ t("expenses.description") }}</dt>
                        <dd class="whitespace-pre-line">{{ expense.description }}</dd>
                    </div>
                </dl>
                <div v-if="expense.has_attachment" class="detail-footer print:hidden">
                    <a :href="route('expenses.attachment', expense.id)" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs">
                        {{ t("expenses.download_attachment") }}
                    </a>
                </div>
            </section>

            <section v-if="canRecordPayment && expense.due_amount > 0" class="detail-card print:hidden">
                <div class="panel-head">
                    <h2>{{ t("expenses.record_payment") }}</h2>
                </div>
                <form class="detail-form" @submit.prevent="submitPayment">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="expense-payment-amount" class="field-label">{{ t("expenses.amount") }}</label>
                            <input id="expense-payment-amount" v-model="paymentForm.amount" type="number" min="0.01" step="0.01" :max="expense.due_amount" class="theme-form-input !h-8 !text-xs w-full" required />
                            <InputError :message="paymentForm.errors.amount" class="mt-1" />
                        </div>
                        <div class="form-field">
                            <label for="expense-payment-method" class="field-label">{{ t("expenses.payment_method") }}</label>
                            <select id="expense-payment-method" v-model="paymentForm.method" class="theme-form-input !h-8 !text-xs w-full" required>
                                <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                            </select>
                            <InputError :message="paymentForm.errors.method" class="mt-1" />
                        </div>
                        <div class="form-field">
                            <label for="expense-payment-date" class="field-label">{{ t("expenses.date") }}</label>
                            <input id="expense-payment-date" v-model="paymentForm.paid_at" type="datetime-local" class="theme-form-input !h-8 !text-xs w-full" />
                            <InputError :message="paymentForm.errors.paid_at" class="mt-1" />
                        </div>
                        <div class="form-field">
                            <label for="expense-payment-reference" class="field-label">{{ t("expenses.reference") }}</label>
                            <input id="expense-payment-reference" v-model="paymentForm.reference" maxlength="255" class="theme-form-input !h-8 !text-xs w-full" />
                            <InputError :message="paymentForm.errors.reference" class="mt-1" />
                        </div>
                        <div class="form-field form-field-wide">
                            <label for="expense-payment-notes" class="field-label">{{ t("payments.notes") }}</label>
                            <textarea id="expense-payment-notes" v-model="paymentForm.notes" rows="2" class="theme-form-input !text-xs w-full" />
                            <InputError :message="paymentForm.errors.notes" class="mt-1" />
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="theme-btn-primary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs" :disabled="paymentForm.processing">
                            {{ t("expenses.save_payment") }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="detail-card">
                <div class="panel-head">
                    <h2>{{ t("expenses.payment_history") }}</h2>
                    <span class="panel-meta">{{ (expense.payments || []).length }}</span>
                </div>
                <div class="theme-table-wrap">
                    <table class="theme-table expense-payments-table">
                        <thead>
                            <tr class="theme-table-header">
                                <th class="theme-table-header-cell">{{ t("expenses.payment_number") }}</th>
                                <th class="theme-table-header-cell">{{ t("expenses.date") }}</th>
                                <th class="theme-table-header-cell">{{ t("payments.type") }}</th>
                                <th class="theme-table-header-cell">{{ t("expenses.payment_method") }}</th>
                                <th class="theme-table-header-cell">{{ t("expenses.reference") }}</th>
                                <th class="theme-table-header-cell">{{ t("expenses.created_by") }}</th>
                                <th class="theme-table-header-cell text-end">{{ t("expenses.amount") }}</th>
                                <th class="theme-table-header-cell text-end">{{ t("payments.receipt") }}</th>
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
                                <td class="theme-table-cell text-end">
                                    <a :href="route('payments.receipt', payment.id)" class="theme-btn-secondary !h-7 !min-w-0 !rounded-[6px] !px-2 !text-xs hover:text-sky-600">{{ t("payments.receipt") }}</a>
                                </td>
                            </tr>
                            <tr v-if="expense.payments.length === 0">
                                <td colspan="8" class="theme-table-empty">{{ t("expenses.no_payment") }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.expense-detail {
    --ink: var(--color-heading);
    --accent: var(--color-info-text);
    --line: var(--color-border);
    --muted: var(--color-text-muted);
    --surface: var(--color-surface);
    --soft: var(--color-badge-bg);
    padding: 0;
    color: var(--color-text);
}
.detail-card {
    min-width: 0;
    margin-top: 0.65rem;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--surface);
    box-shadow: var(--shadow-card);
    overflow: hidden;
}
.detail-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.65rem;
    padding-bottom: 0.65rem;
    border-bottom: 1px solid var(--line);
}
.heading-copy h1 {
    margin: 0;
    color: var(--ink);
    font-size: clamp(1.2rem, 1.8vw, 1.5rem);
    font-weight: 700;
    letter-spacing: -0.02em;
    text-align: left;
}
.heading-copy p {
    margin: 0.2rem 0 0;
    font-size: 0.78rem;
    color: var(--muted);
    text-align: left;
}
.detail-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.45rem;
}
.panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    min-height: 2.2rem;
    padding: 0.45rem 0.75rem;
    border-bottom: 1px solid var(--line);
    background: var(--soft);
}
.panel-head h2 {
    margin: 0;
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--ink);
    text-align: left;
}
.panel-meta {
    flex: none;
    font-size: 0.68rem;
    color: var(--muted);
    text-align: right;
}
.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    margin: 0;
}
.detail-item {
    display: grid;
    grid-template-columns: 8.5rem minmax(0, 1fr);
    align-items: baseline;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border-bottom: 1px solid var(--line);
    min-width: 0;
}
.detail-item dt {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--muted);
    text-align: left;
}
.detail-item dd {
    margin: 0;
    font-size: 0.78rem;
    color: var(--ink);
    text-align: left;
    overflow-wrap: anywhere;
}
.detail-item.is-money dd {
    font-weight: 700;
    text-align: right;
    font-variant-numeric: tabular-nums;
}
.detail-item.is-wide { grid-column: 1 / -1; }
.detail-footer {
    display: flex;
    justify-content: flex-end;
    padding: 0.65rem 0.75rem;
}

.detail-form { padding: 0.75rem; }
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
}
.form-field { display: grid; gap: 0.25rem; min-width: 0; }
.form-field-wide { grid-column: 1 / -1; }
.field-label {
    font-size: 0.68rem;
    font-weight: 600;
    color: var(--muted);
    text-align: left;
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 0.65rem;
    padding-top: 0.65rem;
    border-top: 1px solid var(--line);
}

.expense-payments-table .theme-table-header-cell,
.expense-payments-table .theme-table-cell {
    padding: 0.45rem 0.6rem;
    font-size: 0.72rem;
    text-align: left;
}
.expense-payments-table .theme-table-header-cell { font-size: 0.68rem; }
.expense-payments-table .text-end { text-align: right; }

@media (max-width: 767px) {
    .detail-grid, .form-grid { grid-template-columns: 1fr; }
}
@media (max-width: 479px) {
    .detail-item { grid-template-columns: 6.5rem minmax(0, 1fr); }
    .detail-actions { width: 100%; }
}
@media print {
    .detail-actions, .detail-footer { display: none; }
}
</style>
