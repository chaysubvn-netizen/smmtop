import "./bootstrap";
import "../css/app.css";
import "ant-design-vue/dist/reset.css";
import { createApp, h, nextTick, ref } from "vue";
import { createInertiaApp, router } from "@inertiajs/vue3";
import Antd, { message, Spin } from "ant-design-vue";
import { i18n, setLocale, translateCatalogText } from "./i18n";
const applySavedTheme = () => {
    const isDark = localStorage.getItem("app-theme") === "dark";
    const mode = isDark ? "dark" : "light";
    localStorage.setItem("theme", mode);
    document.documentElement.classList.toggle("dark-theme", isDark);
    document.documentElement.setAttribute("data-pc-theme", mode);
    document.documentElement.style.colorScheme = mode;
    if (document.body) {
        document.body.setAttribute("data-pc-theme", mode);
        document.body.setAttribute("data-bs-theme", mode);
    }
};
applySavedTheme();
document.addEventListener("DOMContentLoaded", applySavedTheme);

message.config({ top: "24px", duration: 3, maxCount: 4 });

const translateMessageContent = async (content) => {
    if (typeof content === "string") return translateCatalogText(content);
    if (content && typeof content === "object" && typeof content.content === "string") {
        return { ...content, content: translateCatalogText(content.content) };
    }
    return content;
};

for (const type of ["success", "error", "warning", "info", "loading"]) {
    const showMessage = message[type].bind(message);
    message[type] = (content, ...args) => {
        let cancelled = false;
        let closeMessage = null;
        translateMessageContent(content).then((translatedContent) => {
            if (!cancelled) closeMessage = showMessage(translatedContent, ...args);
        });
        return () => {
            cancelled = true;
            if (typeof closeMessage === "function") closeMessage();
        };
    };
}
const showFlash = (flash) => {
    if (flash?.success) message.success(flash.success);
    if (flash?.error) message.error(flash.error);
    if (flash?.warning) message.warning(flash.warning);
    if (flash?.info) message.info(flash.info);
};
router.on("success", (event) => showFlash(event.detail.page.props.flash));
router.on("error", (errors) => {
    const first = Object.values(errors.detail.errors || {})[0];
    if (first) message.error(Array.isArray(first) ? first[0] : first);
});

const loadInitialPage = async () => {
    const initialPageScript = document.querySelector(
        'script[data-page="app"][type="application/json"]',
    );
    if (initialPageScript?.textContent) {
        return JSON.parse(initialPageScript.textContent);
    }

    const inertiaRoot = document.getElementById("app");
    if (inertiaRoot?.dataset.page) {
        return JSON.parse(inertiaRoot.dataset.page);
    }

    const response = await fetch(window.location.href, {
        method: "GET",
        credentials: "same-origin",
        headers: {
            Accept: "text/html, application/xhtml+xml",
            "X-Inertia": "true",
            "X-Inertia-Version": window.__INERTIA_VERSION__ || "",
            "X-Requested-With": "XMLHttpRequest",
        },
    });

    if (response.status === 409 && response.headers.get("X-Inertia-Location")) {
        window.location.href = response.headers.get("X-Inertia-Location");
        return new Promise(() => {});
    }

    if (!response.ok) {
        throw new Error(`Không thể tải dữ liệu trang (${response.status})`);
    }

    const contentType = response.headers.get("content-type") || "";
    if (!contentType.includes("application/json")) {
        throw new Error("Máy chủ không trả về dữ liệu Inertia JSON.");
    }

    return response.json();
};

const initialPage = await loadInitialPage();
await setLocale(initialPage.props?.locale || localStorage.getItem("client-locale") || "vi");
createInertiaApp({
    page: initialPage,
    title: (title) => {
        const siteName = window.__SITE_NAME__;
        return title
            ? `${title} | ${siteName}`
            : window.__SEO_TITLE__ || siteName;
    },
    resolve: (name) => {
        const pages = import.meta.glob("./Pages/**/*.vue", { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const loading = ref(true);
        const initialLoadStartedAt = performance.now();
        let navigationTimer;

        router.on("start", () => {
            window.clearTimeout(navigationTimer);
            loading.value = true;
        });
        router.on("finish", () => {
            navigationTimer = window.setTimeout(() => {
                loading.value = false;
            }, 180);
        });

        const vue = createApp({
            setup() {
                nextTick(() => {
                    window.requestAnimationFrame(() => {
                        const elapsed = performance.now() - initialLoadStartedAt;
                        navigationTimer = window.setTimeout(() => {
                            loading.value = false;
                        }, Math.max(0, 850 - elapsed));
                    });
                });

                return () => [
                    h(App, props),
                    loading.value
                        ? h(
                              "div",
                              {
                                  class: "global-loading-overlay",
                                  role: "status",
                                  "aria-live": "polite",
                                  "aria-label": "Đang tải",
                              },
                              [
                                  h("div", { class: "global-loading-box" }, [
                                      h(Spin, { size: "large" }),
                                  ]),
                              ],
                          )
                        : null,
                ];
            },
        });

        vue.config.compilerOptions.isCustomElement = (tag) => tag === 'iconify-icon';
        vue.use(plugin).use(i18n).use(Antd).mount(el);
    },
    progress: false,
});
