<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import VehicleSearchSelect from "@/Components/VehicleSearchSelect.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { vehicleDisplayName } from "@/utils/vehicleDisplay";

const props = defineProps({
    customers: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    defaultSoldAt: { type: String, required: true },
    booking: { type: Object, default: null },
});

const { t } = useI18n();
const bookingVehicle = props.booking
    ? props.vehicles.find((vehicle) => String(vehicle.id) === String(props.booking.vehicle_id))
    : null;
const vehicleAskingPrice = (v) => v?.price_note ?? v?.price ?? "";
const bookingVehicleSalePrice = (v) => {
    if (!v) return "";
    const raw = vehicleAskingPrice(v);
    const n = Number(String(raw).replace(/,/g, ""));
    return Number.isFinite(n) && n > 0 ? String(n) : "";
};
const form = useForm({
    booking_id: props.booking?.id ?? "",
    customer_id: props.booking?.customer_id ?? "",
    vehicle_id: props.booking?.vehicle_id ?? "",
    sold_at: props.defaultSoldAt,
    sale_price: bookingVehicleSalePrice(bookingVehicle),
    discount: "0.00",
    payment_type: "full",
    down_payment: "0.00",
    markup_amount: "0.00",
    installment_months: 12,
    initial_payment: "0.00",
    payment_method: "cash",
    payment_reference: "",
    notes: "",
});

const showConfirmModal = ref(false);

const selectedVehicle = computed(() =>
    props.vehicles.find((vehicle) => String(vehicle.id) === String(form.vehicle_id)),
);
const selectedVehicleName = computed(() =>
    selectedVehicle.value ? vehicleDisplayName(selectedVehicle.value) : t("sales.select_vehicle"),
);
const totalAmount = computed(
    () => Math.max(0, (Number(form.sale_price) || 0) - (Number(form.discount) || 0)),
);
const tokenAmount = computed(() => Number(props.booking?.token_amount || 0));
const isInstallment = computed(() => form.payment_type === "installment");
const downPayment = computed(() => (isInstallment.value ? (Number(form.down_payment) || 0) : (Number(form.initial_payment) || 0)));
const markupAmount = computed(() => (isInstallment.value ? (Number(form.markup_amount) || 0) : 0));
const remainingPrincipal = computed(() => Math.max(0, totalAmount.value - (Number(form.down_payment) || 0)));
const installmentPayable = computed(() => Math.max(0, remainingPrincipal.value + markupAmount.value));
const monthlyInstallment = computed(() => {
    const months = Number(form.installment_months) || 0;
    return months > 0 ? installmentPayable.value / months : 0;
});
const dueAmount = computed(() =>
    isInstallment.value
        ? Math.max(0, installmentPayable.value - tokenAmount.value)
        : Math.max(0, totalAmount.value - tokenAmount.value - (Number(form.initial_payment) || 0)),
);
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const hasPositivePrice = (value) => {
    const n = Number(value);
    return Number.isFinite(n) && n > 0;
};

watch(
    () => form.vehicle_id,
    (vehicleId) => {
        form.clearErrors("sale_price");
        const vehicle = props.vehicles.find((item) => String(item.id) === String(vehicleId));
        if (!vehicle) {
            form.sale_price = "";
            return;
        }
        const raw = vehicleAskingPrice(vehicle);
        const numeric =
            raw !== null &&
            raw !== undefined &&
            String(raw).trim() !== "" &&
            !Number.isNaN(Number(String(raw).replace(/,/g, "")))
                ? Number(String(raw).replace(/,/g, ""))
                : NaN;
        if (Number.isFinite(numeric) && numeric > 0) {
            form.sale_price = String(numeric);
        } else {
            form.sale_price = "";
        }
    },
    { immediate: !props.booking },
);

const openConfirm = () => {
    if (form.processing) return;
    form.clearErrors("vehicle_id", "sale_price");
    if (!form.vehicle_id) {
        form.setError("vehicle_id", t("purchases.vehicle_required"));
        return;
    }
    if (!hasPositivePrice(form.sale_price)) {
        form.setError("sale_price", t("sales.vehicle_sale_price_missing"));
        return;
    }
    showConfirmModal.value = true;
};

const closeConfirm = () => {
    if (form.processing) return;
    showConfirmModal.value = false;
};

const submit = () => {
    if (form.processing) return;
    form.clearErrors("vehicle_id", "sale_price");
    if (!form.vehicle_id) {
        showConfirmModal.value = false;
        form.setError("vehicle_id", t("purchases.vehicle_required"));
        return;
    }
    if (!hasPositivePrice(form.sale_price)) {
        showConfirmModal.value = false;
        form.setError("sale_price", t("sales.vehicle_sale_price_missing"));
        return;
    }

    form.post(route("sales.store"), {
        preserveScroll: true,
        onSuccess: () => {
            showConfirmModal.value = false;
        },
        onError: () => {
            showConfirmModal.value = false;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('sales.create_title')" />
        <FlashMessage />

        <div class="-mt-2 mb-2">
            <PageHeader
                :title="t('sales.create_title')"
                :subtitle="t('sales.create_subtitle')"
                class="!mb-0"
            >
                <Link
                    :href="route('sales.index')"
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
            <form class="theme-form-body space-y-4" @submit.prevent="openConfirm">
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="sale-customer" class="theme-form-label">{{ t("sales.customer") }}</label>
                        <select id="sale-customer" v-model="form.customer_id" class="theme-form-input w-full" required :disabled="Boolean(booking)">
                            <option value="">{{ t("sales.select_customer") }}</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                {{ customer.name }} - {{ customer.phone }}
                            </option>
                        </select>
                        <InputError :message="form.errors.customer_id" class="mt-1" />
                    </div>
                    <div>
                        <label for="sale-vehicle" class="theme-form-label">{{ t("sales.vehicle") }}</label>
                        <VehicleSearchSelect
                            id="sale-vehicle"
                            v-model="form.vehicle_id"
                            :vehicles="vehicles"
                            :placeholder="t('purchases.vehicle_search_placeholder')"
                            :no-results-text="t('purchases.no_vehicles_match')"
                            :aria-label="t('sales.vehicle')"
                            :disabled="Boolean(booking)"
                            @update:model-value="form.clearErrors('vehicle_id')"
                        />
                        <InputError :message="form.errors.vehicle_id" class="mt-1" />
                    </div>
                </div>
                <div v-if="selectedVehicle" class="rounded border border-slate-200 p-3 text-sm dark:border-slate-700">
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-slate-600 dark:text-slate-300 sm:grid-cols-3">
                        <p><span class="theme-text-muted">{{ t("vehicles.model") }}:</span> {{ selectedVehicle.model || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.engine_number") }}:</span> {{ selectedVehicle.engine_number || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.color") }}:</span> {{ selectedVehicle.color || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.year") }}:</span> {{ selectedVehicle.year || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.registration_number") }}:</span> {{ selectedVehicle.registration_number || "-" }}</p>
                        <p><span class="theme-text-muted">Asking Price:</span> {{ hasPositivePrice(selectedVehicle.price) ? formatMoney(selectedVehicle.price) : "-" }}</p>
                    </div>
                </div>
                <div v-if="booking" class="rounded border border-sky-200 bg-sky-50 p-3 text-sm dark:border-sky-900 dark:bg-sky-950">
                    <p class="font-semibold">{{ t("bookings.convert_to_sale") }} — {{ booking.booking_number }}</p>
                    <p class="mt-1">{{ t("bookings.token_credit") }}: {{ formatMoney(tokenAmount) }}</p>
                </div>
                <div class="grid gap-3 md:grid-cols-3">
                    <div>
                        <label for="sale-date" class="theme-form-label">{{ t("sales.date") }}</label>
                        <input id="sale-date" v-model="form.sold_at" type="datetime-local" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.sold_at" class="mt-1" />
                    </div>
                    <div>
                        <label for="sale-price" class="theme-form-label">{{ t("sales.sale_price") }}</label>
                        <input id="sale-price" v-model="form.sale_price" type="number" min="0.01" step="0.01" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.sale_price" class="mt-1" />
                    </div>
                    <div>
                        <label for="sale-discount" class="theme-form-label">{{ t("sales.discount") }}</label>
                        <input id="sale-discount" v-model="form.discount" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                        <InputError :message="form.errors.discount" class="mt-1" />
                    </div>
                    <div>
                        <label for="sale-payment-type" class="theme-form-label">Payment Type</label>
                        <select id="sale-payment-type" v-model="form.payment_type" class="theme-form-input w-full">
                            <option value="full">Full Payment</option>
                            <option value="installment">Installment Payment</option>
                        </select>
                        <InputError :message="form.errors.payment_type" class="mt-1" />
                    </div>
                    <template v-if="isInstallment">
                        <div>
                            <label for="sale-down-payment" class="theme-form-label">Down Payment</label>
                            <input id="sale-down-payment" v-model="form.down_payment" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                            <InputError :message="form.errors.down_payment" class="mt-1" />
                        </div>
                        <div>
                            <label for="sale-markup" class="theme-form-label">Markup Amount</label>
                            <input id="sale-markup" v-model="form.markup_amount" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                            <InputError :message="form.errors.markup_amount" class="mt-1" />
                        </div>
                        <div>
                            <label for="sale-months" class="theme-form-label">Duration (Months)</label>
                            <input id="sale-months" v-model.number="form.installment_months" type="number" min="1" step="1" class="theme-form-input w-full" />
                            <InputError :message="form.errors.installment_months" class="mt-1" />
                        </div>
                    </template>
                    <div v-if="!isInstallment">
                        <label for="sale-initial-payment" class="theme-form-label">{{ t("sales.initial_payment") }}</label>
                        <input id="sale-initial-payment" v-model="form.initial_payment" type="number" min="0" step="0.01" :max="Math.max(0, totalAmount - tokenAmount)" class="theme-form-input w-full" />
                        <InputError :message="form.errors.initial_payment" class="mt-1" />
                    </div>
                    <div>
                        <label for="sale-payment-method" class="theme-form-label">{{ t("sales.payment_method") }}</label>
                        <select id="sale-payment-method" v-model="form.payment_method" class="theme-form-input w-full">
                            <option v-for="method in paymentMethods" :key="method" :value="method">
                                {{ t(`purchases.methods.${method}`) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.payment_method" class="mt-1" />
                    </div>
                    <div class="rounded bg-slate-50 p-3 text-sm dark:bg-slate-800 md:col-span-3">
                        <div class="flex justify-between gap-4">
                            <span>{{ t("sales.total") }}</span>
                            <strong>{{ formatMoney(totalAmount) }}</strong>
                        </div>
                        <div v-if="booking" class="mt-1 flex justify-between gap-4">
                            <span>{{ t("bookings.token_credit") }}</span>
                            <strong>{{ formatMoney(tokenAmount) }}</strong>
                        </div>
                        <template v-if="isInstallment">
                            <div class="mt-1 flex justify-between gap-4">
                                <span>Down Payment</span>
                                <strong>{{ formatMoney(form.down_payment) }}</strong>
                            </div>
                            <div class="mt-1 flex justify-between gap-4">
                                <span>Remaining Principal</span>
                                <strong>{{ formatMoney(remainingPrincipal) }}</strong>
                            </div>
                            <div class="mt-1 flex justify-between gap-4">
                                <span>Markup</span>
                                <strong>{{ formatMoney(markupAmount) }}</strong>
                            </div>
                            <div class="mt-1 flex justify-between gap-4">
                                <span>Total Installment Payable</span>
                                <strong>{{ formatMoney(installmentPayable) }}</strong>
                            </div>
                            <div class="mt-1 flex justify-between gap-4">
                                <span>Monthly Installment ({{ form.installment_months || 0 }} months)</span>
                                <strong>{{ formatMoney(monthlyInstallment) }}</strong>
                            </div>
                        </template>
                        <div class="mt-1 flex justify-between gap-4">
                            <span>{{ isInstallment ? 'Remaining Receivable' : t("sales.due") }}</span>
                            <strong>{{ formatMoney(dueAmount) }}</strong>
                        </div>
                    </div>
                    <div class="md:col-span-3">
                        <label for="sale-notes" class="theme-form-label">{{ t("sales.notes") }}</label>
                        <textarea id="sale-notes" v-model="form.notes" rows="3" class="theme-form-input w-full" />
                        <InputError :message="form.errors.notes" class="mt-1" />
                    </div>
                </div>
                <div class="flex justify-center gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                    <Link :href="route('sales.index')" class="theme-btn-secondary">{{ t("common.cancel") }}</Link>
                    <button type="submit" class="theme-btn-primary" :disabled="form.processing">
                        {{ t("sales.create_button") }}
                    </button>
                </div>
            </form>
        </section>

        <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-lg bg-white p-5 shadow-xl dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ t("sales.confirm_sale_title") }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ t("sales.confirm_sale_message") }}</p>
                <div class="mt-4 rounded border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ t("sales.vehicle") }}:</span>
                    <span class="ms-1 font-semibold text-slate-900 dark:text-slate-100">{{ selectedVehicleName }}</span>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="theme-btn-secondary" :disabled="form.processing" @click="closeConfirm">{{ t("common.no") }}</button>
                    <button type="button" class="theme-btn-primary" :disabled="form.processing" @click="submit">
                        {{ form.processing ? t("common.saving") : t("common.yes") }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
