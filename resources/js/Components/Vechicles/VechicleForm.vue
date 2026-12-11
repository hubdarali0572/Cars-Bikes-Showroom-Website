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

const TRANSMISSIONS = ["Automatic", "Manual"];
const FUELS = ["Petrol", "Diesel", "Hybrid", "Electric", "CNG", "LPG"];
const BODY_TYPES = ["Sedan", "Hatchback", "SUV", "Crossover", "Pickup", "Van", "Coupe", "Wagon"];
const BIKE_TYPES = ["Standard", "Sports", "Cruiser", "Scooter", "Off-road", "Electric"];
const START_TYPES = ["Kick", "Self", "Kick & Self"];
const ASSEMBLIES = ["Local", "Imported"];

const form = useForm({
    _method: "post",
    category_id: "",
    brand_id: "",
    model_id: "",
    title: "",
    slug: "",
    year: new Date().getFullYear(),
    condition: "used",
    price: "",
    price_note: "",
    city: "",
    color: "",
    registration_city: "",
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
    status: "available",
    is_featured: false,
    is_verified: false,
    is_hot_deal: false,
    installment_available: false,
    inspection_summary: "",
    inspection_pdf: null,
    remove_inspection_pdf: false,
    video_url: "",
    image: null,
    remove_image: false,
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

/* Bike or car specification group is chosen from the category name */
const isBike = computed(() => {
    const cat = props.categories.find((c) => sameId(c.id, form.category_id));
    return /bike|motor/i.test(plainText(cat?.name ?? ""));
});

const filteredModels = computed(() =>
    props.models.filter((m) => sameId(m.brand_id, form.brand_id)),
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
    "title", "slug", "year", "condition", "price", "price_note", "city", "color",
    "registration_city", "engine_cc", "mileage_km", "owners", "assembly",
    "transmission", "fuel", "body_type", "doors", "seating_capacity", "bike_type",
    "start_type", "average_kmpl", "description", "status", "inspection_summary",
    "video_url", "published_at",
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
    form.features = Array.isArray(item?.features) ? [...item.features] : [];

    ["is_featured", "is_verified", "is_hot_deal", "installment_available"].forEach((key) => {
        form[key] = !!item?.[key];
    });

    form.image = null;
    form.inspection_pdf = null;
    form.remove_image = false;
    form.remove_inspection_pdf = false;
    revokePreview();
    existingImage.value = item?.image_url ?? "";
    existingPdfUrl.value = item?.inspection_pdf_url ?? "";
    pdfFileName.value = "";
    if (imageInput.value) imageInput.value.value = "";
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

onUnmounted(revokePreview);

const submit = () => {
    form.transform((data) => ({
        ...data,
        features: JSON.stringify(data.features),
    }));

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
</script>

<template>
    <div class="theme-form-card theme-split-form-card w-full">
        <form class="theme-form-body space-y-4" @submit.prevent="submit">
            <!-- ── Section: Basic information ── -->
            <div>
                <h3 class="theme-heading mb-2 text-xs font-bold">Basic information</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-category" value="Category" class="theme-form-label" />
                        <select id="vehicle-category" v-model="form.category_id" class="theme-form-input">
                            <option value="">Select category</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ plainText(cat.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.category_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-brand" value="Brand" class="theme-form-label" />
                        <select id="vehicle-brand" v-model="form.brand_id" class="theme-form-input">
                            <option value="">Select brand</option>
                            <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                                {{ plainText(brand.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.brand_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-model" value="Model" class="theme-form-label" />
                        <select
                            id="vehicle-model"
                            v-model="form.model_id"
                            class="theme-form-input"
                            :disabled="!form.brand_id"
                        >
                            <option value="">{{ form.brand_id ? "Select model" : "Select a brand first" }}</option>
                            <option v-for="m in filteredModels" :key="m.id" :value="m.id">
                                {{ plainText(m.name) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.model_id" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-6">
                        <InputLabel for="vehicle-title" value="Title" class="theme-form-label" />
                        <input
                            id="vehicle-title"
                            v-model="form.title"
                            type="text"
                            class="theme-form-input"
                            placeholder="e.g. Toyota Corolla Altis 1.6 2020"
                        />
                        <InputError :message="form.errors.title" class="mt-1.5" />
                        <InputError :message="form.errors.slug" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-2">
                        <InputLabel for="vehicle-year" value="Year" class="theme-form-label" />
                        <input id="vehicle-year" v-model="form.year" type="number" min="1950" class="theme-form-input" />
                        <InputError :message="form.errors.year" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-2">
                        <InputLabel for="vehicle-condition" value="Condition" class="theme-form-label" />
                        <select id="vehicle-condition" v-model="form.condition" class="theme-form-input">
                            <option value="new">New</option>
                            <option value="used">Used</option>
                        </select>
                        <InputError :message="form.errors.condition" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-2">
                        <InputLabel for="vehicle-price" value="Price (PKR)" class="theme-form-label" />
                        <input id="vehicle-price" v-model="form.price" type="number" min="0" step="0.01" class="theme-form-input" />
                        <InputError :message="form.errors.price" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-price-note" value="Price note" class="theme-form-label" />
                        <input
                            id="vehicle-price-note"
                            v-model="form.price_note"
                            type="text"
                            class="theme-form-input"
                            placeholder="e.g. Negotiable"
                        />
                        <InputError :message="form.errors.price_note" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-city" value="City" class="theme-form-label" />
                        <input id="vehicle-city" v-model="form.city" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.city" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-registration-city" value="Registration city" class="theme-form-label" />
                        <input id="vehicle-registration-city" v-model="form.registration_city" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.registration_city" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-color" value="Color" class="theme-form-label" />
                        <input id="vehicle-color" v-model="form.color" type="text" class="theme-form-input" />
                        <InputError :message="form.errors.color" class="mt-1.5" />
                    </div>
                </div>
            </div>

            <!-- ── Section: Specifications ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">
                    {{ isBike ? "Bike specifications" : "Car specifications" }}
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-engine" value="Engine (cc)" class="theme-form-label" />
                        <input id="vehicle-engine" v-model="form.engine_cc" type="number" min="0" class="theme-form-input" />
                        <InputError :message="form.errors.engine_cc" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-mileage" value="Mileage (km)" class="theme-form-label" />
                        <input id="vehicle-mileage" v-model="form.mileage_km" type="number" min="0" class="theme-form-input" />
                        <InputError :message="form.errors.mileage_km" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-owners" value="Previous owners" class="theme-form-label" />
                        <input id="vehicle-owners" v-model="form.owners" type="number" min="0" max="255" class="theme-form-input" />
                        <InputError :message="form.errors.owners" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-assembly" value="Assembly" class="theme-form-label" />
                        <select id="vehicle-assembly" v-model="form.assembly" class="theme-form-input">
                            <option value="">Select assembly</option>
                            <option v-for="a in ASSEMBLIES" :key="a" :value="a">{{ a }}</option>
                        </select>
                        <InputError :message="form.errors.assembly" class="mt-1.5" />
                    </div>

                    <!-- Car only -->
                    <template v-if="!isBike">
                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-transmission" value="Transmission" class="theme-form-label" />
                            <select id="vehicle-transmission" v-model="form.transmission" class="theme-form-input">
                                <option value="">Select transmission</option>
                                <option v-for="o in TRANSMISSIONS" :key="o" :value="o">{{ o }}</option>
                            </select>
                            <InputError :message="form.errors.transmission" class="mt-1.5" />
                        </div>

                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-fuel" value="Fuel" class="theme-form-label" />
                            <select id="vehicle-fuel" v-model="form.fuel" class="theme-form-input">
                                <option value="">Select fuel</option>
                                <option v-for="o in FUELS" :key="o" :value="o">{{ o }}</option>
                            </select>
                            <InputError :message="form.errors.fuel" class="mt-1.5" />
                        </div>

                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-body" value="Body type" class="theme-form-label" />
                            <select id="vehicle-body" v-model="form.body_type" class="theme-form-input">
                                <option value="">Select body type</option>
                                <option v-for="o in BODY_TYPES" :key="o" :value="o">{{ o }}</option>
                            </select>
                            <InputError :message="form.errors.body_type" class="mt-1.5" />
                        </div>

                        <div class="flex flex-col md:col-span-3">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex flex-col">
                                    <InputLabel for="vehicle-doors" value="Doors" class="theme-form-label" />
                                    <input id="vehicle-doors" v-model="form.doors" type="number" min="0" max="10" class="theme-form-input" />
                                    <InputError :message="form.errors.doors" class="mt-1.5" />
                                </div>
                                <div class="flex flex-col">
                                    <InputLabel for="vehicle-seats" value="Seats" class="theme-form-label" />
                                    <input id="vehicle-seats" v-model="form.seating_capacity" type="number" min="0" max="60" class="theme-form-input" />
                                    <InputError :message="form.errors.seating_capacity" class="mt-1.5" />
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Bike only -->
                    <template v-else>
                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-bike-type" value="Bike type" class="theme-form-label" />
                            <select id="vehicle-bike-type" v-model="form.bike_type" class="theme-form-input">
                                <option value="">Select bike type</option>
                                <option v-for="o in BIKE_TYPES" :key="o" :value="o">{{ o }}</option>
                            </select>
                            <InputError :message="form.errors.bike_type" class="mt-1.5" />
                        </div>

                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-start-type" value="Start type" class="theme-form-label" />
                            <select id="vehicle-start-type" v-model="form.start_type" class="theme-form-input">
                                <option value="">Select start type</option>
                                <option v-for="o in START_TYPES" :key="o" :value="o">{{ o }}</option>
                            </select>
                            <InputError :message="form.errors.start_type" class="mt-1.5" />
                        </div>

                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-kmpl" value="Average (km/l)" class="theme-form-label" />
                            <input id="vehicle-kmpl" v-model="form.average_kmpl" type="number" min="0" step="0.01" class="theme-form-input" />
                            <InputError :message="form.errors.average_kmpl" class="mt-1.5" />
                        </div>

                        <div class="flex flex-col md:col-span-3">
                            <InputLabel for="vehicle-bike-fuel" value="Fuel" class="theme-form-label" />
                            <select id="vehicle-bike-fuel" v-model="form.fuel" class="theme-form-input">
                                <option value="">Select fuel</option>
                                <option v-for="o in ['Petrol', 'Electric']" :key="o" :value="o">{{ o }}</option>
                            </select>
                            <InputError :message="form.errors.fuel" class="mt-1.5" />
                        </div>
                    </template>
                </div>
            </div>

            <!-- ── Section: Status & badges ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">Status and badges</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-status" value="Status" class="theme-form-label" />
                        <select id="vehicle-status" v-model="form.status" class="theme-form-input">
                            <option value="available">Available</option>
                            <option value="booked">Booked</option>
                            <option value="sold">Sold</option>
                        </select>
                        <InputError :message="form.errors.status" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-3">
                        <InputLabel for="vehicle-published-at" value="Published at" class="theme-form-label" />
                        <input id="vehicle-published-at" v-model="form.published_at" type="datetime-local" class="theme-form-input" />
                        <InputError :message="form.errors.published_at" class="mt-1.5" />
                    </div>

                    <div class="flex flex-wrap items-end gap-x-5 gap-y-2 md:col-span-6 pb-1.5">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.is_featured" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            Featured
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.is_verified" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            Verified
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.is_hot_deal" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            Hot deal
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <input v-model="form.installment_available" type="checkbox" class="rounded border-slate-300 dark:border-slate-600" />
                            Installment available
                        </label>
                    </div>
                </div>
            </div>

            <!-- ── Section: Media ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">Media and inspection</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Main image -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-image" value="Main image" class="theme-form-label" />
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
                                Choose image
                            </button>
                            <span class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ form.image?.name || (existingImage ? "Current image kept" : "No image selected") }}
                            </span>
                        </div>
                        <InputError :message="form.errors.image" class="mt-1.5" />

                        <div v-if="currentImage" class="mt-2 relative overflow-hidden rounded-md border border-slate-200 dark:border-slate-700">
                            <img :src="currentImage" alt="Vehicle image preview" class="h-36 w-full object-cover" />
                            <button
                                type="button"
                                class="absolute right-1.5 top-1.5 rounded bg-white/90 p-1 text-slate-500 shadow hover:text-rose-600 dark:bg-slate-800/90"
                                aria-label="Remove image"
                                @click="clearImage"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Inspection PDF -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-pdf" value="Inspection report (PDF)" class="theme-form-label" />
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
                                Choose PDF
                            </button>
                            <span class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ pdfFileName || (existingPdfUrl ? "Current report kept" : "No file selected") }}
                            </span>
                            <button
                                v-if="pdfFileName || existingPdfUrl"
                                type="button"
                                class="shrink-0 text-xs font-medium text-slate-500 hover:text-rose-600"
                                @click="clearPdf"
                            >
                                Remove
                            </button>
                        </div>
                        <a
                            v-if="existingPdfUrl && !pdfFileName"
                            :href="existingPdfUrl"
                            target="_blank"
                            rel="noopener"
                            class="mt-1.5 text-xs font-medium text-sky-600 hover:underline"
                        >
                            Open current report
                        </a>
                        <InputError :message="form.errors.inspection_pdf" class="mt-1.5" />
                    </div>

                    <!-- Video -->
                    <div class="flex flex-col md:col-span-4">
                        <InputLabel for="vehicle-video" value="Video URL" class="theme-form-label" />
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
                        <InputLabel for="vehicle-inspection-summary" value="Inspection summary" class="theme-form-label" />
                        <textarea
                            id="vehicle-inspection-summary"
                            v-model="form.inspection_summary"
                            rows="3"
                            class="theme-form-input resize-y"
                            placeholder="Engine, body, interior and tyre condition..."
                        />
                        <InputError :message="form.errors.inspection_summary" class="mt-1.5" />
                    </div>
                </div>
            </div>

            <!-- ── Section: Description & features ── -->
            <div class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <h3 class="theme-heading mb-2 text-xs font-bold">Description and features</h3>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="flex flex-col md:col-span-7">
                        <InputLabel for="vehicle-description" value="Description" class="theme-form-label" />
                        <textarea
                            id="vehicle-description"
                            v-model="form.description"
                            rows="6"
                            class="theme-form-input resize-y"
                            placeholder="Describe the vehicle's condition, history and anything a buyer should know."
                        />
                        <InputError :message="form.errors.description" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col md:col-span-5">
                        <InputLabel for="vehicle-feature" value="Features" class="theme-form-label" />
                        <div class="flex gap-2">
                            <input
                                id="vehicle-feature"
                                v-model="featureInput"
                                type="text"
                                class="theme-form-input flex-1"
                                placeholder="e.g. Sunroof, then press Enter"
                                @keydown.enter.prevent="addFeature"
                            />
                            <button
                                type="button"
                                class="theme-btn-secondary !h-auto !min-w-0 !px-3 !text-xs !rounded-[3px] shrink-0"
                                @click="addFeature"
                            >
                                Add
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
                                    :aria-label="`Remove ${feature}`"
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
                    {{ isEditing ? "Save changes" : "Add vehicle" }}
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