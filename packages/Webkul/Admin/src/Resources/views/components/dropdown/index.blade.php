@props(['position' => 'bottom-left'])

<v-dropdown position="{{ $position }}" {{ $attributes->merge(['class' => 'relative']) }}>
    @isset($toggle)
        {{ $toggle }}

        <template v-slot:toggle>
            {{ $toggle }}
        </template>
    @endisset

    @isset($content)
        <template #content="{ isActive, positionStyles, panelId, toggleLabelId }">
            <div
                {{ $content->attributes->merge(['class' => 'absolute z-10 w-max rounded bg-white py-5 shadow-[0px_10px_20px_0px_#0000001F] dark:bg-gray-900 border border-gray-300 dark:border-gray-800']) }}
                role="dialog"
                :id="panelId"
                :aria-labelledby="toggleLabelId"
                :style="positionStyles"
                v-show="isActive"
            >
                {{ $content }}
            </div>
        </template>
    @endisset

    @isset($menu)
        <template #menu="{ isActive, positionStyles, panelId, toggleLabelId }">
            <ul
                role="menu"
                :id="panelId"
                :aria-labelledby="toggleLabelId"
                {{ $menu->attributes->merge(['class' => 'absolute z-10 w-max rounded bg-white py-4 shadow-[0px_10px_20px_0px_#0000001F] dark:bg-gray-900']) }}
                :style="positionStyles"
                v-show="isActive"
            >
                {{ $menu }}
            </ul>
        </template>
    @endisset
</v-dropdown>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-dropdown-template"
    >
        <div data-dropdown-root @keydown="onKeydown">
            <div
                class="flex select-none items-center"
                ref="toggleBlock"
                :role="hasToggleControl ? undefined : 'button'"
                :tabindex="hasToggleControl ? undefined : 0"
                :aria-haspopup="hasToggleControl ? undefined : popupRole()"
                :aria-expanded="hasToggleControl ? undefined : (isActive ? 'true' : 'false')"
                :aria-controls="hasToggleControl ? undefined : menuId"
                :aria-label="hasToggleControl ? undefined : (ariaLabel || undefined)"
                @click="toggle()"
                @keydown="onToggleKeydown"
            >
                <slot name="toggle"></slot>
            </div>

            <transition
                tag="div"
                name="dropdown"
                enter-active-class="transition duration-100 ease-out"
                enter-from-class="scale-95 transform opacity-0"
                enter-to-class="scale-100 transform opacity-100"
                leave-active-class="transition duration-75 ease-in"
                leave-from-class="scale-100 transform opacity-100"
                leave-to-class="scale-95 transform opacity-0"
            >
                <div>
                    <slot
                        name="content"
                        :position-styles="positionStyles"
                        :is-active="isActive"
                        :panel-id="menuId"
                        :toggle-label-id="toggleLabelId"
                    ></slot>

                    <slot
                        name="menu"
                        :position-styles="positionStyles"
                        :is-active="isActive"
                        :panel-id="menuId"
                        :toggle-label-id="toggleLabelId"
                    ></slot>
                </div>
            </transition>
        </div>
    </script>

    <script type="module">
        let dropdownSequence = 0;

        app.component('v-dropdown', {
            template: '#v-dropdown-template',

            props: {
                position: String,

                closeOnClick: {
                    type: Boolean,
                    required: false,
                    default: true
                },

                ariaLabel: {
                    type: String,
                    required: false,
                    default: ''
                },
            },

            data() {
                return {
                    toggleBlockWidth: 0,

                    toggleBlockHeight: 0,

                    isActive: false,

                    menuId: 'dropdown-menu-' + (++dropdownSequence),

                    toggleLabelId: '',

                    hasToggleControl: false,

                    toggleControl: null,
                };
            },

            created() {
                window.addEventListener('click', this.handleFocusOut);
            },

            mounted() {
                this.toggleBlockWidth = this.$refs.toggleBlock.clientWidth;

                this.toggleBlockHeight = this.$refs.toggleBlock.clientHeight;

                this.syncToggleControl();
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleFocusOut);
            },

            computed: {
                positionStyles() {
                    switch (this.position) {
                        case 'bottom-left':
                            return [
                                `min-width: ${this.toggleBlockWidth}px`,
                                `top: ${this.toggleBlockHeight}px`,
                                'left: 0',
                            ];

                        case 'bottom-right':
                            return [
                                `min-width: ${this.toggleBlockWidth}px`,
                                `top: ${this.toggleBlockHeight}px`,
                                'right: 0',
                            ];

                        case 'top-left':
                            return [
                                `min-width: ${this.toggleBlockWidth}px`,
                                `bottom: ${this.toggleBlockHeight*2}px`,
                                'left: 0',
                            ];

                        case 'top-right':
                            return [
                                `min-width: ${this.toggleBlockWidth}px`,
                                `bottom: ${this.toggleBlockHeight*2}px`,
                                'right: 0',
                            ];

                        default:
                            return [
                                `min-width: ${this.toggleBlockWidth}px`,
                                `top: ${this.toggleBlockHeight}px`,
                                'left: 0',
                            ];
                    }
                },
            },

            methods: {
                toggle() {
                    this.isActive = ! this.isActive;
                    this.syncToggleControl();

                    if (this.isActive) {
                        this.$nextTick(() => this.focusFirstItem());
                    }
                },

                close(returnFocus = false) {
                    this.isActive = false;
                    this.syncToggleControl();

                    if (returnFocus) {
                        this.focusToggle();
                    }
                },

                handleFocusOut(e) {
                    if (! this.$el.contains(e.target) || (this.closeOnClick && this.$el.children[1].contains(e.target))) {
                        const origin = e.target instanceof Element
                            ? e.target.closest('[data-dropdown-root]')
                            : null;

                        this.close(e.detail === 0 && origin === this.$el && this.isActive);
                    }
                },

                popupRole() {
                    return this.$slots.menu ? 'menu' : 'dialog';
                },

                syncToggleControl() {
                    const block = this.$refs.toggleBlock;

                    if (! block) {
                        return;
                    }

                    const control = block.querySelector('button, a[href], input, select, textarea, [role="button"]');

                    this.toggleControl = control || null;
                    this.hasToggleControl = Boolean(control);

                    const toggle = control || block;

                    if (! toggle.id) {
                        toggle.id = this.menuId + '-toggle';
                    }

                    this.toggleLabelId = toggle.id;

                    if (this.ariaLabel && ! toggle.hasAttribute('aria-label') && ! toggle.getAttribute('aria-labelledby')) {
                        toggle.setAttribute('aria-label', this.ariaLabel);
                    }

                    if (! control) {
                        return;
                    }

                    control.setAttribute('aria-haspopup', this.popupRole());
                    control.setAttribute('aria-expanded', this.isActive ? 'true' : 'false');
                    control.setAttribute('aria-controls', this.menuId);
                },

                focusToggle() {
                    const target = this.toggleControl || this.$refs.toggleBlock;

                    if (target) {
                        target.focus();
                    }
                },

                focusableItems() {
                    if (! this.$el || ! this.$refs.toggleBlock) {
                        return [];
                    }

                    return Array.from(
                        this.$el.querySelectorAll('a[href], button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [role="menuitem"], [tabindex]:not([tabindex="-1"])')
                    )
                        .filter((el) => ! this.$refs.toggleBlock.contains(el))
                        .filter((el) => el.offsetParent !== null);
                },

                focusFirstItem() {
                    const items = this.focusableItems();

                    if (items.length) {
                        items[0].focus();
                    }
                },

                onToggleKeydown(event) {
                    if (event.key !== 'Enter' && event.key !== ' ') {
                        return;
                    }

                    if (event.defaultPrevented) {
                        return;
                    }

                    const target = event.target;

                    if (target !== this.$refs.toggleBlock && target.closest && target.closest('button, a[href], input, select, textarea')) {
                        return;
                    }

                    event.preventDefault();

                    this.toggle();
                },

                onKeydown(event) {
                    const origin = event.target instanceof Element
                        ? event.target.closest('[data-dropdown-root]')
                        : null;

                    if (event.defaultPrevented) {
                        return;
                    }

                    if (
                        (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Tab')
                        && origin
                        && origin !== this.$el
                    ) {
                        const nestedOpen = Boolean(origin.querySelector('[aria-expanded="true"]'));

                        if (nestedOpen) {
                            return;
                        }
                    }

                    if (event.key === 'Escape' && this.isActive) {
                        event.preventDefault();
                        event.stopPropagation();
                        this.close(true);

                        return;
                    }

                    if (event.key === 'Tab') {
                        if (this.isActive && this.$slots.menu) {
                            event.preventDefault();

                            this.close(true);
                        }

                        return;
                    }

                    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
                        return;
                    }

                    if (! this.isActive) {
                        const target = event.target;

                        if (target === this.$refs.toggleBlock || this.$refs.toggleBlock.contains(target)) {
                            event.preventDefault();

                            this.toggle();
                        }

                        return;
                    }

                    const items = this.focusableItems();

                    if (! items.length) {
                        return;
                    }

                    event.preventDefault();

                    const current = items.indexOf(document.activeElement);
                    const next = event.key === 'ArrowDown'
                        ? (current + 1) % items.length
                        : (current <= 0 ? items.length - 1 : current - 1);

                    items[next].focus();
                },
            },
        });
    </script>
@endPushOnce
