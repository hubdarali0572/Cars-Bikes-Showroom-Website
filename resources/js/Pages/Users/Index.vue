<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import UserForm from "@/Components/Users/UserForm.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    users: Object,
    roles: {
        type: Array,
        default: () => [],
    },
    editingUser: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ search: "" }),
    },
});

const { can } = usePermissions();
const { t } = useI18n();

/* ── Icon paths (Heroicons outline). Each icon is a list of path "d" values. ── */
const icons = {
    user: [
        "M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z",
    ],
    mail: [
        "M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75",
    ],
    shield: [
        "M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z",
    ],
    check: ["M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"],
};

/* ── Permissions ── */
const canCreate = computed(() => can("create user"));
const canEdit = computed(() => can("edit user"));
const canDelete = computed(() => can("delete user"));
const showActions = computed(() => canEdit.value || canDelete.value);
const showFormPanel = computed(() => canCreate.value || canEdit.value);

/* ── Search ── */
const filterForm = ref({
    search: props.filters?.search ?? "",
});
let filterTimeout = null;

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const run = () => {
        router.get(
            route("users.index"),
            {
                search: filterForm.value.search || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    if (immediate) run();
    else filterTimeout = setTimeout(run, 350);
};

watch(
    () => props.filters,
    (filters) => {
        filterForm.value.search = filters?.search ?? "";
    },
    { deep: true },
);

/* ── State ── */
const activeUser = ref(props.editingUser);
const brokenImages = ref({});
const isModalOpen = ref(false);
const deleteTarget = ref(null);

watch(
    () => props.editingUser,
    (user) => {
        activeUser.value = user;
    },
);

const markImageBroken = (userId) => {
    brokenImages.value[userId] = true;
};

const showUserImage = (user) =>
    user.profile_image && !brokenImages.value[user.id];

const isInactive = (user) => user.status_checking === "inactive";

const startEdit = (user) => {
    activeUser.value = {
        id: user.id,
        name: user.name,
        email: user.email,
        role_id: user.role_id ?? user.role?.id ?? "",
        profile_image: user.profile_image,
        status_checking: user.status_checking,
    };
};

const cancelEdit = () => {
    activeUser.value = null;
};

const openDeleteModal = (user) => {
    deleteTarget.value = user;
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
        router.delete(route("users.destroy", deleteTarget.value.id), {
            onSuccess: () => {
                if (activeUser.value?.id === deleteTarget.value?.id) {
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
        <Head :title="t('users.title')" />

        <FlashMessage />

        <div class="theme-split-layout">
            <aside v-if="showFormPanel" class="theme-split-form-panel">
                <UserForm
                    :roles="roles"
                    :user="activeUser"
                    @cancel="cancelEdit"
                />
            </aside>

            <section
                class="theme-split-list-panel"
                :class="{ 'theme-split-list-panel-full': !showFormPanel }"
            >
                <div class="theme-table-card">
                    <div class="theme-form-section-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="theme-form-section-title">
                                {{ t("users.list_title") }}
                            </h3>
                            <p class="theme-text-muted text-xs">
                                {{ t("users.subtitle") }}
                            </p>
                        </div>

                        <!-- Search field (user icon = name / email) -->
                        <div class="w-full sm:w-64 sm:shrink-0">
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path v-for="(d, i) in icons.user" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                    </svg>
                                </span>
                                <input
                                    v-model="filterForm.search"
                                    type="text"
                                    :placeholder="t('users.full_name') + ' / ' + t('users.email') + '...'"
                                    :aria-label="t('users.full_name') + ' / ' + t('users.email')"
                                    class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white pl-8 pr-7 text-xs dark:border-slate-700 dark:bg-slate-800"
                                    @input="applyFilters(false)"
                                    @keydown.enter.prevent="applyFilters(true)"
                                />
                                <button
                                    v-if="filterForm.search"
                                    type="button"
                                    class="absolute inset-y-0 right-0 flex items-center pr-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                                    :title="t('common.cancel')"
                                    @click="filterForm.search = ''; applyFilters(true)"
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
                                    <!-- User -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.user" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("users.info") }}
                                        </span>
                                    </th>
                                    <!-- Role -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.shield" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("users.role") }}
                                        </span>
                                    </th>
                                    <!-- Status -->
                                    <th class="theme-table-header-cell">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.check" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ t("users.status") }}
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
                                    v-for="user in users.data"
                                    :key="user.id"
                                    class="theme-table-row group"
                                    :class="{
                                        'theme-table-row-active':
                                            activeUser?.id === user.id,
                                    }"
                                >
                                    <!-- User: Avatar + Name + Email -->
                                    <td class="theme-table-cell">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-slate-100 ring-2 ring-white shadow-sm dark:bg-slate-700 dark:ring-slate-800"
                                            >
                                                <img
                                                    v-if="showUserImage(user)"
                                                    :src="user.profile_image"
                                                    :alt="user.name"
                                                    class="h-full w-full object-cover"
                                                    loading="lazy"
                                                    decoding="async"
                                                    @error="markImageBroken(user.id)"
                                                />
                                                <svg
                                                    v-else
                                                    class="h-6 w-6 text-slate-400"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                    stroke-width="1.5"
                                                >
                                                    <path v-for="(d, i) in icons.user" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0 max-w-[280px]">
                                                <div class="theme-heading truncate text-sm font-bold tracking-tight">
                                                    {{ user.display_name || user.name }}
                                                </div>
                                                <div
                                                    v-if="user.email"
                                                    class="theme-text-muted flex items-center gap-1 text-xs font-medium"
                                                    :title="user.email"
                                                >
                                                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                        <path v-for="(d, i) in icons.mail" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                                    </svg>
                                                    <span class="truncate">{{ user.email }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Role -->
                                    <td class="theme-table-cell">
                                        <span
                                            v-if="user.role?.name"
                                            class="theme-user-role inline-flex items-center gap-1.5"
                                        >
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                                                <path v-for="(d, i) in icons.shield" :key="i" stroke-linecap="round" stroke-linejoin="round" :d="d" />
                                            </svg>
                                            {{ user.role.name }}
                                        </span>
                                        <span v-else class="theme-text-muted text-xs">—</span>
                                    </td>

                                    <!-- Status -->
                                    <td class="theme-table-cell">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                isInactive(user)
                                                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            "
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="isInactive(user) ? 'bg-rose-500' : 'bg-emerald-500'"
                                            ></span>
                                            {{ isInactive(user) ? t("users.inactive") : t("users.active") }}
                                        </span>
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
                                                :class="{ 'is-active': activeUser?.id === user.id }"
                                                :title="t('users.edit')"
                                                :aria-label="t('users.edit')"
                                                @click="startEdit(user)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>
                                            <button
                                                v-if="canDelete"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete"
                                                :title="t('users.delete')"
                                                :aria-label="t('users.delete')"
                                                @click="openDeleteModal(user)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="users.data.length === 0">
                                    <td :colspan="showActions ? 4 : 3" class="theme-table-empty">
                                        {{ t("users.empty") }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationFooter :paginator="users" noun="users" />
                </div>
            </section>
        </div>

        <ConfirmModal
            :show="isModalOpen"
            :title="t('users.delete_title')"
            :message="t('users.delete_message')"
            :confirm-label="t('users.delete_confirm')"
            :cancel-label="t('users.delete_cancel')"
            :badge="deleteTarget?.name"
            :badge-initial="deleteTarget?.name?.slice(0, 1)"
            @close="closeModal"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>