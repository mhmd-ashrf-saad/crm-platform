<?php

namespace Webkul\WebForm\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\WebForm\Repositories\WebFormRepository;
use Webkul\WebForm\Services\LeadCaptureService;

class WebFormController extends Controller
{
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected WebFormRepository $webFormRepository,
        protected PersonRepository $personRepository,
        protected LeadRepository $leadRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected ?LeadCaptureService $leadCaptureService = null,
    ) {
        $this->leadCaptureService ??= app(LeadCaptureService::class);
    }

    public function formJS(string $formId): Response
    {
        $webForm = $this->webFormRepository->findOneByField('form_id', $formId);

        return response()->view('web_form::settings.web-forms.embed', compact('webForm'))
            ->header('Content-Type', 'text/javascript');
    }

    protected function findPersonBySubmittedEmail()
    {
        return $this->leadCaptureService->findPersonBySubmittedEmail();
    }

    public function formStore(int $id): JsonResponse
    {
        $webForm = $this->webFormRepository->findOrFail($id);

        if (filled(request('honeypot'))) {
            return $this->successResponse($webForm);
        }

        $this->leadCaptureService->capture($webForm);

        return $this->successResponse($webForm);
    }

    protected function successResponse($webForm): JsonResponse
    {
        if ($webForm->submit_success_action == 'message') {
            return response()->json([
                'message' => $webForm->submit_success_content,
            ], 200);
        }

        return response()->json([
            'redirect' => $webForm->submit_success_content,
        ], 301);
    }

    public function preview(string $id): View
    {
        $webForm = $this->webFormRepository->findOneByField('form_id', $id);

        if (is_null($webForm)) {
            abort(404);
        }

        return view('web_form::settings.web-forms.preview', compact('webForm'));
    }

    public function view(int $id): View
    {
        $webForm = $this->webFormRepository->findOneByField('id', $id);

        request()->merge(['id' => $webForm->form_id]);

        if (is_null($webForm)) {
            abort(404);
        }

        return view('web_form::settings.web-forms.preview', compact('webForm'));
    }

    protected function findPersonByEmail(string $email)
    {
        $email = mb_strtolower(trim($email));

        return $this->personRepository
            ->getModel()
            ->whereRaw('LOWER(emails) LIKE ?', ['%'.addcslashes($email, '\\%_').'%'])
            ->get()
            ->first(fn ($person) => collect($person->emails)->contains(
                fn ($personEmail) => mb_strtolower(trim($personEmail['value'] ?? '')) === $email
            ));
    }
}
