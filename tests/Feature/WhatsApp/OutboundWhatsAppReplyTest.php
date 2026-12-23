<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Webkul\Contact\Models\Person;
use Webkul\Email\Models\Email;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Webkul\WhatsApp\Jobs\SendWhatsAppReply;
use Webkul\WhatsApp\Models\WhatsAppMessage;
use Webkul\WhatsApp\Services\OutboundReplyService;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config([
        'whatsapp.access_token' => 'test-access-token',
        'whatsapp.phone_number_id' => '1234567890',
        'whatsapp.graph_api_version' => 'v22.0',
    ]);
});

function outboundReplyUser(string $viewPermission = 'global'): User
{
    $role = Role::create([
        'name' => 'WhatsApp Reply Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the outbound WhatsApp reply tests.',
        'permission_type' => 'all',
        'permissions' => null,
    ]);

    return User::create([
        'name' => 'WhatsApp Reply Probe',
        'email' => 'whatsapp-reply-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => $viewPermission,
    ]);
}

/**
 * One inbound WhatsApp conversation: an inbox email row plus its sidecar,
 * optionally owned by a person and optionally backdated.
 */
function outboundReplyConversation(?User $owner = null, int $inboundAgeHours = 0): Email
{
    $person = null;

    if ($owner) {
        $person = Person::create([
            'name' => 'WhatsApp reply owner '.uniqid(),
            'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
            'contact_numbers' => [['value' => '010987654321', 'label' => 'mobile']],
            'user_id' => $owner->id,
        ]);
    }

    $email = Email::create([
        'subject' => '2010987654321',
        'source' => 'whatsapp',
        'name' => 'WhatsApp customer',
        'user_type' => 'person',
        'is_read' => 0,
        'folders' => ['inbox'],
        'from' => '2010987654321',
        'reply' => 'Hello, I would like to ask about my order.',
        'unique_id' => 'wamid.inbound-reply-'.uniqid(),
        'message_id' => 'wamid.inbound-reply-'.uniqid(),
        'reference_ids' => [],
        'person_id' => $person?->id,
    ]);

    WhatsAppMessage::forceCreate([
        'phone_number_id' => '1234567890',
        'wamid' => 'wamid.inbound-sidecar-'.uniqid(),
        'wa_id' => '2010987654321',
        'direction' => 'inbound',
        'email_id' => $email->id,
        'message_type' => 'text',
        'status' => 'received',
        'created_at' => now()->subHours($inboundAgeHours),
        'updated_at' => now()->subHours($inboundAgeHours),
    ]);

    return $email;
}

it('queues the reply as a job instead of sending it inline', function () {
    Queue::fake();

    $actor = outboundReplyUser();

    $email = outboundReplyConversation();

    app(OutboundReplyService::class)->queueReply($actor, $email->id, 'Thanks for asking.');

    Queue::assertPushed(SendWhatsAppReply::class, function ($job) use ($actor, $email) {
        return $job->actorUserId === $actor->id
            && $job->inboundEmailId === $email->id
            && $job->waId === '2010987654321'
            && $job->body === 'Thanks for asking.';
    });
});

it('sends a reply inside the 24-hour window and records a sent sidecar with the provider wamid', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [['id' => 'wamid.outbound-reply-1']],
        ], 200),
    ]);

    $actor = outboundReplyUser();

    $email = outboundReplyConversation();

    app(OutboundReplyService::class)->queueReply($actor, $email->id, 'Thanks for asking.');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://graph.facebook.com/v22.0/1234567890/messages'
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '2010987654321'
            && $request['type'] === 'text'
            && $request['text']['body'] === 'Thanks for asking.'
            && $request->hasHeader('Authorization', 'Bearer test-access-token');
    });

    $this->assertDatabaseHas('whatsapp_messages', [
        'phone_number_id' => '1234567890',
        'wamid' => 'wamid.outbound-reply-1',
        'wa_id' => '2010987654321',
        'direction' => 'outbound',
        'email_id' => $email->id,
        'body' => 'Thanks for asking.',
        'status' => 'sent',
    ]);
});

it('sends a reply whose last inbound message is just inside the window', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messages' => [['id' => 'wamid.outbound-edge-1']],
        ], 200),
    ]);

    $actor = outboundReplyUser();

    $email = outboundReplyConversation(inboundAgeHours: 23);

    app(OutboundReplyService::class)->queueReply($actor, $email->id, 'Still inside the window.');

    $this->assertDatabaseHas('whatsapp_messages', [
        'wamid' => 'wamid.outbound-edge-1',
        'direction' => 'outbound',
        'status' => 'sent',
    ]);
});

it('records a failed sidecar when the provider refuses the send', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'provider refused'],
        ], 400),
    ]);

    $actor = outboundReplyUser();

    $email = outboundReplyConversation();

    try {
        app(OutboundReplyService::class)->queueReply($actor, $email->id, 'This will fail.');

        $this->fail('Expected the provider refusal to surface from the job.');
    } catch (RuntimeException) {
        // The sync queue surfaces the job's rethrown transport failure.
    }

    $this->assertDatabaseHas('whatsapp_messages', [
        'direction' => 'outbound',
        'wa_id' => '2010987654321',
        'email_id' => $email->id,
        'body' => 'This will fail.',
        'status' => 'failed',
    ]);

    expect(WhatsAppMessage::query()->where('direction', 'outbound')->whereNotNull('wamid')->count())->toBe(0);
});

it('refuses locally with zero HTTP calls once the 24-hour window has expired', function () {
    Http::fake();

    $actor = outboundReplyUser();

    $email = outboundReplyConversation(inboundAgeHours: 25);

    app(OutboundReplyService::class)->queueReply($actor, $email->id, 'Too late to reply freely.');

    Http::assertNothingSent();

    $this->assertDatabaseHas('whatsapp_messages', [
        'direction' => 'outbound',
        'wa_id' => '2010987654321',
        'email_id' => $email->id,
        'body' => 'Too late to reply freely.',
        'status' => 'failed',
    ]);

    expect(WhatsAppMessage::query()->where('direction', 'outbound')->where('status', 'sent')->count())->toBe(0);
});

it('refuses an actor whose data scope excludes the conversation owner', function () {
    Http::fake();

    Queue::fake();

    $owner = outboundReplyUser();

    $actor = outboundReplyUser('individual');

    $email = outboundReplyConversation($owner);

    expect(fn () => app(OutboundReplyService::class)->queueReply($actor, $email->id, 'Not yours to answer.'))
        ->toThrow(AuthorizationException::class);

    Http::assertNothingSent();

    Queue::assertNothingPushed();
});

it('sends a database-queued reply through the worker and records the sent sidecar', function () {
    config(['queue.default' => 'database']);

    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messaging_product' => 'whatsapp',
            'messages' => [['id' => 'wamid.outbound-db-1']],
        ], 200),
    ]);

    $actor = outboundReplyUser();

    $email = outboundReplyConversation();

    app(OutboundReplyService::class)->queueReply($actor, $email->id, 'Queued on database.');

    Http::assertNothingSent();

    expect(DB::table('jobs')->count())->toBe(1);

    expect(Artisan::call('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--tries' => 1,
    ]))->toBe(0);

    Http::assertSent(fn ($request) => $request['text']['body'] === 'Queued on database.');

    $this->assertDatabaseHas('whatsapp_messages', [
        'wamid' => 'wamid.outbound-db-1',
        'direction' => 'outbound',
        'email_id' => $email->id,
        'body' => 'Queued on database.',
        'status' => 'sent',
    ]);
});

it('allows the owning user to reply to their own conversation', function () {
    Queue::fake();

    $owner = outboundReplyUser('individual');

    $email = outboundReplyConversation($owner);

    app(OutboundReplyService::class)->queueReply($owner, $email->id, 'My customer, my reply.');

    Queue::assertPushed(SendWhatsAppReply::class);
});
