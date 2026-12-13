<?php

namespace Webkul\Admin\Http\Controllers\Lead;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Notifications\Common;
use Webkul\Core\Traits\PDFHandler;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Quote\Repositories\QuoteRepository;

class QuoteController extends Controller
{
    use PDFHandler;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected LeadRepository $leadRepository,
        protected QuoteRepository $quoteRepository
    ) {}

    /**
     * Store a newly created resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function store($id)
    {
        $lead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($lead->user_id);

        Event::dispatch('leads.quote.create.before');

        if (! $lead->quotes->contains(request('id'))) {
            $lead->quotes()->attach(request('id'));
        }

        Event::dispatch('leads.quote.create.after', $lead);

        return response()->json([
            'message' => trans('admin::app.leads.quote-create-success'),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $quoteId
     * @return Response
     */
    public function delete($quoteId)
    {
        $quote = $this->quoteRepository->findOrFail($quoteId);

        $leads = $quote->leads;

        $this->preventUnauthorizedAccess(
            $leads->pluck('user_id')->push($quote->user_id)->filter()->unique()->all()
        );

        Event::dispatch('leads.quote.delete.before', $quoteId);

        foreach ($leads as $lead) {
            $lead->quotes()->detach($quote->id);
        }

        Event::dispatch('leads.quote.delete.after', $leads->first());

        return response()->json([
            'message' => trans('admin::app.leads.view.quotes.destroy-success'),
        ], 200);
    }

    /**
     * Send quote PDF to lead person email.
     *
     * @param  int  $leadId
     * @param  int  $quoteId
     * @return Response
     */
    public function mail($quoteId)
    {
        $quote = $this->quoteRepository->findOrFail($quoteId);

        $this->preventUnauthorizedAccess($quote->user_id);

        $lead = $quote->leads->first();

        if (! $quote) {
            return response()->json([
                'message' => trans('admin::app.leads.view.quotes.quote-not-found'),
            ], 404);
        }

        $to = [];

        if ($lead) {
            $to[] = data_get($lead->person?->emails, '0.value');
        }

        if ($quote->person) {
            $to[] = data_get($quote->person?->emails, '0.value');
        }

        if (empty($to)) {
            return response()->json([
                'message' => trans('admin::app.leads.view.quotes.person-email-unavailable'),
            ], 422);
        }

        try {
            $pdfContent = $this->renderQuotePdfContent($quote);

            Mail::send(new Common([
                'to' => $to,
                'subject' => trans('admin::app.leads.view.quotes.mail-subject', ['subject' => $quote->subject]),
                'body' => trans('admin::app.leads.view.quotes.mail-body'),
                'attachments' => [[
                    'content' => $pdfContent,
                    'name' => 'Quote_'.$quote->id.'.pdf',
                    'mime' => 'application/pdf',
                ]],
            ]));

            return response()->json([
                'message' => trans('admin::app.mail.create-success'),
            ], 200);
        } catch (\Throwable $exception) {
            return response()->json([
                'message' => trans('admin::app.leads.view.quotes.mail-send-failed'),
            ], 500);
        }
    }

    private function renderQuotePdfContent($quote): string
    {
        return $this->renderPdfContent(view('admin::quotes.pdf', compact('quote'))->render(), true);
    }
}
