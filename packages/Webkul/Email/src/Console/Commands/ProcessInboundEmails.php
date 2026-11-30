<?php

namespace Webkul\Email\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Webkul\Email\InboundEmailProcessor\Contracts\InboundEmailProcessor;
use Webkul\Email\InboundEmailProcessor\Contracts\PollsMailbox;

class ProcessInboundEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inbound-emails:process';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will process the incoming emails from the mail server.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(
        protected InboundEmailProcessor $inboundEmailProcessor
    ) {
        parent::__construct();
    }

    /**
     * Handle.
     *
     * @return void
     */
    public function handle()
    {
        if (! $this->inboundEmailProcessor instanceof PollsMailbox) {
            return $this->reportNothingToPoll();
        }

        $this->info('Processing the incoming emails.');

        $this->inboundEmailProcessor->processMessagesFromAllFolders();

        $this->info('Incoming emails processed successfully.');

        return self::SUCCESS;
    }

    protected function reportNothingToPoll(): int
    {
        $message = 'Skipping the incoming email poll: mail receiver driver ['
            .config('mail-receiver.default')
            .'] delivers inbound mail through a webhook, not a pollable mailbox.';

        Log::info($message);

        $this->info($message);

        return self::SUCCESS;
    }
}
