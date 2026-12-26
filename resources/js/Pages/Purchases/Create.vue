<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import VehicleSearchSelect from "@/Components/VehicleSearchSelect.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    suppliers: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    models: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    defaultPurchasedAt: { type: String, required: true },
});

const { t } = useI18n();
const form = useForm({
    supplier_id: "",
    vehicle_mode: "existing",
    vehicle_id: "",
    new_vehicle_category_id: "",
    new_vehicle_brand_id: "",
    new_vehicle_model_id: "",
    new_vehicle_title: "",
    new_vehicle_year: "",
    new_vehicle_condition: "Used",
    new_vehicle_color: "",
    new_vehicle_registration_number: "",
    new_vehicle_registration_city: "",
    new_vehicle_engine_number: "",
    new_vehicle_chassis_number: "",
    new_vehicle_asking_price: "",
    purchased_at: props.defaultPurchasedAt,
    purchase_price: "",
    additional_charges: "0.00",
    payment_type: "full",
    down_payment: "0.00",
    markup_amount: "0.00",
    installment_months: 12,
    initial_payment: "0.00",
    payment_method: "cash",
    payment_reference: "",
    notes: "",
    attachment: null,
    items: null,
});

const extraVehicles = ref([]);

const newVehiclePayloadKeys = [
    "new_vehicle_category_id", "new_vehicle_brand_id", "new_vehicle_model_id",
    "new_vehicle_title", "new_vehicle_year", "new_vehicle_condition", "new_vehicle_color",
    "new_vehicle_registration_number", "new_vehicle_registration_city",
    "new_vehicle_engine_number", "new_vehicle_chassis_number", "new_vehicle_asking_price",
];

const newVehicleRow = () => ({
    mode: "existing",
    vehicle_id: "",
    purchase_price: "",
    additional_charges: "0.00",
    new_vehicle_category_id: "",
    new_vehicle_brand_id: "",
    new_vehicle_model_id: "",
    new_vehicle_title: "",
    new_vehicle_year: "",
    new_vehicle_condition: "Used",
    new_vehicle_color: "",
    new_vehicle_registration_number: "",
    new_vehicle_registration_city: "",
    new_vehicle_engine_number: "",
    new_vehicle_chassis_number: "",
    new_vehicle_asking_price: "",
});

const addVehicleRow = () => extraVehicles.value.push(newVehicleRow());
const removeVehicleRow = (index) => extraVehicles.value.splice(index, 1);

const filteredBrandsFor = (categoryId) => {
    if (!categoryId) return [];
    const catId = String(categoryId);
    const category = props.categories.find((c) => String(c.id) === catId);
    const catTokens = [category?.name, category?.slug]
        .filter(Boolean)
        .map((v) => String(v).toLowerCase());

    const brandIdsFromModels = new Set(
        props.models
            .filter((m) => String(m.category_id) === catId)
            .map((m) => String(m.brand_id)),
    );

    return props.brands.filter((brand) => {
        if (brandIdsFromModels.has(String(brand.id))) return true;
        const brandType = String(brand.type || "").toLowerCase().trim();
        if (!brandType) return false;
        return catTokens.some((tok) => tok === brandType || tok.includes(brandType) || brandType.includes(tok));
    });
};
const filteredModelsFor = (categoryId, brandId) => {
    if (!categoryId || !brandId) return [];
    return props.models.filter(
        (m) => String(m.category_id) === String(categoryId) && String(m.brand_id) === String(brandId),
    );
};

const availableVehiclesFor = (row) => {
    const chosen = new Set(
        [isNewVehicle.value ? "" : form.vehicle_id, ...extraVehicles.value.map((item) => (item.mode === "new" ? "" : item.vehicle_id))]
            .filter(Boolean)
            .map((id) => String(id))
            .filter((id) => id !== String(row.vehicle_id)),
    );
    return props.vehicles.filter((vehicle) => !chosen.has(String(vehicle.id)));
};

const clearRowError = (index, field) => {
    form.clearErrors(`items.${index + 1}.${field}`, "items");
};

const onRowVehicleChange = (row, index) => {
    clearRowError(index, "vehicle_id");
    clearRowError(index, "purchase_price");
    const vehicle = props.vehicles.find((item) => String(item.id) === String(row.vehicle_id));
    row.purchase_price = vehicle && hasPositivePrice(vehicle.purchase_price)
        ? String(vehicle.purchase_price)
        : "";
};

const onRowCategoryChange = (row) => {
    row.new_vehicle_brand_id = "";
    row.new_vehicle_model_id = "";
    row.new_vehicle_title = "";
};
const onRowBrandChange = (row) => {
    row.new_vehicle_model_id = "";
    const brand = props.brands.find((b) => String(b.id) === String(row.new_vehicle_brand_id))?.name || "";
    const model = props.models.find((m) => String(m.id) === String(row.new_vehicle_model_id))?.name || "";
    const suggested = [brand, model, row.new_vehicle_year].filter(Boolean).join(" ").trim();
    if (suggested) row.new_vehicle_title = suggested;
};

const isNewVehicle = computed(() => form.vehicle_mode === "new");
const filteredBrands = computed(() => {
    if (!form.new_vehicle_category_id) return [];
    const catId = String(form.new_vehicle_category_id);
    const category = props.categories.find((c) => String(c.id) === catId);
    const catTokens = [category?.name, category?.slug]
        .filter(Boolean)
        .map((v) => String(v).toLowerCase());

    const brandIdsFromModels = new Set(
        props.models
            .filter((m) => String(m.category_id) === catId)
            .map((m) => String(m.brand_id)),
    );

    return props.brands.filter((brand) => {
        if (brandIdsFromModels.has(String(brand.id))) return true;
        const brandType = String(brand.type || "").toLowerCase().trim();
        if (!brandType) return false;
        return catTokens.some((tok) => tok === brandType || tok.includes(brandType) || brandType.includes(tok));
    });
});
const filteredModels = computed(() => {
    if (!form.new_vehicle_category_id || !form.new_vehicle_brand_id) return [];
    const catId = String(form.new_vehicle_category_id);
    const brandId = String(form.new_vehicle_brand_id);
    return props.models.filter(
        (m) => String(m.category_id) === catId && String(m.brand_id) === brandId,
    );
});
const onNewCategoryChange = () => {
    form.new_vehicle_brand_id = "";
    form.new_vehicle_model_id = "";
    form.new_vehicle_title = "";
};
const onNewBrandChange = () => {
    form.new_vehicle_model_id = "";
};
watch(
    () => [form.new_vehicle_brand_id, form.new_vehicle_model_id, form.new_vehicle_year],
    () => {
        if (!isNewVehicle.value) return;
        const brand = props.brands.find((b) => String(b.id) === String(form.new_vehicle_brand_id))?.name || "";
        const model = props.models.find((m) => String(m.id) === String(form.new_vehicle_model_id))?.name || "";
        const year = form.new_vehicle_year || "";
        const suggested = [brand, model, year].filter(Boolean).join(" ").trim();
        if (suggested) {
            form.new_vehicle_title = suggested;
        }
    },
);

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
        }
    },
    { immediate: true },
);
const lineRows = computed(() => [
    {
        purchase_price: form.purchase_price,
        additional_charges: form.additional_charges,
    },
    ...extraVehicles.value,
]);
const isMultiVehicle = computed(() => extraVehicles.value.length > 0);
const totalAmount = computed(() =>
    lineRows.value.reduce(
        (sum, row) =>
            sum + (Number(row.purchase_price) || 0) + (Number(row.additional_charges) || 0),
        0,
    ),
);
const isInstallment = computed(() => form.payment_type === "installment");
const markupAmount = computed(() => (isInstallment.value ? (Number(form.markup_amount) || 0) : 0));
const remainingPrincipal = computed(() => Math.max(0, totalAmount.value - (Number(form.down_payment) || 0)));
const installmentPayable = computed(() => Math.max(0, remainingPrincipal.value + markupAmount.value));
const monthlyInstallment = computed(() => {
    const months = Number(form.installment_months) || 0;
    return months > 0 ? installmentPayable.value / months : 0;
});
const dueAmount = computed(() =>
    isInstallment.value
        ? Math.max(0, installmentPayable.value)
        : Math.max(0, totalAmount.value - (Number(form.initial_payment) || 0)),
);
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value || 0));

const validateRows = () => {
    form.clearErrors("vehicle_id", "purchase_price", "new_vehicle_category_id", "new_vehicle_brand_id", "new_vehicle_title", "items");
    if (isNewVehicle.value) {
        if (!form.new_vehicle_category_id) {
            form.setError("new_vehicle_category_id", "Category is required.");
            return false;
        }
        if (!form.new_vehicle_brand_id) {
            form.setError("new_vehicle_brand_id", "Brand is required.");
            return false;
        }
        if (!String(form.new_vehicle_title || "").trim()) {
            form.setError("new_vehicle_title", "Vehicle title is required.");
            return false;
        }
    } else if (!form.vehicle_id) {
        form.setError("vehicle_id", t("purchases.vehicle_required"));
        return false;
    }
    if (!hasPositivePrice(form.purchase_price)) {
        form.setError("purchase_price", t("purchases.vehicle_purchase_price_missing"));
        return false;
    }
    for (let index = 0; index < extraVehicles.value.length; index++) {
        const row = extraVehicles.value[index];
        const itemIndex = index + 1;
        if (row.mode === "new") {
            if (!row.new_vehicle_category_id) {
                form.setError(`items.${itemIndex}.new_vehicle_category_id`, "Category is required.");
                return false;
            }
            if (!row.new_vehicle_brand_id) {
                form.setError(`items.${itemIndex}.new_vehicle_brand_id`, "Brand is required.");
                return false;
            }
            if (!String(row.new_vehicle_title || "").trim()) {
                form.setError(`items.${itemIndex}.new_vehicle_title`, "Vehicle title is required.");
                return false;
            }
        } else if (!row.vehicle_id) {
            form.setError(`items.${itemIndex}.vehicle_id`, t("purchases.vehicle_required"));
            return false;
        }
        if (!hasPositivePrice(row.purchase_price)) {
            form.setError(`items.${itemIndex}.purchase_price`, t("purchases.vehicle_purchase_price_missing"));
            return false;
        }
    }
    const ids = [
        isNewVehicle.value ? "" : form.vehicle_id,
        ...extraVehicles.value.map((row) => (row.mode === "new" ? "" : row.vehicle_id)),
    ].filter(Boolean).map((id) => String(id));
    if (new Set(ids).size !== ids.length) {
        form.setError("items", "Each vehicle can only be included once in a purchase.");
        return false;
    }
    return true;
};

const toItemPayload = (row, isNew) => ({
    vehicle_id: isNew ? "" : row.vehicle_id,
    purchase_price: String(row.purchase_price),
    additional_charges: String(row.additional_charges ?? "0"),
    ...(isNew
        ? Object.fromEntries(newVehiclePayloadKeys.map((key) => [key, row[key] ?? ""]))
        : {}),
});

const submit = () => {
    if (!validateRows()) return;

    if (isMultiVehicle.value) {
        form.items = [
            toItemPayload(form, isNewVehicle.value),
            ...extraVehicles.value.map((row) => toItemPayload(row, row.mode === "new")),
        ];
    } else {
        form.items = null;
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
                        <div class="mb-1.5 flex h-7 items-center">
                            <label for="purchase-supplier" class="theme-form-label !mb-0">{{ t("purchases.supplier") }}</label>
                        </div>
                        <select id="purchase-supplier" v-model="form.supplier_id" class="theme-form-input h-[38px] w-full" required>
                            <option value="">{{ t("purchases.select_supplier") }}</option>
                            <option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">
                                {{ supplier.name }} - {{ supplier.phone }}
                            </option>
                        </select>
                        <InputError :message="form.errors.supplier_id" class="mt-1" />
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ t("purchases.supplier_dropdown_hint") }}
                            <Link :href="route('parties.index')" class="font-medium text-sky-600 hover:text-sky-700 dark:text-sky-400">
                                {{ t("parties.title") }}
                            </Link>
                        </p>
                    </div>
                    <div>
                        <div class="mb-1.5 flex h-7 items-center justify-between gap-2">
                            <label for="purchase-vehicle" class="theme-form-label !mb-0">{{ t("purchases.vehicle") }}</label>
                            <div class="inline-flex h-7 items-center rounded border border-slate-300 bg-slate-100 p-0.5 text-[11px] dark:border-slate-700 dark:bg-slate-800">
                                <button
                                    type="button"
                                    class="flex h-full items-center rounded px-2 font-medium leading-none transition"
                                    :class="!isNewVehicle ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                                    @click="form.vehicle_mode = 'existing'"
                                >
                                    Existing Vehicle
                                </button>
                                <button
                                    type="button"
                                    class="flex h-full items-center rounded px-2 font-medium leading-none transition"
                                    :class="isNewVehicle ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                                    @click="form.vehicle_mode = 'new'; form.vehicle_id = ''"
                                >
                                    + New Vehicle
                                </button>
                            </div>
                        </div>
                        <VehicleSearchSelect
                            v-if="!isNewVehicle"
                            id="purchase-vehicle"
                            v-model="form.vehicle_id"
                            :vehicles="vehicles"
                            :placeholder="t('purchases.vehicle_search_placeholder')"
                            :no-results-text="t('purchases.no_vehicles_match')"
                            :aria-label="t('purchases.vehicle')"
                            @update:model-value="form.clearErrors('vehicle_id')"
                        />
                        <p v-else class="rounded border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-200">
                            New vehicle will be added to inventory and linked to this purchase invoice automatically.
                        </p>
                        <InputError :message="form.errors.vehicle_id" class="mt-1" />
                    </div>
                </div>
                <div v-if="isNewVehicle" class="rounded-lg border border-sky-200 bg-sky-50/40 p-3 dark:border-sky-900/50 dark:bg-sky-950/20">
                    <p class="mb-2 text-xs font-semibold text-slate-700 dark:text-slate-200">New Vehicle Details</p>
                    <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                        <div>
                            <label class="theme-form-label">Category *</label>
                            <select v-model="form.new_vehicle_category_id" class="theme-form-input w-full" @change="onNewCategoryChange">
                                <option value="">Select category</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                            </select>
                            <InputError :message="form.errors.new_vehicle_category_id" class="mt-1" />
                        </div>
                        <div>
                            <label class="theme-form-label">Brand *</label>
                            <select
                                v-model="form.new_vehicle_brand_id"
                                :disabled="!form.new_vehicle_category_id"
                                class="theme-form-input w-full disabled:cursor-not-allowed disabled:opacity-60"
                                @change="onNewBrandChange"
                            >
                                <option value="">{{ form.new_vehicle_category_id ? "Select brand" : "Select category first" }}</option>
                                <option v-for="brand in filteredBrands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
                            </select>
                            <InputError :message="form.errors.new_vehicle_brand_id" class="mt-1" />
                        </div>
                        <div>
                            <label class="theme-form-label">Model</label>
                            <select
                                v-model="form.new_vehicle_model_id"
                                :disabled="!form.new_vehicle_brand_id"
                                class="theme-form-input w-full disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <option value="">{{ form.new_vehicle_brand_id ? "Select model" : "Select brand first" }}</option>
                                <option v-for="model in filteredModels" :key="model.id" :value="model.id">{{ model.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="theme-form-label">Vehicle Title *</label>
                            <input v-model="form.new_vehicle_title" type="text" placeholder="e.g. Honda Civic 2022" class="theme-form-input w-full" />
                            <InputError :message="form.errors.new_vehicle_title" class="mt-1" />
                        </div>
                        <div>
                            <label class="theme-form-label">Year</label>
                            <input v-model="form.new_vehicle_year" type="number" min="1900" max="2030" placeholder="2026" class="theme-form-input w-full" />
                        </div>
                        <div>
                            <label class="theme-form-label">Condition</label>
                            <select v-model="form.new_vehicle_condition" class="theme-form-input w-full">
                                <option value="New">New</option>
                                <option value="Used">Used</option>
                            </select>
                        </div>
                        <div>
                            <label class="theme-form-label">Color</label>
                            <input v-model="form.new_vehicle_color" type="text" placeholder="White" class="theme-form-input w-full" />
                        </div>
                        <div>
                            <label class="theme-form-label">Registration #</label>
                            <input v-model="form.new_vehicle_registration_number" type="text" placeholder="ABC-123" class="theme-form-input w-full" />
                        </div>
                        <div>
                            <label class="theme-form-label">Registration City</label>
                            <input v-model="form.new_vehicle_registration_city" type="text" placeholder="e.g. Lahore" class="theme-form-input w-full" />
                        </div>
                        <div>
                            <label class="theme-form-label">Asking / Sale Price</label>
                            <input v-model="form.new_vehicle_asking_price" type="number" min="0" step="0.01" placeholder="Defaults to purchase price" class="theme-form-input w-full" />
                        </div>
                        <div>
                            <label class="theme-form-label">Engine #</label>
                            <input v-model="form.new_vehicle_engine_number" type="text" class="theme-form-input w-full" />
                        </div>
                        <div>
                            <label class="theme-form-label">Chassis #</label>
                            <input v-model="form.new_vehicle_chassis_number" type="text" class="theme-form-input w-full" />
                        </div>
                    </div>
                </div>
                <div v-if="!isNewVehicle && selectedVehicle" class="rounded border border-slate-200 p-3 text-sm dark:border-slate-700">
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-slate-600 dark:text-slate-300 sm:grid-cols-3">
                        <p><span class="theme-text-muted">{{ t("vehicles.model") }}:</span> {{ selectedVehicle.model || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.engine_number") }}:</span> {{ selectedVehicle.engine_number || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.color") }}:</span> {{ selectedVehicle.color || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.year") }}:</span> {{ selectedVehicle.year || "-" }}</p>
                        <p><span class="theme-text-muted">{{ t("vehicles.registration_number") }}:</span> {{ selectedVehicle.registration_number || "-" }}</p>
                    </div>
                </div>
                <div v-if="isMultiVehicle" class="space-y-3">
                    <div
                        v-for="(row, index) in extraVehicles"
                        :key="index"
                        class="rounded-lg border border-slate-200 p-3 dark:border-slate-700"
                    >
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Vehicle {{ index + 2 }}</p>
                                <div class="inline-flex h-7 items-center rounded border border-slate-300 bg-slate-100 p-0.5 text-[11px] dark:border-slate-700 dark:bg-slate-800">
                                    <button
                                        type="button"
                                        class="flex h-full items-center rounded px-2 font-medium leading-none transition"
                                        :class="row.mode !== 'new' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                                        @click="row.mode = 'existing'"
                                    >
                                        Existing
                                    </button>
                                    <button
                                        type="button"
                                        class="flex h-full items-center rounded px-2 font-medium leading-none transition"
                                        :class="row.mode === 'new' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                                        @click="row.mode = 'new'; row.vehicle_id = ''"
                                    >
                                        + New
                                    </button>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="text-xs font-medium text-red-600 hover:text-red-700 dark:text-red-400"
                                @click="removeVehicleRow(index)"
                            >
                                Remove
                            </button>
                        </div>
                        <div class="grid gap-3 md:grid-cols-3">
                            <div v-if="row.mode !== 'new'">
                                <label :for="`purchase-extra-vehicle-${index}`" class="theme-form-label">{{ t("purchases.vehicle") }}</label>
                                <VehicleSearchSelect
                                    :id="`purchase-extra-vehicle-${index}`"
                                    v-model="row.vehicle_id"
                                    :vehicles="availableVehiclesFor(row)"
                                    :placeholder="t('purchases.vehicle_search_placeholder')"
                                    :no-results-text="t('purchases.no_vehicles_match')"
                                    :aria-label="`${t('purchases.vehicle')} ${index + 2}`"
                                    @update:model-value="onRowVehicleChange(row, index)"
                                />
                                <InputError :message="form.errors[`items.${index + 1}.vehicle_id`]" class="mt-1" />
                            </div>
                            <div>
                                <label :for="`purchase-extra-price-${index}`" class="theme-form-label">{{ t("purchases.purchase_price") }}</label>
                                <input :id="`purchase-extra-price-${index}`" v-model="row.purchase_price" type="number" min="0.01" step="0.01" class="theme-form-input w-full" @input="clearRowError(index, 'purchase_price')" />
                                <InputError :message="form.errors[`items.${index + 1}.purchase_price`]" class="mt-1" />
                            </div>
                            <div>
                                <label :for="`purchase-extra-charges-${index}`" class="theme-form-label">{{ t("purchases.additional_charges") }}</label>
                                <input :id="`purchase-extra-charges-${index}`" v-model="row.additional_charges" type="number" min="0" step="0.01" class="theme-form-input w-full" @input="clearRowError(index, 'additional_charges')" />
                                <InputError :message="form.errors[`items.${index + 1}.additional_charges`]" class="mt-1" />
                            </div>
                        </div>
                        <div v-if="row.mode === 'new'" class="mt-3 grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                            <div>
                                <label class="theme-form-label">Category *</label>
                                <select v-model="row.new_vehicle_category_id" class="theme-form-input w-full" @change="onRowCategoryChange(row)">
                                    <option value="">Select category</option>
                                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                                </select>
                                <InputError :message="form.errors[`items.${index + 1}.new_vehicle_category_id`]" class="mt-1" />
                            </div>
                            <div>
                                <label class="theme-form-label">Brand *</label>
                                <select
                                    v-model="row.new_vehicle_brand_id"
                                    :disabled="!row.new_vehicle_category_id"
                                    class="theme-form-input w-full disabled:cursor-not-allowed disabled:opacity-60"
                                    @change="onRowBrandChange(row)"
                                >
                                    <option value="">{{ row.new_vehicle_category_id ? "Select brand" : "Select category first" }}</option>
                                    <option v-for="brand in filteredBrandsFor(row.new_vehicle_category_id)" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
                                </select>
                                <InputError :message="form.errors[`items.${index + 1}.new_vehicle_brand_id`]" class="mt-1" />
                            </div>
                            <div>
                                <label class="theme-form-label">Model</label>
                                <select
                                    v-model="row.new_vehicle_model_id"
                                    :disabled="!row.new_vehicle_brand_id"
                                    class="theme-form-input w-full disabled:cursor-not-allowed disabled:opacity-60"
                                    @change="onRowBrandChange(row)"
                                >
                                    <option value="">{{ row.new_vehicle_brand_id ? "Select model" : "Select brand first" }}</option>
                                    <option v-for="model in filteredModelsFor(row.new_vehicle_category_id, row.new_vehicle_brand_id)" :key="model.id" :value="model.id">{{ model.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="theme-form-label">Vehicle Title *</label>
                                <input v-model="row.new_vehicle_title" type="text" placeholder="e.g. Honda Civic 2022" class="theme-form-input w-full" />
                                <InputError :message="form.errors[`items.${index + 1}.new_vehicle_title`]" class="mt-1" />
                            </div>
                            <div>
                                <label class="theme-form-label">Year</label>
                                <input v-model="row.new_vehicle_year" type="number" min="1900" max="2030" class="theme-form-input w-full" />
                            </div>
                            <div>
                                <label class="theme-form-label">Condition</label>
                                <select v-model="row.new_vehicle_condition" class="theme-form-input w-full">
                                    <option value="New">New</option>
                                    <option value="Used">Used</option>
                                </select>
                            </div>
                            <div>
                                <label class="theme-form-label">Color</label>
                                <input v-model="row.new_vehicle_color" type="text" class="theme-form-input w-full" />
                            </div>
                            <div>
                                <label class="theme-form-label">Registration #</label>
                                <input v-model="row.new_vehicle_registration_number" type="text" class="theme-form-input w-full" />
                            </div>
                            <div>
                                <label class="theme-form-label">Registration City</label>
                                <input v-model="row.new_vehicle_registration_city" type="text" class="theme-form-input w-full" />
                            </div>
                            <div>
                                <label class="theme-form-label">Asking / Sale Price</label>
                                <input v-model="row.new_vehicle_asking_price" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                            </div>
                            <div>
                                <label class="theme-form-label">Engine #</label>
                                <input v-model="row.new_vehicle_engine_number" type="text" class="theme-form-input w-full" />
                            </div>
                            <div>
                                <label class="theme-form-label">Chassis #</label>
                                <input v-model="row.new_vehicle_chassis_number" type="text" class="theme-form-input w-full" />
                            </div>
                        </div>
                    </div>
                </div>
                <InputError :message="form.errors.items" class="mt-1" />
                <div class="flex justify-end">
                    <button type="button" class="theme-btn-secondary !h-8 !min-w-0 !rounded-[3px] !px-3 !text-xs" @click="addVehicleRow">
                        + Add vehicle
                    </button>
                </div>
                <div class="grid gap-3 md:grid-cols-3">
                    <div>
                        <label for="purchase-date" class="theme-form-label">{{ t("purchases.date") }}</label>
                        <input id="purchase-date" v-model="form.purchased_at" type="datetime-local" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.purchased_at" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-price" class="theme-form-label">{{ t("purchases.purchase_price") }}</label>
                        <input id="purchase-price" v-model="form.purchase_price" type="number" min="0.01" step="0.01" class="theme-form-input w-full" required />
                        <InputError :message="form.errors.purchase_price" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-charges" class="theme-form-label">{{ t("purchases.additional_charges") }}</label>
                        <input id="purchase-charges" v-model="form.additional_charges" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                        <InputError :message="form.errors.additional_charges" class="mt-1" />
                    </div>
                    <div>
                        <label for="purchase-payment-type" class="theme-form-label">Payment Type</label>
                        <select id="purchase-payment-type" v-model="form.payment_type" class="theme-form-input w-full">
                            <option value="full">Full Payment</option>
                            <option value="installment">Installment Payment</option>
                        </select>
                        <InputError :message="form.errors.payment_type" class="mt-1" />
                    </div>
                    <template v-if="isInstallment">
                        <div>
                            <label for="purchase-down-payment" class="theme-form-label">Down Payment</label>
                            <input id="purchase-down-payment" v-model="form.down_payment" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                            <InputError :message="form.errors.down_payment" class="mt-1" />
                        </div>
                        <div>
                            <label for="purchase-markup" class="theme-form-label">Markup Amount</label>
                            <input id="purchase-markup" v-model="form.markup_amount" type="number" min="0" step="0.01" class="theme-form-input w-full" />
                            <InputError :message="form.errors.markup_amount" class="mt-1" />
                        </div>
                        <div>
                            <label for="purchase-months" class="theme-form-label">Duration (Months)</label>
                            <input id="purchase-months" v-model.number="form.installment_months" type="number" min="1" step="1" class="theme-form-input w-full" />
                            <InputError :message="form.errors.installment_months" class="mt-1" />
                        </div>
                    </template>
                    <div v-else>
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
                    <div class="rounded bg-slate-50 p-3 text-sm dark:bg-slate-800 md:col-span-3">
                        <div class="flex justify-between gap-4">
                            <span>{{ t("purchases.total") }}</span>
                            <strong>{{ formatMoney(totalAmount) }}</strong>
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
                            <span>{{ isInstallment ? 'Remaining Payable' : t("purchases.remaining_due") }}</span>
                            <strong>{{ formatMoney(dueAmount) }}</strong>
                        </div>
                        <InputError :message="form.errors.purchase_price" class="mt-2" />
                    </div>
                    <div class="md:col-span-3">
                        <label for="purchase-notes" class="theme-form-label">{{ t("purchases.notes") }}</label>
                        <textarea id="purchase-notes" v-model="form.notes" rows="3" class="theme-form-input w-full" />
                        <InputError :message="form.errors.notes" class="mt-1" />
                    </div>
                    <div class="md:col-span-3">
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
