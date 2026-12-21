<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.activities.edit.title')
    </x-slot>

    {!! view_render_event('admin.activities.edit.form.before') !!}

    <x-admin::form
        :action="route('admin.activities.update', $activity->id)"
        method="PUT"
    >
        <div class="flex flex-col gap-4">
            <header class="t-page-header">
                <div class="t-page-header__copy">
                    <x-admin::breadcrumbs
                        name="activities.edit"
                        :entity="$activity"
                    />

                    <h1 class="t-page-header__title">
                        @lang('admin::app.activities.edit.title')
                    </h1>
                </div>

                <div class="t-page-header__actions">
                    {!! view_render_event('admin.activities.edit.save_button.before') !!}

                    <button type="submit" class="t-btn t-btn--primary">
                        @lang('admin::app.activities.edit.save-btn')
                    </button>

                    {!! view_render_event('admin.activities.edit.save_button.after') !!}
                </div>
            </header>

            <div class="t-split">
                <div class="t-card">
                    {!! view_render_event('admin.activities.edit.form_controls.before') !!}

                    <div class="tw-mb-3">
                        <div class="flex flex-wrap gap-3">
                            <div class="tw-min-w-[12rem] tw-flex-1">
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label class="required">
                                        @lang('admin::app.activities.edit.schedule_from')
                                    </x-admin::form.control-group.label>

                                    <x-admin::flat-picker.datetime class="!w-full" ::allow-input="true">
                                        <input
                                            name="schedule_from"
                                            value="{{ old('schedule_from') ?? $activity->schedule_from }}"
                                            class="t-field-input"
                                            placeholder="@lang('admin::app.activities.edit.schedule_from')"
                                        />
                                    </x-admin::flat-picker.datetime>
                                </x-admin::form.control-group>
                            </div>

                            <div class="tw-min-w-[12rem] tw-flex-1">
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label class="required">
                                        @lang('admin::app.activities.edit.schedule_to')
                                    </x-admin::form.control-group.label>

                                    <x-admin::flat-picker.datetime class="!w-full" ::allow-input="true">
                                        <input
                                            name="schedule_to"
                                            value="{{ old('schedule_to') ?? $activity->schedule_to }}"
                                            class="t-field-input"
                                            placeholder="@lang('admin::app.activities.edit.schedule_to')"
                                        />
                                    </x-admin::flat-picker.datetime>
                                </x-admin::form.control-group>
                            </div>
                        </div>
                    </div>

                    <!-- Comment -->
                    <x-admin::form.control-group>
                        <x-admin::form.control-group.label>
                            @lang('admin::app.activities.edit.comment')
                        </x-admin::form.control-group.label>

                        <x-admin::form.control-group.control
                            type="textarea"
                            name="comment"
                            id="comment"
                            :value="old('comment') ?? $activity->comment"
                            :label="trans('admin::app.activities.edit.comment')"
                            :placeholder="trans('admin::app.activities.edit.comment')"
                        />

                        <x-admin::form.control-group.error control-name="comment" />
                    </x-admin::form.control-group>

                    <!-- Participants -->
                    <x-admin::form.control-group>
                        <x-admin::form.control-group.label>
                            @lang('admin::app.activities.edit.participants')
                        </x-admin::form.control-group.label>

                        <x-sijilna-ui::island
                            name="activity-participants"
                            :config="[
                                'initial' => [
                                    'users' => $activity->participants->pluck('user')->filter()->values()->all(),
                                    'persons' => $activity->participants->pluck('person')->filter()->values()->all(),
                                ],
                                'endpoints' => [
                                    'users' => route('admin.settings.users.search'),
                                    'persons' => route('admin.contacts.persons.search'),
                                ],
                                'labels' => [
                                    'participants' => trans('admin::app.activities.edit.participants'),
                                    'users' => trans('admin::app.activities.edit.users'),
                                    'persons' => trans('admin::app.activities.edit.persons'),
                                    'noResults' => trans('admin::app.activities.edit.no-result-found'),
                                ],
                            ]"
                        />
                    </x-admin::form.control-group>

                    <!-- Lead -->
                    <x-admin::form.control-group class="!mb-0">
                        <x-admin::form.control-group.label>
                            @lang('admin::app.activities.edit.lead')
                        </x-admin::form.control-group.label>

                        <x-admin::attributes.edit.lookup/>

                        <v-lookup-component
                            :attribute="{'code': 'lead_id', 'name': 'Lead', 'lookup_type': 'leads'}"
                            :value='@json($lookUpEntityData)'
                        >
                            <x-admin::form.control-group.control
                                type="text"
                                placeholder="@lang('admin::app.common.start-typing')"
                            />
                        </v-lookup-component>
                    </x-admin::form.control-group>

                    {!! view_render_event('admin.activities.edit.form_controls.after') !!}
                </div>

                <div class="t-card">
                    {!! view_render_event('admin.activities.edit.accordion.general.before') !!}

                    <h2 class="t-page-header__subtitle">
                        @lang('admin::app.activities.edit.general')
                    </h2>

                    <!-- Title -->
                    <x-admin::form.control-group>
                        <x-admin::form.control-group.label class="required">
                            @lang('admin::app.activities.edit.title')
                        </x-admin::form.control-group.label>

                        <x-admin::form.control-group.control
                            type="text"
                            name="title"
                            id="title"
                            rules="required"
                            :value="old('title') ?? $activity->title"
                            :label="trans('admin::app.activities.edit.title')"
                            :placeholder="trans('admin::app.activities.edit.title')"
                        />

                        <x-admin::form.control-group.error control-name="title" />
                    </x-admin::form.control-group>

                    <!-- Edit Type -->
                    <x-admin::form.control-group>
                        <x-admin::form.control-group.label class="required">
                            @lang('admin::app.activities.edit.type')
                        </x-admin::form.control-group.label>

                        <x-admin::form.control-group.control
                            type="select"
                            name="type"
                            id="type"
                            :value="old('type') ?? $activity->type"
                            rules="required"
                            :label="trans('admin::app.activities.edit.type')"
                            :placeholder="trans('admin::app.activities.edit.type')"
                        >
                            <option value="call">@lang('admin::app.activities.edit.call')</option>
                            <option value="meeting">@lang('admin::app.activities.edit.meeting')</option>
                            <option value="lunch">@lang('admin::app.activities.edit.lunch')</option>
                        </x-admin::form.control-group.control>

                        <x-admin::form.control-group.error control-name="type" />
                    </x-admin::form.control-group>

                    <!-- Location -->
                    <x-admin::form.control-group class="!mb-0">
                        <x-admin::form.control-group.label>
                            @lang('admin::app.activities.edit.location')
                        </x-admin::form.control-group.label>

                        <x-admin::form.control-group.control
                            type="text"
                            name="location"
                            id="location"
                            :value="old('location') ?? $activity->location"
                            :label="trans('admin::app.activities.edit.location')"
                            :placeholder="trans('admin::app.activities.edit.location')"
                        />

                        <x-admin::form.control-group.error control-name="location" />
                    </x-admin::form.control-group>

                    {!! view_render_event('admin.activities.edit.accordion.general.after') !!}
                </div>
            </div>
        </div>
    </x-admin::form>

    {!! view_render_event('admin.activities.edit.form.after') !!}
</x-admin::layouts>
