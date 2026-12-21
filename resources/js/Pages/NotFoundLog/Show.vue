<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PageHeader from "@/Components/PageHeader.vue";
import { Head, Link } from "@inertiajs/vue3";
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
    log: {
        type: Object,
        required: true,
    },
});

const { t, locale } = useI18n();
const page = usePage();

const dateLocale = computed(() => {
    if (locale.value === "ur") return "ur-PK";
    if (locale.value === "si") return "sd-PK";
    return "en-US";
});

const formatDate = (value) => {
    if (!value) return "—";

    return new Date(value).toLocaleString(dateLocale.value, {
        timeZone: page.props.timezone,
        month: "short",
        day: "numeric",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
    });
};

const methodBadgeClass = computed(() => {
    const classes = {
        GET: "bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300",
        POST: "bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300",
        PUT: "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300",
        PATCH: "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300",
        DELETE: "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300",
    };

    return (
        classes[props.log.request_method] ??
        "bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
    );
});

const statusBadgeClass = computed(() => {
    const code = Number(props.log.status_code);

    if (code >= 500) {
        return "bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300";
    }

    if (code >= 400) {
        return "bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300";
    }

    return "bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300";
});

const browserInfo = computed(() => props.log.browser_info ?? {});

const visitorName = computed(
    () => props.log.user?.name || t("not_found_logs.guest"),
);

const safeExternalUrl = computed(() => {
    if (!props.log.referrer_url) return null;

    try {
        const url = new URL(props.log.referrer_url);

        return ["http:", "https:"].includes(url.protocol) ? url.href : null;
    } catch {
        return null;
    }
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="t('not_found_logs.details_title')" />

        <div class="space-y-3">
            <PageHeader
                :title="t('not_found_logs.details_title')"
                :subtitle="t('not_found_logs.details_subtitle')"
            >
                <Link
                    :href="route('not-found-logs.index')"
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
                    {{ t("not_found_logs.back") }}
                </Link>
            </PageHeader>

            <div class="theme-form-card">
                <div class="space-y-3 p-4">
                    <!-- Summary: status, method, requested URL -->
                    <div
                        class="rounded-[3px] border border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900/60"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex rounded-[3px] px-2 py-0.5 text-[11px] font-bold"
                                :class="statusBadgeClass"
                            >
                                {{ log.status_code }}
                            </span>
                            <span
                                class="inline-flex rounded-[3px] px-2 py-0.5 text-[10px] font-black uppercase tracking-wide"
                                :class="methodBadgeClass"
                            >
                                {{ log.request_method }}
                            </span>
                            <span
                                class="theme-text-muted ms-auto font-mono text-xs font-semibold"
                            >
                                {{ formatDate(log.created_at) }}
                            </span>
                        </div>
                        <p
                            class="theme-heading mt-2 break-all font-mono text-sm font-semibold"
                        >
                            {{ log.requested_url }}
                        </p>
                    </div>

                    <!-- Visitor details -->
                    <dl
                        class="grid grid-cols-2 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700 sm:grid-cols-4"
                    >
                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.visitor") }}
                            </dt>
                            <dd
                                class="theme-heading mt-0.5 truncate font-semibold"
                                :title="visitorName"
                            >
                                {{ visitorName }}
                            </dd>
                            <dd
                                v-if="log.user?.email"
                                class="theme-text-muted truncate"
                                :title="log.user.email"
                            >
                                {{ log.user.email }}
                            </dd>
                        </div>

                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.ip_address") }}
                            </dt>
                            <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                {{ log.ip_address || "—" }}
                            </dd>
                        </div>

                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.browser_device") }}
                            </dt>
                            <dd class="theme-heading mt-0.5 truncate font-semibold">
                                {{
                                    browserInfo.browser ||
                                    t("not_found_logs.unknown")
                                }}
                            </dd>
                            <dd class="theme-text-muted truncate">
                                {{ browserInfo.platform || "—" }}
                                <span class="mx-0.5">·</span>
                                {{ browserInfo.device || "—" }}
                            </dd>
                        </div>

                        <div class="bg-white px-3 py-2 dark:bg-slate-900">
                            <dt
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.date_time") }}
                            </dt>
                            <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                {{ formatDate(log.created_at) }}
                            </dd>
                        </div>
                    </dl>

                    <!-- Request -->
                    <section
                        class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                    >
                        <header
                            class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                        >
                            <span
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.request") }}
                            </span>
                        </header>
                        <div
                            class="divide-y divide-slate-200 text-sm dark:divide-slate-700"
                        >
                            <div class="px-3 py-2.5">
                                <span
                                    class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("not_found_logs.requested_url") }}
                                </span>
                                <p
                                    class="theme-heading break-all font-mono text-xs font-semibold"
                                >
                                    {{ log.requested_url }}
                                </p>
                            </div>

                            <div class="px-3 py-2.5">
                                <span
                                    class="theme-text-muted mb-0.5 block text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("not_found_logs.referrer_url") }}
                                </span>
                                <a
                                    v-if="safeExternalUrl"
                                    :href="safeExternalUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="theme-heading break-all font-mono text-xs font-semibold hover:underline"
                                >
                                    {{ log.referrer_url }}
                                </a>
                                <p
                                    v-else-if="log.referrer_url"
                                    class="theme-text-muted break-all font-mono text-xs"
                                >
                                    {{ log.referrer_url }}
                                </p>
                                <span
                                    v-else
                                    class="text-xs italic text-slate-400"
                                >
                                    {{ t("not_found_logs.not_provided") }}
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- Client -->
                    <section
                        class="rounded-[3px] border border-slate-200 dark:border-slate-700"
                    >
                        <header
                            class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60"
                        >
                            <span
                                class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.client") }}
                            </span>
                        </header>
                        <div class="px-3 py-2.5">
                            <span
                                class="theme-text-muted mb-1 block text-[10px] font-semibold uppercase tracking-wider"
                            >
                                {{ t("not_found_logs.raw_user_agent") }}
                            </span>
                            <p
                                v-if="log.user_agent"
                                class="break-all rounded-[3px] border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-mono text-xs leading-relaxed text-slate-700 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-300"
                            >
                                {{ log.user_agent }}
                            </p>
                            <span v-else class="text-xs italic text-slate-400">
                                {{ t("not_found_logs.not_provided") }}
                            </span>
                        </div>
                    </section>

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
                            class="grid grid-cols-2 gap-px bg-slate-200 text-xs dark:bg-slate-700"
                        >
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.id") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                    #{{ log.id }}
                                </dd>
                            </div>
                            <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                <dt
                                    class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider"
                                >
                                    {{ t("activity.causer_id") }}
                                </dt>
                                <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                    {{ log.user_id || "—" }}
                                </dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
