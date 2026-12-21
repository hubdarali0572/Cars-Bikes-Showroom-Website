<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, useForm } from "@inertiajs/vue3";

const props = defineProps({
    accounts: { type: Array, default: () => [] },
    transfers: { type: Array, default: () => [] },
    totalBalance: { type: String, default: "0.00" },
    types: { type: Array, default: () => [] },
    defaultTransferredAt: { type: String, required: true },
});

const accountForm = useForm({
    name: "",
    type: "cash",
    bank_name: "",
    account_number: "",
    opening_balance: "0.00",
    notes: "",
});

const transferForm = useForm({
    from_account_id: "",
    to_account_id: "",
    amount: "",
    transferred_at: props.defaultTransferredAt,
    reference: "",
    notes: "",
});

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(Number(value || 0));

const createAccount = () => {
    accountForm.post(route("accounts.store"), { onSuccess: () => accountForm.reset() });
};

const createTransfer = () => {
    transferForm.post(route("accounts.transfers.store"), { onSuccess: () => transferForm.reset("amount", "reference", "notes") });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Cash & Bank Accounts" />
        <FlashMessage />
        <PageHeader title="Cash & Bank Accounts" :subtitle="`Total Balance: ${formatMoney(totalBalance)}`" />

        <div class="grid gap-4 md:grid-cols-3 mb-6">
            <div v-for="acc in accounts" :key="acc.id" class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">{{ acc.name }}</h3>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs uppercase dark:bg-slate-800">{{ acc.type }}</span>
                </div>
                <p v-if="acc.bank_name" class="mt-1 text-xs text-slate-500">{{ acc.bank_name }} — {{ acc.account_number }}</p>
                <p class="mt-3 text-xl font-bold">{{ formatMoney(acc.current_balance) }}</p>
                <p class="text-xs text-slate-500">Opening: {{ formatMoney(acc.opening_balance) }}</p>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2 mb-6">
            <section class="theme-form-card p-4">
                <h3 class="mb-3 font-semibold">Add Cash / Bank Account</h3>
                <form class="space-y-3" @submit.prevent="createAccount">
                    <input v-model="accountForm.name" placeholder="Account Name (e.g. Main Cash Drawer)" class="theme-form-input w-full" required />
                    <select v-model="accountForm.type" class="theme-form-input w-full">
                        <option v-for="t in types" :key="t" :value="t">{{ t.toUpperCase() }}</option>
                    </select>
                    <input v-if="accountForm.type === 'bank'" v-model="accountForm.bank_name" placeholder="Bank Name" class="theme-form-input w-full" />
                    <input v-if="accountForm.type === 'bank'" v-model="accountForm.account_number" placeholder="Account Number / IBAN" class="theme-form-input w-full" />
                    <input v-model="accountForm.opening_balance" type="number" step="0.01" min="0" placeholder="Opening Balance" class="theme-form-input w-full" />
                    <InputError :message="accountForm.errors.name || accountForm.errors.opening_balance" />
                    <button type="submit" class="theme-btn-primary" :disabled="accountForm.processing">Save Account</button>
                </form>
            </section>

            <section class="theme-form-card p-4">
                <h3 class="mb-3 font-semibold">Transfer Funds</h3>
                <form class="space-y-3" @submit.prevent="createTransfer">
                    <select v-model="transferForm.from_account_id" class="theme-form-input w-full" required>
                        <option value="">From Account</option>
                        <option v-for="acc in accounts" :key="acc.id" :value="acc.id">{{ acc.name }} ({{ formatMoney(acc.current_balance) }})</option>
                    </select>
                    <select v-model="transferForm.to_account_id" class="theme-form-input w-full" required>
                        <option value="">To Account</option>
                        <option v-for="acc in accounts" :key="acc.id" :value="acc.id">{{ acc.name }}</option>
                    </select>
                    <input v-model="transferForm.amount" type="number" step="0.01" min="0.01" placeholder="Amount" class="theme-form-input w-full" required />
                    <input v-model="transferForm.transferred_at" type="datetime-local" class="theme-form-input w-full" required />
                    <input v-model="transferForm.reference" placeholder="Reference / Slip #" class="theme-form-input w-full" />
                    <InputError :message="transferForm.errors.to_account_id || transferForm.errors.amount" />
                    <button type="submit" class="theme-btn-primary" :disabled="transferForm.processing">Record Transfer</button>
                </form>
            </section>
        </div>

        <section class="theme-form-card overflow-x-auto p-4">
            <h3 class="mb-3 font-semibold">Recent Transfers</h3>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-xs uppercase text-slate-500">
                        <th class="py-2">Number</th>
                        <th class="py-2">Date</th>
                        <th class="py-2">From</th>
                        <th class="py-2">To</th>
                        <th class="py-2 text-right">Amount</th>
                        <th class="py-2">By</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="tr in transfers" :key="tr.id" class="border-b">
                        <td class="py-2 font-medium">{{ tr.transfer_number }}</td>
                        <td class="py-2">{{ tr.transferred_at }}</td>
                        <td class="py-2">{{ tr.from_account }}</td>
                        <td class="py-2">{{ tr.to_account }}</td>
                        <td class="py-2 text-right font-semibold">{{ formatMoney(tr.amount) }}</td>
                        <td class="py-2">{{ tr.created_by }}</td>
                    </tr>
                    <tr v-if="!transfers.length"><td colspan="6" class="py-4 text-center text-slate-500">No transfers yet.</td></tr>
                </tbody>
            </table>
        </section>
    </AuthenticatedLayout>
</template>
