<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    payments: { type: Object, required: true },
    filters: { type: Object, required: true },
    totals: { type: Object, required: true },
    types: { type: Array, default: () => [] },
    methods: { type: Array, default: () => [] },
    parties: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    canReversePayments: { type: Boolean, default: false },
});

const { t } = useI18n();
const filters = ref({ ...props.filters });
const reversalOpen = ref(false);
const selectedPayment = ref(null);
const reversalForm = useForm({ amount: "", method: "cash", reference: "", reason: "" });
let filterTimeout = null;

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

/* Stat cards (same totals, new look) */
const statCards = computed(() => [
    {
        key: "money_in",
        label: t("payments.money_in"),
        value: props.totals.money_in,
        valueClass: "text-emerald-700 dark:text-emerald-300",
        icon: "M19.5 4.5l-15 15m0 0h11.25m-11.25 0V8.25",
    },
    {
        key: "money_out",
        label: t("payments.money_out"),
        value: props.totals.money_out,
        valueClass: "text-rose-700 dark:text-rose-300",
        icon: "M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25",
    },
    {
        key: "net",
        label: t("payments.net"),
        value: props.totals.net,
        valueClass: "text-sky-900 dark:text-sky-200",
        icon: "M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z",
    },
]);

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const visit = () =>
        router.get(
            route("payments.index"),
            Object.fromEntries(
                Object.entries(filters.value).map(([key, value]) => [key, value || undefined]),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    if (immediate) visit();
    else filterTimeout = setTimeout(visit, 350);
};

watch(
    () => props.filters,
    (value) => {
        filters.value = { ...value };
    },
    { deep: true },
);

const openReversal = (payment) => {
    selectedPayment.value = payment;
    reversalForm.reset();
    reversalForm.clearErrors();
    reversalForm.amount = payment.remaining_reversible_amount;
    reversalForm.method = payment.method;
    reversalForm.reference = "";
    reversalForm.reason = "";
    reversalOpen.value = true;
};

const closeReversal = () => {
    if (reversalForm.processing) return;
    reversalOpen.value = false;
    selectedPayment.value = null;
};

const completeReversal = () => {
    reversalOpen.value = false;
    selectedPayment.value = null;
};

const submitReversal = () => {
    if (!selectedPayment.value) return;
    reversalForm.post(route("payments.reverse", selectedPayment.value.id), {
        preserveScroll: true,
        onSuccess: completeReversal,
    });
};

onUnmounted(() => clearTimeout(filterTimeout));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('payments.title')" />
        <PageHeader :title="t('payments.title')" :subtitle="t('payments.subtitle')" />
        <FlashMessage />

        <!-- Stat cards -->
        <section class="mb-3 grid gap-3 sm:grid-cols-3">
            <article
                v-for="card in statCards"
                :key="card.key"
                class="flex items-center gap-3 rounded-md border px-4 py-3 shadow-sm"
                :class="card.key === 'money_in'
                    ? 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-900/60 dark:bg-emerald-950/20'
                    : card.key === 'money_out'
                        ? 'border-rose-200 bg-rose-50/70 dark:border-rose-900/60 dark:bg-rose-950/20'
                        : 'border-sky-200 bg-sky-50/70 dark:border-sky-900/60 dark:bg-sky-950/20'"
            >
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-white"
                    :class="card.key === 'money_in' ? 'bg-emerald-600' : card.key === 'money_out' ? 'bg-rose-600' : 'bg-sky-700'"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500 dark:text-slate-400">{{ card.label }}</p>
                    <p class="mt-0.5 truncate text-2xl font-bold leading-tight tabular-nums" :class="card.valueClass">
                        {{ formatMoney(card.value) }}
                    </p>
                </div>
            </article>
        </section>

        <div class="theme-table-card">
            <!-- Compact filter bar -->
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4">
                <div class="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center 2xl:flex-nowrap">
                    <label class="sr-only" for="payment-filter-party">{{ t("payments.party") }}</label>
                    <select
                        id="payment-filter-party"
                        v-model="filters.party_id"
                        :aria-label="t('payments.party')"
                        class="theme-form-input !h-8 min-w-[180px] flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800"
                        @change="applyFilters(true)"
                    >
                        <option value="">{{ t("payments.party") }} ({{ t("payments.all") }})</option>
                        <option v-for="party in parties" :key="party.id" :value="party.id">{{ party.name }}</option>
                    </select>
                    <label class="sr-only" for="payment-filter-from">{{ t("payments.date") }} — {{ t("purchases.from") }}</label>
                    <input
                        id="payment-filter-from"
                        v-model="filters.from"
                        type="date"
                        :aria-label="`${t('payments.date')} — ${t('purchases.from')}`"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                    <label class="sr-only" for="payment-filter-to">{{ t("purchases.to") }}</label>
                    <input
                        id="payment-filter-to"
                        v-model="filters.to"
                        type="date"
                        :aria-label="t('purchases.to')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                        @change="applyFilters(true)"
                    />
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("payments.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.payment_number") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.direction") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.type") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.party") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.vehicle") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.transaction") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.method") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.reference") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("payments.amount") }}</th>
                            <th class="theme-table-header-cell">{{ t("payments.created_by") }}</th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="payment in payments.data" :key="payment.id" class="theme-table-row">
                            <td class="theme-table-cell whitespace-nowrap">{{ payment.paid_at }}</td>
                            <td class="theme-table-cell">
                                <span class="font-semibold">{{ payment.payment_number }}</span>
                                <p v-if="payment.reverses_payment_number" class="mt-1 text-xs text-amber-700 dark:text-amber-300">
                                    {{ t("payments.reverses_payment") }} {{ payment.reverses_payment_number }}
                                </p>
                                <p v-if="payment.reversal_reason" class="mt-1 text-xs text-slate-500">{{ payment.reversal_reason }}</p>
                            </td>
                            <td class="theme-table-cell">{{ t(`payments.${payment.direction}`) }}</td>
                            <td class="theme-table-cell">{{ t(`payments.types.${payment.type}`) }}</td>
                            <td class="theme-table-cell">{{ payment.party || "-" }}</td>
                            <td class="theme-table-cell">{{ payment.vehicle || "-" }}</td>
                            <td class="theme-table-cell">
                                <Link v-if="payment.transaction_url" :href="payment.transaction_url" class="font-medium text-sky-700 hover:underline dark:text-sky-300">
                                    {{ payment.invoice_number || t("payments.view_transaction") }}
                                </Link>
                                <span v-else>{{ payment.invoice_number || "-" }}</span>
                            </td>
                            <td class="theme-table-cell">{{ t(`purchases.methods.${payment.method}`) }}</td>
                            <td class="theme-table-cell">{{ payment.reference || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.amount) }}</td>
                            <td class="theme-table-cell">{{ payment.created_by || "-" }}</td>
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('payments.receipt', payment.id)"
                                        class="theme-table-action-btn hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/40"
                                        :title="t('payments.receipt')"
                                        :aria-label="t('payments.receipt')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                    </Link>
                                    <button
                                        v-if="canReversePayments && payment.can_reverse"
                                        type="button"
                                        class="theme-table-action-btn theme-table-action-delete"
                                        :title="t('payments.reverse')"
                                        :aria-label="t('payments.reverse')"
                                        @click="openReversal(payment)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="payments.data.length === 0">
                            <td colspan="12" class="theme-table-empty">{{ t("payments.empty") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationFooter :paginator="payments" noun="payments" />
        </div>

        <div v-if="reversalOpen && selectedPayment" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" @click.self="closeReversal">
            <section class="w-full max-w-xl rounded-xl bg-white p-5 shadow-xl dark:bg-slate-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold">{{ t("payments.reverse_title") }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ t("payments.reverse_warning") }}</p>
                    </div>
                    <button type="button" class="theme-table-action-btn" :aria-label="t('payments.cancel')" @click="closeReversal">×</button>
                </div>
                <p class="mt-3 text-sm">
                    {{ selectedPayment.payment_number }} · {{ t("payments.can_reverse_amount") }}:
                    <strong>{{ formatMoney(selectedPayment.remaining_reversible_amount) }}</strong>
                </p>
                <form class="mt-4 space-y-3" @submit.prevent="submitReversal">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="reversal-amount" class="theme-form-label">{{ t("payments.reverse_amount") }}</label>
                            <input id="reversal-amount" v-model="reversalForm.amount" type="number" min="0.01" step="0.01" :max="selectedPayment.remaining_reversible_amount" class="theme-form-input w-full" required />
                            <InputError :message="reversalForm.errors.amount" class="mt-1" />
                        </div>
                        <div>
                            <label for="reversal-method" class="theme-form-label">{{ t("payments.reverse_method") }}</label>
                            <select id="reversal-method" v-model="reversalForm.method" class="theme-form-input w-full" required>
                                <option v-for="method in methods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                            </select>
                            <InputError :message="reversalForm.errors.method" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="reversal-reference" class="theme-form-label">{{ t("payments.reverse_reference") }}</label>
                            <input id="reversal-reference" v-model="reversalForm.reference" maxlength="255" class="theme-form-input w-full" />
                            <InputError :message="reversalForm.errors.reference" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="reversal-reason" class="theme-form-label">{{ t("payments.reason") }}</label>
                            <textarea id="reversal-reason" v-model="reversalForm.reason" rows="3" maxlength="5000" class="theme-form-input w-full" required />
                            <InputError :message="reversalForm.errors.reason || reversalForm.errors.payment" class="mt-1" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                        <button type="button" class="theme-btn-secondary" :disabled="reversalForm.processing" @click="closeReversal">{{ t("payments.cancel") }}</button>
                        <button type="submit" class="theme-btn-danger" :disabled="reversalForm.processing">{{ t("payments.confirm_reverse") }}</button>
                    </div>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>