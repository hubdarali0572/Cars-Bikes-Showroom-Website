<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import VehicleSearchSelect from "@/Components/VehicleSearchSelect.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { vehicleDisplayName } from "@/utils/vehicleDisplay";

const props = defineProps({
    suppliers: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    defaultPurchasedAt: { type: String, required: true },
});

const { t } = useI18n();
const form = useForm({
    supplier_id: "",
    vehicle_id: "",
    purchased_at: props.defaultPurchasedAt,
    purchase_price: "",
    additional_charges: "0.00",
    initial_payment: "0.00",
    payment_method: "cash",
    payment_reference: "",
    notes: "",
    attachment: null,
});

const selectedVehicle = computed(() =>
    props.vehicles.find((vehicle) => String(vehicle.id) === String(form.vehicle_id)),
);

const hasPositivePrice = (value) => {
    const n = Number(value);
    return Number.isFinite(n) && n > 0;
};

watch(
    () => form.vehicle_id,
    (vehicleId) => {
        form.clearErrors("purchase_price");
        const vehicle = props.vehicles.find((item) => String(item.id) === String(vehicleId));
        if (!vehicle) {
            form.purchase_price = "";
            return;
        }
        if (hasPositivePrice(vehicle.purchase_price)) {
            form.purchase_price = String(vehicle.purchase_price);
        } else {
            form.purchase_price = "";
            form.setError("purchase_price", t("purchases.vehicle_purchase_price_missing"));
        }
    },
    { immediate: true },
);
const totalAmount = computed(
    () =>
        (Number(form.purchase_price) || 0) +
        (Number(form.additional_charges) || 0),
);
const dueAmount = computed(
    () => Math.max(0, totalAmount.value - (Number(form.initial_payment) || 0)),
);
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const submit = () => {
    form.clearErrors("vehicle_id", "purchase_price");
    if (!form.vehicle_id) {
        form.setError("vehicle_id", t("purchases.vehicle_required"));
        return;
    }
    if (!hasPositivePrice(form.purchase_price)) {
        form.setError("purchase_price", t("purchases.vehicle_purchase_price_missing"));
        return;
    }

    form.post(route("purchases.store"), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('purchases.create_title')" />
        <FlashMessage />

        <div class="-mt-2 mb-2">
            <PageHeader
                :title="t('purchases.create_title')"
                :subtitle="t('purchases.create_subtitle')"
                class="!mb-0"
            >
                <Link
                    :href="route('purchases.index')"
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
                        <label for="purchase-supplier" class="theme-form-label">{{ t("purchases.supplier") }}</label>
                        <select id="purchase-supplier" v-model="form.supplier_id" class="theme-form-input w-full" required>
                            <option value="">{{ t("purchases.select_supplier") }}</option>
                            <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                                {{ supplier.name }} - {{ supplier.phone }}
                            </option>
                        </select>
                        <InputError :message="form.errors.supplier_id" class="mt-1" />
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ t("purchases.supplier_dropdown_hint") }}
                            <Link :href="route('parties.index')" class="font-medium text-sky-600 hover:text-sky-700 dark:text-sky-400">
                                {{ t("parties.title") }}
                            </Link>
                        </p>
                    </div>
                    <div>
                        <label for="purchase-vehicle" class="theme-form-label">{{ t("purchases.vehicle") }}</label>
                        <VehicleSearchSelect
                            id="purchase-vehicle"
                            v-model="form.vehicle_id"
                            :vehicles="vehicles"
                            :placeholder="t('purchases.vehicle_search_placeholder')"
                            :no-results-text="t('purchases.no_vehicles_match')"
                            :aria-label="t('purchases.vehicle')"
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
                    </div>
                    <div>
                        <label for="purchase-date" class="theme-form-label">{{ t("purchases.date") }}</label>
                        <input id="purchase-date" v-model="form.purchased_at" type="datetime-local" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.purchased_at" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-price" class="theme-form-label">{{ t("purchases.purchase_price") }}</label>
                        <input id="purchase-price" v-model="form.purchase_price" type="number" min="0" step="0.01" class="theme-form-input w-full bg-slate-50 dark:bg-slate-800/60" readonly />
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ t("purchases.auto_filled_from_vehicle") }}</p>
                        <InputError :message="form.errors.purchase_price" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-charges" class="theme-form-label">{{ t("purchases.additional_charges") }}</label>
                        <input id="purchase-charges" v-model="form.additional_charges" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                        <InputError :message="form.errors.additional_charges" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-initial-payment" class="theme-form-label">{{ t("purchases.initial_payment") }}</label>
                        <input id="purchase-initial-payment" v-model="form.initial_payment" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                        <InputError :message="form.errors.initial_payment" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-payment-method" class="theme-form-label">{{ t("purchases.payment_method") }}</label>
                        <select id="purchase-payment-method" v-model="form.payment_method" class="theme-form-input w-full">
                            <option v-for="method in paymentMethods" :key="method" :value="method">
                                {{ t(`purchases.methods.${method}`) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.payment_method" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-reference" class="theme-form-label">{{ t("purchases.payment_reference") }}</label>
                        <input id="purchase-reference" v-model="form.payment_reference" class="theme-form-input w-full" maxlength="255" />
                        <InputError :message="form.errors.payment_reference" class="mt-1" />
                    </div>
                    <div class="rounded bg-slate-50 p-3 text-sm dark:bg-slate-800 md:col-span-2">
                        <div class="flex justify-between gap-4">
                            <span>{{ t("purchases.total") }}</span>
                            <strong>{{ formatMoney(totalAmount) }}</strong>
                        </div>
                        <div class="mt-1 flex justify-between gap-4">
                            <span>{{ t("purchases.remaining_due") }}</span>
                            <strong>{{ formatMoney(dueAmount) }}</strong>
                        </div>
                        <InputError :message="form.errors.purchase_price" class="mt-2" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="purchase-notes" class="theme-form-label">{{ t("purchases.notes") }}</label>
                        <textarea id="purchase-notes" v-model="form.notes" rows="3" class="theme-form-input w-full" />
                        <InputError :message="form.errors.notes" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="purchase-attachment" class="theme-form-label">{{ t("purchases.attachment") }}</label>
                        <input id="purchase-attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" class="theme-form-input w-full" @input="form.attachment = $event.target.files[0]" />
                        <InputError :message="form.errors.attachment" class="mt-1" />
                    </div>
                </div>
                <div class="flex justify-center gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                    <Link :href="route('purchases.index')" class="theme-btn-secondary">{{ t("common.cancel") }}</Link>
                    <button type="submit" class="theme-btn-primary" :disabled="form.processing">
                        {{ t("purchases.create_button") }}
                    </button>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
