{{--
    A date-range picker: one control showing the selected range, which opens a panel holding the
    common presets alongside a two-month calendar.

    It replaces a pair of start/end inputs. Those made the common case — "last 30 days", "this
    month" — a manual job of picking two dates and knowing what today is, and gave no indication of
    the range as a whole.

    `start` and `end` are emitted as `Y-m-d` strings, which is the shape the dashboard's filters and
    its export URL already use, so nothing downstream has to change.
--}}
<v-date-range-picker {{ $attributes }}>
    {{ $slot }}
</v-date-range-picker>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-date-range-picker-template"
    >
        <div class="t-date-range">
            <!-- The control, showing the range it currently holds. -->
            <button
                type="button"
                class="t-date-range__control"
                data-testid="date-range.control"
                @click.stop="isOpen = ! isOpen"
            >
                <i class="icon-calendar t-date-range__icon"></i>

                <span
                    class="t-date-range__label"
                    v-text="label"
                ></span>

                <i class="icon-down-arrow t-date-range__chevron"></i>
            </button>

            <div
                class="t-date-range__panel"
                v-if="isOpen"
                @click.stop
            >
                <!--
                    The presets. Each one resolves against today, so "Last 30 Days" means the last
                    thirty days whenever it is clicked rather than a range frozen at render time.
                -->
                <div class="t-date-range__presets">
                    <button
                        type="button"
                        class="t-date-range__preset"
                        :data-testid="'date-range.preset.' + preset.key"
                        :class="{ 't-date-range__preset--active': activePreset === preset.key }"
                        v-for="preset in presets"
                        :key="preset.key"
                        @click="applyPreset(preset)"
                        v-text="preset.label"
                    ></button>
                </div>

                <div class="t-date-range__calendar">
                    <!--
                        Two months at once, so a range spanning a boundary is picked in one go.

                        Flatpickr adopts the element it is given as its "input" — marking it
                        `flatpickr-input readonly` and appending the calendar as a sibling. Pointing
                        it at a styled container therefore left that container empty but still
                        padded, showing as a blank block above the months. It is handed a dedicated
                        input instead, so only the calendar occupies the wrapper.

                        That input is hidden with a class rather than `type="hidden"`, which
                        flatpickr rewrites to a text input on adoption — leaving the raw
                        `2026-09-14 to 2026-10-14` value on display above the months. The range is
                        already reported in the footer below.
                    -->
                    <div
                        class="t-date-range__calendar-host"
                        ref="calendarHost"
                    >
                        <input
                            class="t-date-range__input"
                            ref="calendarInput"
                        >
                    </div>

                    <!-- What is currently selected, in the same format the filters carry. -->
                    <div class="t-date-range__footer">
                        <div>
                            <p class="t-date-range__footer-label">
                                @lang('admin::app.dashboard.index.start-date')
                            </p>

                            <p
                                class="t-date-range__footer-value"
                                v-text="displayDate(start)"
                            ></p>
                        </div>

                        <div>
                            <p class="t-date-range__footer-label">
                                @lang('admin::app.dashboard.index.end-date')
                            </p>

                            <p
                                class="t-date-range__footer-value"
                                v-text="displayDate(end)"
                            ></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-date-range-picker', {
            template: '#v-date-range-picker-template',

            props: {
                startDate: String,

                endDate: String,
            },

            /**
             * Declared so `change` is treated as this component's own event. Without it Vue also
             * lets the calendar input's native DOM `change` fall through to the same listener, and
             * that event — arriving last and carrying no range — overwrote the dates with
             * `undefined`, so a hand-picked range reached the reports with no `start` or `end` and
             * every report silently fell back to its default period.
             */
            emits: ['change'],

            data() {
                return {
                    isOpen: false,

                    start: this.startDate,

                    end: this.endDate,

                    /**
                     * Which preset the current range matches, so the rail shows what is selected
                     * rather than leaving every option looking equally inactive. Null when the range
                     * was picked by hand on the calendar.
                     */
                    activePreset: null,

                    datepicker: null,

                    /**
                     * True only while the calendar is being built or re-pointed, so the changes we
                     * make ourselves are not mistaken for the user's.
                     */
                    isActivating: false,
                };
            },

            computed: {
                presets() {
                    return [
                        { key: 'today', label: "@lang('admin::app.dashboard.index.date-presets.today')" },
                        { key: 'yesterday', label: "@lang('admin::app.dashboard.index.date-presets.yesterday')" },
                        { key: 'last-30-days', label: "@lang('admin::app.dashboard.index.date-presets.last-30-days')" },
                        { key: 'this-week', label: "@lang('admin::app.dashboard.index.date-presets.this-week')" },
                        { key: 'this-month', label: "@lang('admin::app.dashboard.index.date-presets.this-month')" },
                        { key: 'last-month', label: "@lang('admin::app.dashboard.index.date-presets.last-month')" },
                        { key: 'last-3-months', label: "@lang('admin::app.dashboard.index.date-presets.last-3-months')" },
                        { key: 'last-6-months', label: "@lang('admin::app.dashboard.index.date-presets.last-6-months')" },
                        { key: 'this-year', label: "@lang('admin::app.dashboard.index.date-presets.this-year')" },
                    ];
                },

                /**
                 * The range as the control shows it.
                 */
                label() {
                    if (! this.start || ! this.end) {
                        return "@lang('admin::app.dashboard.index.start-date')";
                    }

                    return `${this.displayDate(this.start)} – ${this.displayDate(this.end)}`;
                },

                /**
                 * The interface locale, as a BCP-47 tag. `<html lang="{{ app()->getLocale() }}">`
                 * carries the app locale, which is what every other date on the page renders in.
                 * Two normalisations: the shipped `pt_BR` and `zh_CN` use an underscore, which is
                 * not a valid BCP-47 subtag separator and makes `Intl` throw, and an empty or
                 * missing `lang` would leave the tag malformed too.
                 */
                locale() {
                    return (document.documentElement.lang || 'en').replace(/_/g, '-');
                },
            },

            mounted() {
                window.addEventListener('click', this.handleClickOutside);
            },

            watch: {
                /**
                 * The calendar is built when the panel opens, not on mount: the panel is behind a
                 * `v-if`, so its container does not exist yet while the component is mounting and
                 * Flatpickr was being handed `undefined`.
                 *
                 * It is torn down when the panel closes for the same reason — `v-if` removes the
                 * host element and the calendar inside it, and a retained instance pointing at that
                 * discarded element left the reopened panel showing the presets beside a blank gap.
                 */
                isOpen(open) {
                    if (! open) {
                        this.datepicker?.destroy();

                        this.datepicker = null;

                        return;
                    }

                    this.$nextTick(() => this.activate());
                },
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleClickOutside);
            },

            methods: {
                activate() {
                    /**
                     * Rebuilding on every open would stack calendars inside the container, so an
                     * existing instance is reused and simply re-pointed at the current range.
                     */
                    if (this.datepicker) {
                        this.isActivating = true;

                        this.datepicker.setDate([this.start, this.end], false);

                        this.isActivating = false;

                        return;
                    }

                    if (! this.$refs.calendarInput) {
                        return;
                    }

                    /**
                     * Building the calendar replays the current range through `onChange`, which
                     * would read as a hand-picked range and clear the preset the rail is marking.
                     * The flag distinguishes our own setup from a real click on a day.
                     */
                    this.isActivating = true;

                    this.datepicker = new Flatpickr(this.$refs.calendarInput, {
                        mode: 'range',
                        inline: true,
                        showMonths: 2,
                        dateFormat: 'Y-m-d',
                        defaultDate: [this.start, this.end],

                        /**
                         * The dashboard reports on what has already happened, and the server clamps
                         * a future end date back to today. A range picked entirely in the future
                         * therefore came back inverted — "29 Nov - 14 Oct" — so future days are not
                         * offered in the first place.
                         */
                        maxDate: 'today',

                        /**
                         * An inline calendar is otherwise appended to the body, where it would sit
                         * outside the panel. Positioning it in the wrapper keeps it beside the
                         * presets and lets the click-outside check see it as part of the component.
                         */
                        appendTo: this.$refs.calendarHost,

                        onChange: (selectedDates) => {
                            if (this.isActivating) {
                                return;
                            }

                            /**
                             * A range is only meaningful once both ends are chosen; flatpickr fires
                             * on the first click too, which would otherwise emit a half-range.
                             */
                            if (selectedDates.length !== 2) {
                                return;
                            }

                            this.start = this.toIsoDate(selectedDates[0]);
                            this.end = this.toIsoDate(selectedDates[1]);

                            this.activePreset = null;

                            this.emitChange();
                        },
                    });

                    if (this.end) {
                        this.datepicker.jumpToDate(this.end);
                    }

                    this.isActivating = false;
                },

                applyPreset(preset) {
                    const [start, end] = this.resolvePreset(preset.key);

                    this.start = start;
                    this.end = end;
                    this.activePreset = preset.key;

                    /**
                     * The calendar is kept in step with the rail, so the highlighted days always
                     * match the range the control reports.
                     */
                    this.isActivating = true;

                    this.datepicker?.setDate([start, end], false);

                    this.isActivating = false;

                    this.emitChange();

                    /**
                     * A preset is a complete choice, so the panel closes on it. Leaving it open
                     * meant the next click on the control dismissed the panel instead of reopening
                     * it, and hid the dashboard the range was picked to look at.
                     */
                    this.isOpen = false;
                },

                /**
                 * Each preset is resolved against today rather than stored, so the ranges stay
                 * correct however long the page has been open.
                 */
                resolvePreset(key) {
                    const today = new Date();

                    const startOfToday = new Date(today.getFullYear(), today.getMonth(), today.getDate());

                    const shiftDays = (date, days) => {
                        const copy = new Date(date);

                        copy.setDate(copy.getDate() + days);

                        return copy;
                    };

                    switch (key) {
                        case 'today':
                            return [this.toIsoDate(startOfToday), this.toIsoDate(startOfToday)];

                        case 'yesterday': {
                            const yesterday = shiftDays(startOfToday, -1);

                            return [this.toIsoDate(yesterday), this.toIsoDate(yesterday)];
                        }

                        case 'last-30-days':
                            return [this.toIsoDate(shiftDays(startOfToday, -29)), this.toIsoDate(startOfToday)];

                        case 'this-week': {
                            /**
                             * Weeks start on Sunday here, matching the calendar's own column order.
                             */
                            const weekStart = shiftDays(startOfToday, -startOfToday.getDay());

                            return [this.toIsoDate(weekStart), this.toIsoDate(startOfToday)];
                        }

                        case 'this-month':
                            return [
                                this.toIsoDate(new Date(today.getFullYear(), today.getMonth(), 1)),
                                this.toIsoDate(startOfToday),
                            ];

                        case 'last-month':
                            return [
                                this.toIsoDate(new Date(today.getFullYear(), today.getMonth() - 1, 1)),
                                this.toIsoDate(new Date(today.getFullYear(), today.getMonth(), 0)),
                            ];

                        case 'last-3-months':
                            return [
                                this.toIsoDate(new Date(today.getFullYear(), today.getMonth() - 3, today.getDate())),
                                this.toIsoDate(startOfToday),
                            ];

                        case 'last-6-months':
                            return [
                                this.toIsoDate(new Date(today.getFullYear(), today.getMonth() - 6, today.getDate())),
                                this.toIsoDate(startOfToday),
                            ];

                        case 'this-year':
                            return [
                                this.toIsoDate(new Date(today.getFullYear(), 0, 1)),
                                this.toIsoDate(startOfToday),
                            ];

                        default:
                            return [this.start, this.end];
                    }
                },

                emitChange() {
                    this.$emit('change', { start: this.start, end: this.end });
                },

                /**
                 * `Y-m-d` built from the date's own parts rather than `toISOString()`, which
                 * converts to UTC and can land on the previous day for anyone east of Greenwich.
                 */
                toIsoDate(date) {
                    const month = String(date.getMonth() + 1).padStart(2, '0');

                    const day = String(date.getDate()).padStart(2, '0');

                    return `${date.getFullYear()}-${month}-${day}`;
                },

                displayDate(value) {
                    if (! value) {
                        return '';
                    }

                    const [year, month, day] = value.split('-').map(Number);

                    const date = new Date(year, month - 1, day);

                    /**
                     * `-u-nu-latn` keeps the language — so Arabic month names stay Arabic, as they
                     * are everywhere else on the screen — and pins the digits to Western ones,
                     * which is this product's numeral rule (`.agents/context/guides/
                     * arabic-terminology.md` §2). `toLocaleDateString(undefined, …)`, which this
                     * replaced, followed the *browser's* locale instead: an Arabic screen showed
                     * `Oct 4, 2026 – Nov 4, 2026`.
                     *
                     * A tag `Intl` still cannot format falls back to the plain `Y-m-d` value rather
                     * than throwing inside a render.
                     */
                    try {
                        return new Intl.DateTimeFormat(`${this.locale}-u-nu-latn`, {
                            year: 'numeric',
                            month: 'short',
                            day: 'numeric',
                        }).format(date);
                    } catch {
                        return this.toIsoDate(date);
                    }
                },

                handleClickOutside(e) {
                    if (! this.$el.contains(e.target)) {
                        this.isOpen = false;
                    }
                },
            },
        });
    </script>
@endPushOnce
