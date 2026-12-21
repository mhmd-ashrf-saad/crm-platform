<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Webkul\Activity\Models\Activity;
use Webkul\Core\ViewRenderEventManager;
use Webkul\Email\Models\Email;
use Webkul\Lead\Models\Lead;

uses(DatabaseTransactions::class);

/** Every mail view hook the rebuilt mail thread island must keep firing. */
function rebuiltMailViewHooks(): array
{
    return [
        'admin.mail.view.form.before',
        'admin.mail.view.form.after',
        'admin.mail.view.tags.before',
        'admin.mail.view.tags.after',
        'admin.mail.view.email-list.before',
        'admin.mail.view.email-item.before',
        'admin.mail.view.email-item.after',
        'admin.mail.view.avatar.before',
        'admin.mail.view.avatar.after',
        'admin.mail.view.mail_receivers.before',
        'admin.mail.view.mail_receivers.after',
        'admin.mail.view.time_actions.before',
        'admin.mail.view.mail_body.before',
        'admin.mail.view.mail_body.after',
        'admin.mail.view.attach.before',
        'admin.mail.view.attach.after',
        'admin.mail.view.replay_reply_all_forward_email.before',
        'admin.mail.view.replay_reply_all_forward_email.after',
        'admin.mail.view.contact_lookup.before',
        'admin.mail.view.contact_lookup.after',
        'admin.mail.view.lead_lookup.before',
        'admin.mail.view.lead_lookup.after',
        'admin.mail.view.contact_form.before',
        'admin.mail.view.contact_form.after',
        'admin.mail.view.lead_form.before',
        'admin.mail.view.lead_form.after',
        'admin.mail.view.action_mail.before',
        'admin.mail.view.action_mail.after',
    ];
}

function rebuiltActivitiesHooks(): array
{
    return [
        'admin.activities.index.activities.before',
        'admin.activities.index.activities.after',
        'admin.activities.index.toggle_view.before',
        'admin.activities.index.toggle_view.after',
        'admin.activities.index.datagrid.before',
        'admin.activities.index.datagrid.after',
        'admin.activities.index.vue_calender.before',
        'admin.activities.index.vue_calender.after',
        'admin.components.activities.before',
        'admin.components.activities.after',
        'admin.components.activities.content.before',
        'admin.components.activities.content.after',
        'admin.components.activities.content.types.before',
        'admin.components.activities.content.types.after',
        'admin.components.activities.content.activity.list.before',
        'admin.components.activities.content.activity.list.after',
        'admin.components.activities.content.activity.item.before',
        'admin.components.activities.content.activity.item.after',
        'admin.components.activities.content.activity.item.icon.before',
        'admin.components.activities.content.activity.item.icon.after',
        'admin.components.activities.content.activity.item.title.before',
        'admin.components.activities.content.activity.item.title.after',
        'admin.components.activities.content.activity.item.time_and_user.before',
        'admin.components.activities.content.activity.item.time_and_user.after',
        'admin.components.activities.content.activity.item.description.before',
        'admin.components.activities.content.activity.item.description.after',
        'admin.components.activities.content.activity.item.details.before',
        'admin.components.activities.content.activity.item.details.after',
        'admin.components.activities.content.activity.item.attachments.before',
        'admin.components.activities.content.activity.item.attachments.after',
        'admin.components.activities.content.activity.item.more_actions.before',
        'admin.components.activities.content.activity.item.more_actions.after',
    ];
}

function rebuiltMailIndexHooks(): array
{
    return [
        'admin.mail.create.breadcrumbs.before',
        'admin.mail.create.breadcrumbs.after',
        'admin.mail.create.compose_mail_btn.before',
        'admin.mail.create.compose_mail_btn.after',
        'admin.mail.inbox.datagrid.before',
        'admin.mail.inbox.datagrid.after',
        'admin.mail.create.form.before',
        'admin.mail.create.form.after',
    ];
}

it('keeps every mail view hook firing through the island markers', function () {
    $fired = [];

    foreach (rebuiltMailViewHooks() as $hook) {
        Event::listen($hook, function (ViewRenderEventManager $manager) use ($hook, &$fired) {
            $fired[] = $hook;
            $manager->addTemplate("<!-- hook:{$hook} -->");
        });
    }

    $email = Email::create([
        'subject' => 'Hook test thread',
        'source' => 'web',
        'user_type' => 'admin',
        'name' => 'Sender',
        'reply' => '<p>Hello</p>',
        'is_read' => 0,
        'folders' => ['inbox'],
        'from' => 'sender@example.test',
        'sender' => [],
        'reply_to' => ['sender@example.test'],
        'cc' => [],
        'bcc' => [],
        'unique_id' => 'hook-test-'.uniqid(),
        'message_id' => 'hook-test-'.uniqid(),
        'reference_ids' => [],
    ]);

    $response = test()
        ->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/mail/inbox/'.$email->id);

    expect($response->getStatusCode())->toBe(200);

    $markup = $response->getContent();

    foreach (rebuiltMailViewHooks() as $hook) {
        expect($fired)->toContain($hook);
        expect($markup)->toContain('hook:'.$hook);
    }

    expect($markup)->toContain('data-sijilna-island="mail-thread"');
    expect($markup)->not->toContain('v-email-item');
});

it('keeps mail index and activities hooks firing on rebuilt pages', function () {
    $hooks = array_merge(rebuiltMailIndexHooks(), rebuiltActivitiesHooks());
    $fired = [];

    foreach ($hooks as $hook) {
        Event::listen($hook, function (ViewRenderEventManager $manager) use ($hook, &$fired) {
            $fired[] = $hook;
            $manager->addTemplate("<!-- hook:{$hook} -->");
        });
    }

    $admin = getDefaultAdmin();

    $mail = test()->actingAs($admin, 'user')->get('/admin/mail/inbox');

    expect($mail->getStatusCode())->toBe(200);
    expect($mail->getContent())->toContain('data-sijilna-island="mail-inbox"');

    $activities = test()->actingAs($admin, 'user')->get('/admin/activities');

    expect($activities->getStatusCode())->toBe(200);
    expect($activities->getContent())->toContain('data-sijilna-island="record-table"');

    $calendar = test()->actingAs($admin, 'user')->get('/admin/activities?view-type=calendar');

    expect($calendar->getStatusCode())->toBe(200);
    expect($calendar->getContent())->toContain('data-sijilna-island="activity-calendar"');

    $pipeline = securityTestPipeline();

    $lead = Lead::create([
        'title' => 'Activity hook lead',
        'user_id' => $admin->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);

    $activity = Activity::create([
        'title' => 'Activity hook item',
        'type' => 'note',
        'comment' => 'Hook body',
        'is_done' => 0,
        'user_id' => $admin->id,
    ]);

    $lead->activities()->attach($activity->id);

    $leadView = test()->actingAs($admin, 'user')->get('/admin/leads/view/'.$lead->id);

    expect($leadView->getStatusCode())->toBe(200);
    expect($leadView->getContent())->toContain('data-sijilna-island="activity-timeline"');

    $markup = $mail->getContent().$activities->getContent().$calendar->getContent().$leadView->getContent();

    foreach ($hooks as $hook) {
        expect($fired)->toContain($hook);
        expect($markup)->toContain('hook:'.$hook);
    }
});
