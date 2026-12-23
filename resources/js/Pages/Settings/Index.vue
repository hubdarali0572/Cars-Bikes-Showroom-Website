<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, useForm } from "@inertiajs/vue3";

const props = defineProps({
    settings: { type: Object, required: true },
    logoUrl: { type: String, default: "" },
});

const form = useForm({
    showroom_name: props.settings.showroom_name ?? "",
    showroom_phone: props.settings.showroom_phone ?? "",
    showroom_email: props.settings.showroom_email ?? "",
    showroom_address: props.settings.showroom_address ?? "",
    tax_number: props.settings.tax_number ?? "",
    currency: props.settings.currency ?? "PKR",
    timezone: props.settings.timezone ?? "Asia/Karachi",
    purchase_prefix: props.settings.purchase_prefix ?? "PUR",
    sale_prefix: props.settings.sale_prefix ?? "SAL",
    booking_prefix: props.settings.booking_prefix ?? "BOK",
    payment_prefix: props.settings.payment_prefix ?? "PAY",
    expense_prefix: props.settings.expense_prefix ?? "EXP",
    job_prefix: props.settings.job_prefix ?? "JOB",
    default_booking_expiry_days: props.settings.default_booking_expiry_days ?? "3",
    invoice_terms: props.settings.invoice_terms ?? "",
    purchase_terms: props.settings.purchase_terms ?? "",
    sale_terms: props.settings.sale_terms ?? "",
    booking_terms: props.settings.booking_terms ?? "",
    logo: null,
});

const submit = () => {
    form.post(route("settings.update"), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Showroom Settings" />
        <FlashMessage />
        <PageHeader title="Showroom Settings" subtitle="Manage showroom branding, prefixes, currency, and invoice terms." />

        <section class="theme-form-card w-full p-5">
    <form class="space-y-5" @submit.prevent="submit">
        <!-- Row 1 -->
        <div class="grid items-start gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="theme-form-label">Showroom Name</label>
                <input v-model="form.showroom_name" class="theme-form-input w-full" required />
                <InputError :message="form.errors.showroom_name" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Phone</label>
                <input v-model="form.showroom_phone" class="theme-form-input w-full" />
                <InputError :message="form.errors.showroom_phone" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Email</label>
                <input v-model="form.showroom_email" type="email" class="theme-form-input w-full" />
                <InputError :message="form.errors.showroom_email" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Showroom Logo</label>
                <div class="flex items-center gap-2">
                    <img v-if="logoUrl" :src="logoUrl" alt="Showroom Logo" class="h-10 w-10 shrink-0 object-contain" />
                    <input type="file" accept=".jpg,.jpeg,.png,.webp,.svg" class="theme-form-input min-w-0 flex-1" @input="form.logo = $event.target.files[0]" />
                </div>
                <InputError :message="form.errors.logo" class="mt-1" />
            </div>
        </div>

        <!-- Row 2 -->
        <div class="grid items-start gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="theme-form-label">Currency</label>
                <input v-model="form.currency" class="theme-form-input w-full" required />
                <InputError :message="form.errors.currency" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Timezone</label>
                <input v-model="form.timezone" class="theme-form-input w-full" required />
                <InputError :message="form.errors.timezone" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Purchase Prefix</label>
                <input v-model="form.purchase_prefix" class="theme-form-input w-full" required />
                <InputError :message="form.errors.purchase_prefix" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Sale Prefix</label>
                <input v-model="form.sale_prefix" class="theme-form-input w-full" required />
                <InputError :message="form.errors.sale_prefix" class="mt-1" />
            </div>
        </div>

        <!-- Row 3 -->
        <div class="grid items-start gap-4 md:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="theme-form-label">Booking Prefix</label>
                <input v-model="form.booking_prefix" class="theme-form-input w-full" required />
                <InputError :message="form.errors.booking_prefix" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Payment Prefix</label>
                <input v-model="form.payment_prefix" class="theme-form-input w-full" required />
                <InputError :message="form.errors.payment_prefix" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Expense Prefix</label>
                <input v-model="form.expense_prefix" class="theme-form-input w-full" required />
                <InputError :message="form.errors.expense_prefix" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Job Prefix</label>
                <input v-model="form.job_prefix" class="theme-form-input w-full" required />
                <InputError :message="form.errors.job_prefix" class="mt-1" />
            </div>
            <div>
                <label class="theme-form-label">Default Booking Expiry (Days)</label>
                <input v-model="form.default_booking_expiry_days" type="number" min="1" max="90" class="theme-form-input w-full" required />
                <InputError :message="form.errors.default_booking_expiry_days" class="mt-1" />
            </div>
        </div>

        <!-- Row 4 -->
        <div class="grid items-start gap-4 lg:grid-cols-1">
            <div>
                <label class="theme-form-label">Address</label>
                <textarea v-model="form.showroom_address" rows="2" class="theme-form-input w-full" />
                <InputError :message="form.errors.showroom_address" class="mt-1" />
            </div>
        </div>

        <!-- Terms & Conditions -->
        <div class="border-t border-slate-200 pt-4 dark:border-slate-700">
            <h3 class="mb-3 text-sm font-semibold text-slate-800 dark:text-slate-100">Receipt Terms &amp; Conditions</h3>
            <p class="mb-4 text-xs text-slate-500 dark:text-slate-400">Add one condition per line. Numbered points (1., 2., 3.) are recommended for a professional receipt layout.</p>
            <div class="grid items-start gap-4 lg:grid-cols-3">
                <div>
                    <label class="theme-form-label">Purchase Terms &amp; Conditions</label>
                    <textarea v-model="form.purchase_terms" rows="10" class="theme-form-input w-full text-xs leading-5" placeholder="1. Condition one&#10;2. Condition two" />
                    <InputError :message="form.errors.purchase_terms" class="mt-1" />
                </div>
                <div>
                    <label class="theme-form-label">Sale Terms &amp; Conditions</label>
                    <textarea v-model="form.sale_terms" rows="10" class="theme-form-input w-full text-xs leading-5" placeholder="1. Condition one&#10;2. Condition two" />
                    <InputError :message="form.errors.sale_terms" class="mt-1" />
                </div>
                <div>
                    <label class="theme-form-label">Booking Terms &amp; Conditions</label>
                    <textarea v-model="form.booking_terms" rows="10" class="theme-form-input w-full text-xs leading-5" placeholder="1. Condition one&#10;2. Condition two" />
                    <InputError :message="form.errors.booking_terms" class="mt-1" />
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-center border-t pt-4">
            <button type="submit" class="theme-btn-primary w-full justify-center disabled:opacity-60 sm:w-auto sm:min-w-[180px]" :disabled="form.processing">
                {{ form.processing ? "Saving..." : "Save Settings" }}
            </button>
        </div>
    </form>
</section>
    </AuthenticatedLayout>
</template>
