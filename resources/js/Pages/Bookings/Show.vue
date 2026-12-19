<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    booking: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    canCancel: { type: Boolean, default: false },
    canResolveToken: { type: Boolean, default: false },
    canConvert: { type: Boolean, default: false },
});

const { t } = useI18n();
const cancelForm = useForm({ reason: "", refund_method: "cash", refund_reference: "" });
const resolutionForm = useForm({ resolution: "refund", reason: "", method: "cash", reference: "" });
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(Number(value || 0));
const cancelBooking = () => {
    if (window.confirm(t("bookings.cancel_warning"))) {
        cancelForm.post(route("bookings.cancel", props.booking.id), { preserveScroll: true });
    }
};
const resolveToken = () => resolutionForm.post(route("bookings.resolve-token", props.booking.id), { preserveScroll: true });
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="booking.booking_number" />
        <FlashMessage />
        <div class="print:hidden mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="theme-page-title">{{ t("bookings.number") }} {{ booking.booking_number }}</h1>
                <p class="theme-page-subtitle">{{ t(`bookings.statuses.${booking.status}`) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('bookings.index')" class="theme-btn-secondary">{{ t("common.back") }}</Link>
                <Link v-if="canConvert && booking.status === 'active'" :href="route('sales.create', { booking: booking.id })" class="theme-btn-primary">{{ t("bookings.convert_to_sale") }}</Link>
            </div>
        </div>

        <section class="theme-table-card p-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="theme-form-label">{{ t("bookings.vehicle") }}</p>
                    <p class="mt-1 font-semibold">{{ booking.vehicle?.title || "-" }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ [booking.vehicle?.category, booking.vehicle?.brand, booking.vehicle?.model, booking.vehicle?.year, booking.vehicle?.registration_number].filter(Boolean).join(" · ") }}</p>
                </div>
                <div>
                    <p class="theme-form-label">{{ t("bookings.customer") }}</p>
                    <p class="mt-1 font-semibold">{{ booking.party?.name || "-" }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ booking.party?.phone || "-" }}</p>
                </div>
                <div><p class="theme-form-label">{{ t("bookings.date") }}</p><p class="mt-1">{{ booking.booked_at }}</p></div>
                <div><p class="theme-form-label">{{ t("bookings.expiry") }}</p><p class="mt-1">{{ booking.expires_at }}</p></div>
                <div><p class="theme-form-label">{{ t("bookings.token_amount") }}</p><p class="mt-1 font-semibold">{{ formatMoney(booking.token_amount) }}</p></div>
                <div><p class="theme-form-label">{{ t("bookings.token_received") }}</p><p class="mt-1 font-semibold">{{ formatMoney(booking.token_received) }}</p></div>
                <div v-if="booking.sale_invoice"><p class="theme-form-label">{{ t("bookings.converted_sale") }}</p><p class="mt-1">{{ booking.sale_invoice }}</p></div>
                <div v-if="booking.notes" class="sm:col-span-2"><p class="theme-form-label">{{ t("bookings.notes") }}</p><p class="mt-1 whitespace-pre-line">{{ booking.notes }}</p></div>
            </div>
        </section>

        <section v-if="booking.token_resolution" class="theme-table-card mt-4 p-5">
            <h2 class="theme-form-section-title">{{ t("bookings.token_resolution") }}</h2>
            <p class="mt-2 text-sm">{{ t(`bookings.token_resolutions.${booking.token_resolution}`) }}</p>
            <p v-if="booking.token_resolution_reason" class="mt-2 whitespace-pre-line text-sm">{{ booking.token_resolution_reason }}</p>
            <p v-if="booking.token_resolved_at" class="mt-2 text-xs text-slate-500">{{ booking.token_resolved_at }} · {{ booking.token_resolved_by || "-" }}</p>
        </section>

        <section v-if="booking.status === 'cancelled'" class="theme-table-card mt-4 p-5">
            <h2 class="theme-form-section-title">{{ t("bookings.statuses.cancelled") }}</h2>
            <p class="mt-2 text-sm">{{ booking.cancelled_at }} · {{ booking.cancelled_by || "-" }}</p>
            <p class="mt-2 whitespace-pre-line text-sm">{{ booking.cancellation_reason }}</p>
        </section>

        <section class="theme-table-card mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("bookings.payment_history") }}</h2></div>
            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead><tr class="theme-table-header">
                        <th class="theme-table-header-cell">{{ t("bookings.payment_number") }}</th>
                        <th class="theme-table-header-cell">{{ t("bookings.date") }}</th>
                        <th class="theme-table-header-cell">{{ t("bookings.payment_method") }}</th>
                        <th class="theme-table-header-cell text-end">{{ t("bookings.amount") }}</th>
                        <th class="theme-table-header-cell">{{ t("bookings.receipt") }}</th>
                    </tr></thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="payment in booking.payments" :key="payment.id" class="theme-table-row">
                            <td class="theme-table-cell">{{ payment.payment_number }}</td>
                            <td class="theme-table-cell">{{ payment.paid_at }}</td>
                            <td class="theme-table-cell">{{ t(`payments.types.${payment.payment_type}`) }} · {{ t(`purchases.methods.${payment.method}`) }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(payment.amount) }}</td>
                            <td class="theme-table-cell"><Link :href="route('payments.receipt', payment.id)" class="theme-table-action-btn hover:text-sky-600">{{ t("bookings.print_receipt") }}</Link></td>
                        </tr>
                        <tr v-if="booking.payments.length === 0"><td colspan="5" class="theme-table-empty">{{ t("bookings.no_payments") }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="canResolveToken" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("bookings.resolve_token") }}</h2></div>
            <form class="theme-form-body grid gap-3 sm:grid-cols-2" @submit.prevent="resolveToken">
                <div>
                    <label for="booking-resolution" class="theme-form-label">{{ t("bookings.resolution_action") }}</label>
                    <select id="booking-resolution" v-model="resolutionForm.resolution" class="theme-form-input w-full" required>
                        <option value="refund">{{ t("bookings.refund_token") }}</option>
                        <option value="retain">{{ t("bookings.retain_token") }}</option>
                    </select>
                </div>
                <div v-if="resolutionForm.resolution === 'refund'">
                    <label for="booking-refund-method" class="theme-form-label">{{ t("bookings.refund_method") }}</label>
                    <select id="booking-refund-method" v-model="resolutionForm.method" class="theme-form-input w-full" required>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                    </select>
                    <InputError :message="resolutionForm.errors.method" class="mt-1" />
                </div>
                <div v-if="resolutionForm.resolution === 'refund'">
                    <label for="booking-refund-reference" class="theme-form-label">{{ t("bookings.refund_reference") }}</label>
                    <input id="booking-refund-reference" v-model="resolutionForm.reference" class="theme-form-input w-full" maxlength="255" />
                </div>
                <div class="sm:col-span-2">
                    <label for="booking-resolution-reason" class="theme-form-label">{{ t("bookings.resolution_reason") }}</label>
                    <textarea id="booking-resolution-reason" v-model="resolutionForm.reason" rows="2" class="theme-form-input w-full" required />
                    <InputError :message="resolutionForm.errors.reason || resolutionForm.errors.booking" class="mt-1" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="theme-btn-primary" :disabled="resolutionForm.processing">{{ t("bookings.save_resolution") }}</button>
                </div>
            </form>
        </section>

        <section v-if="canCancel" class="theme-form-card print:hidden mt-4">
            <div class="theme-form-section-header"><h2 class="theme-form-section-title">{{ t("bookings.cancel_booking") }}</h2></div>
            <form class="theme-form-body space-y-3" @submit.prevent="cancelBooking">
                <p class="text-sm text-amber-700 dark:text-amber-300">{{ t("bookings.cancel_warning") }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="booking-cancel-method" class="theme-form-label">{{ t("bookings.refund_method") }}</label>
                        <select id="booking-cancel-method" v-model="cancelForm.refund_method" class="theme-form-input w-full" required>
                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                        </select>
                        <InputError :message="cancelForm.errors.refund_method" class="mt-1" />
                    </div>
                    <div>
                        <label for="booking-cancel-reference" class="theme-form-label">{{ t("bookings.refund_reference") }}</label>
                        <input id="booking-cancel-reference" v-model="cancelForm.refund_reference" class="theme-form-input w-full" maxlength="255" />
                    </div>
                </div>
                <div>
                    <label for="booking-cancel-reason" class="theme-form-label">{{ t("bookings.cancel_reason") }}</label>
                    <textarea id="booking-cancel-reason" v-model="cancelForm.reason" rows="2" class="theme-form-input w-full" required />
                    <InputError :message="cancelForm.errors.reason || cancelForm.errors.booking" class="mt-1" />
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="theme-btn-danger" :disabled="cancelForm.processing">{{ t("bookings.confirm_cancel") }}</button>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
