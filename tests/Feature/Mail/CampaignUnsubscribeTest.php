<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Webkul\Admin\Notifications\Common;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Marketing\Helpers\Campaign as CampaignHelper;
use Webkul\Marketing\Mail\CampaignMail;
use Webkul\Marketing\Models\Campaign;
use Webkul\Marketing\Support\UnsubscribeToken;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function unsubscribeSentHeaders(): array
{
    $transport = Mail::mailer()->getSymfonyTransport();

    while (str_starts_with($transport::class, 'App\\Support\\Mail\\')) {
        $property = new ReflectionProperty($transport, 'transport');
        $property->setAccessible(true);
        $transport = $property->getValue($transport);
    }

    return collect($transport->messages())->map(function ($sent) {
        $headers = [];
        foreach ($sent->getOriginalMessage()->getHeaders()->all() as $header) {
            $body = $header->getBody();
            $headers[strtolower($header->getName())] = is_array($body)
                ? implode(', ', array_map(fn ($value) => method_exists($value, 'getAddress') ? $value->getAddress() : (string) $value, $body))
                : (string) $body;
        }

        return $headers;
    })->all();
}

function unsubscribeMakeCampaign(string $mailTo): Campaign
{
    DB::table('marketing_campaigns')->update(['status' => 0]);

    $templateId = DB::table('email_templates')->insertGetId([
        'name' => 'unsubscribe-test-'.uniqid(),
        'subject' => 'Template',
        'content' => '<p>hi</p>',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $id = DB::table('marketing_campaigns')->insertGetId([
        'name' => 'unsubscribe-test-'.uniqid(),
        'subject' => 'Offer',
        'status' => 1,
        'type' => 'email',
        'mail_to' => $mailTo,
        'marketing_template_id' => $templateId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return Campaign::find($id);
}

function unsubscribeMakePerson(string $email): void
{
    $owner = User::create([
        'name' => 'Unsubscribe Test Owner',
        'email' => uniqid().'@example.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => Role::create([
            'name' => 'unsubscribe-test-'.uniqid(),
            'description' => 'test',
            'permission_type' => 'all',
        ])->id,
    ]);

    app(PersonRepository::class)->create([
        'name' => 'Unsubscribe Person '.uniqid(),
        'entity_type' => 'persons',
        'emails' => [['value' => $email, 'label' => 'work']],
        'user_id' => $owner->id,
    ]);
}

beforeEach(function () {
    config([
        'mail.default' => 'array',
        'mail.from.address' => 'probe@acme.test',
        'mail.from.name' => 'Probe',
        'mail.domain' => 'acme.test',
    ]);

    Mail::purge('array');
});

it('adds List-Unsubscribe and one-click headers to campaign mail only', function () {
    $campaign = unsubscribeMakeCampaign('persons');

    Mail::send(new CampaignMail('dest@dest.test', $campaign));

    $headers = unsubscribeSentHeaders()[0];

    expect($headers)->toHaveKey('list-unsubscribe')
        ->and($headers['list-unsubscribe'])->toContain('/marketing/unsubscribe/')
        ->and($headers)->toHaveKey('list-unsubscribe-post')
        ->and($headers['list-unsubscribe-post'])->toContain('List-Unsubscribe=One-Click');

    Mail::purge('array');

    Mail::send(new Common(['to' => ['dest@dest.test'], 'subject' => 's', 'body' => 'b']));

    expect(unsubscribeSentHeaders()[0])->not->toHaveKey('list-unsubscribe');
});

it('confirms on GET without suppressing and opts out on POST with a valid token', function () {
    $token = UnsubscribeToken::generate('Person@Dest.test');

    $this->get('/marketing/unsubscribe/'.$token)->assertOk();

    $this->assertDatabaseMissing('marketing_suppressions', ['email' => 'person@dest.test']);

    $this->post('/marketing/unsubscribe/'.$token)->assertOk();

    $this->assertDatabaseHas('marketing_suppressions', ['email' => 'person@dest.test']);
});

it('refuses a tampered token without suppressing', function () {
    $token = UnsubscribeToken::generate('victim@dest.test');
    $tampered = substr($token, 0, -1).(substr($token, -1) === 'a' ? 'b' : 'a');

    $this->post('/marketing/unsubscribe/'.$tampered)->assertForbidden();
    $this->get('/marketing/unsubscribe/'.$tampered)->assertForbidden();

    $this->assertDatabaseMissing('marketing_suppressions', ['email' => 'victim@dest.test']);
});

it('skips suppressed persons when processing campaigns', function () {
    unsubscribeMakePerson('suppressed@dest.test');
    unsubscribeMakePerson('receives@dest.test');

    DB::table('marketing_suppressions')->insert([
        'email' => 'suppressed@dest.test',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    unsubscribeMakeCampaign('persons');

    app(CampaignHelper::class)->process();

    $recipients = collect(unsubscribeSentHeaders())
        ->pluck('to')
        ->implode(' ');

    expect($recipients)->not->toContain('suppressed@dest.test')
        ->and($recipients)->toContain('receives@dest.test');
});

it('honours an explicit mail_to address instead of every person', function () {
    unsubscribeMakePerson('bystander@dest.test');

    unsubscribeMakeCampaign('vip@acme.test');

    app(CampaignHelper::class)->process();

    $recipients = collect(unsubscribeSentHeaders())
        ->pluck('to')
        ->implode(' ');

    expect($recipients)->toContain('vip@acme.test')
        ->and($recipients)->not->toContain('bystander@dest.test');
});

it('sends to nobody and logs critical when explicit mail_to parses to no valid addresses', function () {
    unsubscribeMakePerson('bystander2@dest.test');

    $campaign = unsubscribeMakeCampaign('broken@, also-broken@');

    Log::spy();

    app(CampaignHelper::class)->process();

    expect(collect(unsubscribeSentHeaders()))->toBeEmpty();

    Log::shouldHaveReceived('critical')
        ->withArgs(fn (string $message) => str_contains($message, (string) $campaign->id) && str_contains($message, 'valid email addresses'))
        ->atLeast()->once();
});

it('sends campaign mail synchronously even when the database queue is configured', function () {
    config(['queue.default' => 'database']);

    unsubscribeMakeCampaign('vip@acme.test');

    $jobsBefore = DB::table('jobs')->count();
    $failedBefore = DB::table('failed_jobs')->count();

    app(CampaignHelper::class)->process();

    expect(collect(unsubscribeSentHeaders())->pluck('to')->implode(' '))->toContain('vip@acme.test')
        ->and(DB::table('jobs')->count())->toBe($jobsBefore)
        ->and(DB::table('failed_jobs')->count())->toBe($failedBefore);
});

it('skips a suppressed explicit mail_to address', function () {
    DB::table('marketing_suppressions')->insert([
        'email' => 'vip@acme.test',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    unsubscribeMakeCampaign('vip@acme.test');

    app(CampaignHelper::class)->process();

    $recipients = collect(unsubscribeSentHeaders())
        ->pluck('to')
        ->implode(' ');

    expect($recipients)->not->toContain('vip@acme.test');
});
