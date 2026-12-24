<script setup>
import { computed, nextTick, ref, watch } from "vue";
import { vehicleDisplayName, vehicleNameParts } from "@/utils/vehicleDisplay";

const props = defineProps({
    id: { type: String, required: true },
    modelValue: { type: [String, Number], default: "" },
    vehicles: { type: Array, default: () => [] },
    placeholder: { type: String, required: true },
    noResultsText: { type: String, required: true },
    ariaLabel: { type: String, required: true },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);
const search = ref("");
const isOpen = ref(false);
const isTyping = ref(false);
const activeIndex = ref(-1);

const vehicleLabel = (vehicle) => vehicleDisplayName(vehicle);

const vehicleDetails = (vehicle) =>
    [vehicle.year, vehicle.color].filter(Boolean).join(" · ");

const filteredVehicles = computed(() => {
    const query = search.value.trim().toLowerCase();
    if (!query) return props.vehicles;

    return props.vehicles.filter((vehicle) =>
        [
            vehicle.title,
            vehicle.registration_number,
            vehicle.engine_number,
            vehicle.chassis_number,
            vehicle.color,
            ...vehicleNameParts(vehicle),
            vehicle.year,
        ]
            .filter(Boolean)
            .join(" ")
            .toLowerCase()
            .includes(query),
    );
});

watch(
    () => [props.modelValue, props.vehicles],
    () => {
        if (isTyping.value) return;

        const selected = props.vehicles.find(
            (vehicle) => String(vehicle.id) === String(props.modelValue),
        );
        search.value = selected ? vehicleLabel(selected) : "";
    },
    { immediate: true },
);

const handleInput = (event) => {
    search.value = event.target.value;
    activeIndex.value = -1;
    isOpen.value = true;
    isTyping.value = true;
    emit("update:modelValue", "");
    nextTick(() => {
        isTyping.value = false;
    });
};

const selectVehicle = (vehicle) => {
    search.value = vehicleLabel(vehicle);
    isOpen.value = false;
    activeIndex.value = -1;
    emit("update:modelValue", vehicle.id);
};

const moveActive = (direction) => {
    isOpen.value = true;
    if (!filteredVehicles.value.length) return;

    const lastIndex = filteredVehicles.value.length - 1;
    activeIndex.value = Math.max(
        0,
        Math.min(lastIndex, activeIndex.value + direction),
    );
};

const selectActiveVehicle = () => {
    const vehicle = filteredVehicles.value[activeIndex.value];
    if (isOpen.value && vehicle) selectVehicle(vehicle);
};
</script>

<template>
    <div class="relative">
        <input
            :value="search"
            :id="id"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            :aria-controls="`${id}-results`"
            :aria-expanded="isOpen"
            :aria-label="ariaLabel"
            :aria-required="!modelValue"
            :aria-activedescendant="
                activeIndex >= 0
                    ? `${id}-option-${filteredVehicles[activeIndex]?.id}`
                    : undefined
            "
            :placeholder="placeholder"
            :disabled="disabled"
            autocomplete="off"
            class="theme-form-input w-full"
            @input="handleInput"
            @focus="isOpen = !disabled"
            @blur="isOpen = false"
            @keydown.down.prevent="moveActive(1)"
            @keydown.up.prevent="moveActive(-1)"
            @keydown.enter.prevent="selectActiveVehicle"
            @keydown.esc="isOpen = false"
        />
        <div
            v-if="isOpen && !disabled"
            :id="`${id}-results`"
            role="listbox"
            class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded border border-slate-300 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800"
        >
            <button
                v-for="(vehicle, index) in filteredVehicles"
                :id="`${id}-option-${vehicle.id}`"
                :key="vehicle.id"
                type="button"
                role="option"
                :aria-selected="String(vehicle.id) === String(modelValue)"
                class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-100 focus:bg-slate-100 focus:outline-none dark:hover:bg-slate-700 dark:focus:bg-slate-700"
                :class="{ 'bg-slate-100 dark:bg-slate-700': activeIndex === index }"
                @mousedown.prevent="selectVehicle(vehicle)"
            >
                <span class="block font-medium">{{ vehicleLabel(vehicle) }}</span>
                <span
                    v-if="vehicleDetails(vehicle)"
                    class="block text-xs text-slate-500 dark:text-slate-400"
                >
                    {{ vehicleDetails(vehicle) }}
                </span>
            </button>
            <p
                v-if="filteredVehicles.length === 0"
                class="px-3 py-2 text-sm text-slate-500 dark:text-slate-400"
            >
                {{ noResultsText }}
            </p>
        </div>
    </div>
</template>
