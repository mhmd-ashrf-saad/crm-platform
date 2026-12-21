{!! view_render_event('admin.contacts.persons.view.organization.before', ['person' => $person]) !!}

@if ($person?->organization)
    <section class="t-record-panel t-record-organization">
        <div class="t-record-panel__header">
            <h4 class="t-record-panel__title">
                @lang('admin::app.contacts.persons.view.about-organization')
            </h4>

            <a
                href="{{ route('admin.contacts.organizations.edit', $person->organization->id) }}"
                class="t-icon-btn t-icon-btn--sm"
                target="_blank"
                aria-label="@lang('admin::app.common.edit')"
                title="@lang('admin::app.common.edit')"
            >
                <svg class="t-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="16" height="16" aria-hidden="true"><path d="M4 20h4l10-10-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
            </a>
        </div>

        @php
            $organizationInitials = collect(preg_split('/\s+/u', trim((string) $person->organization->name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp

        <div class="t-record-person__body">
            {!! view_render_event('admin.contacts.persons.view.organization.avatar.before', ['person' => $person]) !!}

            <!-- Organization Initials -->
            <span class="t-avatar" aria-hidden="true">{{ $organizationInitials }}</span>

            {!! view_render_event('admin.contacts.persons.view.organization.avatar.after', ['person' => $person]) !!}

            <!-- Organization Details -->
            <div class="t-record-person__details">
                {!! view_render_event('admin.contacts.persons.view.organization.name.before', ['person' => $person]) !!}

                <span class="t-record-person__name">
                    {{ $person->organization->name }}
                </span>

                {!! view_render_event('admin.contacts.persons.view.organization.name.after', ['person' => $person]) !!}

                {!! view_render_event('admin.contacts.persons.view.organization.address.before', ['person' => $person]) !!}

                @if ($person->organization->address)
                    @php
                        /**
                         * A partial address arrives with `state` or `country` missing, null or an
                         * empty string — every seeded organization stores `state` as `''`. Both
                         * lookups take a `string`, so a null is a `TypeError`, and an empty value
                         * rendered an empty row under the city. Read them the way
                         * `AttributeValueRepository` and `AbstractEntity` do, and skip the line when
                         * it has nothing to print, so a complete address still renders identically.
                         */
                        $state = $person->organization->address['state'] ?? null;

                        $country = $person->organization->address['country'] ?? null;
                    @endphp

                    @isset($person->organization->address['address'])
                        <span class="t-record-person__meta">
                            {{ $person->organization->address['address'] }}
                        </span>
                    @endisset

                    @if(
                        isset($person->organization->address['postcode'])
                        && isset($person->organization->address['city'])
                    )
                        <span class="t-record-person__meta">
                            {{ $person->organization->address['postcode'] . '  ' . $person->organization->address['city'] }}
                        </span>
                    @endif

                    @if ($state !== null && $state !== '')
                        <span class="t-record-person__meta">
                            {{ core()->state_name((string) $state, $country === null ? null : (string) $country) }}
                        </span>
                    @endif

                    @if ($country !== null && $country !== '')
                        <span class="t-record-person__meta">
                            {{ core()->country_name((string) $country) }}
                        </span>
                    @endif
                @endif

                {!! view_render_event('admin.contacts.persons.view.organization.address.after', ['person' => $person]) !!}
            </div>
        </div>
    </section>
@endif

{!! view_render_event('admin.contacts.persons.view.organization.after', ['person' => $person]) !!}
