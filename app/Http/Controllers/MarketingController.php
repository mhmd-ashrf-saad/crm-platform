<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;

class MarketingController extends Controller
{
    /**
     * Product screenshots shipped with the landing page.
     *
     * Captures of the real Arabic interface over the seeded demo data set
     * (the same captures the client guide ships, crm-52m), copied into the
     * brand package so the landing page serves the product as it is rather
     * than stock imagery. The allowlist is explicit: the screenshot route
     * serves nothing outside this list.
     *
     * @var list<string>
     */
    public const SCREENSHOTS = [
        '03-dashboard-overview.webp',
        '04-kanban-board.webp',
        '05-lead-record.webp',
        '08-quotes-index.webp',
        '09-products-index.webp',
    ];

    public function __construct(
        protected LeadRepository $leadRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
    ) {}

    public function landing(): View|RedirectResponse
    {
        if (! filter_var(config('sijilna.marketing_home', false), FILTER_VALIDATE_BOOL)) {
            return redirect()->route('admin.session.create');
        }

        return view('marketing::index', [
            'screenshots' => self::SCREENSHOTS,
            'demoUrl' => $this->demoUrl(),
        ]);
    }

    public function offer(): View
    {
        return view('marketing::offer', [
            'demoUrl' => $this->demoUrl(),
        ]);
    }

    public function contact(): View
    {
        return view('marketing::contact', [
            'demoUrl' => $this->demoUrl(),
        ]);
    }

    /**
     * Store a public enquiry as a lead on the default pipeline.
     *
     * Mirrors the public web-form capture path
     * (Webkul\WebForm\Services\LeadCaptureService::captureLead): default
     * pipeline, its first stage, the first seeded source and type. A
     * filled honeypot field drops the submission silently back to the
     * form, so a bot sees a normal page and no lead is created.
     */
    public function storeContact(Request $request): RedirectResponse
    {
        if ($request->input('website')) {
            return redirect()->route('marketing.contact');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'company' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $pipeline = $this->pipelineRepository->getDefaultPipeline();

        $stage = $pipeline?->stages()->first();

        if (! $pipeline || ! $stage) {
            return redirect()->route('marketing.contact')
                ->withInput()
                ->with('marketing_error', 'تعذر استلام رسالتك الآن. حاول مرة أخرى لاحقاً.');
        }

        $source = $this->sourceRepository->first();

        $type = $this->typeRepository->first();

        Event::dispatch('lead.create.before');

        $lead = $this->leadRepository->create([
            'entity_type' => 'leads',
            'title' => 'استفسار من صفحة التواصل: '.$data['name'],
            'description' => $data['message'],
            'lead_value' => 0,
            'status' => 1,
            'lead_pipeline_id' => $pipeline->id,
            'lead_pipeline_stage_id' => $stage->id,
            'lead_source_id' => $source?->id,
            'lead_type_id' => $type?->id,
            'person' => array_filter([
                'name' => $data['name'],
                'emails' => [['value' => $data['email'], 'label' => 'work']],
                'contact_numbers' => ! empty($data['phone'])
                    ? [['value' => $data['phone'], 'label' => 'work']]
                    : null,
            ], fn ($value) => $value !== null),
        ]);

        Event::dispatch('lead.create.after', $lead);

        return redirect()->route('marketing.contact')
            ->with('marketing_sent', true);
    }

    /**
     * The route parameter is named $shot, not $file: measured on this
     * stack, SubstituteBindings aborts a {file} parameter with a 404
     * before the action runs, while the allowlist below is the only
     * gate this route needs.
     */
    public function screenshot(string $shot): BinaryFileResponse
    {
        abort_unless(in_array($shot, self::SCREENSHOTS, true), 404);

        $path = $this->screenshotPath($shot);

        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'max-age=10080, public',
        ]);
    }

    protected function screenshotPath(string $file): string
    {
        return base_path('packages/Sijilna/Brand/resources/assets/marketing/'.$file);
    }

    /**
     * The public demo URL, only when the operator has configured one.
     *
     * The demo instance is not live until crm-6qf's operator steps (a
     * second instance and ingress for its hostname) are done, so the
     * landing page must not link to a demo address that does not answer.
     *
     * @see docs/ops/landing-page.md
     */
    protected function demoUrl(): ?string
    {
        $url = trim((string) config('sijilna.demo_url', ''));

        return $url !== '' ? $url : null;
    }
}
