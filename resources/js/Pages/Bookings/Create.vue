<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import VehicleSearchSelect from "@/Components/VehicleSearchSelect.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import { useI18n } from "@/composables/useI18n";
import { vehicleDisplayName } from "@/utils/vehicleDisplay";

const props = defineProps({
    customers: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    defaultBookedAt: { type: String, required: true },
    defaultExpiresAt: { type: String, required: true },
});

const { t } = useI18n();
const form = useForm({
    customer_id: "",
    vehicle_id: "",
    booked_at: props.defaultBookedAt,
    expires_at: props.defaultExpiresAt,
    token_amount: "",
    payment_method: "cash",
    payment_reference: "",
    notes: "",
});
const selectedVehicle = computed(() => props.vehicles.find((vehicle) => String(vehicle.id) === String(form.vehicle_id)));
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(Number(value || 0));
const submit = () => {
    if (!form.vehicle_id) {
        form.setError("vehicle_id", t("purchases.vehicle_required"));
        return;
    }

    form.post(route("bookings.store"), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('bookings.create_title')" />
        <FlashMessage />

        <div class="-mt-2 mb-2">
            <PageHeader
                :title="t('bookings.create_title')"
                :subtitle="t('bookings.create_subtitle')"
                class="!mb-0"
            >
                <Link
                    :href="route('bookings.index')"
                    class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs"
                >
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    {{ t("common.back") }}
                </Link>
            </PageHeader>
        </div>

        <section class="theme-form-card theme-split-form-card w-full">
            <form class="theme-form-body space-y-4" @submit.prevent="submit">
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="booking-customer" class="theme-form-label">{{ t("bookings.customer") }}</label>
                        <select id="booking-customer" v-model="form.customer_id" class="theme-form-input w-full" required>
                            <option value="">{{ t("bookings.select_customer") }}</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.name }} - {{ customer.phone }}</option>
                        </select>
                        <InputError :message="form.errors.customer_id" class="mt-1" />
                    </div>
                    <div>
                        <label for="booking-vehicle" class="theme-form-label">{{ t("bookings.vehicle") }}</label>
                        <VehicleSearchSelect
                            id="booking-vehicle"
                            v-model="form.vehicle_id"
                            :vehicles="vehicles"
                            :placeholder="t('purchases.vehicle_search_placeholder')"
                            :no-results-text="t('purchases.no_vehicles_match')"
                            :aria-label="t('bookings.vehicle')"
                            @update:model-value="form.clearErrors('vehicle_id')"
                        />
                        <InputError :message="form.errors.vehicle_id" class="mt-1" />
                    </div>
                    <div v-if="selectedVehicle" class="rounded border border-slate-200 p-3 text-sm dark:border-slate-700 md:col-span-2">
                        <p class="font-semibold">{{ vehicleDisplayName(selectedVehicle) }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-slate-600 dark:text-slate-300 sm:grid-cols-3">
                            <p><span class="theme-text-muted">{{ t("vehicles.model") }}:</span> {{ selectedVehicle.model || "-" }}</p>
                            <p><span class="theme-text-muted">{{ t("vehicles.engine_number") }}:</span> {{ selectedVehicle.engine_number || "-" }}</p>
                            <p><span class="theme-text-muted">{{ t("vehicles.chassis_number") }}:</span> {{ selectedVehicle.chassis_number || "-" }}</p>
                            <p><span class="theme-text-muted">{{ t("vehicles.color") }}:</span> {{ selectedVehicle.color || "-" }}</p>
                            <p><span class="theme-text-muted">{{ t("vehicles.year") }}:</span> {{ selectedVehicle.year || "-" }}</p>
                            <p><span class="theme-text-muted">{{ t("vehicles.registration_number") }}:</span> {{ selectedVehicle.registration_number || "-" }}</p>
                        </div>
                        <p v-if="selectedVehicle.price" class="mt-1 text-slate-600 dark:text-slate-300">{{ t("bookings.asking_price") }}: {{ formatMoney(selectedVehicle.price) }}</p>
                    </div>
                    <div>
                        <label for="booking-date" class="theme-form-label">{{ t("bookings.date") }}</label>
                        <input id="booking-date" v-model="form.booked_at" type="datetime-local" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.booked_at" class="mt-1" />
                    </div>
                    <div>
                        <label for="booking-expiry" class="theme-form-label">{{ t("bookings.expiry") }}</label>
                        <input id="booking-expiry" v-model="form.expires_at" type="datetime-local" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.expires_at" class="mt-1" />
                    </div>
                    <div>
                        <label for="booking-token" class="theme-form-label">{{ t("bookings.token_amount") }}</label>
                        <input id="booking-token" v-model="form.token_amount" type="number" min="0.01" step="0.01" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.token_amount" class="mt-1" />
                    </div>
                    <div>
                        <label for="booking-method" class="theme-form-label">{{ t("bookings.payment_method") }}</label>
                        <select id="booking-method" v-model="form.payment_method" class="theme-form-input w-full" required>
                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                        </select>
                        <InputError :message="form.errors.payment_method" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="booking-reference" class="theme-form-label">{{ t("bookings.payment_reference") }}</label>
                        <input id="booking-reference" v-model="form.payment_reference" class="theme-form-input w-full" maxlength="255" />
                        <InputError :message="form.errors.payment_reference" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="booking-notes" class="theme-form-label">{{ t("bookings.notes") }}</label>
                        <textarea id="booking-notes" v-model="form.notes" rows="3" class="theme-form-input w-full" />
                        <InputError :message="form.errors.notes" class="mt-1" />
                    </div>
                </div>
                <div class="flex justify-center gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                    <Link :href="route('bookings.index')" class="theme-btn-secondary">{{ t("common.cancel") }}</Link>
                    <button type="submit" class="theme-btn-primary" :disabled="form.processing">{{ t("bookings.create_button") }}</button>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>