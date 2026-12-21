<x-web_form::layouts>
    <x-slot:title>
        {{ strip_tags($webForm->title) }}
    </x-slot>

    <!-- Web Form -->
    <v-web-form>
        <div class="t-webform">
            <div class="t-webform__stack">
                <span class="t-spinner" role="status" aria-hidden="true"></span>
            </div>
        </div>
    </v-web-form>

    @pushOnce('scripts')
        <script
            type="text/template"
            id="v-web-form-template"
        >
            <div
                class="t-webform"
                style="background-color: @vueSafe($webForm->background_color)"
            >
                <div class="t-webform__stack">
                    <!-- Logo -->
                    @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                        <img
                            class="t-webform__logo"
                            src="{{ $logo === \Sijilna\Brand\Brand::PUBLISHED_LOGO_PATH && request()->cookie('dark_mode')
                                ? \Sijilna\Brand\Brand::assetUrlPath(app()->getLocale() === 'ar' ? 'sijilna-wordmark-ar-reversed.svg' : 'sijilna-wordmark-reversed.svg')
                                : \Sijilna\Brand\Brand::storedUrlPath($logo) }}"
                            alt="{{ config('app.name') }}"
                        />
                    @else
                        <img
                            class="t-webform__logo"
                            src="{{ \Sijilna\Brand\Brand::assetUrlPath(app()->getLocale() === 'ar' ? 'sijilna-wordmark-ar.svg' : 'sijilna-wordmark.svg') }}"
                            alt="{{ config('app.name') }}"
                        />
                    @endif

                    <h1
                        class="t-webform__title"
                        @if (! request()->cookie('dark_mode'))
                            style="color: @vueSafe($webForm->form_title_color) !important;"
                        @endif
                    >
                        @vueSafe($webForm->title)
                    </h1>

                    <p class="t-webform__description">@vueSafe($webForm->description)</p>

                    <div
                        class="t-webform__card"
                        style="background-color: @vueSafe($webForm->form_background_color)"
                    >
                        {!! view_render_event('web_forms.web_forms.form_controls.before', ['webForm' => $webForm]) !!}

                        <!-- Webform Form -->
                        <x-web_form::form
                            v-slot="{ meta, values, errors, handleSubmit }"
                            as="div"
                            ref="modalForm"
                        >
                            <form
                                @submit="handleSubmit($event, create)"
                                ref="webForm"
                            >
                                <div class="t-webform__fields">
                                    @include('web_form::settings.web-forms.controls')
                                </div>

                                <input type="text" name="honeypot" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="display: none;">

                                <div class="t-webform__actions">
                                    <x-web_form::button
                                        class="t-btn t-btn--primary t-webform__submit"
                                        :title="$webForm->submit_button_label"
                                        ::loading="isStoring"
                                        ::disabled="isStoring"
                                        style="background-color: {{ \Webkul\WebForm\Providers\WebFormServiceProvider::escapeVueTemplate($webForm->form_submit_button_color) }} !important"
                                    />
                                </div>
                            </form>
                        </x-web_form::form>

                        {!! view_render_event('web_forms.web_forms.form_controls.after', ['webForm' => $webForm]) !!}
                    </div>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-web-form', {
                template: '#v-web-form-template',

                data() {
                    return {
                        isStoring: false,
                    };
                },

                methods: {
                    create(params, { resetForm, setErrors }) {
                        this.isStoring = true;

                        const formData = new FormData(this.$refs.webForm);

                        let inputNames = Array.from(formData.keys());

                        inputNames = inputNames.reduce((acc, name) => {
                            const dotName = name.replace(/\[([^\]]+)\]/g, '.$1');

                            acc[dotName] = name;

                            return acc;
                        }, {});

                        this.$axios
                            .post('{{ route('admin.settings.web_forms.form_store', $webForm->id) }}', formData, {
                                headers: {
                                    'Content-Type': 'multipart/form-data',
                                },
                            })
                            .then(response => {
                                resetForm();

                                this.$refs.webForm.reset();

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                            })
                            .catch(error => {
                                if (error.response.data.redirect) {
                                    window.location.href = error.response.data.redirect;

                                    return;
                                }

                                if (! error.response.data.errors) {
                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });

                                    return;
                                }

                                const laravelErrors = error.response.data.errors || {};
                                const mappedErrors = {};

                                for (
                                    const [dotKey, messages]
                                    of Object.entries(laravelErrors)
                                ) {
                                    const inputName = inputNames[dotKey];

                                    if (
                                        inputName
                                        && messages.length
                                    ) {
                                        mappedErrors[inputName] = messages[0];
                                    }
                                }

                                setErrors(mappedErrors);
                            })
                            .finally(() => {
                                this.isStoring = false;
                            });
                    }
                }
            });
        </script>
    @endPushOnce
</x-web_form::layouts>
