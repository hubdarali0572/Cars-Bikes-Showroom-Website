<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import BrandForm from "@/Components/Brands/BrandForm.vue";
import BrandViewModal from "@/Components/Brands/BrandViewModal.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    brands: Object,
    editingBrand: {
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

/* â”€â”€ Icon paths (Heroicons outline). Each icon is a list of path "d" values. â”€â”€ */
const icons = {
    tag: [
        "M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z",
        "M6 6h.008v.008H6V6z",
    ],
    check: ["M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"],
    link: [
        "M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244",
    ],
};

/* â”€â”€ Search â”€â”€ */
const searchName = ref(props.filters?.name ?? "");
let searchTimeout = null;

const applyFilter = (immediate = false) => {
    clearTimeout(searchTimeout);
    const run = () => {
        router.get(
            route("brands.index"),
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

/* â”€â”€ Permissions â”€â”€ */
const canCreate = computed(() => can("create brand"));
const canEdit = computed(() => can("edit brand"));
const canDelete = computed(() => can("delete brand"));
const showActions = computed(() => true);
const showFormPanel = computed(() => canCreate.value || canEdit.value);

/* â”€â”€ State â”€â”€ */
const activeBrand = ref(props.editingBrand);
const brokenImages = ref({});
const isDeleteModalOpen = ref(false);
const deleteTarget = ref(null);
const isViewModalOpen = ref(false);
const viewTarget = ref(null);

watch(
    () => props.editingBrand,
    (brand) => {
        activeBrand.value = brand;
    },
);

const markImageBroken = (brandId) => {
    brokenImages.value[brandId] = true;
};

const showBrandImage = (brand) =>
    brand.image && !brokenImages.value[brand.id];

const isInactive = (brand) => brand.status_checking === "inactive";

const startEdit = (brand) => {
    activeBrand.value = {
        id: brand.id,
        name: brand.source_name ?? brand.name,
        slug: brand.slug,
        type: brand.type,
        description: brand.description ?? "",
        display_order: brand.display_order ?? 0,
        image: brand.image,
        status_checking: brand.status_checking,
    };
};

const cancelEdit = () => {
    activeBrand.value = null;
};

const openViewModal = (brand) => {
    viewTarget.value = brand;
    isViewModalOpen.value = true;
};

const closeViewModal = () => {
    isViewModalOpen.value = false;
    setTimeout(() => {
        viewTarget.value = null;
    }, 300);
};

const openDeleteModal = (brand) => {
    deleteTarget.value = brand;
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
        router.delete(route("brands.destroy", deleteTarget.value.id), {
            onSuccess: () => {
                if (activeBrand.value?.id === deleteTarget.value?.id) {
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
        <Head :title="t('brands.title')" />

        <FlashMessage />

        <div class="theme-split-layout category-split-layout">
            <!-- Left Panel: Form -->
            <aside v-if="showFormPanel" class="theme-split-form-panel">
                <BrandForm :brand="activeBrand" @cancel="cancelEdit" />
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
                                {{ t("brands.list_title") }}
                            </h3>
                            <p class="theme-text-muted text-xs">
                                {{ t("brands.subtitle") }}
                            </p>
                        </div>

                        <!-- Search field (tag icon = brand) -->
                        <div class="w-full sm:w-60 sm:shrink-0">
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path v-for="(d, i) in icons.tag" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                </span>
                                <input
                                    v-model="searchName"
                                    type="text"
                                    :placeholder="t('common.search') + '...'"
                                    :aria-label="t('common.search')"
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
                                    <!-- Brand -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.tag" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("brands.info") }}
                                        </span>
                                    </th>
                                    <!-- Status -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.check" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("brands.status") }}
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
                                    v-for="brand in brands.data"
                                    :key="brand.id"
                                    class="theme-table-row group"
                                    :class="{
                                        'theme-table-row-active':
                                            activeBrand?.id === brand.id,
                                    }"
                                >
                                    <!-- Brand: Image + Name + Slug -->
                                    <td class="theme-table-cell">
                                        <div class="flex items-center gap-3">
                                            <button
                                                type="button"
                                                class="flex h-14 w-14 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-md ring-slate-200 shadow-sm transition hover:ring-2 hover:ring-sky-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:bg-slate-700 dark:ring-slate-600 dark:hover:ring-sky-500"
                                                :title="t('brands.view')"
                                                :aria-label="t('brands.view')"
                                                @click="openViewModal(brand)"
                                            >
                                                <img
                                                    v-if="showBrandImage(brand)"
                                                    :src="brand.image"
                                                    :alt="brand.name"
                                                    class="h-full w-full object-contain"
                                                    loading="lazy"
                                                    decoding="async"
                                                    @error="markImageBroken(brand.id)"
                                                />
                                                <svg
                                                    v-else
                                                    class="h-6 w-6 text-slate-400"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                    stroke-width="1.5"
                                                >
                                                    <path v-for="(d, i) in icons.tag" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                </svg>
                                            </button>

                                            <div class="flex min-w-0 max-w-[280px] flex-col gap-0.5">
                                                <div
                                                    class="theme-heading index-record-title line-clamp-1 cursor-pointer break-words text-sm font-bold tracking-tight transition hover:text-indigo-600 dark:hover:text-blue-300"
                                                    @click="openViewModal(brand)"
                                                >
                                                    {{ brand.name }}
                                                </div>
                                                <div
                                                    v-if="brand.slug || brand.type"
                                                    class="flex min-w-0 flex-wrap items-center gap-1.5"
                                                >
                                                    <span
                                                        v-if="brand.display_slug || brand.slug"
                                                        class="inline-flex min-w-0 items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400"
                                                        :title="brand.display_slug || brand.slug"
                                                    >
                                                        <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path v-for="(d, i) in icons.link" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                        </svg>
                                                        <span class="truncate font-mono">{{ brand.display_slug || brand.slug }}</span>
                                                    </span>
                                                    <span
                                                        v-if="brand.display_type || brand.type"
                                                        class="inline-flex items-center rounded-md bg-indigo-50 px-1.5 py-0.5 text-[11px] font-semibold capitalize text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                                    >
                                                        {{ brand.display_type || brand.type }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Status -->
                                    <td class="theme-table-cell">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                isInactive(brand)
                                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            "
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="isInactive(brand) ? 'bg-rose-500' : 'bg-emerald-500'"
                                            ></span>
                                            {{ isInactive(brand) ? t("brands.inactive") : t("brands.active") }}
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td
                                        v-if="showActions"
                                        class="theme-table-cell theme-table-sticky-actions-cell text-center"
                                    >
                                        <div class="theme-table-actions justify-center">
                                            <!-- View Modal Button -->
                                            <button
                                                type="button"
                                                class="theme-table-action-btn hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40"
                                                :title="t('brands.view')"
                                                :aria-label="t('brands.view')"
                                                @click="openViewModal(brand)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </button>

                                            <!-- Edit Button -->
                                            <button
                                                v-if="canEdit"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-edit"
                                                :class="{ 'is-active': activeBrand?.id === brand.id }"
                                                :title="t('brands.edit')"
                                                :aria-label="t('brands.edit')"
                                                @click="startEdit(brand)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>

                                            <!-- Delete Button -->
                                            <button
                                                v-if="canDelete"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete"
                                                :title="t('brands.delete')"
                                                :aria-label="t('brands.delete')"
                                                @click="openDeleteModal(brand)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="brands.data.length === 0">
                                    <td colspan="3" class="theme-table-empty">
                                        {{ t("brands.empty") }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationFooter :paginator="brands" noun="brands" />
                </div>
            </section>
        </div>

        <!-- Detail / Modal View -->
        <BrandViewModal
            :show="isViewModalOpen"
            :brand="viewTarget"
            @close="closeViewModal"
            @edit="startEdit"
        />

        <!-- Delete Confirmation Modal -->
        <ConfirmModal
            :show="isDeleteModalOpen"
            :title="t('brands.delete_title')"
            :message="t('brands.delete_message')"
            :confirm-label="t('brands.delete_confirm')"
            :cancel-label="t('brands.delete_cancel')"
            :badge="deleteTarget?.name"
            :badge-initial="deleteTarget?.name?.slice(0, 1)"
            @close="closeDeleteModal"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
