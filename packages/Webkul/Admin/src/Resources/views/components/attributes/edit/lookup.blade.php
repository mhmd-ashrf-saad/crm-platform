@if (isset($attribute))
    @php
        $lookUpEntityData = app('Webkul\Attribute\Repositories\AttributeRepository')->getLookUpEntity($attribute->lookup_type, old($attribute->code) ?: $value);
    @endphp

    <v-lookup-component
        :attribute="{{ json_encode($attribute) }}"
        :validations="'{{ $validations }}'"
        :value="{{ json_encode($lookUpEntityData) }}"
        can-add-new="{{ $canAddNew ?? false }}"
        @lookup-added="handleLookupAdded"
        @lookup-removed="handleLookupRemoved"
    >
        <div class="t-lookup">
            <div class="t-lookup__control">
                <span class="t-lookup__placeholder">
                    @lang('admin::app.components.attributes.lookup.click-to-add')
                </span>

                <svg class="t-icon t-lookup__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg>
            </div>

            <input
                type="hidden"
                name="{{ $attribute->code }}"
                value="{{ old($attribute->code) ?? $value }}"
            />
        </div>
    </v-lookup-component>
@endif

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-lookup-component-template"
    >
        <div class="t-lookup" ref="lookup">
            <div
                class="t-lookup__control"
                :class="{ 't-lookup__control--open': showPopup }"
                role="combobox"
                :aria-label="attribute['name']"
                tabindex="0"
                aria-haspopup="listbox"
                :aria-expanded="showPopup ? 'true' : 'false'"
                :aria-disabled="isDisabled ? 'true' : 'false'"
                @click="toggle"
                @keydown.enter.prevent="toggle"
                @keydown.space.prevent="toggle"
                @keydown.escape="showPopup = false"
            >
                <span
                    class="t-lookup__value"
                    :class="{ 't-lookup__placeholder': ! selectedItem?.name }"
                    :title="selectedItem?.name"
                >
                    @{{ selectedItem?.name !== "" ? selectedItem?.name : "@lang('admin::app.components.attributes.lookup.click-to-add')" }}
                </span>

                <span class="t-lookup__actions">
                    <button
                        type="button"
                        v-if="
                            ! isDisabled
                            && (
                                selectedItem?.name
                                && ! isSearching
                            )"
                        class="t-lookup__clear"
                        aria-label="@lang('admin::app.components.attributes.edit.delete')"
                        @click.stop="remove"
                        @keydown.enter.stop
                        @keydown.space.stop
                    >
                        <svg class="t-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>

                    <svg
                        class="t-icon t-lookup__chevron"
                        :class="{ 't-lookup__chevron--open': showPopup }"
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                        focusable="false"
                    >
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </span>
            </div>

            <v-field
                v-slot="{ field }"
                :name="attribute['code']"
                :rules="validations"
                v-model="selectedItem.id"
            >
                <input
                    type="hidden"
                    v-bind="field"
                    :name="attribute['code']"
                />
            </v-field>

            <div
                v-if="showPopup"
                class="t-lookup__panel"
            >
                <div class="t-lookup__search">
                    <input
                        type="text"
                        v-model.lazy="searchTerm"
                        v-debounce="500"
                        class="t-input"
                        placeholder="@lang('admin::app.components.attributes.lookup.search')"
                        aria-label="@lang('admin::app.components.attributes.lookup.search')"
                        ref="searchInput"
                    />

                    <span
                        class="t-lookup__spinner"
                        v-if="isSearching"
                    >
                        <x-admin::spinner />
                    </span>
                </div>

                <ul class="t-lookup__list">
                    <li
                        v-for="item in searchedResults"
                        :key="item.id"
                        class="t-lookup__option"
                        tabindex="0"
                        @click="handleResult(item)"
                        @keydown.enter.prevent="handleResult(item)"
                    >
                        <span>@{{ item.name }}</span>
                    </li>

                    <template v-if="! isSearching && searchedResults.length === 0">
                        <li class="t-lookup__empty">
                            @lang('admin::app.components.attributes.lookup.no-result-found')
                        </li>

                        <li
                            v-if="searchTerm.length > 2 && canAddNew"
                            tabindex="0"
                            @click="handleResult({ id: '', name: searchTerm })"
                            @keydown.enter.prevent="handleResult({ id: '', name: searchTerm })"
                            class="t-lookup__option t-lookup__option--add"
                        >
                            <svg class="t-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" /></svg>

                            @lang('admin::app.components.lookup.add-as-new')
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-lookup-component', {
            template: '#v-lookup-component-template',

            props: ['validations', 'isDisabled', 'attribute', 'value', 'canAddNew'],

            emits: ['lookup-added', 'lookup-removed'],

            data() {
                return {
                    showPopup: false,

                    searchTerm: '',

                    searchedResults: [],

                    selectedItem: {
                        id: '',
                        name: ''
                    },

                    searchRoute: `{{ route('admin.settings.attributes.lookup') }}/${this.attribute.lookup_type}`,

                    lookupEntityRoute: `{{ route('admin.settings.attributes.lookup_entity') }}/${this.attribute.lookup_type}`,

                    isSearching: false,

                    lastRequestId: 0,
                };
            },

            mounted() {
                if (this.value) {
                    this.getLookUpEntity();
                }

                window.addEventListener('click', this.handleFocusOut);
            },

            watch: {
                searchTerm(newVal, oldVal) {
                    this.search();
                },
            },

            methods: {
                toggle() {
                    if (this.isDisabled) {
                        this.showPopup = false;

                        return;
                    }

                    this.showPopup = ! this.showPopup;

                    if (this.showPopup) {
                        if (! this.searchTerm.trim()) {
                            this.fetchLookupResults('', 5);
                        }

                        this.$nextTick(() => this.$refs.searchInput.focus());
                    }
                },

                search() {
                    if (! this.showPopup) {
                        return;
                    }

                    const query = this.searchTerm.trim();

                    if (! query) {
                        this.fetchLookupResults('', 5);

                        return;
                    }

                    this.fetchLookupResults(query);
                },

                fetchLookupResults(query = '', limit = null) {
                    const requestId = ++this.lastRequestId;

                    this.isSearching = true;

                    const params = { query };

                    if (limit) {
                        params.limit = limit;
                    }

                    this.$axios.get(this.searchRoute, { params })
                        .then(response => {
                            if (requestId !== this.lastRequestId) {
                                return;
                            }

                            const data = Array.isArray(response.data)
                                ? response.data
                                : [];

                            this.searchedResults = limit
                                ? data.slice(0, limit)
                                : data;
                        })
                        .catch(error => {
                            if (requestId !== this.lastRequestId) {
                                return;
                            }

                            this.searchedResults = [];
                        })
                        .finally(() => {
                            if (requestId === this.lastRequestId) {
                                this.isSearching = false;
                            }
                        });
                },

                getLookUpEntity() {
                    this.$axios.get(this.lookupEntityRoute, {
                            params: { query: this.value?.id ?? ""}
                        })
                        .then (response => {
                            this.selectedItem = Object.keys(response.data).length
                                ? response.data
                                : {
                                    id: '',
                                    name: ''
                                };
                        })
                        .catch (error => {});
                },

                handleResult(result) {
                    this.showPopup = false;

                    this.selectedItem = result;

                    this.searchTerm = '';

                    this.$emit('lookup-added', this.selectedItem);
                },

                handleFocusOut(e) {
                    const lookup = this.$refs.lookup;

                    if (
                        lookup &&
                        ! lookup.contains(e.target)
                    ) {
                        this.showPopup = false;
                    }
                },

                remove() {
                    this.selectedItem = {
                        id: '',
                        name: ''
                    };

                    this.$emit('lookup-removed', this.selectedItem);
                },
            },
        });
    </script>
@endPushOnce
