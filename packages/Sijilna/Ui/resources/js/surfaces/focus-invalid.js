// Public surfaces render errors through the shared field primitives; when a
// submit comes back invalid the first errored control is scrolled to and
// focused so a keyboard or screen-reader user lands on it (blueprint §G.5).
export function focusFirstInvalid() {
    document.addEventListener('submit', () => {
        window.setTimeout(() => {
            const error = document.querySelector('.t-field__error, .t-input--error');

            if (! error) {
                return;
            }

            const field = error.closest('.t-field') || error.parentElement;
            const control = field ? field.querySelector('input, select, textarea') : null;

            if (control) {
                control.focus({ preventScroll: true });
            }

            (field || error).scrollIntoView({ block: 'center', behavior: 'smooth' });
        }, 150);
    }, true);
}
