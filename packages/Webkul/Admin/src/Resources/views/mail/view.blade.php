@php
    if (! $email->is_read) {
        $email->is_read = true;
        $email->save();
    }

    $mailFormatEmail = function ($message) use (&$mailFormatEmail) {
        return [
            'id' => $message->id,
            'parent_id' => $message->parent_id,
            'subject' => $message->subject,
            'name' => $message->name,
            'from' => $message->from,
            'reply_to' => $message->reply_to ?: [],
            'cc' => $message->cc ?: [],
            'bcc' => $message->bcc ?: [],
            'reply' => $message->reply,
            'is_read' => (bool) $message->is_read,
            'person_id' => $message->person_id,
            'lead_id' => $message->lead_id,
            'created' => $message->created_at?->toIso8601String(),
            'time' => $message->created_at?->diffForHumans(),
            'time_ago' => $message->time_ago,
            'person' => $message->person ? [
                'id' => $message->person->id,
                'name' => $message->person->name,
                'emails' => $message->person->emails ?: [],
                'contact_numbers' => $message->person->contact_numbers ?: [],
            ] : null,
            'lead' => $message->lead ? [
                'id' => $message->lead->id,
                'title' => $message->lead->title,
            ] : null,
            'attachments' => $message->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->name,
                'path' => $attachment->path,
            ])->values()->all(),
            'emails' => $message->emails->map(fn ($child) => $mailFormatEmail($child))->values()->all(),
        ];
    };

    $mailViewEmail = $mailFormatEmail($email);

    $mailViewMarkers = [
        'listBefore' => (string) view_render_event('admin.mail.view.email-list.before', ['email' => $email]),
        'listAfter' => (string) view_render_event('admin.mail.view.email-list.before', ['email' => $email]),
        'itemBefore' => (string) view_render_event('admin.mail.view.email-item.before', ['email' => $email]),
        'itemAfter' => (string) view_render_event('admin.mail.view.email-item.after', ['email' => $email]),
        'avatarBefore' => (string) view_render_event('admin.mail.view.avatar.before', ['email' => $email]),
        'avatarAfter' => (string) view_render_event('admin.mail.view.avatar.after', ['email' => $email]),
        'receiversBefore' => (string) view_render_event('admin.mail.view.mail_receivers.before', ['email' => $email]),
        'receiversAfter' => (string) view_render_event('admin.mail.view.mail_receivers.after', ['email' => $email]),
        'timeBefore' => (string) view_render_event('admin.mail.view.time_actions.before', ['email' => $email]).(string) view_render_event('admin.mail.view.time_actions.before', ['email' => $email]),
        'timeAfter' => '',
        'bodyBefore' => (string) view_render_event('admin.mail.view.mail_body.before', ['email' => $email]),
        'bodyAfter' => (string) view_render_event('admin.mail.view.mail_body.after', ['email' => $email]),
        'attachBefore' => (string) view_render_event('admin.mail.view.attach.before', ['email' => $email]),
        'attachAfter' => (string) view_render_event('admin.mail.view.attach.after', ['email' => $email]),
        'replyBarBefore' => (string) view_render_event('admin.mail.view.replay_reply_all_forward_email.before', ['email' => $email]),
        'replyBarAfter' => (string) view_render_event('admin.mail.view.replay_reply_all_forward_email.after', ['email' => $email]),
        'formBefore' => (string) view_render_event('admin.mail.view.form.before', ['email' => $email]),
        'formAfter' => (string) view_render_event('admin.mail.view.form.after', ['email' => $email]),
        'contactLookupBefore' => (string) view_render_event('admin.mail.view.contact_lookup.before', ['email' => $email]),
        'contactLookupAfter' => (string) view_render_event('admin.mail.view.contact_lookup.after', ['email' => $email]),
        'leadLookupBefore' => (string) view_render_event('admin.mail.view.lead_lookup.before', ['email' => $email]),
        'leadLookupAfter' => (string) view_render_event('admin.mail.view.lead_lookup.after', ['email' => $email]),
        'contactFormBefore' => (string) view_render_event('admin.mail.view.contact_form.before', ['email' => $email]),
        'contactFormAfter' => (string) view_render_event('admin.mail.view.contact_form.after', ['email' => $email]),
        'leadFormBefore' => (string) view_render_event('admin.mail.view.lead_form.before', ['email' => $email]),
        'leadFormAfter' => (string) view_render_event('admin.mail.view.lead_form.after', ['email' => $email]),
        'actionMailBefore' => (string) view_render_event('admin.mail.view.action_mail.before', ['email' => $email]),
        'actionMailAfter' => (string) view_render_event('admin.mail.view.action_mail.after', ['email' => $email]),
    ];

    $mailViewConfig = [
        'email' => $mailViewEmail,
        'csrf' => csrf_token(),
        'locale' => app()->getLocale(),
        'dir' => in_array(app()->getLocale(), ['ar', 'fa'], true) ? 'rtl' : 'ltr',
        'uploadUrl' => route('admin.tinymce.upload'),
        'markers' => $mailViewMarkers,
        'permissions' => [
            'createPerson' => bouncer()->hasPermission('contacts.persons.create'),
            'editPerson' => bouncer()->hasPermission('contacts.persons.edit'),
            'createLead' => bouncer()->hasPermission('leads.create'),
            'viewLead' => bouncer()->hasPermission('leads.view'),
            'any' => bouncer()->hasPermission('contacts.persons.create')
                || bouncer()->hasPermission('contacts.persons.edit')
                || bouncer()->hasPermission('leads.create')
                || bouncer()->hasPermission('leads.view'),
        ],
        'urls' => [
            'store' => route('admin.mail.store'),
            'update' => route('admin.mail.update', ['id' => ':id']),
            'delete' => route('admin.mail.delete', ['id' => ':id']),
            'attachmentDownload' => route('admin.mail.attachment_download'),
            'contactsSearch' => route('admin.contacts.persons.search'),
            'leadsSearch' => route('admin.leads.search'),
            'personsStore' => route('admin.contacts.persons.store'),
            'leadsStore' => route('admin.leads.store'),
            'personEdit' => route('admin.contacts.persons.edit', ['id' => ':id']),
            'leadView' => route('admin.leads.view', ['id' => ':id']),
        ],
        'labels' => [
            'from' => trans('admin::app.mail.index.datagrid.from'),
            'to' => trans('admin::app.mail.view.to'),
            'cc' => trans('admin::app.mail.view.cc'),
            'bcc' => trans('admin::app.mail.view.bcc'),
            'reply' => trans('admin::app.mail.view.reply'),
            'replyAll' => trans('admin::app.mail.view.reply-all'),
            'forward' => trans('admin::app.mail.view.forward'),
            'delete' => trans('admin::app.mail.view.delete'),
            'showMore' => trans('admin::app.mail.view.show-more'),
            'more' => trans('admin::app.mail.view.more'),
            'noSubject' => trans('admin::app.mail.view.no-subject'),
            'unread' => trans('admin::app.mail.view.unread'),
            'download' => trans('admin::app.mail.view.download'),
            'confirm' => trans('admin::app.components.modal.confirm.message'),
            'saveFailed' => trans('admin::app.mail.view.save-failed'),
            'nameRequired' => trans('admin::app.mail.view.name-required'),
            'titleRequired' => trans('admin::app.mail.view.title-required'),
            'noResult' => trans('admin::app.mail.view.no-result-found'),
            'searching' => trans('admin::app.mail.view.searching'),
            'searchExistingContact' => trans('admin::app.mail.view.search-an-existing-contact'),
            'searchExistingLead' => trans('admin::app.mail.view.search-an-existing-lead'),
            'addNewContact' => trans('admin::app.mail.view.add-new-contact'),
            'addNewLead' => trans('admin::app.mail.view.add-new-lead'),
            'search' => trans('admin::app.components.datagrid.toolbar.search.title'),
            'cancel' => trans('admin::app.mail.view.cancel'),
            'save' => trans('admin::app.mail.view.save'),
            'name' => trans('admin::app.mail.view.name'),
            'email' => trans('admin::app.mail.view.email'),
            'phone' => trans('admin::app.mail.view.phone'),
            'titleLabel' => trans('admin::app.mail.view.lead-title'),
            'contact' => trans('admin::app.mail.view.linked-contact'),
            'lead' => trans('admin::app.mail.view.linked-lead'),
            'linkTitle' => trans('admin::app.mail.view.link-to-contact'),
            'openContact' => trans('admin::app.mail.view.open-contact'),
            'openLead' => trans('admin::app.mail.view.open-lead'),
            'unlink' => trans('admin::app.mail.view.unlink'),
        ],
    ];
@endphp

<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.mail.view.subject', ['subject' => strip_tags($email->subject)])
    </x-slot>

    <header class="t-page-header">
        <div class="t-page-header__copy">
            <x-admin::breadcrumbs
                name="mail.route.view"
                :entity="$email"
                :route="request('route')"
            />

            {!! view_render_event('admin.mail.view.form.before', ['email' => $email]) !!}

            <h1 class="t-page-header__title">
                @lang('admin::app.mail.view.title')
            </h1>

            <span class="t-mail-thread__route">{{ ucfirst(request('route')) }}</span>

            {!! view_render_event('admin.mail.view.form.after', ['email' => $email]) !!}
        </div>

        <div class="t-page-header__actions">
            {!! view_render_event('admin.mail.view.tags.before', ['email' => $email]) !!}

            <x-admin::tags
                :attach-endpoint="route('admin.mail.tags.attach', $email->id)"
                :detach-endpoint="route('admin.mail.tags.detach', $email->id)"
                :added-tags="$email->tags"
            />

            {!! view_render_event('admin.mail.view.tags.after', ['email' => $email]) !!}
        </div>
    </header>

    <div class="mt-3.5">
        {!! view_render_event('admin.mail.view.email-list.before', ['email' => $email]) !!}

        <x-sijilna-ui::island
            name="mail-thread"
            :config="$mailViewConfig"
        />

        {!! view_render_event('admin.mail.view.email-list.before', ['email' => $email]) !!}
    </div>
</x-admin::layouts>
