import Flatpickr from "flatpickr";
import "flatpickr/dist/flatpickr.css";
import darkTheme from "flatpickr/dist/themes/dark.css?inline";

export default {
    install: (app) => {
        window.Flatpickr = Flatpickr;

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

        app.config.globalProperties.$emitter.on("change-theme", (theme) => {
            changeTheme(theme);
        });
    },
};
