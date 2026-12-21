@props([
    'attribute' => null,
    'value' => null,
    'validations' => '',
])

@if (isset($attribute))
    <v-email-component
        :attribute="{{ json_encode($attribute) }}"
        :validations="'{{ $validations }}'"
        :value="{{ json_encode(old($attribute->code) ?? $value) }}"
    >
        <div class="t-email-rows">
            <div class="t-contact-row">
                <input
                    type="text"
                    class="t-input"
                    inputmode="email"
                    dir="ltr"
                    aria-label="{{ $attribute->name }}"
                />

                <select
                    class="t-select"
                    aria-label="{{ $attribute->name }}"
                >
                    <option value="work" selected>@lang('admin::app.common.custom-attributes.work')</option>
                    <option value="home">@lang('admin::app.common.custom-attributes.home')</option>
                </select>
            </div>

            <span class="t-add-row">
                <svg class="t-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" /></svg>

                @lang('admin::app.common.custom-attributes.add-more')
            </span>
        </div>
    </v-email-component>
@endif

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-email-component-template"
    >
        <div class="t-email-rows">
            <template v-for="(email, index) in emails" :key="index">
                <div class="t-contact-row">
                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[${index}][value]`"
                        :rules="getValidation"
                        v-model="email['value']"
                    >
                        <input
                            type="text"
                            :id="index === 0 ? attribute['code'] : `${attribute['code']}-${index}`"
                            :aria-label="index === 0 ? undefined : `${attribute['name']} ${index + 1}`"
                            v-bind="field"
                            class="t-input"
                            :class="[errors.length ? 't-input--error' : '']"
                            :aria-invalid="errors.length ? 'true' : undefined"
                            inputmode="email"
                            dir="ltr"
                            :disabled="isDisabled"
                        />
                    </v-field>

                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[${index}][label]`"
                        rules="required"
                        v-model="email['label']"
                    >
                        <select
                            v-bind="field"
                            class="t-select"
                            :class="[errors.length ? 't-select--error' : '']"
                            :aria-label="`${attribute['name']} — ${email['label']}`"
                            :disabled="isDisabled"
                        >
                            <option value="work">@lang('admin::app.common.custom-attributes.work')</option>
                            <option value="home">@lang('admin::app.common.custom-attributes.home')</option>
                        </select>
                    </v-field>

                    <button
                        type="button"
                        v-if="emails.length > 1"
                        class="t-icon-btn t-icon-btn--sm"
                        aria-label="@lang('admin::app.common.delete')"
                        :disabled="isDisabled"
                        @click="remove(email)"
                    >
                        <svg class="t-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>

                <x-admin::form.control-group.error ::name="`${attribute['code']}[${index}][value]`"/>

                <x-admin::form.control-group.error ::name="`${attribute['code']}[${index}].value`"/>
            </template>

            <button
                type="button"
                class="t-add-row"
                @click="add"
                v-if="! isDisabled"
            >
                <svg class="t-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" /></svg>

                @lang('admin::app.common.custom-attributes.add-more')
            </button>
        </div>
    </script>

    <script type="module">
        app.component('v-email-component', {
            template: '#v-email-component-template',

            props: ['validations', 'isDisabled', 'attribute', 'value'],

            data() {
                return {
                    emails: this.value || [{'value': '', 'label': 'work'}],
                };
            },

            watch: {
                value(newValue, oldValue) {
                    if (
                        JSON.stringify(newValue)
                        !== JSON.stringify(oldValue)
                    ) {
                        this.emails = newValue || [{'value': '', 'label': 'work'}];
                    }
                },
            },

            computed: {
                getValidation() {
                    return {
                        email: true,
                        unique_email: this.emails ?? [],
                        ...(this.validations === 'required' ? { required: true } : {}),
                    };
                },
            },

            created() {
                this.extendValidations();
            },

            methods: {
                add() {
                    this.emails.push({
                        'value': '',
                        'label': 'work'
                    });
                },

                remove(email) {
                    this.emails = this.emails.filter(item => item !== email);
                },

                extendValidations() {
                    defineRule('unique_email', async (value, emails) => {
                        if (! value || ! value.length) {
                            return true;
                        }

                        const foundEmails = emails.filter(email => email.value === value).length;

                        if (foundEmails > 1) {
                            return 'This email is already in use.';
                        }

                        /**
                         * Check if the email is unique. This support is only for person emails only.
                         */
                        if (this.attribute.code === 'person[emails]') {
                            try {
                                const { data } = await this.$axios.get('{{ route('admin.settings.attributes.check_unique_validation') }}', {
                                    params: {
                                        entity_id: this.attribute.id,
                                        entity_type: 'persons',
                                        attribute_code: 'emails',
                                        attribute_value: value
                                    }
                                });

                                if (! data.validated) {
                                    return 'This email is already in use.';
                                }

                                return true;
                            } catch (error) {
                                console.error('Error checking email: ', error);

                                return 'Error validating email. Please try again.';
                            }
                        } else {
                            return true;
                        }
                    });
                },
            },
        });
    </script>
@endPushOnce
