import { createI18n } from "vue-i18n";

const catalogModules = import.meta.glob("./locales/*.json", {
    eager: true,
    import: "default",
});

const messages = Object.fromEntries(
    Object.entries(catalogModules).map(([path, catalog]) => [
        path.split("/").at(-1).replace(/\.json$/, ""),
        catalog,
    ]),
);

export const hasLocale = (locale) =>
    Object.prototype.hasOwnProperty.call(
        messages,
        String(locale || "vi").replace("_", "-"),
    );

export const i18n = createI18n({
    legacy: false,
    locale: "vi",
    fallbackLocale: "vi",
    messages,
    globalInjection: true,
});

export function translateCatalogText(value) {
    if (typeof value !== "string" || i18n.global.locale.value !== "en") return value;
    const entries = Object.entries(i18n.global.messages.value.vi?.client || {});
    const key = entries.find(([, text]) => text === value)?.[0];
    return key ? i18n.global.t(`client.${key}`) : value;
}

export async function setLocale(locale) {
    const code = String(locale || "vi").replace("_", "-");
    const activeLocale = hasLocale(code) ? code : "vi";
    i18n.global.locale.value = activeLocale;
    document.documentElement.lang = activeLocale;
    localStorage.setItem("client-locale", activeLocale);
    return activeLocale;
}
