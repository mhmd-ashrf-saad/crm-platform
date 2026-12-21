@props([
    'attribute' => null,
    'value' => null,
    'validations' => '',
])

@if (isset($attribute))
    <v-phone-component
        :attribute="{{ json_encode($attribute) }}"
        :validations="'{{ $validations }}'"
        :value="{{ json_encode(old($attribute->code) ?? $value) }}"
    >
        <div class="t-phone-rows">
            <div class="t-contact-row">
                <input
                    type="text"
                    class="t-input"
                    inputmode="tel"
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
    </v-phone-component>
@endif

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-phone-component-template"
    >
        <div class="t-phone-rows">
            <template v-for="(contactNumber, index) in contactNumbers" :key="index">
                <div class="t-contact-row">
                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[${index}][value]`"
                        :rules="getValidation"
                        v-model="contactNumber['value']"
                    >
                        <input
                            type="text"
                            :id="index === 0 ? attribute['code'] : `${attribute['code']}-${index}`"
                            :aria-label="index === 0 ? undefined : `${attribute['name']} ${index + 1}`"
                            v-bind="field"
                            class="t-input"
                            :class="[errors.length ? 't-input--error' : '']"
                            :aria-invalid="errors.length ? 'true' : undefined"
                            inputmode="tel"
                            dir="ltr"
                            :disabled="isDisabled"
                        />
                    </v-field>

                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[${index}][label]`"
                        rules="required"
                        v-model="contactNumber['label']"
                    >
                        <select
                            v-bind="field"
                            class="t-select"
                            :class="[errors.length ? 't-select--error' : '']"
                            :aria-label="`${attribute['name']} — ${contactNumber['label']}`"
                            :disabled="isDisabled"
                        >
                            <option value="work">@lang('admin::app.common.custom-attributes.work')</option>
                            <option value="home">@lang('admin::app.common.custom-attributes.home')</option>
                        </select>
                    </v-field>

                    <button
                        type="button"
                        v-if="contactNumbers.length > 1"
                        class="t-icon-btn t-icon-btn--sm"
                        aria-label="@lang('admin::app.common.delete')"
                        :disabled="isDisabled"
                        @click="remove(contactNumber)"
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
        app.component('v-phone-component', {
            template: '#v-phone-component-template',

            props: ['validations', 'isDisabled', 'attribute', 'value'],

            data() {
                return {
                    contactNumbers: this.value || [{'value': '', 'label': 'work'}],
                };
            },

            watch: {
                value(newValue, oldValue) {
                    if (JSON.stringify(newValue) !== JSON.stringify(oldValue)) {
                        this.contactNumbers = newValue || [{'value': '', 'label': 'work'}];
                    }
                },
            },

            computed: {
                getValidation() {
                    return {
                        phone: true,
                        unique_contact_number: this.contactNumbers ?? [],
                        ...(this.validations === 'required' ? { required: true } : {}),
                    };
                },
            },

            created() {
                this.extendValidations();

                if (! this.contactNumbers || ! this.contactNumbers.length) {
                    this.contactNumbers = [{
                        'value': '',
                        'label': 'work'
                    }];
                }
            },

            methods: {
                add() {
                    this.contactNumbers.push({
                        'value': '',
                        'label': 'work'
                    });
                },

                remove(contactNumber) {
                    this.contactNumbers = this.contactNumbers.filter(number => number !== contactNumber);
                },

                extendValidations() {
                    defineRule('unique_contact_number', async (value, contactNumbers) => {
                        if (
                            ! value
                            || ! value.length
                        ) {
                            return true;
                        }

                        const phoneOccurrences = contactNumbers.filter(contactNumber => contactNumber.value === value).length;

                        if (phoneOccurrences > 1) {
                            return 'This phone number is already in use.';
                        }

                        /**
                         * Check if the phone number is unique. This support is only for person phone numbers only.
                         */
                         if (this.attribute.code === 'person[contact_numbers]') {
                            try {
                                const { data } = await this.$axios.get('{{ route('admin.settings.attributes.check_unique_validation') }}', {
                                    params: {
                                        entity_id: this.attribute.id,
                                        entity_type: 'persons',
                                        attribute_code: 'contact_numbers',
                                        attribute_value: value
                                    }
                                });

                                if (! data.validated) {
                                    return 'This phone number is already in use.';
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
