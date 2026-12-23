<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    jobs: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: "", status: "" }) },
    users: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const { can } = usePermissions();
const { t } = useI18n();

const canCreate = computed(() => can("create service"));
const canEdit = computed(() => can("edit service"));
const canDelete = computed(() => can("delete service"));
const showFormPanel = computed(() => canCreate.value || canEdit.value);

const today = () => new Date().toISOString().slice(0, 10);

const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", {
        style: "currency",
        currency: "PKR",
        maximumFractionDigits: 2,
    }).format(Number(value ?? 0));

const formatLabel = (value) =>
    String(value ?? "-")
        .replace(/_/g, " ")
        .replace(/\b\w/g, (c) => c.toUpperCase());

const statusClass = (status) => {
    if (status === "completed") {
        return "bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300";
    }
    if (status === "in_progress") {
        return "bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300";
    }
    if (status === "cancelled") {
        return "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";
    }
    return "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300";
};

const statusDotClass = (status) => {
    if (status === "completed") return "bg-emerald-500";
    if (status === "in_progress") return "bg-sky-500";
    if (status === "cancelled") return "bg-rose-500";
    return "bg-amber-500";
};

/* ── Search / filters ── */
const search = ref(props.filters?.search ?? "");
const statusFilter = ref(props.filters?.status ?? "");
let searchTimeout = null;

const applyFilter = (immediate = false) => {
    clearTimeout(searchTimeout);
    const run = () => {
        router.get(
            route("workshop-jobs.index"),
            {
                search: search.value || undefined,
                status: statusFilter.value || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    if (immediate) run();
    else searchTimeout = setTimeout(run, 350);
};

const clearSearch = () => {
    search.value = "";
    applyFilter(true);
};

watch(
    () => props.filters,
    (value) => {
        search.value = value?.search ?? "";
        statusFilter.value = value?.status ?? "";
    },
    { deep: true },
);

/* ── Create / edit form ── */
const form = useForm({
    job_date: today(),
    customer_name: "",
    customer_phone: "",
    customer_address: "",
    vehicle_name: "",
    registration_number: "",
    description: "",
    assigned_user_id: "",
    status: "pending",
    estimated_cost: "0.00",
});

const activeJob = ref(null);
const isEditing = computed(() => !!activeJob.value);

const resetForm = () => {
    activeJob.value = null;
    form.clearErrors();
    form.reset();
    form.job_date = today();
    form.status = "pending";
    form.estimated_cost = "0.00";
};

const startEdit = (job) => {
    activeJob.value = job;
    form.clearErrors();
    form.job_date = job.job_date ?? today();
    form.customer_name = job.customer_name ?? "";
    form.customer_phone = job.customer_phone ?? "";
    form.customer_address = job.customer_address ?? "";
    form.vehicle_name = job.vehicle_name ?? "";
    form.registration_number = job.registration_number ?? "";
    form.description = job.description ?? "";
    form.assigned_user_id = job.assigned_user_id ?? "";
    form.status = job.status ?? "pending";
    form.estimated_cost = job.estimated_cost ?? "0.00";
};

const submit = () => {
    if (isEditing.value) {
        form.put(route("workshop-jobs.update", activeJob.value.id), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
        return;
    }

    form.post(route("workshop-jobs.store"), {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    });
};

/* ── View modal ── */
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

const openViewModal = (job) => {
    viewTarget.value = job;
    isViewModalOpen.value = true;
};

const closeViewModal = () => {
    isViewModalOpen.value = false;
    setTimeout(() => {
        viewTarget.value = null;
    }, 300);
};

/* ── Delete ── */
const jobToDelete = ref(null);
const isConfirmingDeletion = ref(false);

const confirmDelete = (job) => {
    jobToDelete.value = job;
    isConfirmingDeletion.value = true;
};

const closeDeleteModal = () => {
    isConfirmingDeletion.value = false;
    setTimeout(() => {
        jobToDelete.value = null;
    }, 300);
};

const deleteJob = () => {
    if (!jobToDelete.value) return;
    router.delete(route("workshop-jobs.destroy", jobToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (activeJob.value?.id === jobToDelete.value?.id) resetForm();
            if (viewTarget.value?.id === jobToDelete.value?.id) closeViewModal();
            closeDeleteModal();
        },
    });
};

const handleKeydown = (event) => {
    if (event.key === "Escape" && isViewModalOpen.value) closeViewModal();
};

watch(
    () => isViewModalOpen.value,
    (isOpen) => {
        document.body.style.overflow = isOpen ? "hidden" : "";
    },
);

onMounted(() => document.addEventListener("keydown", handleKeydown));
onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
    clearTimeout(searchTimeout);
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Workshop Job Cards" />
        <FlashMessage />
        <PageHeader
            title="Workshop Job Management"
            subtitle="Manage workshop job cards, customers, vehicles, assigned users, and status."
        />

        <div class="theme-split-layout category-split-layout">
            <!-- Left Panel: Form -->
            <aside v-if="showFormPanel" class="theme-split-form-panel">
                <section class="theme-form-card theme-split-form-card">
                    <div class="theme-form-section-header">
                        <h3 class="theme-form-section-title">
                            {{ isEditing ? "Edit Job Card" : "New Job Card" }}
                        </h3>
                        <p class="theme-text-muted text-xs">
                            {{ isEditing ? "Update this workshop job card." : "Create a standalone workshop job card." }}
                        </p>
                    </div>

                    <form class="theme-form-body space-y-3" @submit.prevent="submit">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="flex flex-col">
                                <label for="job_number_display" class="theme-form-label">Job Number</label>
                                <input
                                    id="job_number_display"
                                    type="text"
                                    :value="isEditing ? activeJob?.job_number : 'Auto generated'"
                                    class="theme-form-input w-full bg-slate-50 dark:bg-slate-900/40"
                                    disabled
                                />
                            </div>
                            <div class="flex flex-col">
                                <label for="job_date" class="theme-form-label">
                                    Job Date <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="job_date"
                                    v-model="form.job_date"
                                    type="date"
                                    class="theme-form-input w-full"
                                    required
                                />
                                <InputError :message="form.errors.job_date" class="mt-1" />
                            </div>
                        </div>

                        <div class="pt-2 dark:border-slate-700">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Customer Information</p>
                            <div class="space-y-3">
                                <div class="flex flex-col">
                                    <label for="customer_name" class="theme-form-label">
                                        Customer Name <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="customer_name"
                                        v-model="form.customer_name"
                                        type="text"
                                        maxlength="255"
                                        class="theme-form-input w-full"
                                        required
                                    />
                                    <InputError :message="form.errors.customer_name" class="mt-1" />
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="flex flex-col">
                                        <label for="customer_phone" class="theme-form-label">Phone</label>
                                        <input
                                            id="customer_phone"
                                            v-model="form.customer_phone"
                                            type="text"
                                            maxlength="30"
                                            class="theme-form-input w-full"
                                        />
                                        <InputError :message="form.errors.customer_phone" class="mt-1" />
                                    </div>
                                    <div class="flex flex-col">
                                        <label for="customer_address" class="theme-form-label">Address</label>
                                        <input
                                            id="customer_address"
                                            v-model="form.customer_address"
                                            type="text"
                                            maxlength="5000"
                                            class="theme-form-input w-full"
                                        />
                                        <InputError :message="form.errors.customer_address" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 dark:border-slate-700">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Vehicle Information</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="flex flex-col">
                                    <label for="vehicle_name" class="theme-form-label">
                                        Vehicle Name <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="vehicle_name"
                                        v-model="form.vehicle_name"
                                        type="text"
                                        maxlength="255"
                                        placeholder="e.g. Toyota Corolla 2020"
                                        class="theme-form-input w-full"
                                        required
                                    />
                                    <InputError :message="form.errors.vehicle_name" class="mt-1" />
                                </div>
                                <div class="flex flex-col">
                                    <label for="registration_number" class="theme-form-label">Registration Number</label>
                                    <input
                                        id="registration_number"
                                        v-model="form.registration_number"
                                        type="text"
                                        maxlength="255"
                                        class="theme-form-input w-full"
                                    />
                                    <InputError :message="form.errors.registration_number" class="mt-1" />
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 dark:border-slate-700">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500">Job Information</p>
                            <div class="space-y-3">
                                 <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="flex flex-col">
                                        <label for="assigned_user_id" class="theme-form-label">Assigned User / Mechanic</label>
                                        <select
                                            id="assigned_user_id"
                                            v-model="form.assigned_user_id"
                                            class="theme-form-input w-full"
                                        >
                                            <option value="">Unassigned</option>
                                            <option v-for="user in users" :key="user.id" :value="user.id">
                                                {{ user.name }}
                                            </option>
                                        </select>
                                        <InputError :message="form.errors.assigned_user_id" class="mt-1" />
                                    </div>
                                    <div class="flex flex-col">
                                        <label for="status" class="theme-form-label">
                                            Status <span class="text-red-500">*</span>
                                        </label>
                                        <select id="status" v-model="form.status" class="theme-form-input w-full" required>
                                            <option v-for="s in statuses" :key="s" :value="s">
                                                {{ formatLabel(s) }}
                                            </option>
                                        </select>
                                        <InputError :message="form.errors.status" class="mt-1" />
                                    </div>
                                </div>

                                <div class="flex flex-col">
                                    <label for="estimated_cost" class="theme-form-label">Estimated Cost</label>
                                    <input
                                        id="estimated_cost"
                                        v-model="form.estimated_cost"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                        class="theme-form-input w-full"
                                    />
                                    <InputError :message="form.errors.estimated_cost" class="mt-1" />
                                </div>
                            
                                <div class="flex flex-col">
                                    <label for="description" class="theme-form-label">Description</label>
                                    <textarea
                                        id="description"
                                        v-model="form.description"
                                        rows="3"
                                        class="theme-form-input w-full"
                                        placeholder="Work to be performed..."
                                    ></textarea>
                                    <InputError :message="form.errors.description" class="mt-1" />
                                </div>

                               
                        </div>
                        </div>

                        <div class="flex justify-center gap-2 pt-2 dark:border-slate-700">
                            <button
                                v-if="isEditing"
                                type="button"
                                class="theme-btn-secondary"
                                @click="resetForm"
                            >
                                {{ t("common.cancel") }}
                            </button>
                            <button
                                type="submit"
                                class="theme-btn-primary"
                                :disabled="form.processing || (isEditing ? !canEdit : !canCreate)"
                            >
                                {{ isEditing ? t("common.update") : "Create Job Card" }}
                            </button>
                        </div>
                    </form>
                </section>
            </aside>

            <!-- Right Panel: List Table -->
            <section
                class="theme-split-list-panel"
                :class="{ 'theme-split-list-panel-full': !showFormPanel }"
            >
                <div class="theme-table-card">
                    <div class="theme-form-section-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="theme-form-section-title">Job Card List</h3>
                            <p class="theme-text-muted text-xs">
                                View, edit, and manage workshop job cards.
                            </p>
                        </div>

                        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                            <select
                                v-model="statusFilter"
                                class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-36"
                                aria-label="Filter by status"
                                @change="applyFilter(true)"
                            >
                                <option value="">All Statuses</option>
                                <option v-for="s in statuses" :key="s" :value="s">{{ formatLabel(s) }}</option>
                            </select>
                            <div class="relative w-full sm:w-56">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                    </svg>
                                </span>
                                <input
                                    v-model="search"
                                    type="search"
                                    :placeholder="t('common.search') + '...'"
                                    :aria-label="t('common.search')"
                                    class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                                    @input="applyFilter(false)"
                                    @keydown.enter.prevent="applyFilter(true)"
                                />
                                <button
                                    v-if="search"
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
                        </div>
                    </div>

                    <div class="theme-table-wrap">
                        <table class="theme-table">
                            <thead>
                                <tr class="theme-table-header">
                                    <th class="theme-table-header-cell">Job</th>
                                    <th class="theme-table-header-cell">Customer</th>
                                    <th class="theme-table-header-cell">Vehicle</th>
                                    <th class="theme-table-header-cell">Assigned</th>
                                    <th class="theme-table-header-cell text-end">Est. Cost</th>
                                    <th class="theme-table-header-cell">{{ t("common.status") }}</th>
                                    <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                        {{ t("common.actions") }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="theme-table-divide">
                                <tr
                                    v-for="job in jobs.data"
                                    :key="job.id"
                                    class="theme-table-row group"
                                    :class="{ 'theme-table-row-active': activeJob?.id === job.id || viewTarget?.id === job.id }"
                                >
                                    <td class="theme-table-cell">
                                        <div class="flex min-w-0 max-w-[220px] flex-col gap-0.5">
                                            <div
                                                class="theme-heading index-record-title line-clamp-1 cursor-pointer break-words text-sm font-bold tracking-tight transition hover:text-indigo-600 dark:hover:text-blue-300"
                                                @click="openViewModal(job)"
                                            >
                                                {{ job.job_number }}
                                            </div>
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ job.job_date_display || job.job_date || "-" }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="theme-table-cell">
                                        <div class="flex min-w-0 flex-col gap-0.5 text-xs">
                                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ job.customer_name }}</span>
                                            <span class="text-slate-500 dark:text-slate-400">{{ job.customer_phone || "-" }}</span>
                                        </div>
                                    </td>
                                    <td class="theme-table-cell">
                                        <div class="flex min-w-0 flex-col gap-0.5 text-xs">
                                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ job.vehicle_name }}</span>
                                            <span class="text-slate-500 dark:text-slate-400">{{ job.registration_number || "-" }}</span>
                                        </div>
                                    </td>
                                    <td class="theme-table-cell text-xs">
                                        {{ job.assigned_user || "-" }}
                                    </td>
                                    <td class="theme-table-cell text-end font-semibold tabular-nums">
                                        {{ formatMoney(job.estimated_cost) }}
                                    </td>
                                    <td class="theme-table-cell">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="statusClass(job.status)"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(job.status)"></span>
                                            {{ formatLabel(job.status) }}
                                        </span>
                                    </td>
                                    <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                        <div class="theme-table-actions justify-center">
                                            <button
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-view"
                                                :title="t('common.view')"
                                                :aria-label="t('common.view')"
                                                @click="openViewModal(job)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </button>
                                            <button
                                                v-if="canEdit"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-edit"
                                                :title="t('common.edit')"
                                                :aria-label="t('common.edit')"
                                                @click="startEdit(job)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>
                                            <button
                                                v-if="canDelete"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete"
                                                :title="t('common.delete')"
                                                :aria-label="t('common.delete')"
                                                @click="confirmDelete(job)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!jobs.data.length">
                                    <td colspan="7" class="theme-table-empty">No job cards found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationFooter :paginator="jobs" />
                </div>
            </section>
        </div>

        <!-- Detail Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-if="isViewModalOpen" class="theme-modal-overlay">
                    <div class="theme-modal-backdrop" @click="closeViewModal"></div>
                    <div
                        v-if="viewTarget"
                        class="theme-modal-panel !w-full max-w-xl max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Job Card Details"
                    >
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">Job Card Details</h3>
                            <button type="button" class="theme-modal-close" :aria-label="t('common.close')" @click="closeViewModal">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="space-y-4 overflow-y-auto p-4 max-h-[calc(90vh-8rem)]">
                            <div class="flex flex-col items-center text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                    :class="statusClass(viewTarget.status)"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(viewTarget.status)"></span>
                                    {{ formatLabel(viewTarget.status) }}
                                </span>
                                <h4 class="theme-heading mt-2 text-lg font-bold tracking-tight">{{ viewTarget.job_number }}</h4>
                                <p class="text-xs text-slate-500">{{ viewTarget.job_date_display || viewTarget.job_date }}</p>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Customer Name</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.customer_name }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Customer Phone</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.customer_phone || "-" }}</p>
                                </div>
                                <div class="sm:col-span-2 rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Customer Address</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.customer_address || "-" }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Vehicle</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.vehicle_name }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Registration Number</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.registration_number || "-" }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Assigned User</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.assigned_user || "Unassigned" }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Estimated Cost</p>
                                    <p class="text-sm font-semibold tabular-nums">{{ formatMoney(viewTarget.estimated_cost) }}</p>
                                </div>
                                <div v-if="viewTarget.description" class="sm:col-span-2 rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Description</p>
                                    <p class="whitespace-pre-line text-sm">{{ viewTarget.description }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Created By</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.created_by || "-" }}</p>
                                </div>
                                <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                    <p class="text-[11px] uppercase tracking-wide text-slate-500">Created At</p>
                                    <p class="text-sm font-semibold">{{ viewTarget.created_at_display || viewTarget.created_at || "-" }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <ConfirmModal
            :show="isConfirmingDeletion"
            title="Delete Job Card"
            :message="`Are you sure you want to delete '${jobToDelete?.job_number ?? ''}'?`"
            confirm-label="Delete"
            @close="closeDeleteModal"
            @confirm="deleteJob"
        />
    </AuthenticatedLayout>
</template>
