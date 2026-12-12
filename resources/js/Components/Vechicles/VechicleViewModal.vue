<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    vehicle: { type: Object, default: null },
});

const emit = defineEmits(["close", "edit"]);
const { t } = useI18n();

/**
 * Translate a dynamic key (built from a DB value). If the key has no
 * translation, fall back to the raw/readable value instead of showing the key.
 */
const tx = (key, fallback) => {
    const result = t(key);
    return result === key ? fallback : result;
};

const handleKeydown = (event) => {
    if (event.key === "Escape" && props.show) emit("close");
};

watch(
    () => props.show,
    (isOpen) => {
        document.body.style.overflow = isOpen ? "hidden" : "";
    },
);

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
    if (props.show) document.body.style.overflow = "hidden";
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
});

const statusLabel = computed(() => {
    const s = props.vehicle?.status ?? "available";
    return tx(`vehicles.status_${s}`, s);
});

const statusClass = computed(() => {
    const s = props.vehicle?.status ?? "available";
    if (s === "booked") return "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300";
    if (s === "sold") return "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";
    return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
});

const isBike = computed(() => /bike|motor/i.test(plainText(props.vehicle?.category?.name ?? "")));

const present = (v) => v !== null && v !== undefined && v !== "";
const num = (v, suffix = "") => (present(v) ? `${Number(v).toLocaleString()}${suffix}` : null);

const overview = computed(() => {
    const v = props.vehicle;
    if (!v) return [];
    const cur = t("vehicles.currency");
    return [
        [t("vehicles.price"), present(v.price) ? `${cur} ${Number(v.price).toLocaleString()}` : null],
        [
            t("vehicles.purchase_price"),
            present(v.purchase_price) ? `${cur} ${Number(v.purchase_price).toLocaleString()}` : null,
        ],
        [t("vehicles.sale_price"), v.price_note],
        [t("vehicles.year"), v.year],
        [t("vehicles.condition"), v.condition ? tx(`vehicles.condition_${v.condition}`, v.condition) : null],
        [t("vehicles.city"), v.city],
        [t("vehicles.registration_city"), v.registration_city],
        [t("vehicles.registration_number"), v.registration_number],
        [t("vehicles.engine_number"), v.engine_number],
        [t("vehicles.chassis_number"), v.chassis_number],
        [t("vehicles.color"), v.color],
        [
            t("vehicles.document_status"),
            v.document_status
                ? tx(`vehicles.document_${v.document_status}`, v.document_status.replace(/_/g, " "))
                : null,
        ],
        [
            t("vehicles.website_visibility"),
            v.status_checking ? tx(`vehicles.${v.status_checking}`, v.status_checking) : null,
        ],
        [t("vehicles.views"), num(v.view_count)],
        [t("vehicles.published_at"), v.published_at ? v.published_at.replace("T", " ") : null],
        [t("vehicles.slug"), v.slug],
    ].filter(([, value]) => present(value));
});

const specs = computed(() => {
    const v = props.vehicle;
    if (!v) return [];
    const common = [
        [t("vehicles.engine"), num(v.engine_cc, ` ${t("vehicles.unit_cc")}`)],
        [t("vehicles.mileage"), num(v.mileage_km, ` ${t("vehicles.unit_km")}`)],
        [t("vehicles.owners"), num(v.owners)],
        [t("vehicles.assembly"), v.assembly],
    ];
    const extra = isBike.value
        ? [
              [t("vehicles.bike_type"), v.bike_type],
              [t("vehicles.start_type"), v.start_type],
              [t("vehicles.average"), num(v.average_kmpl, ` ${t("vehicles.unit_kmpl")}`)],
              [t("vehicles.fuel"), v.fuel],
          ]
        : [
              [t("vehicles.transmission"), v.transmission],
              [t("vehicles.fuel"), v.fuel],
              [t("vehicles.body_type"), v.body_type],
              [t("vehicles.doors"), num(v.doors)],
              [t("vehicles.seats"), num(v.seating_capacity)],
          ];
    return [...common, ...extra].filter(([, value]) => present(value));
});

const badges = computed(() => {
    const v = props.vehicle;
    if (!v) return [];
    return [
        v.is_featured && t("vehicles.featured"),
        v.is_verified && t("vehicles.verified"),
        v.is_hot_deal && t("vehicles.hot_deal"),
        v.installment_available && t("vehicles.installment_available"),
    ].filter(Boolean);
});

const features = computed(() => (Array.isArray(props.vehicle?.features) ? props.vehicle.features : []));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="theme-modal-overlay lg:ps-64">
                <div class="theme-modal-backdrop" @click="emit('close')"></div>

                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div
                        v-if="show && vehicle"
                        class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[70rem] max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">{{ t("vehicles.details_title") }}</h3>
                            <button type="button" class="theme-modal-close" :aria-label="t('common.close')" @click="emit('close')">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="space-y-3 overflow-y-auto p-4 max-h-[calc(90vh-7rem)]">
                            <!-- Title + badges -->
                            <div class="flex flex-col gap-3 sm:flex-row">
                                <div
                                    v-if="vehicle.image_url"
                                    class="h-32 w-full shrink-0 overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 sm:w-48 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <img :src="vehicle.image_url" :alt="plainText(vehicle.title)" class="h-full w-full object-cover" />
                                </div>
                                <div class="min-w-0">
                                    <h4 class="theme-heading text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]">
                                        {{ plainText(vehicle.title) }}
                                    </h4>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        {{ plainText(vehicle.brand?.name) }} {{ plainText(vehicle.model?.name) }}
                                    </p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold" :class="statusClass">
                                            {{ statusLabel }}
                                        </span>
                                        <span
                                            v-if="vehicle.category"
                                            class="inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                        >
                                            {{ plainText(vehicle.category.name) }}
                                        </span>
                                        <span
                                            v-for="badge in badges"
                                            :key="badge"
                                            class="inline-flex items-center rounded-[3px] bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                                        >
                                            {{ badge }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Overview -->
                            <section class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("vehicles.overview") }}</span>
                                </header>
                                <dl class="grid grid-cols-2 gap-px bg-slate-200 text-xs sm:grid-cols-4 dark:bg-slate-700">
                                    <div v-for="[label, value] in overview" :key="label" class="bg-white px-3 py-2 dark:bg-slate-900">
                                        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ label }}</dt>
                                        <dd class="theme-heading mt-0.5 truncate font-semibold" :title="String(value)">{{ value }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <!-- Specifications -->
                            <section v-if="specs.length" class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ isBike ? t("vehicles.section_bike_specs") : t("vehicles.section_car_specs") }}
                                    </span>
                                </header>
                                <dl class="grid grid-cols-2 gap-px bg-slate-200 text-xs sm:grid-cols-4 dark:bg-slate-700">
                                    <div v-for="[label, value] in specs" :key="label" class="bg-white px-3 py-2 dark:bg-slate-900">
                                        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ label }}</dt>
                                        <dd class="theme-heading mt-0.5 truncate font-semibold">{{ value }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <!-- Features -->
                            <section v-if="features.length" class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("vehicles.features") }}</span>
                                </header>
                                <div class="flex flex-wrap gap-1.5 p-2.5">
                                    <span
                                        v-for="(feature, index) in features"
                                        :key="`${feature}-${index}`"
                                        class="inline-flex items-center rounded-[3px] bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                                    >
                                        {{ feature }}
                                    </span>
                                </div>
                            </section>

                            <!-- Gallery -->
                            <section
                                v-if="Array.isArray(vehicle.gallery) && vehicle.gallery.length"
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("vehicles.gallery") }}</span>
                                </header>
                                <div class="grid grid-cols-2 gap-2 p-2.5 sm:grid-cols-4">
                                    <div
                                        v-for="(url, index) in vehicle.gallery"
                                        :key="`gallery-${index}`"
                                        class="overflow-hidden rounded-[3px] border border-slate-200 dark:border-slate-700"
                                    >
                                        <img
                                            :src="url"
                                            :alt="t('vehicles.gallery_image_alt', { number: index + 1 })"
                                            class="h-20 w-full object-cover"
                                        />
                                    </div>
                                </div>
                            </section>

                            <!-- Description -->
                            <section v-if="vehicle.description" class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("vehicles.description") }}</span>
                                </header>
                                <p class="whitespace-pre-line break-words px-3 py-2.5 text-sm text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]">
                                    {{ plainText(vehicle.description) }}
                                </p>
                            </section>

                            <!-- Inspection -->
                            <section
                                v-if="vehicle.inspection_summary || vehicle.inspection_pdf_url"
                                class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                            >
                                <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ t("vehicles.inspection") }}</span>
                                    <a
                                        v-if="vehicle.inspection_pdf_url"
                                        :href="vehicle.inspection_pdf_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="text-[11px] font-semibold text-sky-600 hover:underline"
                                    >
                                        {{ t("vehicles.open_pdf_report") }}
                                    </a>
                                </header>
                                <p
                                    v-if="vehicle.inspection_summary"
                                    class="whitespace-pre-line break-words px-3 py-2.5 text-sm text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                >
                                    {{ plainText(vehicle.inspection_summary) }}
                                </p>
                            </section>

                            <!-- Video -->
                            <div v-if="vehicle.video_url" class="text-xs">
                                <a
                                    :href="vehicle.video_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-semibold text-sky-600 hover:underline"
                                >
                                    {{ t("vehicles.watch_video") }}
                                </a>
                            </div>
                        </div>

                        <div class="theme-modal-footer">
                            <button type="button" class="theme-btn-secondary text-xs" @click="emit('close')">
                                {{ t("common.close") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-primary text-xs"
                                @click="
                                    emit('edit', vehicle);
                                    emit('close');
                                "
                            >
                                {{ t("vehicles.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>