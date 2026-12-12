<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import RoleForm from "@/Components/Roles/RoleForm.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    roles: Object,
    filters: {
        type: Object,
        default: () => ({ name: "" }),
    },
    permissionGroups: {
        type: Object,
        default: () => ({}),
    },
    editingRole: {
        type: Object,
        default: null,
    },
});

const { can } = usePermissions();
const { t } = useI18n();

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    shield: [
        "M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z",
    ],
    key: [
        "M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z",
    ],
};

/* ── Permissions ── */
const canCreate = computed(() => can("create role"));
const canEdit = computed(() => can("edit role"));
const canDelete = computed(() => can("delete role"));
const showActions = computed(() => canEdit.value || canDelete.value);
const showFormPanel = computed(() => canCreate.value || canEdit.value);

/* ── Search ── */
const searchName = ref(props.filters?.name ?? "");
let searchTimeout = null;

const applyFilter = (immediate = false) => {
    clearTimeout(searchTimeout);

    const run = () => {
        router.get(
            route("roles.index"),
            { name: searchName.value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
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
    (name) => {
        searchName.value = name ?? "";
    },
);

/* ── State ── */
const activeRole = ref(props.editingRole);
const isModalOpen = ref(false);
const deleteTarget = ref(null);

watch(
    () => props.editingRole,
    (role) => {
        activeRole.value = role;
    },
);

const permissionCount = (role) => role.permission_ids?.length ?? null;

const startEdit = (role) => {
    activeRole.value = {
        id: role.id,
        name: role.name,
        permission_ids: [...(role.permission_ids ?? [])],
    };
};

const cancelEdit = () => {
    activeRole.value = null;
};

const openDeleteModal = (role) => {
    deleteTarget.value = role;
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    setTimeout(() => {
        deleteTarget.value = null;
    }, 300);
};

const confirmDelete = () => {
    if (deleteTarget.value) {
        router.delete(route("roles.destroy", deleteTarget.value.id), {
            onSuccess: () => {
                if (activeRole.value?.id === deleteTarget.value?.id) {
                    cancelEdit();
                }
                closeModal();
            },
            onFinish: () => closeModal(),
        });
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('roles.title')" />

        <FlashMessage />

        <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-12">
            <aside v-if="showFormPanel" class="w-full xl:col-span-8">
                <RoleForm
                    :permission-groups="permissionGroups"
                    :role="activeRole"
                    @cancel="cancelEdit"
                />
            </aside>

            <section class="w-full xl:col-span-4">
                <div class="theme-table-card">
                    <div class="theme-form-section-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h3 class="theme-form-section-title">
                            {{ t("roles.list_title") }}
                        </h3>

                        <!-- Search field (shield icon = role) -->
                        <div class="w-full sm:w-56 sm:shrink-0">
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path v-for="(d, i) in icons.shield" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                </span>
                                <input
                                    v-model="searchName"
                                    type="text"
                                    :placeholder="t('roles.search_placeholder')"
                                    :aria-label="t('roles.search_placeholder')"
                                    class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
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
                                    <!-- Role -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.shield" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("roles.name") }}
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
                                    v-for="role in roles.data"
                                    :key="role.id"
                                    class="theme-table-row group"
                                    :class="{
                                        'theme-table-row-active':
                                            activeRole?.id === role.id,
                                    }"
                                >
                                    <!-- Role: icon tile + name + permission count -->
                                    <td class="theme-table-cell">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100 dark:bg-indigo-950/50 dark:text-indigo-300 dark:ring-indigo-900"
                                            >
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                    <path v-for="(d, i) in icons.shield" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                </svg>
                                            </span>
                                            <div class="flex min-w-0 flex-col gap-0.5">
                                                <span class="theme-heading truncate text-sm font-bold capitalize tracking-tight">
                                                    {{ role.display_name || role.name }}
                                                </span>
                                                <span
                                                    v-if="permissionCount(role) !== null"
                                                    class="inline-flex w-fit items-center gap-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300"
                                                >
                                                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                        <path v-for="(d, i) in icons.key" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                    </svg>
                                                    {{ permissionCount(role) }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Actions -->
                                    <td
                                        v-if="showActions"
                                        class="theme-table-cell theme-table-sticky-actions-cell text-center"
                                    >
                                        <div class="theme-table-actions justify-center">
                                            <button
                                                v-if="canEdit"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-edit"
                                                :class="{ 'is-active': activeRole?.id === role.id }"
                                                :title="t('roles.edit')"
                                                :aria-label="t('roles.edit')"
                                                @click="startEdit(role)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>
                                            <button
                                                v-if="canDelete"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete !border-rose-200 !bg-rose-50 !text-rose-700 hover:!border-rose-300 hover:!bg-rose-100 dark:!border-rose-900 dark:!bg-rose-950/40 dark:!text-rose-300"
                                                :title="t('roles.delete')"
                                                :aria-label="t('roles.delete')"
                                                @click="openDeleteModal(role)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="roles.data.length === 0">
                                    <td :colspan="showActions ? 2 : 1" class="theme-table-empty">
                                        {{ t("roles.empty") }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationFooter :paginator="roles" noun="roles" />
                </div>
            </section>
        </div>

        <ConfirmModal
            :show="isModalOpen"
            :title="t('roles.delete_title')"
            :message="t('roles.delete_message')"
            :confirm-label="t('roles.delete_confirm')"
            :cancel-label="t('roles.delete_cancel')"
            :badge="deleteTarget?.name"
            :badge-initial="deleteTarget?.name?.slice(0, 1)"
            @close="closeModal"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>