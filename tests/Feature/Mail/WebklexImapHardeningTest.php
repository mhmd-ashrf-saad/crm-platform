<?php

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Webkul\Email\Helpers\Attachment as HelperAttachment;
use Webkul\Email\InboundEmailProcessor\Contracts\InboundEmailProcessor;
use Webkul\Email\InboundEmailProcessor\InboundMessageStore;
use Webkul\Email\InboundEmailProcessor\SendgridEmailProcessor;
use Webkul\Email\InboundEmailProcessor\WebklexImapEmailProcessor;
use Webkul\Email\Models\Email;
use Webkul\Email\Repositories\AttachmentRepository;

uses(DatabaseTransactions::class);

function imapHardeningMessage(?string $messageId, string $folderName = 'INBOX', array $references = [], bool $throw = false): object
{
    $address = fn ($mail) => (object) ['mail' => $mail, 'personal' => 'Sender'];

    $message = new class($messageId, $folderName, $references, $throw, $address)
    {
        public array $bodies = ['html' => '<p>Via adapter.</p>'];

        public object $date;

        public function __construct(
            private ?string $mid,
            private string $folderName,
            private array $refs,
            private bool $throw,
            private mixed $addressFactory,
        ) {}

        public function getAttributes(): array
        {
            if ($this->throw) {
                throw new RuntimeException('malformed message');
            }

            $make = $this->addressFactory;

            return [
                'message_id' => $this->mid === null ? collect([]) : collect([$this->mid]),
                'from' => collect([$make('sender@example.test')]),
                'to' => collect([$make('sales@example.test')]),
                'cc' => collect([]),
                'bcc' => collect([]),
                'subject' => collect(['Hardening probe']),
                'references' => collect($this->refs),
                'in_reply_to' => collect([]),
            ];
        }

        public function getFolder(): object
        {
            return (object) ['name' => $this->folderName];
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

    return $message;
}

function imapHardeningProcessor(): WebklexImapEmailProcessor
{
    $processor = (new ReflectionClass(WebklexImapEmailProcessor::class))->newInstanceWithoutConstructor();

    $storeProperty = (new ReflectionClass($processor))->getProperty('inboundMessageStore');
    $storeProperty->setAccessible(true);
    $storeProperty->setValue($processor, app(InboundMessageStore::class));

    return $processor;
}

function imapHardeningConfigs(WebklexImapEmailProcessor $processor): array
{
    $method = (new ReflectionClass($processor))->getMethod('getDefaultConfigs');
    $method->setAccessible(true);

    return $method->invoke($processor);
}

function imapHardeningSetCoreConfig(string $code, ?string $value): void
{
    DB::table('core_config')->where('code', $code)->delete();

    if ($value !== null) {
        DB::table('core_config')->insert(['code' => $code, 'value' => $value]);
    }
}

it('does not connect when the Webklex processor is constructed', function () {
    config(['imap.accounts.default.host' => '127.0.0.1', 'imap.accounts.default.port' => 19]);

    $processor = new WebklexImapEmailProcessor(app(InboundMessageStore::class));

    $clientProperty = (new ReflectionClass($processor))->getProperty('client');
    $clientProperty->setAccessible(true);

    expect($clientProperty->getValue($processor))->toBeNull();

    // Processing one already-fetched message needs no mailbox connection either.
    $processor->processMessage(imapHardeningMessage('lazy-9682@example.test'));

    expect(Email::where('message_id', 'lazy-9682@example.test')->exists())->toBeTrue()
        ->and($clientProperty->getValue($processor))->toBeNull();
});

it('takes the IMAP password from configuration only, never from core_config', function () {
    config(['imap.accounts.default.password' => 'env-secret-9682']);
    imapHardeningSetCoreConfig('email.imap.account.password', 'db-secret-9682');

    $configs = imapHardeningConfigs(imapHardeningProcessor());

    expect($configs['password'])->toBe('env-secret-9682');
});

it('parses validate_cert so a stored empty value falls back instead of disabling TLS checks', function () {
    config(['imap.accounts.default.validate_cert' => true]);
    imapHardeningSetCoreConfig('email.imap.account.validate_cert', '');

    expect(imapHardeningConfigs(imapHardeningProcessor())['validate_cert'])->toBeTrue();

    config(['imap.accounts.default.validate_cert' => false]);

    expect(imapHardeningConfigs(imapHardeningProcessor())['validate_cert'])->toBeFalse();

    config(['imap.accounts.default.validate_cert' => true]);
    imapHardeningSetCoreConfig('email.imap.account.validate_cert', '0');

    expect(imapHardeningConfigs(imapHardeningProcessor())['validate_cert'])->toBeFalse();

    imapHardeningSetCoreConfig('email.imap.account.validate_cert', '1');
    config(['imap.accounts.default.validate_cert' => false]);

    expect(imapHardeningConfigs(imapHardeningProcessor())['validate_cert'])->toBeTrue();
});

it('has no IMAP password field in the email settings', function () {
    $fieldNames = [];

    $walk = function (array $sections) use (&$walk, &$fieldNames) {
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (isset($section['key'])) {
                foreach ($section['fields'] ?? [] as $field) {
                    $fieldNames[] = $section['key'].'.'.$field['name'];
                }
            }

            $walk($section);
        }
    };

    $walk(config('core_config'));

    expect($fieldNames)->not->toContain('email.imap.account.password')
        ->and($fieldNames)->toContain('email.imap.account.username');
});

it('deletes a stored IMAP password row when the migration runs', function () {
    imapHardeningSetCoreConfig('email.imap.account.password', 'plaintext-9682');

    $migration = require base_path('packages/Webkul/Email/src/Database/Migrations/2026_12_16_000000_delete_imap_password_from_core_config.php');
    $migration->up();

    expect(DB::table('core_config')->where('code', 'email.imap.account.password')->count())->toBe(0);
});

it('files mail from an unknown folder as inbox', function () {
    imapHardeningProcessor()->processMessage(imapHardeningMessage('unknown-folder-9682@example.test', 'Archive 2026'));

    $stored = Email::where('message_id', 'unknown-folder-9682@example.test')->first();

    expect($stored)->not->toBeNull()
        ->and($stored->folders)->toBe(['inbox']);
});

it('flattens nested References into a flat reference_ids list', function () {
    imapHardeningProcessor()->processMessage(imapHardeningMessage(
        'nested-refs-9682@example.test',
        'INBOX',
        [[['ref-a-9682@example.test', 'ref-b-9682@example.test']], 'ref-c-9682@example.test'],
    ));

    $stored = Email::where('message_id', 'nested-refs-9682@example.test')->first();

    expect($stored)->not->toBeNull()
        ->and($stored->reference_ids)->toContain('ref-a-9682@example.test')
        ->and($stored->reference_ids)->toContain('ref-b-9682@example.test')
        ->and($stored->reference_ids)->toContain('ref-c-9682@example.test');

    foreach ($stored->reference_ids as $referenceId) {
        expect($referenceId)->toBeString();
    }
});

it('polls only allow-listed folders within the configured window and isolates a bad message', function () {
    config(['mail-receiver.imap_folders' => ['INBOX'], 'mail-receiver.imap_window_days' => 3]);

    $sinceHolder = new stdClass;
    $sinceHolder->since = null;

    $makeFolder = function (string $name, array $messages) use ($sinceHolder) {
        return new class($name, $messages, $sinceHolder)
        {
            public object $children;

            public function __construct(public string $name, private array $messages, private object $holder)
            {
                $this->children = collect([]);
            }

            public function query(): object
            {
                $messages = $this->messages;
                $holder = $this->holder;

                return new class($messages, $holder)
                {
                    public function __construct(private array $messages, private object $holder) {}

                    public function since($date): object
                    {
                        $this->holder->since = $date;

                        return $this;
                    }

                    public function get(): object
                    {
                        return collect($this->messages);
                    }
                };
            }
        };
    };

    $client = new class([$makeFolder('INBOX', [imapHardeningMessage('poll-good-1-9682@example.test'), imapHardeningMessage('poll-bad-9682@example.test', 'INBOX', [], true), imapHardeningMessage('poll-good-2-9682@example.test')]), $makeFolder('Trash', [imapHardeningMessage('poll-trash-9682@example.test', 'Trash')])])
    {
        public function __construct(private array $folders) {}

        public function getFolders(): object
        {
            return collect($this->folders);
        }

        public function disconnect(): void {}
    };

    $processor = imapHardeningProcessor();
    $clientProperty = (new ReflectionClass($processor))->getProperty('client');
    $clientProperty->setAccessible(true);
    $clientProperty->setValue($processor, $client);

    $processor->processMessagesFromAllFolders();

    expect(Email::where('message_id', 'poll-good-1-9682@example.test')->exists())->toBeTrue()
        ->and(Email::where('message_id', 'poll-good-2-9682@example.test')->exists())->toBeTrue()
        ->and(Email::where('message_id', 'poll-trash-9682@example.test')->exists())->toBeFalse()
        ->and($sinceHolder->since)->not->toBeNull()
        ->and($sinceHolder->since->copy()->startOfDay()->eq(now()->subDays(3)->startOfDay()))->toBeTrue();
});

it('schedules the inbound poll without overlapping', function () {
    $events = Schedule::getFacadeRoot()->events();

    $event = collect($events)->first(fn ($candidate) => str_contains((string) ($candidate->command ?? ''), 'inbound-emails:process'));

    expect($event)->not->toBeNull();

    $withoutOverlapping = null;

    if ((new ReflectionClass($event))->hasProperty('withoutOverlapping')) {
        $property = (new ReflectionClass($event))->getProperty('withoutOverlapping');
        $property->setAccessible(true);
        $withoutOverlapping = $property->getValue($event);
    }

    if ($withoutOverlapping === null && method_exists($event, 'getMutexName')) {
        $withoutOverlapping = $event->getMutexName() !== null && $event->getMutexName() !== '';
    }

    expect($withoutOverlapping)->toBeTrue();
});

it('resolves the Sendgrid processor for inboundParse regardless of the configured driver', function () {
    config(['mail-receiver.default' => 'webklex-imap', 'mail-receiver.inbound_token' => 'the-configured-token']);

    $reached = new stdClass;
    $reached->sendgrid = false;
    $reached->contract = false;

    app()->bind(SendgridEmailProcessor::class, function () use ($reached) {
        return new class($reached) extends SendgridEmailProcessor
        {
            public function __construct(private object $reached) {}

            public function processMessage($content = null): void
            {
                $this->reached->sendgrid = true;
            }
        };
    });

    app()->bind(InboundEmailProcessor::class, function () use ($reached) {
        return new class($reached) implements InboundEmailProcessor
        {
            public function __construct(private object $reached) {}

            public function processMessagesFromAllFolders() {}

            public function processMessage($content = null): void
            {
                $this->reached->contract = true;
            }
        };
    });

    $url = '/'.trim(config('app.admin_path'), '/').'/mail/inbound-parse';

    $response = $this->withHeader('X-Inbound-Token', 'the-configured-token')
        ->post($url, ['email' => 'From: a@example.test'.PHP_EOL.'Message-ID: <explicit-9682@example.test>'.PHP_EOL.PHP_EOL.'Body']);

    expect($response->getStatusCode())->toBe(200)
        ->and($reached->sendgrid)->toBeTrue()
        ->and($reached->contract)->toBeFalse();
});

it('stores a Sendgrid helper attachment through the repository and skips an oversize inbound one', function () {
    Storage::fake('local');

    $makeEmail = function (string $messageId) {
        return Email::create([
            'subject' => 'Attachment probe',
            'source' => 'email',
            'user_type' => 'person',
            'name' => 'Sender',
            'reply' => '<p>See attached.</p>',
            'from' => 'sender@example.test',
            'folders' => ['inbox'],
            'unique_id' => $messageId,
            'message_id' => $messageId,
            'reference_ids' => [$messageId],
        ]);
    };

    $makeHelper = function (string $content) {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        return new HelperAttachment('note.txt', 'text/plain', $stream);
    };

    $repository = app(AttachmentRepository::class);

    $email = $makeEmail('helper-att-9682@example.test');
    $repository->uploadAttachments($email, ['source' => 'email', 'attachments' => [$makeHelper('hello')]]);

    expect($email->attachments()->count())->toBe(1)
        ->and($email->attachments()->first()->name)->toBe('note.txt');

    config(['uploads.mail_attachment_max_kb' => 1]);

    $oversize = $makeEmail('helper-oversize-9682@example.test');
    $repository->uploadAttachments($oversize, ['source' => 'email', 'attachments' => [$makeHelper(str_repeat('a', 4096))]]);

    expect($oversize->attachments()->count())->toBe(0);
});
