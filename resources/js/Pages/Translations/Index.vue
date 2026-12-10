<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import FlashMessage from "@/Components/FlashMessage.vue";
import PageHeader from "@/Components/PageHeader.vue";
import PaginationFooter from "@/Components/PaginationFooter.vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    types: Array,
    selectedType: String,
    selectedRecordId: Number,
    records: Object,
    search: String,
    fields: Array,
    locale: String,
    translationLocales: Array,
});

const { t } = useI18n();
const typeLabel = (type) => t(`translations.types.${type.key}`);
const fieldLabel = (field) => t(`translations.fields.${field.attribute}`);
const form = useForm({
    type: props.selectedType,
    record_id: props.selectedRecordId,
    locale: props.locale,
    translations: {},
});

const initializeFields = () => {
    form.type = props.selectedType;
    form.record_id = props.selectedRecordId;
    form.locale = props.locale;
    form.translations = Object.fromEntries(
        (props.fields || []).map((field) => [
            field.attribute,
            field.json
                ? JSON.stringify(field.translation ?? field.source ?? [], null, 2)
                : field.translation || "",
        ]),
    );
    form.clearErrors();
};

watch(
    () => [props.selectedType, props.selectedRecordId, props.fields, props.locale],
    initializeFields,
    { immediate: true },
);

const hasRecord = computed(() => !!props.selectedRecordId);

const selectType = (event) => {
    router.get(
        route("translations.index"),
        { type: event.target.value, locale: props.locale },
        { preserveState: true, replace: true },
    );
};

const selectLocale = (event) => {
    router.get(
        route("translations.index"),
        {
            type: props.selectedType,
            search: props.search,
            record_id: props.selectedRecordId,
            locale: event.target.value,
        },
        { preserveState: true, replace: true },
    );
};

const searchRecords = (event) => {
    router.get(
        route("translations.index"),
        {
            type: props.selectedType,
            locale: props.locale,
            search: new FormData(event.currentTarget).get("search"),
        },
        { preserveState: true, replace: true },
    );
};

const selectRecord = (recordId) => {
    router.get(
        route("translations.index"),
        {
            type: props.selectedType,
            search: props.search,
            record_id: recordId,
            locale: props.locale,
        },
        { preserveState: true, replace: true },
    );
};

const displayValue = (value, isJson) => {
    if (value === null || value === undefined || value === "") {
        return "—";
    }

    return isJson ? JSON.stringify(value, null, 2) : String(value);
};

const save = () => {
    form.put(route("translations.update"));
};
</script>

<template>
    <Head :title="t('translations.title')" />

    <AuthenticatedLayout>
        <div class="space-y-5">
            <FlashMessage />
            <PageHeader
                :title="t('translations.title')"
                :subtitle="t('translations.subtitle')"
            />

            <div class="theme-card space-y-5 p-5">
                <div class="grid gap-4 md:grid-cols-3">
                    <label class="block text-sm font-medium">
                        {{ t("translations.select_type") }}
                        <select
                            class="theme-input mt-1 block w-full"
                            :value="selectedType"
                            :aria-label="t('translations.select_type')"
                            @change="selectType"
                        >
                            <option
                                v-for="type in types"
                                :key="type.key"
                                :value="type.key"
                            >
                                {{ typeLabel(type) }}
                            </option>
                        </select>
                    </label>

                    <label class="block text-sm font-medium">
                        {{ t("translations.language") }}
                        <select
                            class="theme-input mt-1 block w-full"
                            :value="locale"
                            :aria-label="t('translations.language')"
                            @change="selectLocale"
                        >
                            <option
                                v-for="item in translationLocales"
                                :key="item.code"
                                :value="item.code"
                            >
                                {{ item.name }}
                            </option>
                        </select>
                    </label>

                    <form @submit.prevent="searchRecords">
                        <label class="block text-sm font-medium">
                            {{ t("translations.search") }}
                            <input
                                name="search"
                                type="search"
                                class="theme-input mt-1 block w-full"
                                :placeholder="t('translations.search_placeholder')"
                                :value="search"
                            />
                        </label>
                    </form>
                </div>

                <div>
                    <h3 class="mb-2 text-sm font-semibold">
                        {{ t("translations.select_record") }}
                    </h3>
                    <div
                        v-if="records.data.length"
                        class="flex flex-wrap gap-2"
                    >
                        <button
                            v-for="record in records.data"
                            :key="record.id"
                            type="button"
                            class="theme-btn-secondary text-sm"
                            :class="{
                                'ring-2 ring-cyan-500':
                                    selectedRecordId === record.id,
                            }"
                            @click="selectRecord(record.id)"
                        >
                            {{ record.label }}
                        </button>
                    </div>
                    <p v-else class="text-sm theme-text-muted">
                        {{ t("translations.empty") }}
                    </p>
                    <PaginationFooter :paginator="records" noun="entries" />
                </div>
            </div>

            <form
                v-if="hasRecord"
                class="theme-card space-y-5 p-5"
                @submit.prevent="save"
            >
                <p class="text-sm theme-text-muted">
                    {{ t("translations.missing") }}
                </p>

                <div
                    v-for="field in fields"
                    :key="field.attribute"
                    class="grid gap-3 border-b border-slate-200 pb-5 last:border-0 dark:border-slate-700 lg:grid-cols-2"
                >
                    <div>
                        <label
                            class="mb-1 block text-sm font-semibold"
                            :for="`source-${field.attribute}`"
                        >
                            {{ fieldLabel(field) }} — {{ t("translations.source") }}
                        </label>
                        <textarea
                            :id="`source-${field.attribute}`"
                            class="theme-input min-h-28 w-full"
                            readonly
                            :value="displayValue(field.source, field.json)"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-sm font-semibold"
                            :for="`translation-${field.attribute}`"
                        >
                            {{ fieldLabel(field) }} — {{ t("translations.translation") }}
                        </label>
                        <textarea
                            :id="`translation-${field.attribute}`"
                            v-model="form.translations[field.attribute]"
                            class="theme-input min-h-28 w-full"
                            :disabled="field.source === null"
                            :dir="field.json ? 'ltr' : undefined"
                        />
                        <p
                            v-if="field.json"
                            class="mt-1 text-xs theme-text-muted"
                        >
                            {{ t("translations.json_hint") }}
                        </p>
                        <p
                            v-if="form.errors[`translations.${field.attribute}`]"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors[`translations.${field.attribute}`] }}
                        </p>
                    </div>
                </div>

                <button
                    type="submit"
                    class="theme-btn-primary"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? t("loading.processing")
                            : t("translations.save")
                    }}
                </button>
            </form>

            <div v-else class="theme-card p-5 text-sm theme-text-muted">
                {{ t("translations.select_record_hint") }}
            </div>
        </div>
    </AuthenticatedLayout>
</template>
