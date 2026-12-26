import { nextTick, onBeforeUnmount, watch } from 'vue';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

const trapStack = [];

function resolveTarget(source) {
    if (typeof source === 'function') {
        return source();
    }

    if (source && source.__v_isRef) {
        return source.value;
    }

    return source;
}

export function focusableWithin(container) {
    if (! container) {
        return [];
    }

    return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR))
        .filter((element) => ! element.disabled && element.getAttribute('aria-hidden') !== 'true')
        .filter((element) => element.getClientRects().length > 0);
}

export function useFocusTrap({ container, active, onEscape = null, initialFocus = null, returnFocus = null }) {
    let opener = null;
    let engaged = false;

    function panel() {
        return resolveTarget(container);
    }

    function focusInitial() {
        const root = panel();

        if (! root) {
            return;
        }

        const explicit = resolveTarget(initialFocus);
        const target = (explicit && explicit.isConnected ? explicit : null) || focusableWithin(root)[0] || root;

        target?.focus?.();
    }

    function onKeydown(event) {
        if (! engaged || trapStack[trapStack.length - 1] !== onKeydown) {
            return;
        }

        if (event.key === 'Escape') {
            if (event.defaultPrevented) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            onEscape?.();

            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const root = panel();

        if (! root) {
            return;
        }

        const items = focusableWithin(root);

        if (! items.length) {
            event.preventDefault();
            root.focus?.();

            return;
        }

        const first = items[0];
        const last = items[items.length - 1];
        const current = document.activeElement;

        if (event.shiftKey) {
            if (current === first || ! root.contains(current)) {
                event.preventDefault();
                last.focus();
            }
        } else if (current === last || ! root.contains(current)) {
            event.preventDefault();
            first.focus();
        }
    }

    async function activate() {
        if (engaged) {
            return;
        }

        engaged = true;
        opener = returnFocus ? resolveTarget(returnFocus) : document.activeElement;
        trapStack.push(onKeydown);
        document.addEventListener('keydown', onKeydown, true);

        await nextTick();

        if (engaged) {
            focusInitial();
        }
    }

    function deactivate(restore = true) {
        if (! engaged) {
            return;
        }

        engaged = false;
        document.removeEventListener('keydown', onKeydown, true);

        const index = trapStack.indexOf(onKeydown);

        if (index !== -1) {
            trapStack.splice(index, 1);
        }

        const target = opener;
        opener = null;

        if (restore && target && target.isConnected && typeof target.focus === 'function') {
            target.focus();
        }
    }

    watch(active, (isActive) => {
        if (isActive) {
            activate();
        } else {
            deactivate();
        }
    }, { immediate: true });

    onBeforeUnmount(() => deactivate());

    return { deactivate, focusInitial };
}
