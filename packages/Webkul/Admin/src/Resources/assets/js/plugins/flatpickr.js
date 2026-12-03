import Flatpickr from "flatpickr";
import "flatpickr/dist/flatpickr.css";
import darkTheme from "flatpickr/dist/themes/dark.css?inline";
import { Spanish } from "flatpickr/dist/l10n/es.js";
import { Arabic } from "flatpickr/dist/l10n/ar.js";
import { Persian } from "flatpickr/dist/l10n/fa.js";
import { Turkish } from "flatpickr/dist/l10n/tr.js";

export default {
    install: () => {
        window.Flatpickr = Flatpickr;

        const setLocaleFromLang = () => {
            const lang = document.documentElement.lang || "en";

            const localeMap = {
                es: Spanish,
                ar: Arabic,
                fa: Persian,
                tr: Turkish
            };

            const locale = localeMap[lang] || null;

            if (locale) {
                window.Flatpickr.localize(locale);
            }
        };

        setLocaleFromLang();

        const changeTheme = (theme) => {
            document.getElementById('flatpickr')?.remove();

            if (theme !== 'dark') {
                return;
            }

            // dark.css overrides the global .flatpickr-calendar rules, so it is attached only while dark is active.
            const styleElement = document.createElement("style");

            styleElement.textContent = darkTheme;
            styleElement.id = 'flatpickr';

            document.head.appendChild(styleElement);
        };

        const currentTheme = document.documentElement.classList.contains("dark")
            ? "dark"
            : "light";

        changeTheme(currentTheme);

        window.emitter.on("change-theme", (theme) => changeTheme(theme));
    },
};
