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

const form = useForm({
    _method: "post",
    category_id: "",
    brand_id: "",
    model_id: "",
    title: "",
    slug: "",
    manufacture_date: new Date().toISOString().slice(0, 10),
    condition: "used",
    price: "",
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
const featureInput = ref("");
const galleryInput = ref(null);
const existingGallery = ref([]);
const newGalleryPreviews = ref([]);

const sameId = (a, b) => String(a ?? "") === String(b ?? "");

const slugify = (text) =>
    (text ?? "")
        .toString()
        .replace(/<[^>]*>/g, " ")
        .toLowerCase()
        .trim()
        .replace(/[\s_]+/g, "-")
        .replace(/[^\w-]+/g, "")
        .replace(/--+/g, "-")
        .replace(/^-+/, "")
        .replace(/-+$/, "");

watch(
    () => form.title,
    (title) => {
        if (!isFormInitializing.value) form.slug = slugify(title);
    },
    { flush: "sync" },
);

/* Bike or car specification group is chosen from the category name/slug/type */
const isBike = computed(() => {
    const cat = props.categories.find((c) => sameId(c.id, form.category_id));
    if (!cat) return false;

    const haystack = [cat.name, cat.slug, cat.type]
        .map((value) => plainText(value ?? ""))
        .join(" ");

    return /bike|motor|scooter|cycle|two.?wheel/i.test(haystack);
});

const filteredModels = computed(() =>
    props.models.filter((m) => sameId(m.brand_id, form.brand_id)),
);

/* Drop validation messages for fields that the newly selected category hides. */
watch(
    () => form.category_id,
    () => {
        if (isFormInitializing.value) return;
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

/* ── Features ── */
const addFeature = () => {
    const value = featureInput.value.trim();
    if (value && !form.features.includes(value)) form.features.push(value);
    featureInput.value = "";
};
const removeFeature = (index) => form.features.splice(index, 1);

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

const revokeGalleryPreviews = () => {
    newGalleryPreviews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
    newGalleryPreviews.value = [];
};

const handleGalleryChange = (event) => {
    const files = Array.from(event.target.files ?? []);
    files.forEach((file) => {
        form.images.push(file);
        newGalleryPreviews.value.push({
            name: file.name,
            url: URL.createObjectURL(file),
        });
    });
    if (galleryInput.value) galleryInput.value.value = "";
};

const removeNewGallery = (index) => {
    form.images.splice(index, 1);
    const preview = newGalleryPreviews.value[index];
    if (preview) {
        URL.revokeObjectURL(preview.url);
        newGalleryPreviews.value.splice(index, 1);
    }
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
    "title", "slug", "manufacture_date", "condition", "price", "purchase_price", "price_note",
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

    form.category_id = item?.category_id ?? "";
    form.brand_id = item?.brand_id ?? "";
    form.model_id = item?.model_id ?? "";
    textFields.forEach((key) => {
        form[key] = item?.[key] ?? "";
    });
    form.title = plainText(item?.title ?? "");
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

const galleryStatusText = computed(() => {
    if (form.images.length) return t("vehicles.new_images_count", { count: form.images.length });
    if (existingGallery.value.length) return t("vehicles.saved_images_count", { count: existingGallery.value.length });
    return t("vehicles.no_images_selected");
});
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-4" @submit.prevent="submit">
            <!-- ── Section: Basic information ── -->
            <div>
                <h3 class="theme-heading mb-2 text-xs font-bold">{{ t("vehicles.section_basic") }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-category" :value="t('vehicles.category')" class="theme-form-label" />
                        <select id="vehicle-category" v-model="form.category_id" class="theme-form-input">
                            <option value="">{{ t("vehicles.select_category") }}</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ plainText(cat.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.category_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-brand" :value="t('vehicles.brand')" class="theme-form-label" />
                        <select id="vehicle-brand" v-model="form.brand_id" class="theme-form-input">
                            <option value="">{{ t("vehicles.select_brand") }}</option>
                            <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                                {{ plainText(brand.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.brand_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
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

                    <div class="flex flex-col md:col-span-5">
                        <InputLabel for="vehicle-title" :value="t('vehicles.title')" class="theme-form-label" />
                        <input
                            id="vehicle-title"
                            v-model="form.title"
                            type="text"
                            class="theme-form-input"
                            :placeholder="t('vehicles.placeholder_title')"
                        />
                        <InputError :message="form.errors.title" class="mt-1.5" />
                        <InputError :message="form.errors.slug" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-manufacture-date" :value="t('vehicles.date')" class="theme-form-label" />
                        <input id="vehicle-manufacture-date" v-model="form.manufacture_date" type="date" class="theme-form-input" />
                        <InputError :message="form.errors.manufacture_date" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-2">
                        <InputLabel for="vehicle-condition" :value="t('vehicles.condition')" class="theme-form-label" />
                        <select id="vehicle-condition" v-model="form.condition" class="theme-form-input">
                            <option value="new">{{ t("vehicles.condition_new") }}</option>
                            <option value="used">{{ t("vehicles.condition_used") }}</option>
                        </select>
                        <InputError :message="form.errors.condition" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-2">
                        <InputLabel for="vehicle-price" :value="t('vehicles.price')" class="theme-form-label" />
                        <input id="vehicle-price" v-model="form.price" type="number" min="0" step="0.01" class="theme-form-input" />
                        <InputError :message="form.errors.price" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-purchase-price" :value="t('vehicles.purchase_price')" class="theme-form-label" />
                        <input id="vehicle-purchase-price" v-model="form.purchase_price" type="number" min="0" step="0.01" class="theme-form-input" />
                        <InputError :message="form.errors.purchase_price" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-price-note" :value="t('vehicles.sale_price')" class="theme-form-label" />
                        <input
                            id="vehicle-price-note"
                            v-model="form.price_note"
                            type="text"
                            class="theme-form-input"
                            :placeholder="t('vehicles.placeholder_price_note')"
                        />
                        <InputError :message="form.errors.price_note" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-city" :value="t('vehicles.city')" class="theme-form-label" />
                        <input id="vehicle-city" v-model="form.city" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.city" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-registration-city" :value="t('vehicles.registration_city')" class="theme-form-label" />
                        <input id="vehicle-registration-city" v-model="form.registration_city" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.registration_city" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-color" :value="t('vehicles.color')" class="theme-form-label" />
                        <input id="vehicle-color" v-model="form.color" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.color" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-registration-number" :value="t('vehicles.registration_number')" class="theme-form-label" />
                        <input id="vehicle-registration-number" v-model="form.registration_number" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.registration_number" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-engine-number" :value="t('vehicles.engine_number')" class="theme-form-label" />
                        <input id="vehicle-engine-number" v-model="form.engine_number" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.engine_number" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-chassis-number" :value="t('vehicles.chassis_number')" class="theme-form-label" />
                        <input id="vehicle-chassis-number" v-model="form.chassis_number" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.chassis_number" class="mt-1.5" />
                    </div>
                </div>
            </div>

            <!-- ── Section: Specifications ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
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

            <!-- ── Section: Status & badges ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">{{ t("vehicles.section_status") }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-status" :value="t('vehicles.status')" class="theme-form-label" />
                        <select id="vehicle-status" v-model="form.status" class="theme-form-input">
                            <option value="available">{{ t("vehicles.status_available") }}</option>
                            <option value="booked">{{ t("vehicles.status_booked") }}</option>
                            <option value="sold">{{ t("vehicles.status_sold") }}</option>
                        </select>
                        <InputError :message="form.errors.status" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-document-status" :value="t('vehicles.document_status')" class="theme-form-label" />
                        <select id="vehicle-document-status" v-model="form.document_status" class="theme-form-input">
                            <option value="available">{{ t("vehicles.document_available") }}</option>
                            <option value="pending">{{ t("vehicles.document_pending") }}</option>
                            <option value="not_available">{{ t("vehicles.document_not_available") }}</option>
                        </select>
                        <InputError :message="form.errors.document_status" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-status-checking" :value="t('vehicles.website_visibility')" class="theme-form-label" />
                        <select id="vehicle-status-checking" v-model="form.status_checking" class="theme-form-input">
                            <option value="active">{{ t("vehicles.active") }}</option>
                            <option value="inactive">{{ t("vehicles.inactive") }}</option>
                        </select>
                        <InputError :message="form.errors.status_checking" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-published-at" :value="t('vehicles.published_at')" class="theme-form-label" />
                        <input id="vehicle-published-at" v-model="form.published_at" type="datetime-local" class="theme-form-input" />
                        <InputError :message="form.errors.published_at" class="mt-1.5" />
                    </div>

                    <div v-if="isEditing" class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-view-count" :value="t('vehicles.views')" class="theme-form-label" />
                        <input
                            id="vehicle-view-count"
                            :value="vehicle?.view_count ?? 0"
                            type="text"
                            class="theme-form-input"
                            readonly
                        />
                    </div>

                    <div class="flex flex-wrap items-end gap-x-5 gap-y-2 md:col-span-6 pb-1.5">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.is_featured" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            {{ t("vehicles.featured") }}
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.is_verified" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            {{ t("vehicles.verified") }}
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.is_hot_deal" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            {{ t("vehicles.hot_deal") }}
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.installment_available" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            {{ t("vehicles.installment_available") }}
                        </label>
                    </div>
                </div>
            </div>

            <!-- ── Section: Media ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">{{ t("vehicles.section_media") }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Main image -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-image" :value="t('vehicles.main_image')" class="theme-form-label" />
                        <input
                            id="vehicle-image"
                            ref="imageInput"
                            type="file"
                            class="hidden"
                            accept="image/*"
                            @change="handleImageChange"
                        />
                        <div class="flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px]">
                            <button
                                type="button"
                                class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                                @click="imageInput?.click()"
                            >
                                {{ t("vehicles.choose_image") }}
                            </button>
                            <span class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{
                                    form.image?.name ||
                                    (existingImage ? t("vehicles.current_image_kept") : t("vehicles.no_image_selected"))
                                }}
                            </span>
                        </div>
                        <InputError :message="form.errors.image" class="mt-1.5" />

                        <div v-if="currentImage" class="mt-2 relative overflow-hidden rounded-md border border-slate-200 dark:border-slate-700">
                            <img :src="currentImage" :alt="t('vehicles.image_preview_alt')" class="h-36 w-full object-cover" />
                            <button
                                type="button"
                                class="absolute right-1.5 top-1.5 rounded bg-white/90 p-1 text-slate-500 shadow hover:text-rose-600 dark:bg-slate-800/90"
                                :aria-label="t('vehicles.remove_image')"
                                @click="clearImage"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Additional images -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-gallery" :value="t('vehicles.additional_images')" class="theme-form-label" />
                        <input
                            id="vehicle-gallery"
                            ref="galleryInput"
                            type="file"
                            class="hidden"
                            accept="image/*"
                            multiple
                            @change="handleGalleryChange"
                        />
                        <div class="flex items-center gap-2.5 rounded-[3px] border border-slate-200 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800 h-[38px]">
                            <button
                                type="button"
                                class="theme-btn-secondary !h-6 !min-w-0 !px-2.5 !text-[11px] !rounded-[3px] shrink-0 font-medium"
                                @click="galleryInput?.click()"
                            >
                                {{ t("vehicles.choose_images") }}
                            </button>
                            <span class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ galleryStatusText }}
                            </span>
                        </div>
                        <InputError :message="form.errors.images" class="mt-1.5" />

                        <div
                            v-if="existingGallery.length || newGalleryPreviews.length"
                            class="mt-2 grid grid-cols-3 gap-2"
                        >
                            <div
                                v-for="(url, index) in existingGallery"
                                :key="`existing-${index}`"
                                class="relative overflow-hidden rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <img :src="url" :alt="t('vehicles.gallery_alt')" class="h-16 w-full object-cover" />
                            </div>
                            <div
                                v-for="(preview, index) in newGalleryPreviews"
                                :key="`new-${index}`"
                                class="relative overflow-hidden rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <img :src="preview.url" :alt="preview.name" class="h-16 w-full object-cover" />
                                <button
                                    type="button"
                                    class="absolute right-1 top-1 rounded bg-white/90 px-1.5 text-sm leading-5 text-slate-600 shadow hover:text-rose-600 dark:bg-slate-800/90 dark:text-slate-300"
                                    :aria-label="t('vehicles.remove_image')"
                                    @click="removeNewGallery(index)"
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                        <button
                            v-if="existingGallery.length"
                            type="button"
                            class="mt-1.5 self-start text-xs font-medium text-rose-600 hover:underline"
                            @click="clearExistingGallery"
                        >
                            {{ t("vehicles.remove_all_saved") }}
                        </button>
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

                    <!-- Video -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-video" :value="t('vehicles.video_url')" class="theme-form-label" />
                        <input
                            id="vehicle-video"
                            v-model="form.video_url"
                            type="url"
                            class="theme-form-input"
                            placeholder="https://www.youtube.com/watch?v=..."
                        />
                        <InputError :message="form.errors.video_url" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-12">
                        <InputLabel for="vehicle-inspection-summary" :value="t('vehicles.inspection_summary')" class="theme-form-label" />
                        <textarea
                            id="vehicle-inspection-summary"
                            v-model="form.inspection_summary"
                            rows="3"
                            class="theme-form-input resize-y"
                            :placeholder="t('vehicles.placeholder_inspection_summary')"
                        />
                        <InputError :message="form.errors.inspection_summary" class="mt-1.5" />
                    </div>
                </div>
            </div>

            <!-- ── Section: Description & features ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">{{ t("vehicles.section_description") }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-7">
                        <InputLabel for="vehicle-description" :value="t('vehicles.description')" class="theme-form-label" />
                        <textarea
                            id="vehicle-description"
                            v-model="form.description"
                            rows="6"
                            class="theme-form-input resize-y"
                            :placeholder="t('vehicles.placeholder_description')"
                        />
                        <InputError :message="form.errors.description" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-5">
                        <InputLabel for="vehicle-feature" :value="t('vehicles.features')" class="theme-form-label" />
                        <div class="flex gap-2">
                            <input
                                id="vehicle-feature"
                                v-model="featureInput"
                                type="text"
                                class="theme-form-input flex-1"
                                :placeholder="t('vehicles.placeholder_feature')"
                                @keydown.enter.prevent="addFeature"
                            />
                            <button
                                type="button"
                                class="theme-btn-secondary !h-auto !min-w-0 !px-3 !text-xs !rounded-[3px] shrink-0"
                                @click="addFeature"
                            >
                                {{ t("vehicles.add") }}
                            </button>
                        </div>
                        <div v-if="form.features.length" class="mt-2 flex flex-wrap gap-1.5">
                            <span
                                v-for="(feature, index) in form.features"
                                :key="`${feature}-${index}`"
                                class="inline-flex items-center gap-1 rounded-[3px] bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                            >
                                {{ feature }}
                                <button
                                    type="button"
                                    class="text-slate-400 hover:text-rose-600"
                                    :aria-label="t('vehicles.remove_feature', { feature })"
                                    @click="removeFeature(index)"
                                >
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                </button>
                            </span>
                        </div>
                        <InputError :message="form.errors.features" class="mt-1.5" />
                    </div>
                </div>
            </div>

            <!-- ── Actions ── -->
            <div class="flex flex-wrap items-center justify-center gap-2.5 border-t border-slate-200 pt-3.5 dark:border-slate-700">
                <Link
                    :href="route('vehicles.index')"
                    class="theme-btn-secondary !h-8 !min-w-0 !px-4 !text-xs !rounded-[3px]"
                >
                    {{ t("common.cancel") }}
                </Link>
                <PrimaryButton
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
</style>