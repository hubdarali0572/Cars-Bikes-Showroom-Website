<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import ServiceForm from "@/Components/Services/ServiceForm.vue";
import { Head, Link } from "@inertiajs/vue3";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

defineProps({
    service: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('services.edit_title')" />

        <div class="-mt-2 mb-2">
            <PageHeader
                :title="t('services.edit_title')"
                :subtitle="plainText(service.title)"
                class="!mb-0"
            >
                <Link
                    :href="route('services.index')"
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
            </PageHeader>
        </div>

        <FlashMessage />

        <div class="w-full">
            <ServiceForm
                :service="service"
                :categories="categories"
            />
        </div>
    </AuthenticatedLayout>
</template>
