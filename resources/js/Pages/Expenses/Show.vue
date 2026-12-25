<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";
import { computed } from "vue";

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

const payments = computed(() => props.expense.payments ?? []);
const due = computed(() => Number(props.expense.due_amount || 0));
const paidPercent = computed(() => {
    const total = Number(props.expense.amount || 0);
    if (!total) return 0;
    return Math.min(100, Math.max(0, (Number(props.expense.paid_amount || 0) / total) * 100));
});
const status = computed(() => {
    if (due.value <= 0) return { tone: "is-paid", label: t("expenses.paid") };
    return {
        tone: Number(props.expense.paid_amount) > 0 ? "is-partial" : "is-unpaid",
        label: t("expenses.due"),
    };
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="expense.expense_number" />
        <FlashMessage />

        <main class="expense-detail">
            <header class="banner">
                <div class="banner-top">
                    <div>
                        <div class="title-row">
                            <h1>{{ expense.expense_number }}</h1>
                            <span class="status" :class="status.tone">{{ status.label }}</span>
                        </div>
                        <p class="subtitle">{{ expense.category?.name }}, {{ expense.expense_at }}</p>
                    </div>
                    <div class="detail-actions print:hidden">
                        <Link :href="route('expenses.index')" class="btn btn-ghost">{{ t("common.back") }}</Link>
                        <a :href="route('expenses.voucher', expense.id)" target="_blank" rel="noopener" class="btn btn-sky">Print Voucher</a>
                    </div>
                </div>
                <dl class="figures">
                    <div><dt>{{ t("expenses.amount") }}</dt><dd>{{ formatMoney(expense.amount) }}</dd></div>
                    <div><dt>{{ t("expenses.paid") }}</dt><dd class="text-paid">{{ formatMoney(expense.paid_amount) }}</dd></div>
                    <div><dt>{{ t("expenses.due") }}</dt><dd :class="{ 'text-due': due > 0 }">{{ formatMoney(expense.due_amount) }}</dd></div>
                </dl>
                <div class="progress" role="progressbar" :aria-label="t('expenses.paid')" :aria-valuenow="Math.round(paidPercent)" aria-valuemin="0" aria-valuemax="100">
                    <span :style="{ width: `${paidPercent}%` }" />
                </div>
            </header>

            <div class="layout">
                <aside class="col-side">
                    <section class="card">
                        <div class="card-head"><h2>{{ t("expenses.details") }}</h2></div>
                        <dl class="rows">
                            <div><dt>{{ t("expenses.date") }}</dt><dd>{{ expense.expense_at }}</dd></div>
                            <div><dt>{{ t("expenses.type") }}</dt><dd>{{ t(`expenses.${expense.category?.type}`) }}</dd></div>
                            <div><dt>{{ t("expenses.category") }}</dt><dd>{{ expense.category?.name }}</dd></div>
                            <div v-if="expense.vehicle">
                                <dt>{{ t("expenses.vehicle_label") }}</dt>
                                <dd>{{ expense.vehicle.title }}<span v-if="expense.vehicle.registration_number" class="sub">{{ expense.vehicle.registration_number }}</span></dd>
                            </div>
                            <div v-if="expense.description" class="stacked">
                                <dt>{{ t("expenses.description") }}</dt>
                                <dd class="whitespace-pre-line">{{ expense.description }}</dd>
                            </div>
                        </dl>
                        <div v-if="expense.has_attachment" class="card-foot print:hidden">
                            <a :href="route('expenses.attachment', expense.id)" class="theme-btn-secondary !h-9 !min-w-0 !rounded-lg !px-4 !text-sm w-full justify-center">
                                {{ t("expenses.download_attachment") }}
                            </a>
                        </div>
                    </section>
                </aside>

                <div class="col-main">
                    <section v-if="canRecordPayment && due > 0" class="card print:hidden">
                <div class="card-head">
                    <h2>{{ t("expenses.record_payment") }}</h2>
                    <span class="meta">{{ t("expenses.due") }}: {{ formatMoney(due) }}</span>
                </div>
                <form @submit.prevent="submitPayment">
                    <div class="form-grid">
                        <div class="field">
                            <label for="expense-payment-amount">{{ t("expenses.amount") }}</label>
                            <input id="expense-payment-amount" v-model="paymentForm.amount" type="number" min="0.01" step="0.01" :max="expense.due_amount" class="theme-form-input !h-9 !text-sm w-full" required />
                            <InputError :message="paymentForm.errors.amount" />
                        </div>
                        <div class="field">
                            <label for="expense-payment-method">{{ t("expenses.payment_method") }}</label>
                            <select id="expense-payment-method" v-model="paymentForm.method" class="theme-form-input !h-9 !text-sm w-full" required>
                                <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                            </select>
                            <InputError :message="paymentForm.errors.method" />
                        </div>
                        <div class="field">
                            <label for="expense-payment-date">{{ t("expenses.date") }}</label>
                            <input id="expense-payment-date" v-model="paymentForm.paid_at" type="datetime-local" class="theme-form-input !h-9 !text-sm w-full" />
                            <InputError :message="paymentForm.errors.paid_at" />
                        </div>
                        <div class="field">
                            <label for="expense-payment-reference">{{ t("expenses.reference") }}</label>
                            <input id="expense-payment-reference" v-model="paymentForm.reference" maxlength="255" class="theme-form-input !h-9 !text-sm w-full" />
                            <InputError :message="paymentForm.errors.reference" />
                        </div>
                        <div class="field is-wide">
                            <label for="expense-payment-notes">{{ t("payments.notes") }}</label>
                            <textarea id="expense-payment-notes" v-model="paymentForm.notes" rows="2" class="theme-form-input !text-sm w-full" />
                            <InputError :message="paymentForm.errors.notes" />
                        </div>
                    </div>
                    <div class="card-foot">
                        <button type="submit" class="theme-btn-primary !h-9 !min-w-0 !rounded-lg !px-4 !text-sm" :disabled="paymentForm.processing">
                            {{ t("expenses.save_payment") }}
                        </button>
                    </div>
                </form>
            </section>

                    <section class="card">
                        <div class="card-head">
                            <h2>{{ t("expenses.payment_history") }}</h2>
                            <span class="count">{{ payments.length }}</span>
                        </div>
                        <div class="theme-table-wrap overflow-x-auto">
                            <table class="theme-table payments-table">
                                <thead>
                                    <tr class="theme-table-header">
                                        <th class="theme-table-header-cell">{{ t("expenses.payment_number") }}</th>
                                        <th class="theme-table-header-cell">{{ t("expenses.payment_method") }}</th>
                                        <th class="theme-table-header-cell">{{ t("expenses.created_by") }}</th>
                                        <th class="theme-table-header-cell num">{{ t("expenses.amount") }}</th>
                                        <th class="theme-table-header-cell num print:hidden">{{ t("payments.receipt") }}</th>
                                    </tr>
                                </thead>
                                <tbody class="theme-table-divide">
                                    <tr v-for="payment in payments" :key="payment.payment_number" class="theme-table-row">
                                        <td class="theme-table-cell">
                                            <span class="strong">{{ payment.payment_number }}</span>
                                            <span class="sub">{{ payment.paid_at }}</span>
                                            <p v-if="payment.reverses_payment_number" class="mt-1 text-xs text-amber-700">{{ t("payments.reverses_payment") }} {{ payment.reverses_payment_number }}</p>
                                            <p v-if="payment.reversal_reason" class="sub">{{ payment.reversal_reason }}</p>
                                        </td>
                                        <td class="theme-table-cell">
                                            {{ t(`purchases.methods.${payment.method}`) }}
                                            <span class="sub">{{ t(`payments.types.${payment.payment_type}`) }}</span>
                                            <span v-if="payment.reference" class="sub">{{ t("expenses.reference") }}: {{ payment.reference }}</span>
                                        </td>
                                        <td class="theme-table-cell">{{ payment.created_by || "-" }}</td>
                                        <td class="theme-table-cell num strong">{{ formatMoney(payment.amount) }}</td>
                                        <td class="theme-table-cell num print:hidden">
                                            <a :href="route('payments.receipt', payment.id)" class="theme-btn-secondary !h-8 !min-w-0 !rounded-lg !px-3 !text-xs whitespace-nowrap">{{ t("payments.receipt") }}</a>
                                        </td>
                                    </tr>
                                    <tr v-if="payments.length === 0">
                                        <td colspan="5" class="theme-table-empty">{{ t("expenses.no_payment") }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </AuthenticatedLayout>
</template>

<style scoped>
.expense-detail { --navy: #070a16; --sky: #0ea5e9; display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; color: var(--color-text); }

.banner { overflow: hidden; border-radius: 12px; background: var(--navy); color: #fff; }
.banner-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 1.25rem 1.5rem; }
.title-row { display: flex; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
h1 { margin: 0; font-size: 1.5rem; font-weight: 700; color: #fff; }
.subtitle { margin: 0.25rem 0 0; font-size: 0.85rem; color: #a8b3c7; }
.detail-actions { display: flex; gap: 0.5rem; }
.btn { display: inline-flex; align-items: center; height: 2.4rem; padding: 0 1.1rem; border-radius: 8px; font-size: 0.85rem; font-weight: 600; }
.btn-ghost { border: 1px solid rgb(255 255 255 / 0.25); color: #fff; }
.btn-ghost:hover { background: rgb(255 255 255 / 0.1); }
.btn-sky { background: var(--sky); color: var(--navy); }
.btn-sky:hover { background: #38bdf8; }
.btn:focus-visible { outline: 2px solid #7dd3fc; outline-offset: 2px; }

.status { --tone: #4ade80; padding: 0.15rem 0.7rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; color: var(--tone); background: color-mix(in srgb, var(--tone) 16%, transparent); }
.status.is-partial { --tone: #fbbf24; }
.status.is-unpaid { --tone: #f87171; }

.figures { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin: 0; border-top: 1px solid rgb(255 255 255 / 0.12); }
.figures > div { padding: 1rem 1.5rem; }
.figures > div + div { border-inline-start: 1px solid rgb(255 255 255 / 0.12); }
.figures dt { font-size: 0.8rem; color: #a8b3c7; }
.figures dd { margin: 0.25rem 0 0; font-size: 1.6rem; font-weight: 700; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
.figures .text-paid { color: #4ade80; }
.figures .text-due { color: #f87171; }
.progress { height: 4px; background: rgb(255 255 255 / 0.12); }
.progress span { display: block; height: 100%; background: var(--sky); }

.layout { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 1.25rem; align-items: start; }
.col-side, .col-main { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; }
.col-side { grid-column: span 4; }
.col-main { grid-column: span 8; }

.card { min-width: 0; overflow: hidden; border: 1px solid var(--color-border); border-radius: 12px; background: var(--color-surface); box-shadow: var(--shadow-card); }
.card-head { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.9rem 1.25rem; border-bottom: 1px solid var(--color-border); }
h2 { display: flex; align-items: center; gap: 0.6rem; margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--color-heading); }
h2::before { content: ""; width: 4px; height: 1.1rem; border-radius: 4px; background: var(--sky); }
.meta { font-size: 0.8rem; color: var(--color-text-muted); }
.count { min-width: 1.6rem; padding: 0.1rem 0.5rem; border-radius: 999px; background: color-mix(in srgb, var(--sky) 14%, transparent); color: var(--sky); font-size: 0.75rem; font-weight: 700; text-align: center; }
.card-foot { display: flex; justify-content: flex-end; padding: 0.9rem 1.25rem; border-top: 1px solid var(--color-border); }

dt, label { font-size: 0.8rem; color: var(--color-text-muted); }
.rows { margin: 0; padding: 0 1.25rem; }
.rows > div { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; padding: 0.85rem 0; }
.rows > div + div { border-top: 1px solid var(--color-border); }
.rows dd { margin: 0; min-width: 0; overflow-wrap: anywhere; font-size: 0.85rem; font-weight: 600; text-align: end; color: var(--color-heading); }
.rows .stacked { display: block; }
.rows .stacked dd { margin-top: 0.35rem; text-align: start; font-weight: 400; }
.sub { display: block; margin-top: 0.15rem; font-size: 0.75rem; font-weight: 400; color: var(--color-text-muted); }
.strong { font-weight: 600; color: var(--color-heading); }

.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; padding: 1.25rem; }
.field { display: grid; align-content: start; gap: 0.35rem; min-width: 0; }
.is-wide { grid-column: 1 / -1; }

.payments-table { width: 100%; }
.payments-table .theme-table-header,
.payments-table .theme-table-header-cell { background: var(--navy); color: #fff; }
.payments-table .theme-table-header-cell,
.payments-table .theme-table-cell { padding: 0.8rem 1.25rem; font-size: 0.82rem; text-align: start; }
.payments-table .theme-table-header-cell { font-size: 0.75rem; font-weight: 600; white-space: nowrap; }
.payments-table .num { text-align: end; font-variant-numeric: tabular-nums; }

@media (max-width: 1023px) { .col-side, .col-main { grid-column: 1 / -1; } }
@media (max-width: 639px) {
    .figures, .form-grid { grid-template-columns: minmax(0, 1fr); }
    .figures > div + div { border-inline-start: 0; border-top: 1px solid rgb(255 255 255 / 0.12); }
}
/* Light surfaces; navy and sky are accents only */
.expense-detail { gap: 1rem; }
.banner { border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-surface); color: var(--color-text); }
.banner-top { padding: 0.85rem 1.25rem; }
h1 { font-size: 1.15rem; color: var(--color-heading); }
.subtitle, .figures dt { color: var(--color-text-muted); font-size: 0.75rem; }
.btn { height: 2.1rem; border-radius: 6px; font-size: 0.8rem; font-weight: 500; }
.btn-ghost { border-color: var(--color-border); color: var(--color-heading); }
.btn-ghost:hover { background: var(--color-badge-bg); }
.btn-sky { background: var(--navy); color: #fff; }
.btn-sky:hover { background: #1e293b; }
.btn:focus-visible { outline-color: var(--sky); }
.status { --tone: #15803d; }
.status.is-partial { --tone: #b45309; }
.status.is-unpaid { --tone: #b91c1c; }
.figures, .figures > div + div { border-color: var(--color-border); }
.figures > div { padding: 0.7rem 1.25rem; }
.figures dd { margin-top: 0.15rem; font-size: 1.1rem; font-weight: 600; color: var(--color-heading); }
.figures .text-paid { color: #15803d; }
.figures .text-due { color: #b91c1c; }
.progress { height: 3px; background: var(--color-border); }
.layout, .col-side, .col-main { gap: 1rem; }
.card { border-radius: 8px; box-shadow: none; }
.card-head { padding: 0.65rem 1.25rem; }
h2 { font-size: 0.85rem; font-weight: 600; }
h2::before { display: none; }
.rows > div { padding: 0.65rem 0; }
.rows dd { font-size: 0.8rem; font-weight: 500; }
.payments-table .theme-table-header,
.payments-table .theme-table-header-cell { background: var(--color-badge-bg); color: var(--color-text-muted); }
.payments-table .theme-table-header-cell,
.payments-table .theme-table-cell { padding: 0.65rem 1.25rem; font-size: 0.78rem; }
.payments-table .theme-table-header-cell { font-size: 0.72rem; }
@media (max-width: 639px) { .figures > div + div { border-top-color: var(--color-border); } }
@media print {
    .detail-actions, .card-foot { display: none; }
    .banner { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>