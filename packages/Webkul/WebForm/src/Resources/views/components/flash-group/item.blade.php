<v-flash-item
    v-for='flash in flashes'
    :key='flash.uid'
    :flash="flash"
    @onRemove="remove($event)"
>
</v-flash-item>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-flash-item-template"
    >
        <div
            class="t-snackbar"
            :class="'t-snackbar--' + flash.type"
            role="status"
            aria-live="polite"
            @mouseenter="pauseTimer"
            @mouseleave="resumeTimer"
        >
            <div class="t-snackbar__body">
                <p class="t-snackbar__title">
                    @{{ typeHeadings[flash.type] }}
                </p>

                <p>
                    @{{ flash.message }}
                </p>
            </div>

            <button
                type="button"
                class="t-snackbar__close"
                :aria-label="typeHeadings[flash.type]"
                @click="remove"
            >
                <x-sijilna-ui::icon name="close" size="16" />
            </button>
        </div>
    </script>

    <script type="module">
        app.component('v-flash-item', {
            template: '#v-flash-item-template',

            props: ['flash'],

            data() {
                return {
                    typeHeadings: {
                        success: "@lang('admin::app.components.flash-group.success')",

                        error: "@lang('admin::app.components.flash-group.error')",

                        warning: "@lang('admin::app.components.flash-group.warning')",

                        info: "@lang('admin::app.components.flash-group.info')",
                    },

                    duration: 5000,

                    progress: 0,

                    timer: null,

                    isPaused: false,

                    remainingTime: 5000,
                };
            },

            created() {
                this.startTimer();
            },

            beforeUnmount() {
                this.stopTimer();
            },

            methods: {
                remove() {
                    this.$emit('onRemove', this.flash)
                },

                startTimer() {
                    const interval = 100;

                    const step = (100 / (this.duration / interval));

                    this.timer = setInterval(() => {
                        if (! this.isPaused) {
                            this.progress += step;

                            this.remainingTime -= interval;

                            if (this.progress >= 100) {
                                this.stopTimer();
                                this.remove();
                            }
                        }
                    }, interval);
                },

                stopTimer() {
                    clearInterval(this.timer);
                },

                pauseTimer() {
                    this.isPaused = true;
                },

                resumeTimer() {
                    this.isPaused = false;
                },
            }
        });
    </script>
@endpushOnce
