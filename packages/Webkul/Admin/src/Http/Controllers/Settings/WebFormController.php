<?php

namespace Webkul\Admin\Http\Controllers\Settings;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\User\Repositories\UserRepository;
use Webkul\WebForm\DataGrids\WebFormDataGrid;
use Webkul\WebForm\Repositories\WebFormRepository;

class WebFormController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected WebFormRepository $webFormRepository,
        protected PersonRepository $personRepository,
        protected LeadRepository $leadRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected UserRepository $userRepository
    ) {}

    /**
     * Display a listing of the email template.
     */
    public function index(): View|JsonResponse|BinaryFileResponse
    {
        if (request()->ajax()) {
            return datagrid(WebFormDataGrid::class)->process();
        }

        return view('admin::settings.web-forms.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $tempAttributes = $this->attributeRepository->getWebFormAttributes();

        $pipelines = $this->pipelineRepository->all();

        $defaultPipelineId = $this->pipelineRepository->getDefaultPipeline()?->id;

        $attributes = [];

        foreach ($tempAttributes as $attribute) {
            if (
                $attribute->entity_type == 'persons'
                && in_array($attribute->code, ['name', 'emails', 'contact_numbers'])
            ) {
                $attributes['default'][] = $attribute;
            } else {
                $attributes['other'][] = $attribute;
            }
        }

        $sources = $this->sourceRepository->all();

        $users = $this->userRepository->all();

        return view('admin::settings.web-forms.create', compact('attributes', 'pipelines', 'defaultPipelineId', 'sources', 'users'));
    }

    /**
     * Store a newly created email templates in storage.
     */
    public function store(): RedirectResponse
    {
        $this->validate(request(), [
            'title' => 'required',
            'submit_button_label' => 'required',
            'submit_success_action' => 'required',
            'submit_success_content' => 'required',
            'lead_pipeline_id' => 'nullable|integer|exists:lead_pipelines,id',
            'lead_source_id' => 'nullable|integer|exists:lead_sources,id',
            'user_id' => 'nullable|integer|exists:users,id',
        ]);

        Event::dispatch('settings.web_forms.create.before');

        $data = request()->all();

        $webForm = $this->webFormRepository->create($data);

        Event::dispatch('settings.web_forms.create.after', $webForm);

        session()->flash('success', trans('admin::app.settings.webforms.index.create-success'));

        return redirect()->route('admin.settings.web_forms.index');
    }

    /**
     * Show the form for editing the specified email template.
     */
    public function edit(int $id): View
    {
        $webForm = $this->webFormRepository->findOrFail($id);

        $webFormAttributes = $webForm->attributes()->with('attribute')->get();

        $attributes = $this->attributeRepository->getWebFormAttributes(
            $webFormAttributes->pluck('attribute_id')->toArray()
        );

        $pipelines = $this->pipelineRepository->all();

        $defaultPipelineId = $this->pipelineRepository->getDefaultPipeline()?->id;

        $sources = $this->sourceRepository->all();

        $users = $this->userRepository->all();

        return view('admin::settings.web-forms.edit', compact('webForm', 'webFormAttributes', 'attributes', 'pipelines', 'defaultPipelineId', 'sources', 'users'));
    }

    /**
     * Update the specified email template in storage.
     */
    public function update(int $id): RedirectResponse
    {
        $this->validate(request(), [
            'title' => 'required',
            'submit_button_label' => 'required',
            'submit_success_action' => 'required',
            'submit_success_content' => 'required',
            'lead_pipeline_id' => 'nullable|integer|exists:lead_pipelines,id',
            'lead_source_id' => 'nullable|integer|exists:lead_sources,id',
            'user_id' => 'nullable|integer|exists:users,id',
        ]);

        Event::dispatch('settings.web_forms.update.before', $id);

        $data = request()->all();

        $webForm = $this->webFormRepository->update($data, $id);

        Event::dispatch('settings.web_forms.update.after', $webForm);

        session()->flash('success', trans('admin::app.settings.webforms.index.update-success'));

        return redirect()->route('admin.settings.web_forms.index');
    }

    public function generateIntakeKey(int $id): RedirectResponse
    {
        $webForm = $this->webFormRepository->findOrFail($id);

        $plainKey = 'lc_'.rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        $webForm->forceFill([
            'intake_key_hash' => hash('sha256', $plainKey),
            'intake_key_last_used_at' => null,
        ])->saveQuietly();

        session()->flash('intake_key_generated', $plainKey);

        session()->flash('success', trans('admin::app.settings.webforms.intake-key.generated'));

        return redirect()->route('admin.settings.web_forms.edit', $id);
    }

    public function revokeIntakeKey(int $id): RedirectResponse
    {
        $webForm = $this->webFormRepository->findOrFail($id);

        $webForm->forceFill([
            'intake_key_hash' => null,
            'intake_key_last_used_at' => null,
        ])->saveQuietly();

        session()->flash('success', trans('admin::app.settings.webforms.intake-key.revoked'));

        return redirect()->route('admin.settings.web_forms.edit', $id);
    }

    public function destroy(int $id): JsonResponse
    {
        $webForm = $this->webFormRepository->findOrFail($id);

        try {
            Event::dispatch('settings.web_forms.delete.before', $id);

            $webForm->delete($id);

            Event::dispatch('settings.web_forms.delete.after', $id);

            return response()->json([
                'message' => trans('admin::app.settings.webforms.index.delete-success'),
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.settings.webforms.index.delete-failed'),
            ], 400);
        }
    }
}
