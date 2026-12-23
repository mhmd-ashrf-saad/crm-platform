<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Webkul\Attribute\Models\Attribute;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Source;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Webkul\WebForm\Models\LeadCaptureRequest;
use Webkul\WebForm\Models\WebForm;
use Webkul\WebForm\Models\WebFormAttribute;

uses(DatabaseTransactions::class);

function makeIntakeOwner(): User
{
    $role = Role::create([
        'name' => 'Intake Owner Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the lead intake tests.',
        'permission_type' => 'all',
    ]);

    return User::create([
        'name' => 'Intake Owner',
        'email' => 'intake-owner-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

function makeIntakeForm(array $overrides = [], array $exposedCodes = ['leads.title', 'persons.name', 'persons.emails']): WebForm
{
    securityTestPipeline();

    $webForm = WebForm::create(array_merge([
        'form_id' => bin2hex(random_bytes(8)),
        'title' => 'Intake form',
        'description' => 'Webhook intake.',
        'submit_button_label' => 'Send',
        'submit_success_action' => 'message',
        'submit_success_content' => 'Thanks.',
        'create_lead' => 1,
    ], $overrides));

    foreach ($exposedCodes as $sortOrder => $qualified) {
        [$entityType, $code] = explode('.', $qualified, 2);

        WebFormAttribute::create([
            'name' => $code,
            'is_required' => 0,
            'is_hidden' => 0,
            'sort_order' => $sortOrder + 1,
            'attribute_id' => webFormAttributeFor($entityType, $code)->id,
            'web_form_id' => $webForm->id,
        ]);
    }

    return $webForm;
}

function generateIntakeKey(WebForm $webForm): string
{
    $response = test()->actingAs(getDefaultAdmin(), 'user')
        ->post(route('admin.settings.web_forms.intake_key.generate', $webForm->id));

    $response->assertRedirect();

    $key = session('intake_key_generated');

    expect($key)->toBeString()->and(strlen($key))->toBeGreaterThanOrEqual(40);

    return $key;
}

function revokeIntakeKey(WebForm $webForm): void
{
    test()->actingAs(getDefaultAdmin(), 'user')
        ->post(route('admin.settings.web_forms.intake_key.revoke', $webForm->id))
        ->assertRedirect();
}

function intakePayload(string $title, ?string $email = null): array
{
    return [
        'leads' => ['title' => $title],
        'persons' => [
            'name' => 'Intake Visitor',
            'emails' => [[
                'value' => $email ?? 'intake-'.bin2hex(random_bytes(6)).'@example.invalid',
                'label' => 'work',
            ]],
        ],
    ];
}

function postIntake(WebForm $webForm, array $payload, ?string $key = null, array $headers = [], ?string $ip = null)
{
    $request = test();

    if ($ip) {
        $request = $request->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    if ($key !== null) {
        $request = $request->withHeader('X-Lead-Capture-Key', $key);
    }

    foreach ($headers as $name => $value) {
        $request = $request->withHeader($name, $value);
    }

    return $request->postJson('/api/v1/web-forms/'.$webForm->id.'/intake', $payload);
}

it('creates a lead from the intake webhook with the form source and owner', function () {
    $owner = makeIntakeOwner();
    $source = Source::create(['name' => 'Intake Source '.bin2hex(random_bytes(4))]);

    $webForm = makeIntakeForm(['user_id' => $owner->id, 'lead_source_id' => $source->id]);
    $key = generateIntakeKey($webForm);

    $title = 'Intake enquiry '.bin2hex(random_bytes(4));

    postIntake($webForm, intakePayload($title), $key)
        ->assertStatus(201)
        ->assertJsonStructure(['lead_id', 'person_id']);

    $lead = Lead::where('title', $title)->first();

    expect($lead)->not->toBeNull()
        ->and($lead->user_id)->toBe($owner->id)
        ->and($lead->lead_source_id)->toBe($source->id);

    expect($webForm->refresh()->intake_key_last_used_at)->not->toBeNull();
});

it('rejects intake without a key header', function () {
    $webForm = makeIntakeForm();
    generateIntakeKey($webForm);

    postIntake($webForm, intakePayload('No header'), null)->assertStatus(401);
});

it('rejects intake with a wrong key', function () {
    $webForm = makeIntakeForm();
    generateIntakeKey($webForm);

    postIntake($webForm, intakePayload('Wrong key'), 'lc_'.str_repeat('x', 43))->assertStatus(401);
});

it('rejects intake for an unknown form', function () {
    $missing = new WebForm;
    $missing->id = 999999999;

    postIntake($missing, intakePayload('Unknown form'), 'lc_'.str_repeat('y', 43))->assertStatus(401);
});

it('rejects intake when the form has no intake key configured', function () {
    $webForm = makeIntakeForm();

    postIntake($webForm, intakePayload('Not configured'), 'lc_'.str_repeat('z', 43))->assertStatus(401);
});

it('rejects intake after the key is revoked', function () {
    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);

    revokeIntakeKey($webForm);

    postIntake($webForm, intakePayload('After revoke'), $key)->assertStatus(401);
});

it('rejects the old key after regeneration and accepts the new one', function () {
    $webForm = makeIntakeForm();
    $oldKey = generateIntakeKey($webForm);
    $newKey = generateIntakeKey($webForm);

    postIntake($webForm, intakePayload('Old key'), $oldKey)->assertStatus(401);

    postIntake($webForm, intakePayload('New key works'), $newKey)->assertStatus(201);
});

it('answers 403 for a form that captures only a person', function () {
    $webForm = makeIntakeForm(['create_lead' => 0]);
    $key = generateIntakeKey($webForm);

    postIntake($webForm, intakePayload('Person only form'), $key)->assertStatus(403);
});

it('rejects a payload missing an attribute the form requires', function () {
    $title = webFormAttributeFor('leads', 'title');
    $title->update(['is_required' => 1]);

    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);

    $payload = intakePayload('Should not be used');
    unset($payload['leads']['title']);

    postIntake($webForm, $payload, $key)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['leads.title']);
});

it('rejects a payload with a malformed email', function () {
    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);

    postIntake($webForm, intakePayload('Bad email', 'not-an-email'), $key)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['persons.emails.0.value']);
});

it('rejects a file attribute supplied through the JSON intake', function () {
    $fileAttribute = Attribute::create([
        'code' => 'intake_attachment',
        'name' => 'Intake Attachment',
        'type' => 'file',
        'entity_type' => 'leads',
        'is_required' => 0,
        'is_unique' => 0,
        'quick_add' => 0,
        'sort_order' => 1,
    ]);

    $webForm = makeIntakeForm([], ['leads.title', 'persons.name', 'persons.emails', 'leads.intake_attachment']);

    expect($fileAttribute->id)->not->toBeNull();

    $key = generateIntakeKey($webForm);

    $payload = intakePayload('File attempt');
    $payload['leads']['intake_attachment'] = 'not-a-file';

    postIntake($webForm, $payload, $key)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['leads.intake_attachment']);
});

it('rejects an empty intake body', function () {
    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);

    postIntake($webForm, [], $key)->assertStatus(422);
});

it('ignores owner, status, source and person id smuggled in the payload', function () {
    $owner = makeIntakeOwner();
    $attacker = makeIntakeOwner();
    $formSource = Source::create(['name' => 'Form Source '.bin2hex(random_bytes(4))]);
    $smuggledSource = Source::create(['name' => 'Smuggled Source '.bin2hex(random_bytes(4))]);

    $victim = Person::create([
        'name' => 'Existing Customer',
        'user_id' => $attacker->id,
        'emails' => [['value' => 'victim-'.bin2hex(random_bytes(4)).'@example.invalid', 'label' => 'work']],
    ]);

    $webForm = makeIntakeForm(['user_id' => $owner->id, 'lead_source_id' => $formSource->id]);
    $key = generateIntakeKey($webForm);

    $payload = intakePayload('Smuggle attempt');
    $payload['leads']['user_id'] = $attacker->id;
    $payload['leads']['lead_source_id'] = $smuggledSource->id;
    $payload['leads']['status'] = 99;
    $payload['persons']['id'] = $victim->id;

    postIntake($webForm, $payload, $key)->assertStatus(201);

    $lead = Lead::where('title', 'Smuggle attempt')->first();

    expect($lead)->not->toBeNull()
        ->and($lead->user_id)->toBe($owner->id)
        ->and($lead->lead_source_id)->toBe($formSource->id)
        ->and($lead->status)->toBe(1)
        ->and($lead->person_id)->not->toBe($victim->id);
});

it('replays an idempotent request without creating a second lead or person', function () {
    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);

    $payload = intakePayload('Idempotent enquiry');
    $headers = ['Idempotency-Key' => 'intake-'.bin2hex(random_bytes(8))];

    $first = postIntake($webForm, $payload, $key, $headers)->assertStatus(201);

    $second = postIntake($webForm, $payload, $key, $headers)->assertStatus(200);

    $second->assertHeader('X-Idempotent-Replay', 'true');

    expect($second->json('lead_id'))->toBe($first->json('lead_id'))
        ->and($second->json('person_id'))->toBe($first->json('person_id'))
        ->and(Lead::where('title', 'Idempotent enquiry')->count())->toBe(1)
        ->and(LeadCaptureRequest::where('web_form_id', $webForm->id)->count())->toBe(1);
});

it('creates a new lead for each request without an idempotency key', function () {
    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);

    $first = postIntake($webForm, intakePayload('No dedup one'), $key)->assertStatus(201);
    $second = postIntake($webForm, intakePayload('No dedup two'), $key)->assertStatus(201);

    expect($second->json('lead_id'))->not->toBe($first->json('lead_id'))
        ->and(LeadCaptureRequest::where('web_form_id', $webForm->id)->count())->toBe(0);
});

it('throttles intake beyond sixty requests per minute per form and ip', function () {
    $webForm = makeIntakeForm();
    $key = generateIntakeKey($webForm);
    $ip = '203.0.113.'.random_int(2, 254);

    // A slow loop must not outlast the limiter's 60-second window.
    Carbon::setTestNow(Carbon::now());

    try {
        $last = null;

        for ($i = 1; $i <= 61; $i++) {
            $last = postIntake($webForm, intakePayload('Throttle intake '.$i.'-'.bin2hex(random_bytes(3))), $key, [], $ip);
        }

        $last->assertStatus(429);
    } finally {
        Carbon::setTestNow();
    }
});
