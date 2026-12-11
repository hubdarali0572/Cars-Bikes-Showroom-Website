<script setup>
import ApplicationLogo from "@/Components/ApplicationLogo.vue";
import LanguageSwitcher from "@/Components/LanguageSwitcher.vue";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { useDarkMode } from "@/composables/useDarkMode";
import { useI18n } from "@/composables/useI18n";

defineProps({
    authSimple: {
        type: Boolean,
        default: false,
    },
});

const { isDark, toggleDarkMode } = useDarkMode();
const { t } = useI18n();

const highlights = computed(() => [
        t("auth.highlight_sleep_tracking"),
        t("auth.highlight_sleep_quality"),
        t("auth.highlight_sleep_habits"),
        t("auth.highlight_relaxing_sounds"),
        t("auth.highlight_meditation"),
        t("auth.highlight_bedtime_stories"),
        t("auth.highlight_wellness"),
        t("auth.highlight_sleep_reminders"),
        t("auth.highlight_sleep_sounds"),
        t("auth.highlight_sleep_relaxation"),
]);
</script>

<template>
    <div
        class="theme-app-bg theme-guest-shell flex w-full max-w-[100vw] flex-col overflow-hidden lg:flex-row"
        :class="
            authSimple
                ? 'fixed inset-0 z-50 h-dvh max-h-dvh'
                : 'min-h-screen'
        "
    >
        <!-- Branding panel (desktop only) -->
        <div
            class="theme-guest-brand hidden h-full w-full overflow-hidden lg:flex lg:w-1/2"
        >
            <div
                class="relative z-10 flex w-full flex-col justify-between p-8 xl:p-12"
            >
                <Link :href="route('login')" class="flex w-fit items-center gap-3">
                    <ApplicationLogo class="h-16 w-auto shrink-0" />
                </Link>

                <div class="max-w-md">
                    <h1
                        class="mt-3 text-2xl font-extrabold leading-tight tracking-tight xl:text-3xl"
                    >
                        {{ t("auth.guest_heading") }}
                    </h1>
                    <p
                        class="theme-guest-brand-muted mt-3 text-sm leading-relaxed"
                    >
                        {{ t("auth.guest_text") }}
                    </p>

                    <ul class="mt-6 space-y-2.5">
                        <li
                            v-for="item in highlights"
                            :key="item"
                            class="theme-guest-brand-muted flex items-center gap-3 text-sm"
                        >
                            <span
                                class="flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-[var(--color-accent)]/20"
                            >
                                <svg
                                    class="h-3 w-3"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="3"
                                        d="M5 13l4 4L19 7"
                                    />
                                </svg>
                            </span>
                            {{ item }}
                        </li>
                    </ul>
                </div>

                <p class="theme-guest-brand-faint text-xs">
                    &copy; {{ new Date().getFullYear() }}
                    {{ t("app.brand") }} {{ t("app.platform") }}
                </p>
            </div>
        </div>

        <!-- Form panel -->
        <div
            class="theme-guest-form flex min-h-0 w-full min-w-0 flex-1 flex-col overflow-hidden"
            :class="authSimple ? 'h-full' : 'min-h-screen'"
        >
            <header
                class="flex shrink-0 items-center justify-between gap-2 px-4 sm:px-6 lg:px-8"
                :class="authSimple ? 'py-3' : 'py-4 sm:py-5 lg:px-10'"
            >
                <Link
                    :href="route('login')"
                    class="flex min-w-0 items-center gap-2 lg:invisible lg:pointer-events-none"
                    :aria-label="t('app.brand')"
                >
                    <ApplicationLogo
                        class="theme-icon-brand h-16 w-16 shrink-0 sm:h-20 sm:w-20"
                    />
                    <span class="theme-heading truncate text-sm font-bold">{{
                        t("app.brand")
                    }}</span>
                </Link>

                <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                    <LanguageSwitcher />

                    <template v-if="!authSimple">
                        <Link
                            :href="route('login')"
                            class="theme-header-control theme-header-control-icon sm:hidden"
                            :aria-label="t('public.back_home')"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.75"
                                    d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"
                                />
                            </svg>
                        </Link>
                        <button
                            type="button"
                            class="theme-header-control theme-header-control-icon"
                            :aria-label="
                                isDark
                                    ? t('header.light_mode')
                                    : t('header.dark_mode')
                            "
                            @click="toggleDarkMode"
                        >
                            <svg
                                v-if="isDark"
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"
                                />
                            </svg>
                            <svg
                                v-else
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"
                                />
                            </svg>
                        </button>
                    </template>
                </div>
            </header>

            <main
                class="theme-guest-auth-main flex min-h-0 flex-1 justify-center px-4 sm:px-6 lg:px-8"
                :class="
                    authSimple
                        ? 'items-center overflow-y-auto py-3 sm:py-2'
                        : 'items-start overflow-x-hidden pb-8 pt-2 sm:items-center sm:pb-10 lg:px-10'
                "
            >
                <div
                    class="w-full min-w-0 max-w-md"
                    :class="{ 'theme-guest-auth-simple': authSimple }"
                >
                    <div
                        class="theme-guest-card"
                        :class="{ 'theme-guest-card-compact': authSimple }"
                    >
                        <slot />
                    </div>
                </div>
            </main>
        </div>
    </div>
</template>
