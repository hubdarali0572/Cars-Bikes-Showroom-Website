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

const photoUrl = computed(
    () => props.team?.photo ?? props.team?.image ?? null,
);

const skills = computed(() =>
    Array.isArray(props.team?.skills) ? props.team.skills : [],
);

const hasExperience = computed(
    () =>
        props.team?.experience_years !== null &&
        props.team?.experience_years !== undefined,
);

// Rich text fields: show stored HTML only when something is actually there
const hasDesignation = computed(() => !!plainText(props.team?.designation));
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

                <div
                    v-if="team"
                    class="theme-modal-panel !w-[calc(100vw-2rem)] !max-w-xl max-h-[95vh] flex flex-col"
                    role="dialog"
                    aria-modal="true"
                >
                    <!-- Header -->
                    <div class="theme-modal-header">
                        <h3 class="theme-modal-title">{{ t("teams.view_title") }}</h3>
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

                    <!-- Body: compact, fits without scrolling (scrolls only on very small screens) -->
                    <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-3 text-center">
                        <!-- Photo keeps its own shape, so no empty bands -->
                        <img
                            v-if="photoUrl"
                            :src="photoUrl"
                            :alt="plainText(team.name)"
                           class="mx-auto block h-[22vh] max-h-[22vh] w-auto max-w-full rounded-md object-cover"
                        />
                        <div v-else class="mx-auto flex h-40 w-40 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800">
                            {{ plainText(team.name).charAt(0) }}
                        </div>

                        <div>
                            <div class="theme-heading rich-content text-xl font-bold leading-tight [overflow-wrap:anywhere]" v-html="team.name" />
                            <div v-if="hasDesignation" class="rich-content text-sm font-semibold text-indigo-600 dark:text-indigo-300" v-html="team.designation" />
                        </div>

                        <!-- Skills -->
                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                            <span class="theme-heading text-xs font-bold">{{ t("teams.skills") }}:</span>
                            <span
                                v-for="(skill, index) in skills"
                                :key="`${skill}-${index}`"
                                class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300"
                            >
                                {{ skill }}
                            </span>
                            <span v-if="!skills.length" class="text-xs italic text-slate-400">{{ t("teams.no_skills") }}</span>
                        </div>

                        <!-- Bio: first 3 lines -->
                        <div
                            v-if="hasBio"
                            class="rich-content line-clamp-3 text-start text-sm leading-snug text-slate-700 dark:text-slate-300 [overflow-wrap:anywhere]"
                            v-html="team.bio"
                        />
                    </div>

                    <!-- Footer -->
                    <div class="theme-modal-footer !py-2">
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
            </div>
        </Transition>
    </Teleport>
</template>