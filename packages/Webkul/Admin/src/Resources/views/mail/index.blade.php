<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('mail.' . $route, 'admin::app.mail.index.' . $route) }}
    </x-slot>

    @php
        $mailFolders = [
            ['key' => 'inbox', 'icon' => 'inbox'],
            ['key' => 'draft', 'icon' => 'file'],
            ['key' => 'sent', 'icon' => 'send'],
            ['key' => 'outbox', 'icon' => 'archive'],
            ['key' => 'trash', 'icon' => 'trash'],
        ];

        $mailMarkers = [
            'datagridBefore' => (string) view_render_event('admin.mail.' . $route . '.datagrid.before'),
            'datagridAfter' => (string) view_render_event('admin.mail.' . $route . '.datagrid.after'),
            'formBefore' => (string) view_render_event('admin.mail.create.form.before'),
            'formAfter' => (string) view_render_event('admin.mail.create.form.after'),
        ];

        $mailConfig = [
            'src' => route('admin.mail.index', $route),
            'route' => $route,
            'csrf' => csrf_token(),
            'locale' => app()->getLocale(),
            'dir' => in_array(app()->getLocale(), ['ar', 'fa'], true) ? 'rtl' : 'ltr',
            'openModalOnLoad' => (bool) request('openModal'),
            'uploadUrl' => route('admin.tinymce.upload'),
            'markers' => $mailMarkers,
            'urls' => [
                'store' => route('admin.mail.store'),
                'update' => route('admin.mail.update', ['id' => ':id']),
            ],
            'labels' => [
                'title' => menu()->getLabel('mail.' . $route, 'admin::app.mail.index.' . $route),
                'search' => trans('admin::app.components.datagrid.toolbar.search.title'),
                'perPage' => trans('admin::app.components.datagrid.toolbar.per-page'),
                'date' => trans('admin::app.mail.index.datagrid.date'),
                'from' => trans('admin::app.mail.index.datagrid.from'),
                'subject' => trans('admin::app.mail.index.datagrid.subject'),
                'refresh' => trans('admin::app.mail.index.refresh'),
                'composeTitle' => trans('admin::app.mail.index.compose-title'),
                'previousPage' => trans('admin::app.common.previous-page'),
                'nextPage' => trans('admin::app.common.next-page'),
                'selectAll' => trans('admin::app.common.select-all-records'),
                'selectRecord' => trans('admin::app.components.datagrid.table.select-record'),
                'selected' => trans('admin::app.components.datagrid.toolbar.selected'),
                'clearSelection' => trans('admin::app.components.datagrid.table.clear-selection'),
                'emptyTitle' => trans('admin::app.components.datagrid.table.no-records-available'),
                'emptyDescription' => trans('admin::app.components.datagrid.table.no-records-description'),
                'loading' => trans('admin::app.components.datagrid.table.loading'),
                'close' => trans('admin::app.common.close'),
                'title' => trans('admin::app.mail.index.mail.title'),
                'to' => trans('admin::app.mail.index.mail.to'),
                'enterEmails' => trans('admin::app.mail.index.mail.enter-emails'),
                'cc' => trans('admin::app.mail.index.mail.cc'),
                'bcc' => trans('admin::app.mail.index.mail.bcc'),
                'subject' => trans('admin::app.mail.index.mail.subject'),
                'message' => trans('admin::app.mail.index.mail.message'),
                'draft' => trans('admin::app.mail.index.mail.draft'),
                'send' => trans('admin::app.mail.index.mail.send-btn'),
                'attachment' => trans('admin::app.mail.index.datagrid.attachments'),
                'toRequired' => trans('admin::app.mail.index.mail.to'),
                'replyRequired' => trans('admin::app.mail.index.mail.message'),
                'subjectRequired' => trans('admin::app.mail.index.mail.subject'),
                'noSubject' => trans('admin::app.mail.view.no-subject'),
                'unread' => trans('admin::app.mail.view.unread'),
                'confirm' => trans('admin::app.components.modal.confirm.message'),
            ],
        ];
    @endphp

    <header class="t-page-header">
        <div class="t-page-header__copy">
            {!! view_render_event('admin.mail.create.breadcrumbs.before') !!}

            <x-admin::breadcrumbs
                name="mail.route"
                :entity="$route"
            />

            {!! view_render_event('admin.mail.create.breadcrumbs.after') !!}

            <h1 class="t-page-header__title">
                {{ menu()->getLabel('mail.' . $route, 'admin::app.mail.index.' . $route) }}
            </h1>
        </div>

        <div class="t-page-header__actions">
            {!! view_render_event('admin.mail.create.compose_mail_btn.before') !!}

            @if (bouncer()->hasPermission('mail.compose'))
                <button
                    type="button"
                    class="t-btn t-btn--primary"
                    data-mail-compose
                >
                    @lang('admin::app.mail.index.compose-mail-btn')
                </button>
            @endif

            {!! view_render_event('admin.mail.create.compose_mail_btn.after') !!}
        </div>
    </header>

    <div class="t-mail-shell mt-3.5">
        <nav class="t-mail-folders" aria-label="@lang('admin::app.mail.index.btn')">
            @foreach ($mailFolders as $folder)
                @if (bouncer()->hasPermission('mail.' . $folder['key']))
                    <a
                        href="{{ route('admin.mail.index', ['route' => $folder['key']]) }}"
                        class="t-mail-folder {{ $route === $folder['key'] ? 't-mail-folder--active' : '' }}"
                        @if ($route === $folder['key']) aria-current="page" @endif
                    >
                        @lang('admin::app.mail.index.' . $folder['key'])
                    </a>
                @endif
            @endforeach
        </nav>

        <x-sijilna-ui::island
            name="mail-inbox"
            :config="$mailConfig"
        />
    </div>
</x-admin::layouts>
