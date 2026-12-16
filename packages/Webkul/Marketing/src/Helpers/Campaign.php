<?php

namespace Webkul\Marketing\Helpers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Marketing\Mail\CampaignMail;
use Webkul\Marketing\Models\MarketingSuppression;
use Webkul\Marketing\Repositories\CampaignRepository;
use Webkul\Marketing\Repositories\EventRepository;

class Campaign
{
    /**
     * Create a new helper instance.
     *
     *
     * @return void
     */
    public function __construct(
        protected EventRepository $eventRepository,
        protected CampaignRepository $campaignRepository,
        protected PersonRepository $personRepository,
    ) {}

    /**
     * Process the email.
     */
    public function process(): void
    {
        $campaigns = $this->campaignRepository->getModel()
            ->leftJoin('marketing_events', 'marketing_campaigns.marketing_event_id', 'marketing_events.id')
            ->leftJoin('email_templates', 'marketing_campaigns.marketing_template_id', 'email_templates.id')
            ->select('marketing_campaigns.*')
            ->where('marketing_campaigns.status', 1)
            ->where(function ($query) {
                $query->where('marketing_events.date', Carbon::now()->format('Y-m-d'))
                    ->orWhereNull('marketing_events.date');
            })
            ->get();

        $suppressed = MarketingSuppression::query()->pluck('email')
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->flip()->all();

        collect($campaigns)->each(function ($campaign) use ($suppressed) {
            collect($this->getCampaignEmails($campaign, $suppressed))
                ->each(fn ($email) => Mail::queue(new CampaignMail($email, $campaign)));
        });
    }

    // mail_to is a 'persons' audience token or explicit addresses, which replace that audience.
    private function getCampaignEmails($campaign, array $suppressed): array
    {
        $mailTo = trim((string) ($campaign->mail_to ?? ''));

        $emails = $this->getPersonsEmails();

        if (str_contains($mailTo, '@')) {
            $explicit = collect(preg_split('/[\s,;]+/', $mailTo))
                ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
                ->values()->all();

            if ($explicit !== []) {
                $emails = $explicit;
            } else {
                Log::critical(
                    'mail: campaign '.($campaign->id ?? '?').' mail_to contains addresses but none parse as valid email addresses; sending to nobody for this campaign.'
                );

                return [];
            }
        }

        return array_values(array_filter(
            $emails,
            fn ($email) => ! isset($suppressed[strtolower(trim((string) $email))])
        ));
    }

    /**
     * Get the email address.
     */
    private function getPersonsEmails(): array
    {
        return $this->personRepository->pluck('emails')
            ->flatMap(fn ($emails) => collect($emails)->pluck('value'))
            ->all();
    }
}
