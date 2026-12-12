<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import VehicleModelForm from "@/Components/VechicleModels/VechicleModelForm.vue";
import VehicleModelViewModal from "@/Components/VechicleModels/VechicleModelViewModal.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    vehicleModels: Object,
    brands: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    editingModel: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ name: "" }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    car: [
        "M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12",
    ],
    tag: [
        "M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z",
        "M6 6h.008v.008H6V6z",
    ],
    grid: [
        "M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z",
    ],
    check: ["M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"],
};

/* ── Search ── */
const searchName = ref(props.filters?.name ?? "");
let searchTimeout = null;

const applyFilter = (immediate = false) => {
    clearTimeout(searchTimeout);
    const run = () => {
        router.get(
            route("vehicle_models.index"),
            {
                name: searchName.value || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    if (immediate) {
        run();
    } else {
        searchTimeout = setTimeout(run, 350);
    }
};

const clearSearch = () => {
    searchName.value = "";
    applyFilter(true);
};

watch(
    () => props.filters?.name,
    (val) => {
        searchName.value = val ?? "";
    },
);

/* ── Permissions ── */
const canCreate = computed(() => can("create vehicle model"));
const canEdit = computed(() => can("edit vehicle model"));
const canDelete = computed(() => can("delete vehicle model"));
const showActions = computed(() => true);
const showFormPanel = computed(() => canCreate.value || canEdit.value);

/* ── State ── */
const activeModel = ref(props.editingModel);
const brokenImages = ref({});
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

watch(
    () => props.editingModel,
    (m) => {
        activeModel.value = m;
    },
);

const markImageBroken = (id) => {
    brokenImages.value[id] = true;
};

const showModelImage = (m) => m.image && !brokenImages.value[m.id];

const isInactive = (m) => m.status_checking === "inactive";

const startEdit = (m) => {
    activeModel.value = {
        id: m.id,
        brand_id: m.brand_id,
        category_id: m.category_id,
        name: m.source_name ?? m.name,
        description: m.description ?? "",
        image: m.image,
        status_checking: m.status_checking,
    };
};

const cancelEdit = () => {
    activeModel.value = null;
};

const openViewModal = (m) => {
    viewTarget.value = m;
    isViewModalOpen.value = true;
};

const closeViewModal = () => {
    isViewModalOpen.value = false;
    setTimeout(() => {
        viewTarget.value = null;
    }, 300);
};

const openDeleteModal = (m) => {
    deleteTarget.value = m;
    isDeleteModalOpen.value = true;
};

const closeDeleteModal = () => {
    isDeleteModalOpen.value = false;
    setTimeout(() => {
        deleteTarget.value = null;
    }, 300);
};

const confirmDelete = () => {
    if (deleteTarget.value) {
        router.delete(route("vehicle_models.destroy", deleteTarget.value.id), {
            onSuccess: () => {
                if (activeModel.value?.id === deleteTarget.value?.id) {
                    cancelEdit();
                }
                closeDeleteModal();
            },
            onFinish: () => closeDeleteModal(),
        });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('vehicle_models.title')" />

        <FlashMessage />

        <div class="theme-split-layout category-split-layout">
            <!-- Left Panel: Form -->
            <aside v-if="showFormPanel" class="theme-split-form-panel">
                <VehicleModelForm
                    :vehicle-model="activeModel"
                    :brands="brands"
                    :categories="categories"
                    @cancel="cancelEdit"
                />
            </aside>

            <!-- Right Panel: List Table -->
            <section
                class="theme-split-list-panel"
                :class="{ 'theme-split-list-panel-full': !showFormPanel }"
            >
                <div class="theme-table-card">
                    <div class="theme-form-section-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="theme-form-section-title">
                                {{ t("vehicle_models.list_title") }}
                            </h3>
                            <p class="theme-text-muted text-xs">
                                {{ t("vehicle_models.subtitle") }}
                            </p>
                        </div>
                        <div class="w-full sm:w-60 sm:shrink-0">
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                    </svg>
                                </span>
                                <input
                                    v-model="searchName"
                                    type="text"
                                    :placeholder="t('common.search') + '...'"
                                    class="theme-form-input !h-8 w-full pl-8 pr-7 text-xs rounded border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800"
                                    @input="applyFilter(false)"
                                    @keydown.enter.prevent="applyFilter(true)"
                                />
                                <button
                                    v-if="searchName"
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
                                    <!-- Model -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.car" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("vehicle_models.info") }}
                                        </span>
                                    </th>
                                    <!-- Brand -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.tag" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("vehicle_models.brand") }}
                                        </span>
                                    </th>
                                    <!-- Category -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.grid" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("vehicle_models.category") }}
                                        </span>
                                    </th>
                                    <!-- Status -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.check" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("vehicle_models.status") }}
                                        </span>
                                    </th>
                                    <th
                                        v-if="showActions"
                                        class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center"
                                    >
                                        {{ t("common.actions") }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="theme-table-divide">
                                <tr
                                    v-for="m in vehicleModels.data"
                                    :key="m.id"
                                    class="theme-table-row group"
                                    :class="{
                                        'theme-table-row-active':
                                            activeModel?.id === m.id,
                                    }"
                                >
                                    <!-- Model: Image + Name -->
                                    <td class="theme-table-cell">
                                        <div class="flex items-center gap-3">
                                            <button
                                                type="button"
                                                class="flex h-14 w-14 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full bg-white p-1.5 ring-1 ring-slate-200 shadow-sm transition hover:ring-2 hover:ring-sky-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-slate-700 dark:ring-slate-600 dark:hover:ring-sky-500"
                                                :title="t('vehicle_models.view')"
                                                :aria-label="t('vehicle_models.view')"
                                                @click="openViewModal(m)"
                                            >
                                                <img
                                                    v-if="showModelImage(m)"
                                                    :src="m.image"
                                                    :alt="m.name"
                                                    class="h-full w-full object-contain"
                                                    loading="lazy"
                                                    decoding="async"
                                                    @error="markImageBroken(m.id)"
                                                />
                                                <svg
                                                    v-else
                                                    class="h-6 w-6 text-slate-400"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                    stroke-width="1.5"
                                                >
                                                    <path v-for="(d, i) in icons.car" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                </svg>
                                            </button>
                                            <div class="min-w-0 max-w-[280px]">
                                                <div
                                                    class="theme-heading index-record-title line-clamp-2 break-words cursor-pointer text-sm font-bold leading-snug tracking-tight transition hover:text-indigo-600 dark:hover:text-blue-300"
                                                    @click="openViewModal(m)"
                                                >
                                                    {{ m.name }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Brand -->
                                    <td class="theme-table-cell">
                                        <span
                                            v-if="m.brand_name"
                                            class="inline-flex max-w-[180px] items-center gap-1.5 rounded-md bg-sky-50 px-2 py-1 text-xs font-semibold text-sky-700 dark:bg-sky-950/50 dark:text-sky-300"
                                            :title="m.brand_name"
                                        >
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.tag" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            <span class="truncate">{{ m.brand_name }}</span>
                                        </span>
                                        <span v-else class="theme-text-muted text-xs">—</span>
                                    </td>

                                    <!-- Category -->
                                    <td class="theme-table-cell">
                                        <span
                                            v-if="m.category_name"
                                            class="inline-flex max-w-[180px] items-center gap-1.5 rounded-md bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                            :title="m.category_name"
                                        >
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.grid" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            <span class="truncate">{{ m.category_name }}</span>
                                        </span>
                                        <span v-else class="theme-text-muted text-xs">—</span>
                                    </td>

                                    <!-- Status -->
                                    <td class="theme-table-cell">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                isInactive(m)
                                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            "
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="isInactive(m) ? 'bg-rose-500' : 'bg-emerald-500'"
                                            ></span>
                                            {{ isInactive(m) ? t("vehicle_models.inactive") : t("vehicle_models.active") }}
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td
                                        v-if="showActions"
                                        class="theme-table-cell theme-table-sticky-actions-cell text-center"
                                    >
                                        <div class="theme-table-actions justify-center">
                                            <button
                                                type="button"
                                                class="theme-table-action-btn hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40"
                                                :title="t('vehicle_models.view')"
                                                :aria-label="t('vehicle_models.view')"
                                                @click="openViewModal(m)"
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
                                                :class="{ 'is-active': activeModel?.id === m.id }"
                                                :title="t('vehicle_models.edit')"
                                                :aria-label="t('vehicle_models.edit')"
                                                @click="startEdit(m)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>

                                            <button
                                                v-if="canDelete"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete"
                                                :title="t('vehicle_models.delete')"
                                                :aria-label="t('vehicle_models.delete')"
                                                @click="openDeleteModal(m)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="vehicleModels.data.length === 0">
                                    <td colspan="5" class="theme-table-empty">
                                        {{ t("vehicle_models.empty") }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationFooter :paginator="vehicleModels" noun="models" />
                </div>
            </section>
        </div>

        <!-- Detail / Modal View -->
        <VehicleModelViewModal
            :show="isViewModalOpen"
            :vehicle-model="viewTarget"
            @close="closeViewModal"
            @edit="startEdit"
        />

        <!-- Delete Confirmation Modal -->
        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('vehicle_models.delete_title')"
            :message="t('vehicle_models.delete_message')"
            :confirm-label="t('vehicle_models.delete_confirm')"
            :cancel-label="t('vehicle_models.delete_cancel')"
            :badge="deleteTarget?.name"
            :badge-initial="deleteTarget?.name?.slice(0, 1)"
            @close="closeDeleteModal"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>