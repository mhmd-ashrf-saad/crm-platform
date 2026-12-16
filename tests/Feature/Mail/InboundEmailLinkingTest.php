<?php

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Webkul\Contact\Models\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Email\InboundEmailProcessor\InboundMessage;
use Webkul\Email\InboundEmailProcessor\InboundMessageStore;
use Webkul\Email\InboundEmailProcessor\WebklexImapEmailProcessor;
use Webkul\Email\Models\Email;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;

uses(DatabaseTransactions::class);

function inboundLinkingPerson(string $email): Person
{
    return Person::create([
        'name' => 'Known Person',
        'emails' => [['value' => $email, 'label' => 'work']],
        'contact_numbers' => [],
    ]);
}

function inboundLinkingLead(Person $person): Lead
{
    $pipeline = Pipeline::query()->firstOrFail();
    $stage = $pipeline->stages()->firstOrFail();

    return Lead::create([
        'title' => 'Inbound linking probe '.bin2hex(random_bytes(4)),
        'person_id' => $person->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
        'lead_value' => 0,
    ]);
}

function inboundLinkingRootEmail(Person $person, Lead $lead, string $messageId): Email
{
    return Email::create([
        'subject' => 'Original quote mail',
        'source' => 'email',
        'user_type' => 'person',
        'name' => 'Sales',
        'reply' => '<p>Quote attached.</p>',
        'from' => 'sales@example.test',
        'folders' => ['inbox'],
        'unique_id' => $messageId,
        'message_id' => $messageId,
        'reference_ids' => [$messageId],
        'person_id' => $person->id,
        'lead_id' => $lead->id,
    ]);
}

function inboundLinkingDto(array $overrides = []): InboundMessage
{
    return new InboundMessage(
        messageId: array_key_exists('messageId', $overrides) ? $overrides['messageId'] : 'reply-9681@example.test',
        from: $overrides['from'] ?? 'known.person@example.test',
        name: $overrides['name'] ?? 'Known Person',
        to: $overrides['to'] ?? ['sales@example.test'],
        subject: $overrides['subject'] ?? 'Re: Quote',
        body: $overrides['body'] ?? '<p>Thanks.</p>',
        inReplyTo: $overrides['inReplyTo'] ?? null,
        references: $overrides['references'] ?? [],
        folder: $overrides['folder'] ?? 'inbox',
        cc: $overrides['cc'] ?? [],
        bcc: $overrides['bcc'] ?? [],
        sender: $overrides['sender'] ?? null,
        isRead: $overrides['isRead'] ?? false,
        receivedAt: $overrides['receivedAt'] ?? null,
        attachments: $overrides['attachments'] ?? [],
    );
}

/**
 * Parse one .eml fixture into the same DTO the processor adapters build, so the
 * fixture file — not a hand-copied array beside it — is the input under test.
 * Handles the single-part and multipart/mixed shapes the fixtures use.
 */
function inboundMessageFromEml(string $fixture): InboundMessage
{
    $raw = str_replace("\r\n", "\n", (string) file_get_contents(__DIR__.'/fixtures/'.$fixture));

    [$head, $body] = array_pad(explode("\n\n", $raw, 2), 2, '');

    $headers = [];

    foreach (explode("\n", (string) preg_replace('/\n[ \t]+/', ' ', $head)) as $line) {
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);

            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    $addresses = fn (?string $value): array => $value === null ? [] : (preg_match_all('/<([^>]+)>/', $value, $m) ? $m[1] : array_filter(array_map('trim', explode(',', $value))));

    $stripIds = fn (?string $value): array => $value === null ? [] : (preg_match_all('/<([^>]+)>/', $value, $m) ? $m[1] : array_filter(array_map('trim', explode(' ', $value))));

    $attachments = [];

    if (preg_match('/boundary="([^"]+)"/', $headers['content-type'] ?? '', $boundary)) {
        $textBody = '';

        foreach (explode('--'.$boundary[1], $body) as $part) {
            $part = trim($part, "\n-");

            if (! str_contains($part, "\n\n")) {
                continue;
            }

            [$partHead, $partBody] = explode("\n\n", $part, 2);

            if (preg_match('/filename="([^"]+)"/', $partHead, $file)) {
                $path = tempnam(sys_get_temp_dir(), 'inbound-fixture-');

                file_put_contents($path, base64_decode($partBody));

                $attachments[] = new UploadedFile($path, $file[1], null, null, true);
            } else {
                $textBody .= trim($partBody)."\n";
            }
        }

        $body = $textBody;
    }

    $fromAddresses = $addresses($headers['from'] ?? null);

    return new InboundMessage(
        messageId: $stripIds($headers['message-id'] ?? null)[0] ?? null,
        from: $fromAddresses[0] ?? null,
        name: isset($headers['from']) && str_contains($headers['from'], '<') ? trim(substr($headers['from'], 0, strpos($headers['from'], '<'))) : null,
        to: $addresses($headers['to'] ?? null),
        subject: $headers['subject'] ?? null,
        body: trim($body),
        inReplyTo: $stripIds($headers['in-reply-to'] ?? null)[0] ?? null,
        references: $stripIds($headers['references'] ?? null),
        attachments: $attachments,
    );
}

it('inherits lead and person from the thread root on a reply', function () {
    $person = inboundLinkingPerson('known.person@example.test');
    $lead = inboundLinkingLead($person);
    $rootId = 'root-9681@example.test';
    inboundLinkingRootEmail($person, $lead, $rootId);

    $message = inboundMessageFromEml('reply-from-known-person.eml');

    expect($message->messageId)->toBe('reply-9681@example.test')
        ->and($message->inReplyTo)->toBe($rootId);

    $stored = app(InboundMessageStore::class)->store($message);

    expect($stored)->not->toBeNull()
        ->and($stored->parent_id)->toBe(Email::where('message_id', $rootId)->value('id'))
        ->and($stored->person_id)->toBe($person->id)
        ->and($stored->lead_id)->toBe($lead->id);
});

it('links only the person for unknown-thread mail from a known sender, case-insensitively', function () {
    $person = inboundLinkingPerson('known.person@example.test');

    $stored = app(InboundMessageStore::class)->store(inboundLinkingDto([
        'messageId' => 'fresh-9681@example.test',
        'from' => 'KNOWN.PERSON@EXAMPLE.TEST',
        'inReplyTo' => null,
        'references' => [],
    ]));

    expect($stored)->not->toBeNull()
        ->and($stored->parent_id)->toBeNull()
        ->and($stored->person_id)->toBe($person->id)
        ->and($stored->lead_id)->toBeNull();
});

it('stores unknown-sender mail unlinked', function () {
    $message = inboundMessageFromEml('new-sender.eml');

    expect($message->messageId)->toBe('new-sender-9681@example.invalid')
        ->and($message->senderEmail())->toBe('new.sender@example.invalid');

    $stored = app(InboundMessageStore::class)->store($message);

    expect($stored)->not->toBeNull()
        ->and($stored->person_id)->toBeNull()
        ->and($stored->lead_id)->toBeNull();
});

it('does not store a second row when the same message_id is polled again', function () {
    $store = app(InboundMessageStore::class);
    $messageId = 'dup-9681@example.test';

    $first = $store->store(inboundLinkingDto(['messageId' => $messageId]));
    $second = $store->store(inboundLinkingDto(['messageId' => $messageId]));

    expect($first?->id)->toBe($second?->id)
        ->and(Email::where('message_id', $messageId)->count())->toBe(1);
});

it('skips a message without a Message-ID instead of throwing', function () {
    $before = Email::count();

    $result = app(InboundMessageStore::class)->store(inboundLinkingDto(['messageId' => null]));

    expect($result)->toBeNull()
        ->and(Email::count())->toBe($before);
});

it('sanitizes an XSS body before storing it', function () {
    $message = inboundMessageFromEml('xss-body.eml');

    expect($message->body)->toContain('<script>');

    $stored = app(InboundMessageStore::class)->store($message);

    expect($stored)->not->toBeNull()
        ->and($stored->reply)->toContain('Safe text')
        ->and($stored->reply)->not->toContain('<script')
        ->and($stored->reply)->not->toContain('onerror');
});

it('stores the attachment carried by a fixture message, linked to the known sender', function () {
    Storage::fake('local');

    $person = inboundLinkingPerson('known.person@example.test');

    $stored = app(InboundMessageStore::class)->store(inboundMessageFromEml('with-attachment.eml'));

    expect($stored)->not->toBeNull()
        ->and($stored->person_id)->toBe($person->id)
        ->and($stored->attachments()->count())->toBe(1)
        ->and($stored->attachments()->first()->name)->toBe('note.txt');
});

it('skips an oversize attachment but stores the mail', function () {
    config(['uploads.mail_attachment_max_kb' => 1]);

    $oversize = UploadedFile::fake()->createWithContent('note.txt', str_repeat('a', 4096));

    $stored = app(InboundMessageStore::class)->store(inboundLinkingDto([
        'messageId' => 'attachment-9681@example.test',
        'attachments' => [$oversize],
    ]));

    expect($stored)->not->toBeNull()
        ->and($stored->attachments()->count())->toBe(0);
});

it('maps a Webklex message through the adapter and links the sender', function () {
    $person = inboundLinkingPerson('known.person@example.test');

    $address = fn ($mail) => (object) ['mail' => $mail, 'personal' => 'Known Person'];

    $message = new class($address)
    {
        public array $bodies = ['html' => '<p>Via adapter.</p>'];

        public object $date;

        public function __construct(private mixed $addressFactory) {}

        public function getAttributes(): array
        {
            $make = $this->addressFactory;

            return [
                'message_id' => collect(['adapter-9681@example.test']),
                'from' => collect([$make('Known.Person@Example.Test')]),
                'to' => collect([$make('sales@example.test')]),
                'cc' => collect([]),
                'bcc' => collect([]),
                'subject' => collect(['Via adapter']),
                'references' => collect([]),
            ];
        }

        public function getFolder(): object
        {
            return (object) ['name' => 'INBOX'];
        }

        public function flags(): object
        {
            return new class
            {
                public function has(string $flag): bool
                {
                    return false;
                }
            };
        }

        public function hasAttachments(): bool
        {
            return false;
        }

        public function getAttachments(): array
        {
            return [];
        }
    };

    $message->date = new class
    {
        public function toDate(): Carbon
        {
            return Carbon::now();
        }
    };

    $processor = (new ReflectionClass(WebklexImapEmailProcessor::class))->newInstanceWithoutConstructor();

    $storeProperty = (new ReflectionClass($processor))->getProperty('inboundMessageStore');
    $storeProperty->setValue($processor, app(InboundMessageStore::class));

    $clientProperty = (new ReflectionClass($processor))->getProperty('client');
    $clientProperty->setValue($processor, new class
    {
        public function disconnect(): void {}
    });

    $processor->processMessage($message);

    $stored = Email::where('message_id', 'adapter-9681@example.test')->first();

    expect($stored)->not->toBeNull()
        ->and($stored->person_id)->toBe($person->id)
        ->and($stored->folders)->toBe(['inbox']);
});

it('finds a person by exact case-insensitive email only', function () {
    $person = inboundLinkingPerson('wildcard_9681@example.test');

    $repository = app(PersonRepository::class);

    expect($repository->findByEmailAddress('Wildcard_9681@Example.Test')?->id)->toBe($person->id)
        ->and($repository->findByEmailAddress('wildcardX9681@example.test'))->toBeNull()
        ->and($repository->findByEmailAddress(''))->toBeNull();
});
