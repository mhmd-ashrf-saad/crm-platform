<?php

namespace Webkul\WebForm\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\WebForm\Http\Requests\WebForm as WebFormRequest;
use Webkul\WebForm\Repositories\WebFormRepository;

class LeadCaptureService
{
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected WebFormRepository $webFormRepository,
        protected PersonRepository $personRepository,
        protected LeadRepository $leadRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
    ) {}

    public function capture($webForm): void
    {
        $exposedAttributes = $this->exposedAttributes($webForm);

        $this->restrictSubmissionToExposedAttributes($exposedAttributes);

        $person = $this->findPersonBySubmittedEmail();

        if ($person) {
            request()->request->add(['persons' => array_merge(request('persons') ?? [], ['id' => $person->id])]);
        }

        app(WebFormRequest::class);

        if ($webForm->create_lead) {
            $this->captureLead($webForm);
        } elseif (! $person) {
            $this->capturePerson($webForm);
        }
    }

    protected function captureLead($webForm): void
    {
        request()->request->add(['entity_type' => 'leads']);

        Event::dispatch('lead.create.before');

        $data = request('leads');

        $data['entity_type'] = 'leads';

        $data['person'] = request('persons');

        $data['status'] = 1;

        $pipeline = $webForm->lead_pipeline_id
            ? $this->pipelineRepository->find($webForm->lead_pipeline_id)
            : null;

        if (! $pipeline) {
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
        }

        $stage = $pipeline->stages()->first();

        $data['lead_pipeline_id'] = $pipeline->id;

        $data['lead_pipeline_stage_id'] = $stage->id;

        $data['title'] = request('leads.title') ?: 'Lead From Web Form';

        $data['lead_value'] = request('leads.lead_value') ?: 0;

        $source = $this->resolveLeadSource($webForm);

        if ($source) {
            $data['lead_source_id'] = $source->id;
        }

        $data['lead_type_id'] = request('leads.lead_type_id') ?: $this->typeRepository->first()->id;

        if ($webForm->user_id) {
            $data['user_id'] = $webForm->user_id;
        }

        $lead = $this->leadRepository->create($data);

        Event::dispatch('lead.create.after', $lead);
    }

    protected function capturePerson($webForm): void
    {
        Event::dispatch('contacts.person.create.before');

        $data = request('persons');

        request()->request->add(['entity_type' => 'persons']);

        $data['entity_type'] = 'persons';

        if ($webForm->user_id) {
            $data['user_id'] = $webForm->user_id;
        }

        $person = $this->personRepository->create($data);

        Event::dispatch('contacts.person.create.after', $person);
    }

    public function resolveLeadSource($webForm): ?Source
    {
        if ($webForm->lead_source_id) {
            $source = $this->sourceRepository->find($webForm->lead_source_id);

            if ($source) {
                return $source;
            }
        }

        foreach ($this->seededWebFormSourceNames() as $name) {
            $source = $this->sourceRepository->findOneByField('name', $name);

            if ($source) {
                return $source;
            }
        }

        return $this->sourceRepository->first();
    }

    protected function seededWebFormSourceNames(): array
    {
        $locales = array_filter(array_merge(
            [app()->getLocale()],
            array_keys(config('app.available_locales') ?? []),
            ['en']
        ));

        $names = ['Web Form'];

        foreach (array_unique($locales) as $locale) {
            $names[] = trans('installer::app.seeders.lead.source.web-form', [], $locale);
        }

        return array_values(array_unique(array_filter($names)));
    }

    public function exposedAttributes($webForm): array
    {
        $exposed = ['leads' => [], 'persons' => []];

        foreach ($webForm->attributes as $webFormAttribute) {
            $attribute = $webFormAttribute->attribute;

            if (! $attribute) {
                continue;
            }

            if (! array_key_exists($attribute->entity_type, $exposed)) {
                continue;
            }

            $exposed[$attribute->entity_type][] = $attribute->code;
        }

        return $exposed;
    }

    public function restrictSubmissionToExposedAttributes(array $exposedAttributes): void
    {
        foreach ($exposedAttributes as $entityType => $codes) {
            $submitted = request($entityType);

            if (! is_array($submitted)) {
                continue;
            }

            request()->request->set($entityType, Arr::only($submitted, $codes));
        }
    }

    public function findPersonBySubmittedEmail()
    {
        $email = request('persons.emails.0.value');

        if (
            ! is_string($email)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return null;
        }

        $needle = mb_strtolower($email);

        return $this->personRepository
            ->getModel()
            ->whereRaw('LOWER(CAST(emails AS CHAR)) LIKE ?', ['%'.addcslashes($needle, '%_\\').'%'])
            ->get()
            ->first(fn ($person) => collect($person->emails)->contains(
                fn ($personEmail) => mb_strtolower($personEmail['value'] ?? '') === $needle
            ));
    }
}
