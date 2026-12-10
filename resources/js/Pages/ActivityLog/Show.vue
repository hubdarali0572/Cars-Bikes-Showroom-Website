<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { useActivityLog } from "@/composables/useActivityLog";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    activity: {
        type: Object,
        required: true,
    },
});

const { t } = useI18n();
const {
    formatDate,
    getModelName,
    formatValue,
    isStringList,
    formatListItem,
    getChangeDetails,
    hasChangeDetails,
    actionBadgeClass,
    eventLabel,
} = useActivityLog();

const changes = computed(() => getChangeDetails(props.activity));
const actionKey = computed(
    () => props.activity.description || props.activity.event || "—",
);
const actionDisplay = computed(() => eventLabel(actionKey.value));
const actionDescription = computed(() => {
    const map = {
        created: "activity.record_created",
        updated: "activity.record_updated",
        deleted: "activity.record_deleted",
    };

    return map[actionKey.value] ? t(map[actionKey.value]) : actionDisplay.value;
});

const causerName = computed(
    () => props.activity.causer?.name || t("common.system"),
);
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('activity.details_title')" />

        <div class="space-y-3">
            <PageHeader
                :title="t('activity.details_title')"
                :subtitle="t('activity.details_subtitle')"
            >
                <Link
                    :href="route('activity.index')"
                    class="theme-form-back-link"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    {{ t("activity.back") }}
                </Link>
            </PageHeader>

            <div class="theme-form-card">
                <div class="space-y-3 p-4">
                    <!-- Summary -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 rounded-[3px] border border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900/60"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-xs font-bold uppercase text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                            >
                                {{ causerName.charAt(0) }}
                            </div>
                            <div class="min-w-0">
                                <p
                                    class="theme-heading truncate text-sm font-bold leading-tight"
                                >
                                    {{ causerName }}
                                </p>
                                <p
                                    v-if="activity.causer?.email"
                                    class="theme-text-muted truncate text-xs"
                                >
                                    {{ activity.causer.email }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span :class="actionBadgeClass(actionKey)">
                                {{ actionDisplay }}
                            </span>
                            <span
                                class="theme-text-muted font-mono text-xs font-semibold"
                            >
                                {{ formatDate(activity.created_at) }}
                            </span>
                        </div>
                    </div>

                    <!-- Main details -->
                    <dl
                        class="grid grid-cols-2 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700 sm:grid-cols-4"
                    >
                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("activity.user") }}
                            </dt>
                            <dd
                                class="theme-heading mt-0.5 truncate font-semibold"
                                :title="causerName"
                            >
                                {{ causerName }}
                            </dd>
                        </div>

                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("activity.action") }}
                            </dt>
                            <dd
                                class="theme-heading mt-0.5 truncate font-semibold"
                                :title="actionDescription"
                            >
                                {{ actionDescription }}
                            </dd>
                        </div>

                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("activity.module") }}
                            </dt>
                            <dd class="theme-heading mt-0.5 truncate font-semibold">
                                {{ getModelName(activity.subject_type) }}
                                <span class="theme-text-muted font-mono">
                                    #{{ activity.subject_id || "—" }}
                                </span>
                            </dd>
                        </div>

                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("activity.date_time") }}
                            </dt>
                            <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                {{ formatDate(activity.created_at) }}
                            </dd>
                        </div>
                    </dl>


                    <!-- Technical details -->
                    <section
                        class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                    >
                        <header
                            class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                        >
                            <span
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("activity.technical_details") }}
                            </span>
                        </header>
                        <dl
                           class="grid grid-cols-1 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700 sm:grid-cols-6"
                        >
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.id") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                    #{{ activity.id }}
                                </dd>
                            </div>
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.log_name") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 truncate font-semibold capitalize">
                                    {{ activity.log_name || "—" }}
                                </dd>
                            </div>
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.event") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 truncate font-semibold capitalize">
                                    {{ eventLabel(activity.event || actionKey) }}
                                </dd>
                            </div>
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.causer_id") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                    {{ activity.causer_id || "—" }}
                                </dd>
                            </div>
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.subject_type") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 truncate font-semibold">
                                    {{ getModelName(activity.subject_type) }}
                                </dd>
                            </div>
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.batch") }}
                                </dt>
                                <dd
                                    class="theme-heading mt-0.5 truncate font-mono font-semibold"
                                    :title="activity.batch_uuid"
                                >
                                    {{ activity.batch_uuid || "—" }}
                                </dd>
                            </div>
                        </dl>
                    </section>
                    
                    <!-- Changes -->
                    <section
                        class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                    >
                        <header
                            class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                        >
                            <span
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("activity.changes") }}
                            </span>
                            <span
                                v-if="hasChangeDetails(activity)"
                                class="theme-text-muted font-mono text-[10px] font-semibold"
                            >
                                {{ changes.length }}
                            </span>
                        </header>

                        <div
                            v-if="hasChangeDetails(activity)"
                            class="divide-y divide-slate-200 dark:divide-slate-700"
                        >
                            <div
                                v-for="change in changes"
                                :key="change.field"
                                class="px-3 py-2.5"
                            >
                                <p
                                    class="theme-heading mb-1.5 text-xs font-bold"
                                >
                                    {{ change.label }}
                                </p>

                                <!-- Updated: old -> new -->
                                <div
                                    v-if="change.type === 'updated'"
                                    class="grid grid-cols-1 items-stretch gap-2 sm:grid-cols-[1fr_auto_1fr]"
                                >
                                    <div
                                        class="min-w-0 rounded-[3px] border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
                                    >
                                        <span
                                            class="mb-0.5 block text-[10px] font-semibold uppercase tracking-wider opacity-70"
                                        >
                                            {{ t("activity.old_value") }}
                                        </span>
                                        <div
                                            v-if="isStringList(change.old)"
                                            class="flex flex-wrap gap-1"
                                        >
                                            <span
                                                v-for="(item, index) in change.old"
                                                :key="`${item}-${index}`"
                                                class="inline-flex max-w-full items-center rounded border border-rose-200/80 bg-white/70 px-1.5 py-0.5 text-[11px] font-medium text-rose-800 dark:border-rose-900/60 dark:bg-slate-900/50 dark:text-rose-300"
                                            >
                                                {{ formatListItem(item) }}
                                            </span>
                                        </div>
                                        <span
                                            v-else
                                            class="block whitespace-pre-wrap break-words [overflow-wrap:anywhere]"
                                        >
                                            {{ formatValue(change.old) }}
                                        </span>
                                    </div>

                                    <div
                                        class="flex items-center justify-center text-slate-400"
                                    >
                                        <svg
                                            class="h-4 w-4 rotate-90 sm:rotate-0"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M13.5 4.5L21 12m0 0l-8.5 8.5M21 12H3"
                                            />
                                        </svg>
                                    </div>

                                    <div
                                        class="min-w-0 rounded-[3px] border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        <span
                                            class="mb-0.5 block text-[10px] font-semibold uppercase tracking-wider opacity-70"
                                        >
                                            {{ t("activity.new_value") }}
                                        </span>
                                        <div
                                            v-if="isStringList(change.new)"
                                            class="flex flex-wrap gap-1"
                                        >
                                            <span
                                                v-for="(item, index) in change.new"
                                                :key="`${item}-${index}`"
                                                class="inline-flex max-w-full items-center rounded border border-emerald-200/80 bg-white/70 px-1.5 py-0.5 text-[11px] font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-slate-900/50 dark:text-emerald-300"
                                            >
                                                {{ formatListItem(item) }}
                                            </span>
                                        </div>
                                        <span
                                            v-else
                                            class="block whitespace-pre-wrap break-words [overflow-wrap:anywhere]"
                                        >
                                            {{ formatValue(change.new) }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Created: new only -->
                                <div
                                    v-else-if="change.type === 'created'"
                                    class="rounded-[3px] border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                >
                                    <div
                                        v-if="isStringList(change.new)"
                                        class="flex flex-wrap gap-1"
                                    >
                                        <span
                                            v-for="(item, index) in change.new"
                                            :key="`${item}-${index}`"
                                            class="inline-flex max-w-full items-center rounded border border-emerald-200/80 bg-white/70 px-1.5 py-0.5 text-[11px] font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-slate-900/50 dark:text-emerald-300"
                                        >
                                            {{ formatListItem(item) }}
                                        </span>
                                    </div>
                                    <span
                                        v-else
                                        class="block whitespace-pre-wrap break-words [overflow-wrap:anywhere]"
                                    >
                                        {{ formatValue(change.new) }}
                                    </span>
                                </div>

                                <!-- Deleted: old only -->
                                <div
                                    v-else
                                    class="rounded-[3px] border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
                                >
                                    <div
                                        v-if="isStringList(change.old)"
                                        class="flex flex-wrap gap-1"
                                    >
                                        <span
                                            v-for="(item, index) in change.old"
                                            :key="`${item}-${index}`"
                                            class="inline-flex max-w-full items-center rounded border border-rose-200/80 bg-white/70 px-1.5 py-0.5 text-[11px] font-medium text-rose-800 dark:border-rose-900/60 dark:bg-slate-900/50 dark:text-rose-300"
                                        >
                                            {{ formatListItem(item) }}
                                        </span>
                                    </div>
                                    <span
                                        v-else
                                        class="block whitespace-pre-wrap break-words [overflow-wrap:anywhere]"
                                    >
                                        {{ formatValue(change.old) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p
                            v-else
                            class="px-3 py-2.5 text-xs italic text-slate-400"
                        >
                            {{ t("activity.no_detail_long") }}
                        </p>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>