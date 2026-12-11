import "../css/public/public-theme.css";
import "../css/fonts.css";
import "../css/public/public.css";
import "../css/public/public-components.css";
import "../css/public/public-utilities.css";
import "../css/public/public-responsive.css";

import { createInertiaApp, Link, Head } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { createApp, h } from "vue";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";
import { router } from "@inertiajs/vue3";

function applyDocumentLocale(props) {
    const locale = props?.locale || "en";
    const dir = props?.dir || "ltr";
    document.documentElement.lang = locale;
    document.documentElement.dir = dir;
    document.documentElement.setAttribute("translate", "no");
    document.documentElement.classList.toggle("rtl", dir === "rtl");
    document.documentElement.classList.remove("dark");
}

router.on("success", (event) => {
    applyDocumentLocale(event.detail.page.props);
});

const appName = "Technofog Digital Drive";

createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob("./Pages/PublicSite/**/*.vue"),
        ),
    setup({ el, App, props, plugin }) {
        applyDocumentLocale(props.initialPage?.props ?? props);

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .component("Link", Link)
            .component("Head", Head)
            .mount(el);
    },
    progress: {
        color: "#0f766e",
    },
});
