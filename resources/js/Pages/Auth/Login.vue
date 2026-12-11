<script setup>
import { ref, onMounted, onUnmounted } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import Checkbox from "@/Components/Checkbox.vue";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const captchaContainer = ref(null);
const showPassword = ref(false);
const recaptchaScriptId = "google-recaptcha-explicit";
let recaptchaWidgetId = null;

const form = useForm({
    email: "",
    password: "",
    remember: false,
    "g-recaptcha-response": "",
});

const renderCaptcha = () => {
    if (!captchaContainer.value || !window.grecaptcha) {
        return;
    }

    window.grecaptcha.ready(() => {
        if (
            !captchaContainer.value ||
            captchaContainer.value.dataset.rendered ||
            !usePage().props.recaptcha_site_key
        ) {
            return;
        }

        try {
            recaptchaWidgetId = window.grecaptcha.render(captchaContainer.value, {
                sitekey: usePage().props.recaptcha_site_key,
                callback: (response) => {
                    form["g-recaptcha-response"] = response;
                },
                "expired-callback": () => {
                    form["g-recaptcha-response"] = "";
                },
                "error-callback": () => {
                    form["g-recaptcha-response"] = "";
                },
            });
            captchaContainer.value.dataset.rendered = "true";
        } catch {
            // Ignore render failures (e.g. script not fully ready) to keep console clean.
        }
    });
};

const loadRecaptcha = () => {
    if (window.grecaptcha) {
        renderCaptcha();
        return;
    }

    const existing = document.getElementById(recaptchaScriptId);
    if (existing) {
        existing.addEventListener("load", renderCaptcha, { once: true });
        return;
    }

    const script = document.createElement("script");
    script.id = recaptchaScriptId;
    script.src = "https://www.google.com/recaptcha/api.js?render=explicit";
    script.async = true;
    script.defer = true;
    script.onload = renderCaptcha;
    document.head.appendChild(script);
};

onMounted(() => {
    loadRecaptcha();
});

onUnmounted(() => {
    // Keep the script cached for back-navigation; widget node is destroyed with the page.
});

const submit = () => {
    form.post(route("login.store"), {
        onFinish: () => {
            form.reset("password");
            if (
                window.grecaptcha &&
                typeof window.grecaptcha.reset === "function" &&
                recaptchaWidgetId !== null
            ) {
                try {
                    window.grecaptcha.reset(recaptchaWidgetId);
                } catch {
                    // Ignore reset failures if the widget is not available.
                }
            }
            form["g-recaptcha-response"] = "";
        },
    });
};
</script>

<template>
    <GuestLayout auth-simple>
        <Head :title="t('auth.login')" />

        <!-- Icon + Heading -->
        <div class="mb-5 text-center">
            <div class="theme-auth-icon-box-sm">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
            </div>
            <h2 class="theme-heading text-lg font-bold tracking-tight sm:text-xl">
                {{ t("auth.login_title") }}
            </h2>
            <p class="theme-text-muted mt-1 text-xs sm:text-sm">
                {{ t("auth.login_subtitle") }}
            </p>
        </div>

        <!-- Password reset success alert -->
        <div v-if="status" class="theme-auth-success">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span>{{ status }}</span>
        </div>

        <form @submit.prevent="submit" class="space-y-3.5">
            <!-- Email -->
            <div>
                <InputLabel for="email" :value="t('auth.email')" />
                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5"
                    v-model="form.email"
                    required
                    autofocus
                    :placeholder="t('auth.placeholder_email')"
                    autocomplete="username"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <InputLabel for="password" :value="t('auth.password')" />

                <div class="mt-1.5 relative">
                    <TextInput
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        class="pr-11"
                        v-model="form.password"
                        required
                        placeholder="••••••••"
                        autocomplete="current-password"
                    />
                    <button
                        type="button"
                        class="theme-text-muted absolute inset-y-0 right-0 flex items-center pr-3 transition-colors hover:text-[var(--color-heading)] focus:outline-none"
                        @click="showPassword = !showPassword"
                        :aria-label="
                            showPassword
                                ? t('auth.hide_password')
                                : t('auth.show_password')
                        "
                    >
                        <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.644C3.483 8.613 8.242 4.5 12 4.5c3.758 0 8.517 4.113 9.964 7.178.07.147.07.315 0 .462-1.447 3.065-4.206 7.178-9.964 7.178-3.758 0-8.517-4.113-9.964-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <!-- Remember me and password reset -->
            <div class="flex items-center justify-between gap-3">
                <label class="flex min-w-0 cursor-pointer items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-slate-600 select-none dark:text-slate-400">
                        {{ t("auth.remember") }}
                    </span>
                </label>
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="theme-link shrink-0 text-xs"
                >
                    {{ t("auth.forgot") }}
                </Link>
            </div>

            <!-- reCAPTCHA -->
            <div class="min-w-0">
                <!-- <InputLabel for="recaptcha" :value="t('auth.verification')" class="text-xs" /> -->
                <div class="w-full min-w-0">
                    <div
                        ref="captchaContainer"
                        class="origin-top-left scale-[0.82] sm:scale-[0.9]"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors['g-recaptcha-response']"
                    />
                </div>
            </div>

            <!-- Social sign-in -->
            <!-- <div class="grid grid-cols-2 gap-3">
                <a
                    :href="route('google.login')"
                    class="flex min-h-[var(--control-height)] min-w-0 w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-2 py-2.5 text-[11px] font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" class="h-5 w-5 flex-shrink-0">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                        <path fill="none" d="M0 0h48v48H0z"/>
                    </svg>
                    Sign in with Google
                </a>
                <a
                    :href="route('facebook.redirect')"
                    class="flex min-h-[var(--control-height)] min-w-0 w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-2 py-2.5 text-[11px] font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5 flex-shrink-0" aria-hidden="true">
                        <path fill="#1877F2" d="M24 12a12 12 0 1 0-13.875 11.85v-8.38H7.08V12h3.045V9.36c0-3.006 1.79-4.667 4.53-4.667 1.312 0 2.685.234 2.685.234v2.953h-1.512c-1.49 0-1.953.925-1.953 1.874V12h3.324l-.532 3.47h-2.792v8.38A12.002 12.002 0 0 0 24 12Z"/>
                        <path fill="#fff" d="M16.667 15.47 17.2 12h-3.324V9.754c0-.95.464-1.874 1.953-1.874h1.512V4.927s-1.373-.234-2.685-.234c-2.74 0-4.53 1.66-4.53 4.667V12H7.08v3.47h3.045v8.38a12.11 12.11 0 0 0 3.75 0v-8.38h2.792Z"/>
                    </svg>
                    <span class="truncate">Sign in with Facebook</span>
                </a>
            </div> -->

            <!-- Submit -->
            <div>
                <PrimaryButton class="w-full py-2.5" :disabled="form.processing">
                    <span v-if="form.processing" class="flex items-center justify-center gap-2">
                        <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ t("auth.logging_in") }}
                    </span>
                    <span v-else>{{ t("auth.login") }}</span>
                </PrimaryButton>
            </div>
        </form>

        <!-- Footer link -->
        <div class="theme-border mt-4 border-t pt-4 text-center">
            <p class="theme-text-muted text-sm">
                {{ t("auth.no_account") }}
                <Link
                    :href="route('register')"
                    class="theme-link hover:underline"
                >
                    {{ t("auth.register") }}
                </Link>
            </p>
        </div>
    </GuestLayout>
</template>
