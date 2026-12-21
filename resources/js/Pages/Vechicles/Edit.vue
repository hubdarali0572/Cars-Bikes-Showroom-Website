<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import VehicleForm from "@/Components/Vechicles/VechicleForm.vue";
import { Head, Link } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

defineProps({
    vehicle: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    brands: {
        type: Array,
        default: () => [],
    },
    models: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('vehicles.edit_title')" />

        <div class="-mt-2 mb-2">
            <PageHeader
                :title="t('vehicles.edit_title')"
                :subtitle="plainText(vehicle.title)"
                class="!mb-0"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('vehicles.documents.index', vehicle.id)"
                        class="theme-btn-primary !h-8 !min-w-0 !px-3 !text-xs !rounded-[3px]"
                    >
                        Documents Vault
                    </Link>
                    <Link
                        :href="route('vehicles.index')"
                        class="theme-btn-secondary !h-8 !min-w-0 !px-3 !text-xs !rounded-[3px]"
                    >
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"
                            />
                        </svg>
                        {{ t("common.back") }}
                    </Link>
                </div>
            </PageHeader>
        </div>

        <FlashMessage />

        <div class="w-full">
            <VehicleForm
                :vehicle="vehicle"
                :categories="categories"
                :brands="brands"
                :models="models"
            />
        </div>
    </AuthenticatedLayout>
</template>