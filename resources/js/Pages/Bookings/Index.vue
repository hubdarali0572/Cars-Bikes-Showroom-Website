<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { usePermissions } from "@/composables/usePermissions";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    bookings: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: "", status: "" }) },
});

const { t } = useI18n();
const { can } = usePermissions();
const filters = ref({ ...props.filters });
const canCreate = computed(() => can("create booking"));
let filterTimeout = null;
const formatMoney = (value) =>
    new Intl.NumberFormat("en-PK", { style: "currency", currency: "PKR", maximumFractionDigits: 2 }).format(Number(value || 0));

const applyFilters = (immediate = false) => {
    clearTimeout(filterTimeout);
    const visit = () =>
        router.get(
            route("bookings.index"),
            { search: filters.value.search || undefined, status: filters.value.status || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    if (immediate) visit();
    else filterTimeout = setTimeout(visit, 350);
};

watch(() => props.filters, (value) => { filters.value = { ...value }; }, { deep: true });
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('bookings.title')" />
        <PageHeader :title="t('bookings.title')" :subtitle="t('bookings.subtitle')" />
        <FlashMessage />

        <div class="theme-table-card">
            <div class="border-b border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/40 sm:px-4">
                <div class="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center 2xl:flex-nowrap">
                    <input
                        v-model="filters.search"
                        type="search"
                        class="theme-form-input !h-8 min-w-[180px] flex-1 rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800"
                        :placeholder="t('bookings.search_placeholder')"
                        @input="applyFilters(false)"
                        @keydown.enter.prevent="applyFilters(true)"
                    />
                    <label class="sr-only" for="booking-filter-status">{{ t("bookings.status") }}</label>
                    <select
                        id="booking-filter-status"
                        v-model="filters.status"
                        :aria-label="t('bookings.status')"
                        class="theme-form-input !h-8 w-full rounded border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800 sm:w-44"
                        @change="applyFilters(true)"
                    >
                        <option value="">{{ t("bookings.status") }}: {{ t("common.all") }}</option>
                        <option v-for="status in ['active', 'expired', 'converted', 'cancelled']" :key="status" :value="status">
                            {{ t(`bookings.statuses.${status}`) }}
                        </option>
                    </select>
                    <Link
                        v-if="canCreate"
                        :href="route('bookings.create')"
                        class="theme-btn-primary !h-8 !min-w-0 shrink-0 !px-3 !text-xs"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ t("bookings.create_title") }}
                    </Link>
                </div>
            </div>

            <div class="theme-table-wrap">
                <table class="theme-table">
                    <thead>
                        <tr class="theme-table-header">
                            <th class="theme-table-header-cell">{{ t("bookings.number") }}</th>
                            <th class="theme-table-header-cell">{{ t("bookings.date") }}</th>
                            <th class="theme-table-header-cell">{{ t("bookings.vehicle") }}</th>
                            <th class="theme-table-header-cell">{{ t("bookings.customer") }}</th>
                            <th class="theme-table-header-cell text-end">{{ t("bookings.token_amount") }}</th>
                            <th class="theme-table-header-cell">{{ t("bookings.status") }}</th>
                            <th class="theme-table-header-cell theme-table-sticky-actions-header w-px text-center">
                                {{ t("common.actions") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="theme-table-divide">
                        <tr v-for="booking in bookings.data" :key="booking.id" class="theme-table-row">
                            <td class="theme-table-cell">
                                <Link :href="route('bookings.show', booking.id)" class="font-semibold hover:text-sky-600">
                                    {{ booking.booking_number }}
                                </Link>
                            </td>
                            <td class="theme-table-cell whitespace-nowrap">{{ booking.booked_at }}</td>
                            <td class="theme-table-cell">{{ booking.vehicle?.title || "-" }}</td>
                            <td class="theme-table-cell">{{ booking.party?.name || "-" }}</td>
                            <td class="theme-table-cell text-end tabular-nums">{{ formatMoney(booking.token_amount) }}</td>
                            <td class="theme-table-cell">
                                <span :class="booking.status === 'active' ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'">
                                    {{ t(`bookings.statuses.${booking.status}`) }}
                                </span>
                                <p v-if="booking.token_resolution === 'pending'" class="mt-1 text-xs text-amber-700 dark:text-amber-300">
                                    {{ t("bookings.token_pending") }}
                                </p>
                            </td>
                            <td class="theme-table-cell theme-table-sticky-actions-cell text-center">
                                <div class="theme-table-actions justify-center">
                                    <Link
                                        :href="route('bookings.show', booking.id)"
                                        class="theme-table-action-btn hover:bg-sky-50 hover:text-sky-600 dark:hover:bg-sky-950/40"
                                        :title="t('common.view')"
                                        :aria-label="t('common.view')"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </Link>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="bookings.data.length === 0">
                            <td colspan="7" class="theme-table-empty">{{ t("bookings.empty") }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationFooter :paginator="bookings" noun="bookings" />
        </div>
    </AuthenticatedLayout>
</template>