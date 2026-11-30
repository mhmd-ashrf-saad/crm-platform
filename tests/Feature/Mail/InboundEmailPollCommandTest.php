<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Webkul\Email\InboundEmailProcessor\Contracts\InboundEmailProcessor;
use Webkul\Email\InboundEmailProcessor\Contracts\PollsMailbox;
use Webkul\Email\InboundEmailProcessor\SendgridEmailProcessor;

uses(DatabaseTransactions::class);

/** A poll that cannot work must be a no-op, or the schedule fails and logs an ERROR every five minutes forever. */
it('exits 0 and logs one INFO line when the configured driver cannot poll', function () {
    config(['mail-receiver.default' => 'sendgrid']);

    Log::spy();

    $this->artisan('inbound-emails:process')
        ->expectsOutputToContain('Skipping the incoming email poll')
        ->assertExitCode(0);

    Log::shouldHaveReceived('info')
        ->withArgs(fn ($message) => str_contains($message, '[sendgrid]') && str_contains($message, 'webhook'))
        ->once();

    Log::shouldNotHaveReceived('error');
});

it('still polls the mailbox for a driver that has one', function () {
    $processor = new class implements InboundEmailProcessor, PollsMailbox
    {
        public int $polls = 0;

        public function processMessagesFromAllFolders()
        {
            $this->polls++;
        }

        public function processMessage($content = null): void {}
    };

    app()->bind(InboundEmailProcessor::class, fn () => $processor);

    $this->artisan('inbound-emails:process')
        ->expectsOutputToContain('Incoming emails processed successfully.')
        ->assertExitCode(0);

    expect($processor->polls)->toBe(1);
});

it('keeps the sendgrid processor honest about not supporting bulk polling', function () {
    config(['mail-receiver.default' => 'sendgrid']);

    expect(fn () => app(SendgridEmailProcessor::class)->processMessagesFromAllFolders())
        ->toThrow(Exception::class, 'Currently bulk processing is not supported for Sendgrid.');
});
