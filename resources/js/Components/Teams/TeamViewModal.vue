<script setup>
import { computed, onMounted, onUnmounted, watch } from "vue";
import { useI18n } from "@/composables/useI18n";
import { plainText } from "@/utils/plainText";

const props = defineProps({
    show: { type: Boolean, default: false },
    team: { type: Object, default: null },
});

const emit = defineEmits(["close", "edit"]);
const { t } = useI18n();

const handleKeydown = (event) => {
    if (event.key === "Escape" && props.show) {
        emit("close");
    }
};

watch(
    () => props.show,
    (isOpen) => {
        document.body.style.overflow = isOpen ? "hidden" : "";
    },
);

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
    if (props.show) {
        document.body.style.overflow = "hidden";
    }
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    document.body.style.overflow = "";
});

const isInactive = computed(() => props.team?.status_checking === "inactive");
const publishedAtText = computed(() =>
    props.team?.published_at
        ? String(props.team.published_at).replace("T", " ")
        : "",
);

const photoUrl = computed(
    () => props.team?.photo ?? props.team?.image ?? null,
);

const skills = computed(() =>
    Array.isArray(props.team?.skills) ? props.team.skills : [],
);

const createdAtText = computed(() => props.team?.created_at ?? "");
const updatedAtText = computed(() => props.team?.updated_at ?? "");

const hasExperience = computed(
    () =>
        props.team?.experience_years !== null &&
        props.team?.experience_years !== undefined,
);

// Rich text fields: show stored HTML only when something is actually there
const hasDesignation = computed(() => !!plainText(props.team?.designation));
const hasDepartment = computed(() => !!plainText(props.team?.department));
const hasBio = computed(() => !!plainText(props.team?.bio));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="theme-modal-overlay lg:ps-64">
                <div class="theme-modal-backdrop" @click="emit('close')"></div>

                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div
                        v-if="show && team"
                        class="theme-modal-panel !w-[calc(100vw-2rem)] lg:!w-[calc(100vw-10rem)] !max-w-[70rem] max-h-[90vh] flex flex-col"
                        role="dialog"
                        aria-modal="true"
                    >
                        <!-- Header -->
                        <div class="theme-modal-header">
                            <h3 class="theme-modal-title">
                                {{ t("teams.view_title") }}
                            </h3>
                            <button
                                type="button"
                                class="theme-modal-close"
                                :aria-label="t('common.close')"
                                @click="emit('close')"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="space-y-3 overflow-y-auto p-4 max-h-[calc(90vh-7rem)]">
                            <!-- Photo + Name + badges -->
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-[3px] border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        v-if="photoUrl"
                                        :src="photoUrl"
                                        :alt="plainText(team.name)"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-400 dark:text-slate-500"
                                    >
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                                            />
                                        </svg>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <!-- Name: stored HTML renders here -->
                                    <div
                                        class="theme-heading rich-content text-base font-bold leading-snug tracking-tight break-words [overflow-wrap:anywhere]"
                                        v-html="team.name"
                                    />
                                    <!-- Designation: stored HTML renders here -->
                                    <div
                                        v-if="hasDesignation"
                                        class="theme-text-muted rich-content text-xs font-medium break-words [overflow-wrap:anywhere]"
                                        v-html="team.designation"
                                    />
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[11px] font-semibold"
                                            :class="{
                                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': team.status === 'published',
                                                'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': team.status === 'scheduled',
                                                'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300': team.status === 'draft',
                                            }"
                                        >
                                            {{ t(`teams.status_${team.status}`) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Details grid -->
                            <dl
                                class="grid grid-cols-2 gap-px overflow-hidden rounded-[3px] border border-slate-200 bg-slate-200 text-xs dark:border-slate-700 dark:bg-slate-700 sm:grid-cols-4"
                            >
                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.slug") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 truncate font-mono font-semibold" :title="team.slug">
                                        {{ team.slug || "—" }}
                                    </dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.department") }}
                                    </dt>
                                    <!-- Department: stored HTML renders here -->
                                    <dd
                                        v-if="hasDepartment"
                                        class="theme-heading rich-content mt-0.5 font-semibold break-words [overflow-wrap:anywhere]"
                                        v-html="team.department"
                                    />
                                    <dd v-else class="theme-heading mt-0.5 font-semibold">—</dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.experience_years") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ hasExperience ? `${team.experience_years} ${t("teams.years_short")}` : "—" }}
                                    </dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.published_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ publishedAtText || "—" }}
                                    </dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.email") }}
                                    </dt>
                                    <dd class="mt-0.5 truncate font-semibold">
                                        <a
                                            v-if="team.email"
                                            :href="`mailto:${team.email}`"
                                            class="theme-heading hover:underline"
                                            :title="team.email"
                                        >
                                            {{ team.email }}
                                        </a>
                                        <span v-else class="theme-heading">—</span>
                                    </dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.linkedin_url") }}
                                    </dt>
                                    <dd class="mt-0.5 truncate font-semibold">
                                        <a
                                            v-if="team.linkedin_url"
                                            :href="team.linkedin_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="theme-heading hover:underline"
                                            :title="team.linkedin_url"
                                        >
                                            {{ team.linkedin_url }}
                                        </a>
                                        <span v-else class="theme-heading">—</span>
                                    </dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.created_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ createdAtText || "—" }}
                                    </dd>
                                </div>

                                <div class="bg-white px-3 py-2 dark:bg-slate-900">
                                    <dt class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.updated_at") }}
                                    </dt>
                                    <dd class="theme-heading mt-0.5 font-mono font-semibold">
                                        {{ updatedAtText || "—" }}
                                    </dd>
                                </div>
                            </dl>

                            <!-- Skills -->
                            <section class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.skills") }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5">
                                    <div v-if="skills.length" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="(skill, index) in skills"
                                            :key="`${skill}-${index}`"
                                            class="inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                                        >
                                            {{ skill }}
                                        </span>
                                    </div>
                                    <span v-else class="text-xs italic text-slate-400">
                                        {{ t("teams.no_skills") }}
                                    </span>
                                </div>
                            </section>

                            <!-- Bio: stored HTML renders here -->
                            <section v-if="hasBio" class="rounded-[3px] border border-slate-200 dark:border-slate-700">
                                <header class="border-b border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900/60">
                                    <span class="theme-text-muted text-[10px] font-semibold uppercase tracking-wider">
                                        {{ t("teams.bio") }}
                                    </span>
                                </header>
                                <div class="px-3 py-2.5 text-sm">
                                    <div
                                        class="rich-content break-words leading-relaxed text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                                        v-html="team.bio"
                                    />
                                </div>
                            </section>
                        </div>

                        <!-- Footer -->
                        <div class="theme-modal-footer">
                            <button type="button" class="theme-btn-secondary text-xs" @click="emit('close')">
                                {{ t("common.close") }}
                            </button>
                            <button
                                type="button"
                                class="theme-btn-primary text-xs"
                                @click="
                                    emit('edit', team);
                                    emit('close');
                                "
                            >
                                {{ t("teams.edit") }}
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>