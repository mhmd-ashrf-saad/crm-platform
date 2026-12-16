<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Contact\Models\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Email\InboundEmailProcessor\InboundMessage;
use Webkul\Email\InboundEmailProcessor\InboundMessageStore;
use Webkul\Email\Models\Email;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Lead\Models\Source;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function unknown9683Message(array $overrides = []): InboundMessage
{
    return new InboundMessage(
        messageId: array_key_exists('messageId', $overrides) ? $overrides['messageId'] : 'unknown-9683@example.test',
        from: $overrides['from'] ?? 'stranger-9683@example.test',
        name: array_key_exists('name', $overrides) ? $overrides['name'] : 'Strange Visitor',
        to: $overrides['to'] ?? ['sales@example.test'],
        subject: array_key_exists('subject', $overrides) ? $overrides['subject'] : 'Re: Pricing question',
        body: $overrides['body'] ?? '<p>Hello.</p>',
        inReplyTo: $overrides['inReplyTo'] ?? null,
        references: $overrides['references'] ?? [],
    );
}

function unknown9683SeededEmailSourceNames(): array
{
    $locales = array_filter(array_merge(
        [app()->getLocale()],
        array_keys(config('app.available_locales') ?? []),
        ['en']
    ));

    $names = ['Email'];

    foreach (array_unique($locales) as $locale) {
        $names[] = trans('installer::app.seeders.lead.source.email', [], $locale);
    }

    return array_values(array_unique(array_filter($names)));
}

it('creates one person and one lead for an unknown sender when the flag is on', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => true]);

    $stored = app(InboundMessageStore::class)->store(unknown9683Message());

    $person = Person::find($stored->person_id);
    $lead = Lead::find($stored->lead_id);
    $pipeline = Pipeline::query()->where('is_default', 1)->first() ?? Pipeline::query()->firstOrFail();

    expect($stored->person_id)->not->toBeNull()
        ->and($stored->lead_id)->not->toBeNull()
        ->and($person)->not->toBeNull()
        ->and($person->name)->toBe('Strange Visitor')
        ->and(collect($person->emails)->pluck('value')->all())->toContain('stranger-9683@example.test')
        ->and($person->user_id)->toBe(getDefaultAdmin()->id)
        ->and($lead)->not->toBeNull()
        ->and($lead->person_id)->toBe($person->id)
        ->and($lead->title)->toBe('Pricing question')
        ->and($lead->user_id)->toBe(getDefaultAdmin()->id)
        ->and($lead->lead_pipeline_id)->toBe($pipeline->id)
        ->and($lead->lead_pipeline_stage_id)->toBe($pipeline->stages()->orderBy('sort_order')->firstOrFail()->id)
        ->and(unknown9683SeededEmailSourceNames())->toContain(Source::find($lead->lead_source_id)?->name);
});

it('creates no duplicate person or second lead on repeat mail from the same sender', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => true]);

    $store = app(InboundMessageStore::class);

    $first = $store->store(unknown9683Message(['messageId' => 'repeat-a-9683@example.test']));
    $second = $store->store(unknown9683Message([
        'messageId' => 'repeat-b-9683@example.test',
        'from' => 'STRANGER-9683@EXAMPLE.TEST',
    ]));

    expect($second->person_id)->toBe($first->person_id)
        ->and($second->lead_id)->toBeNull()
        ->and(app(PersonRepository::class)->findByEmailAddress('stranger-9683@example.test')?->id)->toBe($first->person_id)
        ->and(Lead::where('person_id', $first->person_id)->count())->toBe(1);
});

it('stores unknown-sender mail unlinked and creates nothing when the flag is off', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => false]);

    $personsBefore = Person::count();
    $leadsBefore = Lead::count();

    $stored = app(InboundMessageStore::class)->store(unknown9683Message(['messageId' => 'flag-off-9683@example.test']));

    expect($stored->person_id)->toBeNull()
        ->and($stored->lead_id)->toBeNull()
        ->and(Person::count())->toBe($personsBefore)
        ->and(Lead::count())->toBe($leadsBefore);
});

it('links a known sender to their person only, creating no lead, when the flag is on', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => true]);

    $person = Person::create([
        'name' => 'Known Sender',
        'emails' => [['value' => 'known-9683@example.test', 'label' => 'work']],
        'contact_numbers' => [],
    ]);

    $stored = app(InboundMessageStore::class)->store(unknown9683Message([
        'messageId' => 'known-9683@example.test',
        'from' => 'known-9683@example.test',
        'name' => 'Known Sender',
    ]));

    expect($stored->person_id)->toBe($person->id)
        ->and($stored->lead_id)->toBeNull()
        ->and(Lead::where('person_id', $person->id)->count())->toBe(0);
});

it('keeps thread inheritance and creates nothing new for a reply when the flag is on', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => true]);

    $person = Person::create([
        'name' => 'Thread Sender',
        'emails' => [['value' => 'thread-9683@example.test', 'label' => 'work']],
        'contact_numbers' => [],
    ]);

    $pipeline = Pipeline::query()->firstOrFail();

    $lead = Lead::create([
        'title' => 'Thread lead 9683',
        'person_id' => $person->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->firstOrFail()->id,
        'lead_value' => 0,
    ]);

    Email::create([
        'subject' => 'Original mail',
        'source' => 'email',
        'user_type' => 'person',
        'name' => 'Sales',
        'reply' => '<p>Original.</p>',
        'from' => 'sales@example.test',
        'folders' => ['inbox'],
        'unique_id' => 'root-9683@example.test',
        'message_id' => 'root-9683@example.test',
        'reference_ids' => ['root-9683@example.test'],
        'person_id' => $person->id,
        'lead_id' => $lead->id,
    ]);

    $stored = app(InboundMessageStore::class)->store(unknown9683Message([
        'messageId' => 'reply-9683@example.test',
        'from' => 'thread-9683@example.test',
        'name' => 'Thread Sender',
        'inReplyTo' => 'root-9683@example.test',
    ]));

    expect($stored->person_id)->toBe($person->id)
        ->and($stored->lead_id)->toBe($lead->id)
        ->and(Lead::where('person_id', $person->id)->count())->toBe(1);
});

it('uses the configured owner for the created lead when one is set', function () {
    $owner = User::create([
        'name' => 'Configured Owner',
        'email' => 'owner-9683@example.test',
        'password' => bcrypt('password-9683'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => getDefaultAdmin()->role_id,
    ]);

    config([
        'mail-receiver.create_lead_for_unknown_senders' => true,
        'mail-receiver.unknown_sender_lead_user_id' => $owner->id,
    ]);

    $stored = app(InboundMessageStore::class)->store(unknown9683Message([
        'messageId' => 'owned-9683@example.test',
        'from' => 'owned-sender-9683@example.test',
    ]));

    expect(Lead::find($stored->lead_id)?->user_id)->toBe($owner->id)
        ->and(Person::find($stored->person_id)?->user_id)->toBe($owner->id);
});

it('stores mail with an invalid sender address unlinked instead of creating a lead', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => true]);

    $leadsBefore = Lead::count();

    $stored = app(InboundMessageStore::class)->store(unknown9683Message([
        'messageId' => 'invalid-sender-9683@example.test',
        'from' => 'not-an-email-address',
        'name' => null,
        'subject' => null,
    ]));

    expect($stored)->not->toBeNull()
        ->and($stored->person_id)->toBeNull()
        ->and($stored->lead_id)->toBeNull()
        ->and(Lead::count())->toBe($leadsBefore);
});

it('falls back to a plain title when the unknown sender mail has no subject', function () {
    config(['mail-receiver.create_lead_for_unknown_senders' => true]);

    $stored = app(InboundMessageStore::class)->store(unknown9683Message([
        'messageId' => 'no-subject-9683@example.test',
        'from' => 'nosubject-9683@example.test',
        'subject' => null,
    ]));

    expect(Lead::find($stored->lead_id)?->title)->toBe('New lead from email');
});
