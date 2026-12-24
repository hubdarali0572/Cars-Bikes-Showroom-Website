<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    categories: { type: Object, required: true },
    types: { type: Array, default: () => ["vehicle", "general"] },
    filters: { type: Object, default: () => ({ search: "", type: "" }) },
});

const { t } = useI18n();
const { can } = usePermissions();

/* ── Permissions ── */
const canCreate = computed(() => can("create expense category"));
const canEdit = computed(() => can("edit expense category"));
const canDelete = computed(() => can("delete expense category"));
const showFormPanel = computed(() => canCreate.value || canEdit.value);

/* ── Filters ── */
const filters = ref({ ...props.filters });
let searchTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(searchTimeout);
    const visit = () =>
        router.get(
            route("expense-categories.index"),
            { search: filters.value.search || undefined, type: filters.value.type || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    if (immediate) visit();
    else searchTimeout = setTimeout(visit, 350);
};

const clearSearch = () => {
    filters.value.search = "";
    applyFilters(true);
};

watch(
    () => props.filters,
    (value) => {
        filters.value = { ...value };
    },
    { deep: true },
);

/* ── Form (create + edit in one panel) ── */
const activeCategory = ref(null);
const nameInput = ref(null);
const form = useForm({
    name: "",
    type: "",
});

const isEditing = computed(() => Boolean(activeCategory.value));
const typeLocked = computed(() => (activeCategory.value?.expenses_count ?? 0) > 0);

const resetForm = () => {
    activeCategory.value = null;
    form.reset();
    form.clearErrors();
};

const startCreate = () => {
    resetForm();
    nextTick(() => {
        nameInput.value?.focus();
        nameInput.value?.scrollIntoView({ behavior: "smooth", block: "center" });
    });
};

const startEdit = (category) => {
    activeCategory.value = category;
    form.clearErrors();
    form.name = category.name;
    form.type = category.type;
    nextTick(() => nameInput.value?.focus());
};

const applyQueryAction = () => {
    const params = route().queryParams;
    const action = params.action;
    if (action === "create" && canCreate.value) {
        startCreate();
    } else if (action === "edit" && canEdit.value) {
        const category = (props.categories.data || []).find(
            (item) => String(item.id) === String(params.category),
        );
        if (category) startEdit(category);
    }
    if (action) {
        router.replace(route("expense-categories.index"), {}, { preserveState: true, preserveScroll: true });
    }
};

onMounted(applyQueryAction);

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    };

    if (isEditing.value) {
        form.put(route("expense-categories.update", activeCategory.value.id), options);
        return;
    }
    form.post(route("expense-categories.store"), options);
};

/* ── Delete ── */
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);

const openDeleteModal = (category) => {
    if (category.expenses_count > 0) return;
    deleteTarget.value = category;
    isDeleteModalOpen.value = true;
};

const closeDeleteModal = () => {
    isDeleteModalOpen.value = false;
    setTimeout(() => {
        deleteTarget.value = null;
    }, 300);
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    const target = deleteTarget.value;
    router.delete(route("expense-categories.destroy", target.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (activeCategory.value?.id === target.id) resetForm();
            closeDeleteModal();
        },
        onFinish: () => closeDeleteModal(),
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('expense_categories.title')" />
        <FlashMessage />

        <div class="theme-split-layout category-split-layout">
            <!-- Left Panel: Form -->
            <aside v-if="showFormPanel" class="theme-split-form-panel">
                <section class="theme-form-card">
                    <div class="theme-form-section-header">
                        <h3 class="theme-form-section-title">
                            {{ isEditing ? t("expense_categories.edit_title") : t("expense_categories.create_title") }}
                        </h3>
                        <p class="theme-text-muted text-xs">{{ t("expense_categories.subtitle") }}</p>
                    </div>

                    <form class="theme-form-body space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="expense-category-name" class="theme-form-label">{{ t("expense_categories.name") }}</label>
                            <input
                                id="expense-category-name"
                                ref="nameInput"
                                v-model="form.name"
                                type="text"
                                maxlength="255"
                                class="theme-form-input w-full"
                                required
                            />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </div>
                        <div>
                            <label for="expense-category-type" class="theme-form-label">{{ t("expense_categories.type") }}</label>
                            <select
                                id="expense-category-type"
                                v-model="form.type"
                                class="theme-form-input w-full"
                                :disabled="typeLocked"
                                required
                            >
                                <option value="">{{ t("expense_categories.select_type") }}</option>
                                <option v-for="type in types" :key="type" :value="type">
                                    {{ t(`expense_categories.${type}`) }}
                                </option>
                            </select>
                            <InputError :message="form.errors.type" class="mt-1" />
                        </div>

                        <div class="flex justify-center gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                            <button v-if="isEditing" type="button" class="theme-btn-secondary" @click="resetForm">
                                {{ t("common.cancel") }}
                            </button>
                            <button
                                type="submit"
                                class="theme-btn-primary"
                                :disabled="form.processing || (isEditing ? !canEdit : !canCreate)"
                            >
                                {{ isEditing ? t("expense_categories.update_button") : t("expense_categories.create_button") }}
                            </button>
                        </div>
                    </form>
                </section>
            </aside>

            <!-- Right Panel: List -->
            <section class="theme-split-list-panel" :class="{ 'theme-split-list-panel-full': !showFormPanel }">
                <div class="theme-table-card">
                    <div class="theme-form-section-header flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                        <div class="min-w-0">
                            <h3 class="theme-form-section-title">{{ t("expense_categories.list_title") }}</h3>
                            <p class="theme-text-muted text-xs">{{ t("expense_categories.subtitle") }}</p>
                        </div>

                        <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center xl:w-auto">
                            <div class="relative w-full sm:w-56">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                    </svg>
                                </span>
                                <input
                                    v-model="filters.search"
                                    type="search"
                                    :placeholder="t('expense_categories.search_placeholder')"
                                    :aria-label="t('common.search')"
                                    class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                                    @input="applyFilters(false)"
                                    @keydown.enter.prevent="applyFilters(true)"
                                />
                                <button
                                    v-if="filters.search"
                                    type="button"
                                    class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                                    :title="t('common.cancel')"
                                    @click="clearSearch"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <button
                                v-if="canCreate"
                                type="button"
                                class="theme-btn-primary !h-8 !min-w-0 !rounded-[6px] !px-3 !text-xs shrink-0"
                                @click="startCreate"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                {{ t("expense_categories.create_title") }}
                            </button>
                        </div>
                    </div>

                    <div class="theme-table-wrap">
                        <table class="theme-table">
                            <thead>
                                <tr class="theme-table-header">
                                    <th class="theme-table-header-cell">{{ t("expense_categories.name") }}</th>
                                    <th class="theme-table-header-cell">{{ t("expense_categories.type") }}</th>
                                    <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                        {{ t("common.actions") }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="theme-table-divide">
                                <tr
                                    v-for="category in categories.data"
                                    :key="category.id"
                                    class="theme-table-row group"
                                    :class="{ 'theme-table-row-active': activeCategory?.id === category.id }"
                                >
                                    <td class="theme-table-cell">
                                        <div class="theme-heading line-clamp-1 max-w-[280px] break-words text-sm font-bold tracking-tight">
                                            {{ category.name }}
                                        </div>
                                    </td>
                                    <td class="theme-table-cell">
                                        <span
                                            class="inline-flex items-center rounded-md bg-indigo-50 px-1.5 py-0.5 text-[11px] font-semibold capitalize text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                        >
                                            {{ t(`expense_categories.${category.type}`) }}
                                        </span>
                                    </td>
                                    <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                        <div class="theme-table-actions justify-center">
                                            <button
                                                v-if="canEdit"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-edit"
                                                :class="{ 'is-active': activeCategory?.id === category.id }"
                                                :title="t('common.edit')"
                                                :aria-label="t('common.edit')"
                                                @click="startEdit(category)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>
                                            <button
                                                v-if="canDelete"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete disabled:cursor-not-allowed disabled:opacity-40"
                                                :disabled="category.expenses_count > 0"
                                                :title="category.expenses_count > 0 ? t('expenses.category_in_use') : t('expense_categories.delete')"
                                                :aria-label="t('expense_categories.delete')"
                                                @click="openDeleteModal(category)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="categories.data.length === 0">
                                    <td colspan="4" class="theme-table-empty">{{ t("expense_categories.empty") }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationFooter :paginator="categories" noun="expense_categories" />
                </div>
            </section>
        </div>

        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('expense_categories.delete_title')"
            :message="t('expense_categories.delete_confirm')"
            :confirm-label="t('expense_categories.delete')"
            :cancel-label="t('common.cancel')"
            :badge="deleteTarget?.name"
            :badge-initial="deleteTarget?.name?.slice(0, 1)"
            @close="closeDeleteModal"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>