@props([
    'attribute' => null,
    'value' => null,
    'validations' => '',
])

@if (isset($attribute))
    <v-address-component
        :attribute='@json($attribute)'
        :validations="'{{ $validations }}'"
        :data='@json(old($attribute->code) ?: $value)'
        :states="{{ json_encode(core()->groupedStatesByCountries()) }}"
    >
        <div class="t-address">
            <div class="t-form-field">
                <label class="t-form-field__label" for="{{ $attribute->code }}[address]">
                    @lang('admin::app.common.custom-attributes.address')
                </label>

                <textarea
                    type="textarea"
                    id="{{ $attribute->code }}[address]"
                    name="{{ $attribute->code }}[address]"
                    rows="10"
                    class="t-textarea"
                ></textarea>

                <p class="t-form-field__error"></p>
            </div>

            <div class="t-address__fields">
                <div class="t-form-field">
                    <label class="t-form-field__label" for="{{ $attribute->code }}[country]">
                        @lang('admin::app.common.custom-attributes.country')
                    </label>

                    <select
                        type="select"
                        id="{{ $attribute->code }}[country]"
                        name="{{ $attribute->code }}[country]"
                        class="t-select"
                    >
                        <option value="">@lang('admin::app.common.custom-attributes.select-country')</option>

                        @foreach (core()->countries() as $country)
                            <option value="{{ $country->code }}">{{ $country->name }}</option>
                        @endforeach
                    </select>

                    <p class="t-form-field__error"></p>
                </div>

                <div class="t-form-field">
                    <label class="t-form-field__label" for="{{ $attribute->code }}[state]">
                        @lang('admin::app.common.custom-attributes.state')
                    </label>

                    <select
                        type="select"
                        id="{{ $attribute->code }}[state]"
                        name="{{ $attribute->code }}[state]"
                        class="t-select"
                    >
                        <option value="">@lang('admin::app.common.custom-attributes.select-state')</option>
                    </select>

                    <p class="t-form-field__error"></p>
                </div>

                <div class="t-form-field">
                    <label class="t-form-field__label" for="{{ $attribute->code }}[city]">
                        @lang('admin::app.common.custom-attributes.city')
                    </label>

                    <input
                        type="text"
                        id="{{ $attribute->code }}[city]"
                        name="{{ $attribute->code }}[city]"
                        placeholder="@lang('admin::app.common.custom-attributes.city')"
                        class="t-input"
                    />

                    <p class="t-form-field__error"></p>
                </div>

                <div class="t-form-field">
                    <label class="t-form-field__label" for="{{ $attribute->code }}[postcode]">
                        @lang('admin::app.common.custom-attributes.postcode')
                    </label>

                    <input
                        type="text"
                        id="{{ $attribute->code }}[postcode]"
                        name="{{ $attribute->code }}[postcode]"
                        placeholder="@lang('admin::app.common.custom-attributes.postcode')"
                        class="t-input"
                    />

                    <p class="t-form-field__error"></p>
                </div>
            </div>
        </div>
    </v-address-component>
@endif

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-address-component-template"
    >
        <div class="t-address">
            <div class="t-form-field">
                <label
                    class="t-form-field__label"
                    :for="`${attribute['code']}[address]`"
                >
                    @lang('admin::app.common.custom-attributes.address')
                </label>

                <v-field
                    v-slot="{ field, errors }"
                    :name="`${attribute['code']}[address]`"
                    :value="data ? data['address'] : ''"
                    :rules="attribute.is_required ? 'required|' + validations : validations"
                >
                    <textarea
                        rows="10"
                        v-bind="field"
                        :id="`${attribute['code']}[address]`"
                        class="t-textarea"
                        :class="[errors.length ? 't-textarea--error' : '']"
                        :aria-invalid="errors.length ? 'true' : undefined"
                    ></textarea>
                </v-field>

                <x-admin::form.control-group.error ::name="`${attribute['code']}[address]`" />

                <x-admin::form.control-group.error ::name="`${attribute['code']}.address`" />
            </div>

            <div class="t-address__fields">
                <div class="t-form-field">
                    <label
                        class="t-form-field__label"
                        :for="`${attribute['code']}[country]`"
                    >
                        @lang('admin::app.common.custom-attributes.country')
                    </label>

                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[country]`"
                        :rules="attribute.is_required ? 'required|' + validations : validations"
                        v-model="country"
                    >
                        <select
                            v-bind="field"
                            :id="`${attribute['code']}[country]`"
                            class="t-select"
                            :class="[errors.length ? 't-select--error' : '']"
                            :aria-invalid="errors.length ? 'true' : undefined"
                        >
                            <option value="">@lang('admin::app.common.custom-attributes.select-country')</option>

                            @foreach (core()->countries() as $country)
                                <option value="{{ $country->code }}">{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </v-field>

                    <x-admin::form.control-group.error ::name="`${attribute['code']}[country]`" />

                    <x-admin::form.control-group.error ::name="`${attribute['code']}.country`" />
                </div>

                <template v-if="haveStates()">
                    <div class="t-form-field">
                        <label
                            class="t-form-field__label"
                            :for="`${attribute['code']}[state]`"
                        >
                            @lang('admin::app.common.custom-attributes.state')
                        </label>

                        <v-field
                            v-slot="{ field, errors }"
                            :name="`${attribute['code']}[state]`"
                            :rules="attribute.is_required ? 'required|' + validations : validations"
                            v-model="state"
                        >
                            <select
                                v-bind="field"
                                :id="`${attribute['code']}[state]`"
                                class="t-select"
                                :class="[errors.length ? 't-select--error' : '']"
                                :aria-invalid="errors.length ? 'true' : undefined"
                            >
                                <option value="">@lang('admin::app.common.custom-attributes.select-state')</option>

                                <option
                                    v-for='(state, index) in countryStates[country]'
                                    :key="index"
                                    :value="state.code"
                                >
                                    @{{ state.name }}
                                </option>
                            </select>
                        </v-field>

                        <x-admin::form.control-group.error ::name="`${attribute['code']}[state]`" />

                        <x-admin::form.control-group.error ::name="`${attribute['code']}.state`" />
                    </div>
                </template>

                <template v-else>
                    <div class="t-form-field">
                        <label
                            class="t-form-field__label"
                            :for="`${attribute['code']}[state]`"
                        >
                            @lang('admin::app.common.custom-attributes.state')
                        </label>

                        <v-field
                            v-slot="{ field, errors }"
                            :name="`${attribute['code']}[state]`"
                            :rules="''"
                            v-model="state"
                        >
                            <input
                                type="text"
                                v-bind="field"
                                :id="`${attribute['code']}[state]`"
                                placeholder="@lang('admin::app.common.custom-attributes.state')"
                                class="t-input"
                                :class="[errors.length ? 't-input--error' : '']"
                                :aria-invalid="errors.length ? 'true' : undefined"
                            />
                        </v-field>

                        <x-admin::form.control-group.error ::name="`${attribute['code']}[state]`" />

                        <x-admin::form.control-group.error ::name="`${attribute['code']}.state`" />
                    </div>
                </template>

                <div class="t-form-field">
                    <label
                        class="t-form-field__label"
                        :for="`${attribute['code']}[city]`"
                    >
                        @lang('admin::app.common.custom-attributes.city')
                    </label>

                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[city]`"
                        :value="data && data['city'] ? data['city'] : ''"
                        :rules="attribute.is_required ? 'required|' + validations : validations"
                    >
                        <input
                            type="text"
                            v-bind="field"
                            :id="`${attribute['code']}[city]`"
                            placeholder="@lang('admin::app.common.custom-attributes.city')"
                            class="t-input"
                            :class="[errors.length ? 't-input--error' : '']"
                            :aria-invalid="errors.length ? 'true' : undefined"
                        />
                    </v-field>

                    <x-admin::form.control-group.error ::name="`${attribute['code']}[city]`" />

                    <x-admin::form.control-group.error ::name="`${attribute['code']}.city`" />
                </div>

                <div class="t-form-field">
                    <label
                        class="t-form-field__label"
                        :for="`${attribute['code']}[postcode]`"
                    >
                        @lang('admin::app.common.custom-attributes.postcode')
                    </label>

                    <v-field
                        v-slot="{ field, errors }"
                        :name="`${attribute['code']}[postcode]`"
                        :value="data && data['postcode'] ? data['postcode'] : ''"
                        :rules="attribute.is_required ? 'required|postcode' : 'postcode'"
                    >
                        <input
                            type="text"
                            v-bind="field"
                            :id="`${attribute['code']}[postcode]`"
                            placeholder="@lang('admin::app.common.custom-attributes.postcode')"
                            class="t-input"
                            :class="[errors.length ? 't-input--error' : '']"
                            :aria-invalid="errors.length ? 'true' : undefined"
                        />
                    </v-field>

                    <x-admin::form.control-group.error ::name="`${attribute['code']}[postcode]`" />

                    <x-admin::form.control-group.error ::name="`${attribute['code']}.postcode`" />
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-address-component', {
            template: '#v-address-component-template',

            props: ['attribute', 'data', 'validations', 'states'],

            data() {
                return {
                    country: this.data?.country || '',

                    state: this.data?.state || '',

                    countryStates: this.states || {},
                };
            },

            methods: {
                haveStates() {
                    return !!this.countryStates[this.country]?.length;
                },
            },
        });
    </script>
@endPushOnce
