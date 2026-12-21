{!! view_render_event('admin.leads.view.person.before', ['lead' => $lead]) !!}

@php
    /*
     * `emails` and `contact_numbers` store the raw option value the shared email and phone
     * editors submit (`work`, `home`), and those editors render the option through
     * `admin::app.common.custom-attributes.{work,home}`. Resolving the stored value through the
     * same keys is what keeps this block in the interface language instead of printing the raw
     * value, and a label the product ships no translation for keeps its stored value rather than
     * rendering empty parentheses. Nothing stored is touched: the value stays `work` in the row.
     */
    $contactLabel = function (?string $label): ?string {
        if (blank($label)) {
            return null;
        }

        $key = 'admin::app.common.custom-attributes.' . $label;

        return \Illuminate\Support\Facades\Lang::has($key) ? trans($key) : $label;
    };

    $personLabels = [
        'changeTitle' => trans('admin::app.leads.view.persons.change-title'),
        'person' => trans('admin::app.leads.common.contact.name'),
        'searchPlaceholder' => trans('admin::app.leads.common.contact.name-search-placeholder'),
        'save' => trans('admin::app.leads.view.persons.save-btn'),
        'cancel' => trans('admin::app.leads.view.persons.cancel-btn'),
        'attach' => trans('admin::app.leads.view.persons.attach-btn'),
        'required' => trans('admin::app.leads.view.persons.no-person'),
        'saved' => trans('admin::app.leads.view.persons.save-btn'),
        'combobox' => [
            'search' => trans('admin::app.leads.common.contact.name-search-placeholder'),
            'empty' => trans('admin::app.leads.view.persons.no-person'),
            'addNew' => trans('admin::app.leads.view.persons.attach-btn'),
        ],
    ];
@endphp

<section class="t-record-panel t-record-person">
    <div class="t-record-panel__header">
        <h4 class="t-record-panel__title">@lang('admin::app.leads.view.persons.title')</h4>

        @if ($lead?->person && bouncer()->hasPermission('leads.edit') && bouncer()->hasPermission('contacts.persons.edit'))
            <x-sijilna-ui::island
                name="record-attach-person"
                :config="[
                    'mode' => 'change',
                    'url' => route('admin.leads.attributes.update', $lead->id),
                    'searchUrl' => route('admin.contacts.persons.search'),
                    'currentPerson' => ['id' => $lead->person->id, 'name' => $lead->person->name],
                    'labels' => $personLabels,
                ]"
            />
        @endif
    </div>

    @if ($lead?->person)
        <div class="t-record-person__body">
            {!! view_render_event('admin.leads.view.person.avatar.before', ['lead' => $lead]) !!}

            @php
                $personInitials = collect(preg_split('/\s+/u', trim((string) $lead->person->name)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
            @endphp
            <span class="t-avatar" aria-hidden="true">{{ $personInitials }}</span>

            {!! view_render_event('admin.leads.view.person.avatar.after', ['lead' => $lead]) !!}

            <div class="t-record-person__details">
                {!! view_render_event('admin.leads.view.person.name.before', ['lead' => $lead]) !!}

                <a
                    href="{{ route('admin.contacts.persons.view', $lead->person->id) }}"
                    class="t-record-person__name"
                    target="_blank"
                >
                    {{ $lead->person->name }}
                </a>

                {!! view_render_event('admin.leads.view.person.name.after', ['lead' => $lead]) !!}

                {!! view_render_event('admin.leads.view.person.job_title.before', ['lead' => $lead]) !!}

                @if ($lead->person->job_title)
                    <span class="t-record-person__meta">
                        @if ($lead->person->organization)
                            @lang('admin::app.leads.view.persons.job-title', [
                                'job_title' => $lead->person->job_title,
                                'organization' => $lead->person->organization->name
                            ])
                        @else
                            {{ $lead->person->job_title }}
                        @endif
                    </span>
                @endif

                {!! view_render_event('admin.leads.view.person.job_title.after', ['lead' => $lead]) !!}

                {!! view_render_event('admin.leads.view.person.email.before', ['lead' => $lead]) !!}

                @foreach ($lead->person->emails ?? [] as $email)
                    <div class="t-record-person__line">
                        <a
                            class="t-record-person__link"
                            href="mailto:{{ $email['value'] }}"
                        >
                            <bdi dir="ltr">{{ $email['value'] }}</bdi>
                        </a>

                        @if ($emailLabel = $contactLabel($email['label'] ?? null))
                            <span class="t-record-person__meta">
                                ({{ $emailLabel }})
                            </span>
                        @endif
                    </div>
                @endforeach

                {!! view_render_event('admin.leads.view.person.email.after', ['lead' => $lead]) !!}

                {!! view_render_event('admin.leads.view.person.contact_numbers.before', ['lead' => $lead]) !!}

                @foreach ($lead->person->contact_numbers ?? [] as $contactNumber)
                    <div class="t-record-person__line">
                        <a
                            class="t-record-person__link"
                            href="callto:{{ $contactNumber['value'] }}"
                        >
                            <bdi dir="ltr">{{ $contactNumber['value'] }}</bdi>
                        </a>

                        @if ($contactNumberLabel = $contactLabel($contactNumber['label'] ?? null))
                            <span class="t-record-person__meta">
                                ({{ $contactNumberLabel }})
                            </span>
                        @endif
                    </div>
                @endforeach

                {!! view_render_event('admin.leads.view.person.contact_numbers.after', ['lead' => $lead]) !!}
            </div>
        </div>
    @else
        <p class="t-record-person__meta">@lang('admin::app.leads.view.persons.no-person')</p>

        @if (bouncer()->hasPermission('leads.edit') && bouncer()->hasPermission('contacts.persons.edit'))
            <x-sijilna-ui::island
                name="record-attach-person"
                :config="[
                    'mode' => 'attach',
                    'url' => route('admin.leads.attributes.update', $lead->id),
                    'searchUrl' => route('admin.contacts.persons.search'),
                    'labels' => $personLabels,
                ]"
            />
        @endif
    @endif
</section>

{!! view_render_event('admin.leads.view.person.after', ['lead' => $lead]) !!}
