<script setup>
import { ref, computed, watch, onUnmounted } from "vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Link, useForm } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    models: { type: Array, default: () => [] },
    vehicle: { type: Object, default: null },
});

const { t } = useI18n();

/**
 * Translate a dynamic key. If no translation exists, fall back to the raw
 * value instead of showing the key itself.
 */
const tx = (key, fallback) => {
    const result = t(key);
    return result === key ? fallback : result;
};

/* Option values stay in English (the backend stores/validates them);
   only the visible label is translated via vehicles.opt_<slug>. */
const optLabel = (value) =>
    tx(`vehicles.opt_${String(value).toLowerCase().replace(/[^a-z0-9]+/g, "_")}`, value);

const TRANSMISSIONS = ["Automatic", "Manual"];
const FUELS = ["Petrol", "Diesel", "Hybrid", "Electric", "CNG", "LPG"];
const BIKE_FUELS = ["Petrol", "Electric"];
const BODY_TYPES = ["Sedan", "Hatchback", "SUV", "Crossover", "Pickup", "Van", "Coupe", "Wagon"];
const BIKE_TYPES = ["Standard", "Sports", "Cruiser", "Scooter", "Off-road", "Electric"];
const START_TYPES = ["Kick", "Self", "Kick & Self"];
const ASSEMBLIES = ["Local", "Imported"];

/* Category-specific fields that must not be submitted for the other kind. */
const CAR_ONLY_FIELDS = ["transmission", "body_type", "doors", "seating_capacity"];
const BIKE_ONLY_FIELDS = ["bike_type", "start_type", "average_kmpl"];

/* Every field inside the collapsible "more information" block. */
const SPEC_FIELDS = [
    "engine_cc", "mileage_km", "owners", "assembly", "fuel",
    ...CAR_ONLY_FIELDS, ...BIKE_ONLY_FIELDS,
];

/* Multiple colours are stored as a comma-separated string in the single `color` field. */
const COLOR_PRESETS = [
    { name: "Red", hex: "#dc2626" },
    { name: "Black", hex: "#111827" },
    { name: "Blue", hex: "#2563eb" },
    { name: "White", hex: "#f8fafc" },
    { name: "Silver", hex: "#cbd5e1" },
    { name: "Grey", hex: "#6b7280" },
    { name: "Green", hex: "#16a34a" },
    { name: "Yellow", hex: "#eab308" },
    { name: "Orange", hex: "#f97316" },
    { name: "Maroon", hex: "#7f1d1d" },
    { name: "Gold", hex: "#d4af37" },
    { name: "Brown", hex: "#78350f" },
];
const colorDraft = ref("");
const selectedColors = computed(() =>
    String(form.color || "")
        .split(",")
        .map((color) => color.trim())
        .filter(Boolean),
);
const setSelectedColors = (list) => {
    form.color = [...new Set(list.map((color) => String(color).trim()).filter(Boolean))].join(", ");
};
const colorSwatch = (name) =>
    COLOR_PRESETS.find((preset) => preset.name.toLowerCase() === String(name).toLowerCase())?.hex || "#94a3b8";
const removeColor = (name) => {
    setSelectedColors(selectedColors.value.filter((color) => color.toLowerCase() !== name.toLowerCase()));
};
const addColorDraft = () => {
    const parts = String(colorDraft.value || "")
        .split(",")
        .map((color) => color.trim())
        .filter(Boolean);
    if (!parts.length) return;
    setSelectedColors([...selectedColors.value, ...parts]);
    colorDraft.value = "";
};

const form = useForm({
    _method: "post",
    category_id: "",
    brand_id: "",
    model_id: "",
    slug: "",
    manufacture_date: new Date().toISOString().slice(0, 10),
    condition: "used",
    purchase_price: "",
    price_note: "",
    city: "",
    color: "",
    registration_city: "",
    registration_number: "",
    engine_number: "",
    chassis_number: "",
    engine_cc: "",
    mileage_km: "",
    owners: "",
    assembly: "",
    transmission: "",
    fuel: "",
    body_type: "",
    doors: "",
    seating_capacity: "",
    bike_type: "",
    start_type: "",
    average_kmpl: "",
    description: "",
    features: [],
    document_status: "available",
    status: "available",
    status_checking: "active",
    is_featured: false,
    is_verified: false,
    is_hot_deal: false,
    installment_available: false,
    inspection_summary: "",
    inspection_pdf: null,
    remove_inspection_pdf: false,
    video_url: "",
    image: null,
    images: [],
    remove_image: false,
    remove_images: false,
    published_at: "",
});

const isEditing = computed(() => !!props.vehicle);
const isFormInitializing = ref(false);

const imageInput = ref(null);
const pdfInput = ref(null);
const imagePreview = ref("");
const existingImage = ref("");
const existingPdfUrl = ref("");
const pdfFileName = ref("");
const galleryInput = ref(null);
const existingGallery = ref([]);
const newGalleryPreviews = ref([]);
const isDraggingGallery = ref(false);

/* Specifications are hidden until the user asks for them. */
const showSpecs = ref(false);

const sameId = (a, b) => String(a ?? "") === String(b ?? "");

/* Bike or car specification group is chosen from the category name/slug/type */
const isBike = computed(() => {
    const cat = props.categories.find((c) => sameId(c.id, form.category_id));
    if (!cat) return false;

    const haystack = [cat.name, cat.slug, cat.vehicle_type, cat.type]
        .map((value) => plainText(value ?? ""))
        .join(" ");

    return /bike|motor|scooter|cycle|two.?wheel/i.test(haystack);
});

const selectedCategory = computed(() =>
    props.categories.find((category) => sameId(category.id, form.category_id)),
);

const normalizeVehicleType = (value) => String(value ?? "")
    .toLowerCase()
    .replace(/[^a-z]/g, "")
    .replace(/s$/, "");

const filteredBrands = computed(() => {
    const categoryType = normalizeVehicleType(
        selectedCategory.value?.vehicle_type || selectedCategory.value?.type ||
        selectedCategory.value?.slug || selectedCategory.value?.name,
    );
    if (!categoryType) return [];

    return props.brands.filter((brand) => {
        const brandType = normalizeVehicleType(brand.vehicle_type);
        const hasCategoryModels = props.models.some((model) =>
            sameId(model.brand_id, brand.id) && sameId(model.category_id, form.category_id),
        );

        return brandType === "both" || brandType === categoryType || (!brandType && hasCategoryModels);
    });
});

const filteredModels = computed(() =>
    props.models.filter((model) =>
        sameId(model.brand_id, form.brand_id) &&
        sameId(model.category_id, form.category_id),
    ),
);

/* Drop validation messages for fields that the newly selected category hides. */
watch(
    () => form.category_id,
    () => {
        if (isFormInitializing.value) return;
        if (!filteredBrands.value.some((brand) => sameId(brand.id, form.brand_id))) {
            form.brand_id = "";
            form.model_id = "";
        } else if (!filteredModels.value.some((model) => sameId(model.id, form.model_id))) {
            form.model_id = "";
        }
        const hidden = isBike.value ? CAR_ONLY_FIELDS : BIKE_ONLY_FIELDS;
        hidden.forEach((field) => form.clearErrors(field));
    },
);

watch(
    () => form.brand_id,
    () => {
        if (isFormInitializing.value) return;
        if (!filteredModels.value.some((m) => sameId(m.id, form.model_id))) {
            form.model_id = "";
        }
    },
);

/* If the server returns an error on a hidden specification field, reveal the block. */
watch(
    () => form.errors,
    (errors) => {
        if (SPEC_FIELDS.some((field) => errors[field])) showSpecs.value = true;
    },
    { deep: true },
);

/* ── Files ── */
const revokePreview = () => {
    if (imagePreview.value) URL.revokeObjectURL(imagePreview.value);
    imagePreview.value = "";
};

const handleImageChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    revokePreview();
    form.image = file;
    form.remove_image = false;
    if (file) imagePreview.value = URL.createObjectURL(file);
};

const clearImage = () => {
    revokePreview();
    form.image = null;
    if (imageInput.value) imageInput.value.value = "";
    if (existingImage.value) {
        existingImage.value = "";
        form.remove_image = true;
    }
};

const formatSize = (bytes) => {
    if (!bytes && bytes !== 0) return "";
    if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const revokeGalleryPreviews = () => {
    newGalleryPreviews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
    newGalleryPreviews.value = [];
};

const addGalleryFiles = (fileList) => {
    const files = Array.from(fileList ?? []).filter((file) => file.type.startsWith("image/"));
    files.forEach((file) => {
        form.images.push(file);
        newGalleryPreviews.value.push({
            name: file.name,
            size: formatSize(file.size),
            url: URL.createObjectURL(file),
        });
    });
};

const handleGalleryChange = (event) => {
    addGalleryFiles(event.target.files);
    if (galleryInput.value) galleryInput.value.value = "";
};

const handleGalleryDrop = (event) => {
    isDraggingGallery.value = false;
    addGalleryFiles(event.dataTransfer?.files);
};

const removeNewGallery = (index) => {
    form.images.splice(index, 1);
    const preview = newGalleryPreviews.value[index];
    if (preview) {
        URL.revokeObjectURL(preview.url);
        newGalleryPreviews.value.splice(index, 1);
    }
};

const clearNewGallery = () => {
    form.images = [];
    revokeGalleryPreviews();
};

const clearExistingGallery = () => {
    existingGallery.value = [];
    form.remove_images = true;
};

const handlePdfChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    form.inspection_pdf = file;
    pdfFileName.value = file?.name ?? "";
    if (file) form.remove_inspection_pdf = false;
};

const clearPdf = () => {
    form.inspection_pdf = null;
    pdfFileName.value = "";
    if (pdfInput.value) pdfInput.value.value = "";
    if (existingPdfUrl.value) {
        existingPdfUrl.value = "";
        form.remove_inspection_pdf = true;
    }
};

/* ── Fill / reset ── */
const textFields = [
    "slug", "manufacture_date", "condition", "purchase_price", "price_note",
    "city", "color", "registration_city", "registration_number", "engine_number",
    "chassis_number", "engine_cc", "mileage_km", "owners", "assembly",
    "transmission", "fuel", "body_type", "doors", "seating_capacity", "bike_type",
    "start_type", "average_kmpl", "description", "document_status", "status",
    "status_checking", "inspection_summary", "video_url", "published_at",
];

const fillForm = (item) => {
    form.clearErrors();
    isFormInitializing.value = true;
    form._method = "put";
    colorDraft.value = "";

    form.category_id = item?.category_id ?? "";
    form.brand_id = item?.brand_id ?? "";
    form.model_id = item?.model_id ?? "";
    textFields.forEach((key) => {
        form[key] = item?.[key] ?? "";
    });
    form.status = item?.status ?? "available";
    form.condition = item?.condition ?? "used";
    form.document_status = item?.document_status ?? "available";
    form.status_checking = item?.status_checking ?? "active";
    form.features = Array.isArray(item?.features) ? [...item.features] : [];

    ["is_featured", "is_verified", "is_hot_deal", "installment_available"].forEach((key) => {
        form[key] = !!item?.[key];
    });

    form.image = null;
    form.images = [];
    form.inspection_pdf = null;
    form.remove_image = false;
    form.remove_images = false;
    form.remove_inspection_pdf = false;
    revokePreview();
    revokeGalleryPreviews();
    existingImage.value = item?.image_url ?? "";
    existingGallery.value = Array.isArray(item?.gallery) ? [...item.gallery] : [];
    existingPdfUrl.value = item?.inspection_pdf_url ?? "";
    pdfFileName.value = "";
    if (imageInput.value) imageInput.value.value = "";
    if (galleryInput.value) galleryInput.value.value = "";
    if (pdfInput.value) pdfInput.value.value = "";

    /* When editing a vehicle that already has specification data, show it. */
    showSpecs.value = SPEC_FIELDS.some((key) => {
        const value = form[key];
        return value !== "" && value !== null && value !== undefined;
    });

    isFormInitializing.value = false;
};

watch(
    () => props.vehicle,
    (vehicle) => {
        if (vehicle) fillForm(vehicle);
    },
    { immediate: true },
);

onUnmounted(() => {
    revokePreview();
    revokeGalleryPreviews();
});

const submit = () => {
    addColorDraft();
    form.transform((data) => {
        const payload = {
            ...data,
            features: JSON.stringify(data.features),
        };

        // Only submit the fields that belong to the selected category.
        (isBike.value ? CAR_ONLY_FIELDS : BIKE_ONLY_FIELDS).forEach((field) => {
            delete payload[field];
        });

        return payload;
    });

    const options = {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => form.reset("image", "inspection_pdf"),
    };

    if (isEditing.value) {
        form.post(route("vehicles.update", props.vehicle.id), options);
        return;
    }

    form.post(route("vehicles.store"), options);
};

const currentImage = computed(() => imagePreview.value || existingImage.value);

const totalGalleryCount = computed(() => existingGallery.value.length + newGalleryPreviews.value.length);
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-4" @submit.prevent="submit">
            <!-- ── Basic information ── -->
            <div>
                <h3 class="theme-heading mb-2 text-xs font-bold">{{ t("vehicles.section_basic") }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Row 1: Category, Brand, Model, Condition -->
                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-category" :value="t('vehicles.category')" class="theme-form-label" />
                        <select id="vehicle-category" v-model="form.category_id" class="theme-form-input">
                            <option value="">{{ t("vehicles.select_category") }}</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ plainText(cat.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.category_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-brand" :value="t('vehicles.brand')" class="theme-form-label" />
                        <select
                            id="vehicle-brand"
                            v-model="form.brand_id"
                            class="theme-form-input"
                            :disabled="!form.category_id"
                        >
                            <option value="">
                                {{ form.category_id ? t("vehicles.select_brand") : t("vehicles.select_category") }}
                            </option>
                            <option v-for="brand in filteredBrands" :key="brand.id" :value="brand.id">
                                {{ plainText(brand.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.brand_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-model" :value="t('vehicles.model')" class="theme-form-label" />
                        <select
                            id="vehicle-model"
                            v-model="form.model_id"
                            class="theme-form-input"
                            :disabled="!form.brand_id"
                        >
                            <option value="">
                                {{ form.brand_id ? t("vehicles.select_model") : t("vehicles.select_brand_first") }}
                            </option>
                            <option v-for="m in filteredModels" :key="m.id" :value="m.id">
                                {{ plainText(m.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.model_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-condition" :value="t('vehicles.condition')" class="theme-form-label" />
                        <select id="vehicle-condition" v-model="form.condition" class="theme-form-input">
                            <option value="new">{{ t("vehicles.condition_new") }}</option>
                            <option value="used">{{ t("vehicles.condition_used") }}</option>
                        </select>
                        <InputError :message="form.errors.condition" class="mt-1.5" />
                    </div>

                    <!-- Row 2: Purchase price, Sale price, Registration city, Color -->
                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-purchase-price" :value="t('vehicles.purchase_price')" class="theme-form-label" />
                        <input id="vehicle-purchase-price" v-model="form.purchase_price" type="number" min="0" step="0.01" class="theme-form-input" />
                        <InputError :message="form.errors.purchase_price" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-sale-price" :value="t('vehicles.sale_price')" class="theme-form-label" />
                        <input
                            id="vehicle-sale-price"
                            v-model="form.price_note"
                            type="number"
                            min="0"
                            step="0.01"
                            class="theme-form-input"
                            :placeholder="t('vehicles.placeholder_price_note')"
                        />
                        <InputError :message="form.errors.price_note" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-registration-city" :value="t('vehicles.registration_city')" class="theme-form-label" />
                        <input id="vehicle-registration-city" v-model="form.registration_city" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.registration_city" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-color" :value="t('vehicles.color')" class="theme-form-label" />
                        <input
                            id="vehicle-color"
                            v-model="colorDraft"
                            type="text"
                            class="theme-form-input"
                            :placeholder="tx('vehicles.color_placeholder', 'Type colours e.g. Red, Black, Blue')"
                            @keydown.enter.prevent="addColorDraft"
                            @blur="addColorDraft"
                        />
                        <div v-if="selectedColors.length" class="mt-1.5 flex flex-wrap gap-1.5">
                            <span
                                v-for="color in selectedColors"
                                :key="color"
                                class="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200"
                            >
                                <span
                                    class="h-2.5 w-2.5 rounded-full border border-slate-300"
                                    :style="{ backgroundColor: colorSwatch(color) }"
                                ></span>
                                {{ color }}
                                <button
                                    type="button"
                                    class="ml-0.5 text-slate-400 hover:text-red-600"
                                    :aria-label="`Remove ${color}`"
                                    @click="removeColor(color)"
                                >
                                    ×
                                </button>
                            </span>
                        </div>
                        <InputError :message="form.errors.color" class="mt-1.5" />
                    </div>

                    <!-- Row 3: Registration number, Engine number, Chassis number, Status -->
                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-registration-number" :value="t('vehicles.registration_number')" class="theme-form-label" />
                        <input id="vehicle-registration-number" v-model="form.registration_number" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.registration_number" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-engine-number" :value="t('vehicles.engine_number')" class="theme-form-label" />
                        <input id="vehicle-engine-number" v-model="form.engine_number" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.engine_number" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-chassis-number" :value="t('vehicles.chassis_number')" class="theme-form-label" />
                        <input id="vehicle-chassis-number" v-model="form.chassis_number" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.chassis_number" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-status" :value="t('vehicles.status')" class="theme-form-label" />
                        <select id="vehicle-status" v-model="form.status" class="theme-form-input">
                            <option value="available">{{ t("vehicles.status_available") }}</option>
                            <option value="booked">{{ t("vehicles.status_booked") }}</option>
                            <option value="sold">{{ t("vehicles.status_sold") }}</option>
                        </select>
                        <InputError :message="form.errors.status" class="mt-1.5" />
                    </div>

                    <!-- Row 4: Document status, Main image, Inspection report -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-document-status" :value="t('vehicles.document_status')" class="theme-form-label" />
                        <select id="vehicle-document-status" v-model="form.document_status" class="theme-form-input">
                            <option value="available">{{ t("vehicles.document_available") }}</option>
                            <option value="pending">{{ t("vehicles.document_pending") }}</option>
                            <option value="not_available">{{ t("vehicles.document_not_available") }}</option>
                        </select>
                        <InputError :message="form.errors.document_status" class="mt-1.5" />
                    </div>

                    <!-- Inspection PDF -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-pdf" :value="t('vehicles.inspection_report')" class="theme-form-label" />
                        <input
                            id="vehicle-pdf"
                            ref="pdfInput"
                            type="file"
                            class="hidden"
                            accept="application/pdf"
                            @change="handlePdfChange"
                        />
                        <div class="flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px]">
                            <button
                                type="button"
                                class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                                @click="pdfInput?.click()"
                            >
                                {{ t("vehicles.choose_pdf") }}
                            </button>
                            <span class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{
                                    pdfFileName ||
                                    (existingPdfUrl ? t("vehicles.current_report_kept") : t("vehicles.no_file_selected"))
                                }}
                            </span>
                            <button
                                v-if="pdfFileName || existingPdfUrl"
                                type="button"
                                class="shrink-0 text-xs font-medium text-slate-500 hover:text-rose-600"
                                @click="clearPdf"
                            >
                                {{ t("vehicles.remove") }}
                            </button>
                        </div>
                        <a
                            v-if="existingPdfUrl && !pdfFileName"
                            :href="existingPdfUrl"
                            target="_blank"
                            rel="noopener"
                            class="mt-1.5 text-xs font-medium text-sky-600 hover:underline"
                        >
                            {{ t("vehicles.open_current_report") }}
                        </a>
                        <InputError :message="form.errors.inspection_pdf" class="mt-1.5" />
                    </div>
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-manufacture-date" :value="t('vehicles.date')" class="theme-form-label" />
                        <input
                            id="vehicle-manufacture-date"
                            v-model="form.manufacture_date"
                            type="date"
                            required
                            class="theme-form-input"
                        />
                        <InputError :message="form.errors.manufacture_date" class="mt-1.5" />
                    </div>
                    <!-- Add more information button + specifications (hidden until requested) -->
                    <div class="md:col-span-12">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-[3px] border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-sky-400 hover:text-sky-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200"
                            :aria-expanded="showSpecs"
                            aria-controls="vehicle-specs"
                            @click="showSpecs = !showSpecs"
                        >
                            <svg
                                class="h-3.5 w-3.5 transition-transform"
                                :class="showSpecs ? 'rotate-45' : ''"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" />
                            </svg>
                            {{
                                showSpecs
                                    ? tx("vehicles.hide_more_information", "Hide additional information")
                                    : tx("vehicles.add_more_information", "Add more information")
                            }}
                        </button>

                        <div v-if="showSpecs" id="vehicle-specs" class="mt-3">
                            <h3 class="theme-heading mb-2 text-xs font-bold">
                                {{ isBike ? t("vehicles.section_bike_specs") : t("vehicles.section_car_specs") }}
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <div class="flex flex-col md:col-span-3">
                                    <InputLabel for="vehicle-engine" :value="t('vehicles.engine_cc')" class="theme-form-label" />
                                    <input id="vehicle-engine" v-model="form.engine_cc" type="number" min="0" class="theme-form-input" />
                                    <InputError :message="form.errors.engine_cc" class="mt-1.5" />
                                </div>

                                <div class="flex flex-col md:col-span-3">
                                    <InputLabel for="vehicle-mileage" :value="t('vehicles.mileage_km')" class="theme-form-label" />
                                    <input id="vehicle-mileage" v-model="form.mileage_km" type="number" min="0" class="theme-form-input" />
                                    <InputError :message="form.errors.mileage_km" class="mt-1.5" />
                                </div>

                                <div class="flex flex-col md:col-span-3">
                                    <InputLabel for="vehicle-owners" :value="t('vehicles.previous_owners')" class="theme-form-label" />
                                    <input id="vehicle-owners" v-model="form.owners" type="number" min="0" max="255" class="theme-form-input" />
                                    <InputError :message="form.errors.owners" class="mt-1.5" />
                                </div>

                                <div class="flex flex-col md:col-span-3">
                                    <InputLabel for="vehicle-assembly" :value="t('vehicles.assembly')" class="theme-form-label" />
                                    <select id="vehicle-assembly" v-model="form.assembly" class="theme-form-input">
                                        <option value="">{{ t("vehicles.select_assembly") }}</option>
                                        <option v-for="a in ASSEMBLIES" :key="a" :value="a">{{ optLabel(a) }}</option>
                                    </select>
                                    <InputError :message="form.errors.assembly" class="mt-1.5" />
                                </div>

                                <!-- Car only -->
                                <template v-if="!isBike">
                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-transmission" :value="t('vehicles.transmission')" class="theme-form-label" />
                                        <select id="vehicle-transmission" v-model="form.transmission" class="theme-form-input">
                                            <option value="">{{ t("vehicles.select_transmission") }}</option>
                                            <option v-for="o in TRANSMISSIONS" :key="o" :value="o">{{ optLabel(o) }}</option>
                                        </select>
                                        <InputError :message="form.errors.transmission" class="mt-1.5" />
                                    </div>

                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-fuel" :value="t('vehicles.fuel')" class="theme-form-label" />
                                        <select id="vehicle-fuel" v-model="form.fuel" class="theme-form-input">
                                            <option value="">{{ t("vehicles.select_fuel") }}</option>
                                            <option v-for="o in FUELS" :key="o" :value="o">{{ optLabel(o) }}</option>
                                        </select>
                                        <InputError :message="form.errors.fuel" class="mt-1.5" />
                                    </div>

                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-body" :value="t('vehicles.body_type')" class="theme-form-label" />
                                        <select id="vehicle-body" v-model="form.body_type" class="theme-form-input">
                                            <option value="">{{ t("vehicles.select_body_type") }}</option>
                                            <option v-for="o in BODY_TYPES" :key="o" :value="o">{{ optLabel(o) }}</option>
                                        </select>
                                        <InputError :message="form.errors.body_type" class="mt-1.5" />
                                    </div>

                                    <div class="flex flex-col md:col-span-3">
                                        <div class="grid grid-cols-2 gap-3">
                                            <div class="flex flex-col">
                                                <InputLabel for="vehicle-doors" :value="t('vehicles.doors')" class="theme-form-label" />
                                                <input id="vehicle-doors" v-model="form.doors" type="number" min="0" max="10" class="theme-form-input" />
                                                <InputError :message="form.errors.doors" class="mt-1.5" />
                                            </div>
                                            <div class="flex flex-col">
                                                <InputLabel for="vehicle-seats" :value="t('vehicles.seats')" class="theme-form-label" />
                                                <input id="vehicle-seats" v-model="form.seating_capacity" type="number" min="0" max="60" class="theme-form-input" />
                                                <InputError :message="form.errors.seating_capacity" class="mt-1.5" />
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Bike only -->
                                <template v-else>
                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-bike-type" :value="t('vehicles.bike_type')" class="theme-form-label" />
                                        <select id="vehicle-bike-type" v-model="form.bike_type" class="theme-form-input">
                                            <option value="">{{ t("vehicles.select_bike_type") }}</option>
                                            <option v-for="o in BIKE_TYPES" :key="o" :value="o">{{ optLabel(o) }}</option>
                                        </select>
                                        <InputError :message="form.errors.bike_type" class="mt-1.5" />
                                    </div>

                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-start-type" :value="t('vehicles.start_type')" class="theme-form-label" />
                                        <select id="vehicle-start-type" v-model="form.start_type" class="theme-form-input">
                                            <option value="">{{ t("vehicles.select_start_type") }}</option>
                                            <option v-for="o in START_TYPES" :key="o" :value="o">{{ optLabel(o) }}</option>
                                        </select>
                                        <InputError :message="form.errors.start_type" class="mt-1.5" />
                                    </div>

                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-kmpl" :value="t('vehicles.average_kmpl')" class="theme-form-label" />
                                        <input id="vehicle-kmpl" v-model="form.average_kmpl" type="number" min="0" step="0.01" class="theme-form-input" />
                                        <InputError :message="form.errors.average_kmpl" class="mt-1.5" />
                                    </div>

                                    <div class="flex flex-col md:col-span-3">
                                        <InputLabel for="vehicle-bike-fuel" :value="t('vehicles.fuel')" class="theme-form-label" />
                                        <select id="vehicle-bike-fuel" v-model="form.fuel" class="theme-form-input">
                                            <option value="">{{ t("vehicles.select_fuel") }}</option>
                                            <option v-for="o in BIKE_FUELS" :key="o" :value="o">{{ optLabel(o) }}</option>
                                        </select>
                                        <InputError :message="form.errors.fuel" class="mt-1.5" />
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Row 5:images (full width) -->
                    <div class="flex flex-col md:col-span-12">
                        <div class="flex items-center justify-between">
                            <InputLabel for="vehicle-gallery" :value="t('vehicles.additional_images')" class="theme-form-label" />
                            <span
                                v-if="totalGalleryCount"
                                class="mb-[0.2rem] rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-700 dark:bg-sky-900/30 dark:text-sky-300"
                            >
                                {{ totalGalleryCount }}
                                {{ tx("vehicles.images_total", "images") }}
                            </span>
                        </div>

                        <input
                            id="vehicle-gallery"
                            ref="galleryInput"
                            type="file"
                            class="hidden"
                            accept="image/*"
                            multiple
                            @change="handleGalleryChange"
                        />

                        <!-- Drop zone -->
                        <div
                            role="button"
                            tabindex="0"
                            class="gallery-dropzone flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-md border-2 border-dashed px-4 py-5 text-center transition-colors"
                            :class="isDraggingGallery
                                ? 'border-sky-500 bg-sky-50 dark:bg-sky-900/20'
                                : 'border-slate-300 bg-slate-50 hover:border-sky-400 hover:bg-sky-50/60 dark:border-slate-600 dark:bg-slate-800/60 dark:hover:bg-slate-800'"
                            @click="galleryInput?.click()"
                            @keydown.enter.prevent="galleryInput?.click()"
                            @keydown.space.prevent="galleryInput?.click()"
                            @dragover.prevent="isDraggingGallery = true"
                            @dragleave.prevent="isDraggingGallery = false"
                            @drop.prevent="handleGalleryDrop"
                        >
                            <svg class="h-7 w-7 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 16.5V18a2 2 0 002 2h12a2 2 0 002-2v-1.5" />
                                <path d="M12 15V4m0 0L8 8m4-4l4 4" />
                            </svg>
                            <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                {{ tx("vehicles.drop_images_here", "Drag & drop images here, or") }}
                                <span class="text-sky-600 underline">{{ t("vehicles.choose_images") }}</span>
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ tx("vehicles.gallery_hint", "You can select multiple images at once. JPG, PNG or WEBP.") }}
                            </p>
                        </div>
                        <InputError :message="form.errors.images" class="mt-1.5" />

                        <!-- Saved images -->
                        <div v-if="existingGallery.length" class="mt-3">
                            <div class="mb-1.5 flex items-center justify-between">
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    {{ tx("vehicles.saved_images", "Saved images") }} ({{ existingGallery.length }})
                                </p>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-rose-600 hover:underline"
                                    @click="clearExistingGallery"
                                >
                                    {{ t("vehicles.remove_all_saved") }}
                                </button>
                            </div>
                            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
                                <div
                                    v-for="(url, index) in existingGallery"
                                    :key="`existing-${index}`"
                                    class="overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img :src="url" :alt="t('vehicles.gallery_alt')" class="aspect-square w-full object-cover" />
                                </div>
                            </div>
                        </div>

                        <!-- Newly selected images -->
                        <div v-if="newGalleryPreviews.length" class="mt-3">
                            <div class="mb-1.5 flex items-center justify-between">
                                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    {{ tx("vehicles.selected_images", "Selected images") }} ({{ newGalleryPreviews.length }})
                                </p>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-rose-600 hover:underline"
                                    @click="clearNewGallery"
                                >
                                    {{ tx("vehicles.clear_selection", "Clear selection") }}
                                </button>
                            </div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                                <div
                                    v-for="(preview, index) in newGalleryPreviews"
                                    :key="`new-${index}-${preview.name}`"
                                    class="group relative overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img :src="preview.url" :alt="preview.name" class="aspect-[4/3] w-full object-cover" />
                                    <button
                                        type="button"
                                        class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/95 text-slate-600 shadow hover:bg-rose-600 hover:text-white dark:bg-slate-900/90 dark:text-slate-200"
                                        :aria-label="t('vehicles.remove_image')"
                                        @click="removeNewGallery(index)"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                    </button>
                                    <div class="px-2 py-1.5">
                                        <p class="truncate text-[11px] font-medium text-slate-700 dark:text-slate-200" :title="preview.name">
                                            {{ preview.name }}
                                        </p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ preview.size }}</p>
                                    </div>
                                </div>

                                <!-- Add more tile -->
                                <button
                                    type="button"
                                    class="flex aspect-[4/3] flex-col items-center justify-center gap-1 self-start rounded-md border-2 border-dashed border-slate-300 text-slate-500 transition-colors hover:border-sky-400 hover:text-sky-600 dark:border-slate-600"
                                    @click="galleryInput?.click()"
                                >
                                    <span class="text-xl leading-none">+</span>
                                    <span class="text-[11px] font-medium">{{ tx("vehicles.add_more_images", "Add more") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Actions ── -->
            <div class="flex flex-wrap items-center justify-center gap-2.5 border-slate-200 pt-3.5 dark:border-slate-700">
                <Link
                    :href="route('vehicles.index')"
                    class="theme-btn-secondary !h-8 !min-w-0 !px-4 !text-xs !rounded-[3px]"
                >
                    {{ t("common.cancel") }}
                </Link>
                <PrimaryButton
                    type="submit"
                    :disabled="form.processing"
                    class="!h-8 !min-w-0 !px-5 !text-xs !rounded-[3px]"
                >
                    {{ isEditing ? t("vehicles.save_changes") : t("vehicles.add_vehicle") }}
                </PrimaryButton>
            </div>
        </form>
    </div>
</template>

<style scoped>
:deep(.theme-form-body) {
    padding: 1.125rem 1.25rem !important;
}

:deep(.theme-form-input),
:deep(select.theme-form-input),
:deep(textarea.theme-form-input) {
    border-radius: 3px !important;
    padding-top: 0.35rem !important;
    padding-bottom: 0.35rem !important;
    padding-left: 0.6rem !important;
    padding-right: 0.6rem !important;
    font-size: 0.8125rem !important;
    line-height: 1.4 !important;
}

:deep(textarea.theme-form-input) {
    padding-top: 0.45rem !important;
    padding-bottom: 0.45rem !important;
}

:deep(.theme-form-label) {
    margin-bottom: 0.2rem !important;
    font-size: 0.75rem !important;
}

.gallery-dropzone:focus-visible {
    outline: 2px solid #0ea5e9;
    outline-offset: 2px;
}
</style>