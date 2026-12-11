<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    vehicleModel: { type: Object, default: null },
});

const emit = defineEmits(["close", "edit"]);
const { t } = useI18n();

const handleKeydown = (event) => {
    if (event.key === "Escape" && props.show) {
        emit("close");
    }
};

watch(
    () => props.show,
    (isOpen) => {
        document.body.style.overflow = isOpen ? "hidden" : "";
    },
);

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
    if (props.show) {
        document.body.style.overflow = "hidden";
    }
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
});

const isInactive = computed(
    () => props.vehicleModel?.status_checking === "inactive",
);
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
            <div v-if="show" class="theme-modal-overlay">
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
                        v-if="show && vehicleModel"
                        class="theme-modal-panel !w-full max-w-xl max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("vehicle_models.view_title") }}
                            </h3>
                            <button
                                type="button"
                                class="theme-modal-close"
                                :aria-label="t('common.close')"
                                @click="emit('close')"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="space-y-4 overflow-y-auto p-4 max-h-[calc(90vh-7rem)]">
                            <div class="flex flex-col items-center text-center">
                                <div
                                    class="flex h-48 w-full items-center justify-center overflow-hidden rounded-[3px] border border-slate-200 bg-white p-3 sm:h-56 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="vehicleModel.image"
                                        :src="vehicleModel.image"
                                        :alt="plainText(vehicleModel.name)"
                                        class="h-full w-full object-contain"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-300 dark:text-slate-600"
                                    >
                                        <svg class="h-16 w-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.25"
                                                d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25c.621 0 1.217.246 1.657.686L11.56 6.09a2.25 2.25 0 0 0 1.657.66h4.533A2.25 2.25 0 0 1 20 9v9.75A2.25 2.25 0 0 1 17.75 21H6a2.25 2.25 0 0 1-2.25-2.25V6Z"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div
                                    class="theme-heading mt-3 max-w-full text-lg font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                >
                                    {{ vehicleModel.name }}
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center justify-center gap-1.5">
                                    <span
                                        class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                        :class="
                                            isInactive
                                                ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        "
                                    >
                                        {{ isInactive ? t("vehicle_models.inactive") : t("vehicle_models.active") }}
                                    </span>
                                </div>
                            </div>

                            <!-- Brand / Category -->
                            <div class="grid grid-cols-2 gap-3">
                                <div
                                    class="rounded-[3px] border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <div class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("vehicle_models.brand") }}
                                    </div>
                                    <p class="theme-heading mt-1 break-words text-sm font-normal">
                                        {{ vehicleModel.brand_name || "—" }}
                                    </p>
                                </div>
                                <div
                                    class="rounded-[3px] border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <div class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("vehicle_models.category") }}
                                    </div>
                                    <p class="theme-heading mt-1 break-words text-sm font-normal">
                                        {{ vehicleModel.category_name || "—" }}
                                    </p>
                                </div>
                            </div>

                            <!-- Description -->
                            <div
                                class="rounded-[3px] border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900"
                            >
                                <div class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                    {{ t("vehicle_models.description") }}
                                </div>
                                <p class="theme-heading mt-1 whitespace-pre-line break-words text-sm font-normal [overflow-wrap:anywhere]">
                                    {{ vehicleModel.description || "—" }}
                                </p>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="theme-modal-footer">
                            <button type="button" class="theme-btn-secondary text-xs" @click="emit('close')">
                                {{ t("common.close") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-primary text-xs"
                                @click="
                                    emit('edit', vehicleModel);
                                    emit('close');
                                "
                            >
                                {{ t("vehicle_models.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>