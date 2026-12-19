<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import InputError from "@/Components/InputError.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    parties: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({ search: "", type: "" }),
    },
    permissions: { type: Object, default: () => ({}) },
    creatingParty: { type: Boolean, default: false },
    editingParty: { type: Object, default: null },
});

const { t } = useI18n();
const form = useForm({
    name: "",
    phone: "",
    cnic: "",
    address: "",
    notes: "",
    is_customer: false,
    is_supplier: false,
});
const search = ref(props.filters.search ?? "");
const type = ref(props.filters.type ?? "");
const editingParty = ref(props.editingParty);
const deleteTarget = ref(null);
const deleting = ref(false);
let searchTimeout = null;

const availableCreateTypes = computed(() => ({
    customer: props.permissions.create_customer && props.permissions.view_customer,
    supplier: props.permissions.create_supplier && props.permissions.view_supplier,
}));
const canCreateAny = computed(
    () => availableCreateTypes.value.customer || availableCreateTypes.value.supplier,
);
const showFormPanel = computed(() => canCreateAny.value || !!editingParty.value);
const canEditType = (type) =>
    props.permissions[`view_${type}`] && props.permissions[`edit_${type}`];

const resetForm = () => {
    form.clearErrors();
    form.reset();
    form.is_customer =
        availableCreateTypes.value.customer && !availableCreateTypes.value.supplier;
    form.is_supplier =
        availableCreateTypes.value.supplier && !availableCreateTypes.value.customer;
    editingParty.value = null;
};

const fillForm = (party) => {
    form.clearErrors();
    form.name = party.name ?? "";
    form.phone = party.phone ?? "";
    form.cnic = party.cnic ?? "";
    form.address = party.address ?? "";
    form.notes = party.notes ?? "";
    form.is_customer = !!party.is_customer;
    form.is_supplier = !!party.is_supplier;
    editingParty.value = party;
};

watch(
    () => props.editingParty,
    (party) => {
        editingParty.value = party;
        if (party) fillForm(party);
    },
    { immediate: true },
);

watch(
    () => props.creatingParty,
    (creating) => {
        if (creating) {
            resetForm();
        }
    },
    { immediate: true },
);

const applyFilters = (immediate = false) => {
    clearTimeout(searchTimeout);
    const visit = () =>
        router.get(
            route("parties.index"),
            {
                search: search.value || undefined,
                type: type.value || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    if (immediate) visit();
    else searchTimeout = setTimeout(visit, 350);
};

watch(
    () => props.filters,
    (filters) => {
        search.value = filters?.search ?? "";
        type.value = filters?.type ?? "";
    },
    { deep: true },
);

const mayEdit = (party) =>
    (!party.is_customer ||
        (props.permissions.view_customer && props.permissions.edit_customer)) &&
    (!party.is_supplier ||
        (props.permissions.view_supplier && props.permissions.edit_supplier));
const mayDelete = (party) =>
    (!party.is_customer ||
        (props.permissions.view_customer && props.permissions.delete_customer)) &&
    (!party.is_supplier ||
        (props.permissions.view_supplier && props.permissions.delete_supplier));
const mayShow = (party) =>
    (!party.is_customer ||
        (props.permissions.view_customer && props.permissions.show_customer)) &&
    (!party.is_supplier ||
        (props.permissions.view_supplier && props.permissions.show_supplier));

const cancelForm = () => {
    resetForm();
};

const submit = () => {
    if (!form.is_customer && !form.is_supplier) {
        form.setError("is_customer", t("parties.type_required"));
        return;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            resetForm();
        },
    };

    if (editingParty.value) {
        form.put(route("parties.update", editingParty.value.id), options);
        return;
    }

    form.post(route("parties.store"), options);
};

const editParty = (party) => {
    fillForm(party);
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;

    deleting.value = true;
    router.delete(route("parties.destroy", deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};

const partyTypeLabel = (party) => {
    if (party.is_customer && party.is_supplier) return t("parties.both");
    return t(party.is_customer ? "parties.customer" : "parties.supplier");
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('parties.title')" />
        <FlashMessage />

        <div class="theme-split-layout category-split-layout">
            <aside v-if="showFormPanel" class="theme-split-form-panel">
                <div class="theme-form-card theme-split-form-card">
                    <div class="theme-form-section-header">
                        <h2 class="theme-form-section-title">
                            {{ editingParty ? t("parties.edit_title") : t("parties.create_title") }}
                        </h2>
                        <p class="theme-text-muted text-xs">{{ t("parties.subtitle") }}</p>
                    </div>
                    <form class="theme-form-body space-y-3" @submit.prevent="submit">
                        <div class="theme-split-form-scroll space-y-3">
                            <div>
                                <label for="party-name" class="theme-form-label">{{ t("parties.name") }}</label>
                                <input id="party-name" v-model="form.name" class="theme-form-input w-full" required maxlength="255" />
                                <InputError :message="form.errors.name" class="mt-1" />
                            </div>
                            <div>
                                <label for="party-phone" class="theme-form-label">{{ t("parties.phone") }}</label>
                                <input id="party-phone" v-model="form.phone" type="tel" class="theme-form-input w-full" required maxlength="32" />
                                <InputError :message="form.errors.phone" class="mt-1" />
                            </div>
                            <div>
                                <label for="party-cnic" class="theme-form-label">{{ t("parties.cnic") }}</label>
                                <input id="party-cnic" v-model="form.cnic" class="theme-form-input w-full" inputmode="numeric" placeholder="00000-0000000-0" />
                                <InputError :message="form.errors.cnic" class="mt-1" />
                            </div>
                            <div>
                                <label for="party-address" class="theme-form-label">{{ t("parties.address") }}</label>
                                <textarea id="party-address" v-model="form.address" rows="2" class="theme-form-input w-full" />
                                <InputError :message="form.errors.address" class="mt-1" />
                            </div>
                            <fieldset class="space-y-2">
                                <legend class="theme-form-label">{{ t("parties.roles") }}</legend>
                                <label v-if="editingParty ? (editingParty.is_customer || canEditType('customer')) : availableCreateTypes.customer" class="flex items-center gap-2 text-sm">
                                    <input v-model="form.is_customer" type="checkbox" class="theme-form-checkbox" :disabled="editingParty && !canEditType('customer')" />
                                    {{ t("parties.customer") }}
                                </label>
                                <InputError :message="form.errors.is_customer" />
                                <label v-if="editingParty ? (editingParty.is_supplier || canEditType('supplier')) : availableCreateTypes.supplier" class="flex items-center gap-2 text-sm">
                                    <input v-model="form.is_supplier" type="checkbox" class="theme-form-checkbox" :disabled="editingParty && !canEditType('supplier')" />
                                    {{ t("parties.supplier") }}
                                </label>
                                <InputError :message="form.errors.is_supplier" />
                            </fieldset>
                        </div>
                        <div class="flex justify-center gap-2 border-t border-slate-200 pt-4 dark:border-slate-700">
                            <button v-if="editingParty" type="button" class="theme-btn-secondary" @click="cancelForm">
                                {{ t("common.cancel") }}
                            </button>
                            <button type="submit" class="theme-btn-primary" :disabled="form.processing">
                                {{ editingParty ? t("parties.update_button") : t("parties.create_button") }}
                            </button>
                        </div>
                    </form>
                </div>
            </aside>

            <section
                class="theme-split-list-panel"
                :class="{ 'theme-split-list-panel-full': !showFormPanel }"
            >
                <div class="theme-table-card">
                    <div class="theme-form-section-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h2 class="theme-form-section-title">{{ t("parties.list_title") }}</h2>
                            <p class="theme-text-muted text-xs">{{ t("parties.subtitle") }}</p>
                        </div>
                        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                            <input
                                v-model="search"
                                type="search"
                                class="theme-form-input w-full sm:w-52"
                                :placeholder="t('parties.search_placeholder')"
                                @input="applyFilters(false)"
                                @keydown.enter.prevent="applyFilters(true)"
                            />
                        </div>
                    </div>

                    <div class="theme-table-wrap">
                        <table class="theme-table">
                            <thead>
                                <tr class="theme-table-header">
                                    <th class="theme-table-header-cell">{{ t("parties.name") }}</th>
                                    <th class="theme-table-header-cell">{{ t("parties.phone") }}</th>
                                    <th class="theme-table-header-cell">{{ t("parties.cnic") }}</th>
                                    <th class="theme-table-header-cell">{{ t("parties.type") }}</th>
                                    <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                        {{ t("common.actions") }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="theme-table-divide">
                                <tr
                                    v-for="party in parties.data"
                                    :key="party.id"
                                    class="theme-table-row"
                                    :class="{ 'theme-table-row-active': editingParty?.id === party.id }"
                                >
                                    <td class="theme-table-cell">
                                        <Link
                                            v-if="mayShow(party)"
                                            :href="route('parties.show', party.id)"
                                            class="font-semibold hover:text-sky-600"
                                        >
                                            {{ party.name }}
                                        </Link>
                                        <span v-else class="font-semibold">{{ party.name }}</span>
                                    </td>
                                    <td class="theme-table-cell whitespace-nowrap">{{ party.phone }}</td>
                                    <td class="theme-table-cell whitespace-nowrap">{{ party.cnic || "-" }}</td>
                                    <td class="theme-table-cell">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                            {{ partyTypeLabel(party) }}
                                        </span>
                                    </td>
                                    <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                        <div class="theme-table-actions justify-center">
                                            <Link
                                                v-if="mayShow(party)"
                                                :href="route('parties.show', party.id)"
                                                class="theme-table-action-btn hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/40"
                                                :title="t('common.view')"
                                                :aria-label="t('common.view')"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                            </Link>
                                            <button
                                                v-if="mayEdit(party)"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-edit"
                                                :title="t('common.edit')"
                                                :aria-label="t('common.edit')"
                                                @click="editParty(party)"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                </svg>
                                            </button>
                                            <button
                                                v-if="mayDelete(party)"
                                                type="button"
                                                class="theme-table-action-btn theme-table-action-delete"
                                                :title="t('common.delete')"
                                                :aria-label="t('common.delete')"
                                                @click="deleteTarget = party"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="parties.data.length === 0">
                                    <td colspan="5" class="theme-table-empty">
                                        {{ t("parties.no_parties") }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <PaginationFooter :paginator="parties" noun="parties" />
                </div>
            </section>
        </div>

        <ConfirmModal
            :show="!!deleteTarget"
            :title="t('parties.delete_title')"
            :message="t('parties.delete_message')"
            :confirm-label="t('common.delete')"
            :cancel-label="t('common.cancel')"
            :badge="deleteTarget?.name"
            :badge-initial="deleteTarget?.name?.slice(0, 1)"
            :loading="deleting"
            @close="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
