<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import VehicleSearchSelect from "@/Components/VehicleSearchSelect.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    categories: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    defaultExpenseAt: { type: String, required: true },
});

const { t } = useI18n();
const form = useForm({
    category_id: "",
    vehicle_id: "",
    expense_at: props.defaultExpenseAt,
    amount: "",
    method: "cash",
    reference: "",
    description: "",
    attachment: null,
});
const selectedCategory = computed(() =>
    props.categories.find((category) => String(category.id) === String(form.category_id)),
);
const isVehicleExpense = computed(() => selectedCategory.value?.type === "vehicle");

watch(
    () => form.category_id,
    () => {
        if (selectedCategory.value?.type === "general") form.vehicle_id = "";
    },
);

const submit = () =>
    form.post(route("expenses.store"), {
        forceFormData: true,
        preserveScroll: true,
    });
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('expenses.create_title')" />
        <FlashMessage />

        <div class="-mt-2 mb-2">
            <PageHeader
                :title="t('expenses.create_title')"
                :subtitle="t('expenses.create_subtitle')"
                class="!mb-0"
            >
                <Link
                    :href="route('expenses.index')"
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
        <div class="grid gap-3 md:grid-cols-3">
            <!-- Row 1 -->
            <div>
                <label for="expense-category" class="theme-form-label">{{ t("expenses.category") }}</label>
                <select id="expense-category" v-model="form.category_id" class="theme-form-input w-full" required>
                    <option value="">{{ t("expenses.select_category") }}</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">
                        {{ category.name }} · {{ t(`expenses.${category.type}`) }}
                    </option>
                </select>
                <InputError :message="form.errors.category_id" class="mt-1" />
            </div>
            <div v-if="isVehicleExpense">
                <label for="expense-vehicle" class="theme-form-label">{{ t("expenses.vehicle_label") }}</label>
                <VehicleSearchSelect
                    id="expense-vehicle"
                    v-model="form.vehicle_id"
                    :vehicles="vehicles"
                    :placeholder="t('purchases.vehicle_search_placeholder')"
                    :no-results-text="t('purchases.no_vehicles_match')"
                    :aria-label="t('expenses.vehicle_label')"
                    @update:model-value="form.clearErrors('vehicle_id')"
                />
                <InputError :message="form.errors.vehicle_id" class="mt-1" />
            </div>
            <div>
                <label for="expense-date" class="theme-form-label">{{ t("expenses.date") }}</label>
                <input id="expense-date" v-model="form.expense_at" type="datetime-local" class="theme-form-input w-full" required />
                <InputError :message="form.errors.expense_at" class="mt-1" />
            </div>
            <div>
                <label for="expense-amount" class="theme-form-label">{{ t("expenses.amount") }}</label>
                <input id="expense-amount" v-model="form.amount" type="number" min="0.01" step="0.01" class="theme-form-input w-full" required />
                <InputError :message="form.errors.amount" class="mt-1" />
            </div>

            <!-- Row 2 -->
            <div>
                <label for="expense-method" class="theme-form-label">{{ t("expenses.payment_method") }}</label>
                <select id="expense-method" v-model="form.method" class="theme-form-input w-full" required>
                    <option v-for="method in paymentMethods" :key="method" :value="method">{{ t(`purchases.methods.${method}`) }}</option>
                </select>
                <InputError :message="form.errors.method" class="mt-1" />
            </div>
            <div>
                <label for="expense-reference" class="theme-form-label">{{ t("expenses.reference") }}</label>
                <input id="expense-reference" v-model="form.reference" class="theme-form-input w-full" maxlength="255" />
                <InputError :message="form.errors.reference" class="mt-1" />
            </div>
            <div>
                <label for="expense-attachment" class="theme-form-label">{{ t("expenses.attachment") }}</label>
               <input
                    id="expense-attachment"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="theme-form-input w-full cursor-pointer !py-0 leading-[2.5rem] text-xs text-slate-600 file:mr-3 file:cursor-pointer file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:align-middle file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-300 dark:file:bg-slate-700 dark:file:text-slate-200 dark:hover:file:bg-slate-600"
                    @input="form.attachment = $event.target.files[0]"
                />
                <InputError :message="form.errors.attachment" class="mt-1" />
            </div>

            <!-- Description (full width) -->
            <div class="md:col-span-3">
                <label for="expense-description" class="theme-form-label">{{ t("expenses.description") }}</label>
                <textarea id="expense-description" v-model="form.description" rows="3" class="theme-form-input w-full" />
                <InputError :message="form.errors.description" class="mt-1" />
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
            <Link :href="route('expenses.index')" class="theme-btn-secondary">{{ t("common.cancel") }}</Link>
            <button type="submit" class="theme-btn-primary" :disabled="form.processing">{{ t("expenses.create_button") }}</button>
        </div>
    </form>
</section>
    </AuthenticatedLayout>
</template>