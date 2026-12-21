<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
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

/* ── Images: main image first, then the gallery ── */
const images = computed(() => {
    const v = props.vehicle;
    if (!v) return [];
    const list = [v.image_url, ...(Array.isArray(v.gallery) ? v.gallery : [])].filter(Boolean);
    return [...new Set(list)];
});

const activeIndex = ref(0);

watch(
    () => props.vehicle?.id,
    () => {
        activeIndex.value = 0;
    },
);

const activeImage = computed(() => images.value[activeIndex.value] ?? images.value[0] ?? "");

const step = (direction) => {
    const total = images.value.length;
    if (total < 2) return;
    activeIndex.value = (activeIndex.value + direction + total) % total;
};

/* ── Header chips ── */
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

/* ── Details (only what the form collects) ── */
const details = computed(() => {
    const v = props.vehicle;
    if (!v) return [];
    const cur = t("vehicles.currency");
    return [
        [t("vehicles.condition"), v.condition ? tx(`vehicles.condition_${v.condition}`, v.condition) : null],
        [
            t("vehicles.purchase_price"),
            present(v.purchase_price) ? `${cur} ${Number(v.purchase_price).toLocaleString()}` : null,
        ],
        [t("vehicles.sale_price"), present(v.price_note) ? `${cur} ${Number(v.price_note).toLocaleString()}` : null],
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
                        class="theme-modal-panel !w-[calc(100vw-2rem)] !max-w-[48rem] max-h-[92vh] flex flex-col overflow-hidden"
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

                        <div class="flex-1 space-y-4 overflow-y-auto p-4">
                            <!-- Image on top, fully visible -->
                            <div v-if="images.length" class="space-y-2">
                                <div
                                    class="relative flex h-60 w-full items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-100 sm:h-80 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <img
                                        :key="activeImage"
                                        :src="activeImage"
                                        :alt="plainText(vehicle.title)"
                                        class="h-full w-full object-contain"
                                    />

                                    <template v-if="images.length > 1">
                                        <button
                                            type="button"
                                            class="absolute left-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow hover:bg-white dark:bg-slate-800/90 dark:text-slate-200"
                                            aria-label="Previous image"
                                            @click="step(-1)"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                                        </button>
                                        <button
                                            type="button"
                                            class="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow hover:bg-white dark:bg-slate-800/90 dark:text-slate-200"
                                            aria-label="Next image"
                                            @click="step(1)"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                        </button>
                                        <span class="absolute bottom-2 right-2 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white">
                                            {{ activeIndex + 1 }} / {{ images.length }}
                                        </span>
                                    </template>
                                </div>

                                <!-- Thumbnails -->
                                <div v-if="images.length > 1" class="flex gap-2 overflow-x-auto pb-1">
                                    <button
                                        v-for="(url, index) in images"
                                        :key="`thumb-${index}`"
                                        type="button"
                                        class="h-14 w-20 shrink-0 overflow-hidden rounded border-2 bg-slate-100 transition dark:bg-slate-900"
                                        :class="index === activeIndex
                                            ? 'border-sky-500'
                                            : 'border-transparent opacity-70 hover:opacity-100'"
                                        @click="activeIndex = index"
                                    >
                                        <img :src="url" :alt="t('vehicles.gallery_image_alt', { number: index + 1 })" class="h-full w-full object-cover" />
                                    </button>
                                </div>
                            </div>

                            <!-- Title -->
                            <div>
                                <h4 class="theme-heading text-lg font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]">
                                    {{ plainText(vehicle.title) }}
                                </h4>
                                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                                    {{ plainText(vehicle.brand?.name) }} {{ plainText(vehicle.model?.name) }}
                                </p>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold" :class="statusClass">
                                        {{ statusLabel }}
                                    </span>
                                    <span
                                        v-if="vehicle.category"
                                        class="inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                    >
                                        {{ plainText(vehicle.category.name) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Details -->
                            <section v-if="details.length" class="overflow-hidden rounded-md border border-slate-200 dark:border-slate-700">
                                <dl class="grid grid-cols-2 gap-px bg-slate-200 text-xs sm:grid-cols-3 dark:bg-slate-700">
                                    <div v-for="[label, value] in details" :key="label" class="bg-white px-3 py-2.5 dark:bg-slate-900">
                                        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ label }}</dt>
                                        <dd class="theme-heading mt-0.5 break-words font-semibold" :title="String(value)">{{ value }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <!-- Specifications -->
                            <section v-if="specs.length" class="overflow-hidden rounded-md border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ isBike ? t("vehicles.section_bike_specs") : t("vehicles.section_car_specs") }}
                                    </span>
                                </header>
                                <dl class="grid grid-cols-2 gap-px bg-slate-200 text-xs sm:grid-cols-3 dark:bg-slate-700">
                                    <div v-for="[label, value] in specs" :key="label" class="bg-white px-3 py-2.5 dark:bg-slate-900">
                                        <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">{{ label }}</dt>
                                        <dd class="theme-heading mt-0.5 break-words font-semibold">{{ value }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <!-- Description -->
                            <section v-if="vehicle.description">
                                <h5 class="theme-text-muted mb-1 text-[10px] font-semibold uppercase tracking-wider">
                                    {{ t("vehicles.description") }}
                                </h5>
                                <p class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]">
                                    {{ plainText(vehicle.description) }}
                                </p>
                            </section>

                            <!-- Inspection report -->
                            <a
                                v-if="vehicle.inspection_pdf_url"
                                :href="vehicle.inspection_pdf_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1.5 rounded-[3px] border border-slate-300 px-3 py-1.5 text-xs font-semibold text-sky-600 hover:border-sky-400 hover:bg-sky-50 dark:border-slate-600 dark:hover:bg-sky-950/30"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
                                {{ t("vehicles.open_pdf_report") }}
                            </a>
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