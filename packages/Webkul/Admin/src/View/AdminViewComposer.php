<?php

namespace Webkul\Admin\View;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Webkul\Attribute\Models\Attribute;
use Webkul\Lead\Repositories\PipelineRepository;

class AdminViewComposer
{
    public const VIEWS = [
        'admin::components.attributes.edit.select',
        'admin::components.attributes.edit.multiselect',
        'admin::components.attributes.edit.checkbox',
        'admin::components.attributes.edit.lookup',
        'admin::components.attributes.view.select',
        'admin::components.attributes.view.multiselect',
        'admin::components.attributes.view.checkbox',
        'admin::components.attributes.view.lookup',
        'admin::components.layouts.header.quick-creation',
        'admin::contacts.persons.create',
        'admin::contacts.persons.edit',
        'admin::contacts.persons.view.attributes',
        'admin::contacts.organizations.create',
        'admin::contacts.organizations.edit',
        'admin::products.create',
        'admin::products.edit',
        'admin::products.view.attributes',
        'admin::settings.warehouses.create',
        'admin::settings.warehouses.edit',
        'admin::settings.warehouses.view.general-information',
        'admin::settings.warehouses.view.contact-information',
        'admin::leads.view.attributes',
        'admin::leads.view.quotes',
        'admin::leads.common.contact',
        'admin::leads.index.kanban',
        'admin::leads.index.view-switcher',
        'admin::quotes.create',
        'admin::quotes.edit',
        'web_form::settings.web-forms.controls',
    ];

    public function __construct(
        protected AttributeViewData $attributeData,
        protected PipelineRepository $pipelineRepository,
    ) {}

    public function compose(View $view): void
    {
        $data = $view->getData();

        match ($view->name()) {
            'admin::components.attributes.edit.select',
            'admin::components.attributes.edit.multiselect',
            'admin::components.attributes.edit.checkbox',
            'admin::components.attributes.view.select',
            'admin::components.attributes.view.multiselect',
            'admin::components.attributes.view.checkbox' => $this->withOptions($view, $data),

            'admin::components.attributes.edit.lookup' => $this->withLookupData($view, $data, true),
            'admin::components.attributes.view.lookup' => $this->withLookupData($view, $data, false),

            'admin::components.layouts.header.quick-creation' => $view->with([
                'quickAddLeadAttributes' => $this->attr(['entity_type' => 'leads', 'quick_add' => 1]),
                'quickAddQuoteAttributes' => $this->attr(['entity_type' => 'quotes', 'quick_add' => 1]),
                'quickAddPersonAttributes' => $this->attr(['entity_type' => 'persons', 'quick_add' => 1]),
                'quickAddOrganizationAttributes' => $this->attr(['entity_type' => 'organizations', 'quick_add' => 1]),
                'quickAddProductAttributes' => $this->attr(['entity_type' => 'products', 'quick_add' => 1]),
            ]),

            'admin::contacts.persons.create',
            'admin::contacts.persons.edit' => $view->with([
                'personAttributes' => $this->attr([
                    ['code', 'NOTIN', ['organization_id']],
                    'entity_type' => 'persons',
                ]),
                'personOrganizationAttributes' => $this->attr([
                    ['code', 'IN', ['organization_id']],
                    'entity_type' => 'persons',
                ]),
            ]),

            'admin::contacts.persons.view.attributes' => $view->with(
                'personAttributes',
                $this->attr([
                    'entity_type' => 'persons',
                    ['code', 'NOTIN', ['name']],
                ])
            ),

            'admin::contacts.organizations.create',
            'admin::contacts.organizations.edit' => $view->with(
                'organizationAttributes',
                $this->attr(['entity_type' => 'organizations'])
            ),

            'admin::products.create',
            'admin::products.edit' => $view->with([
                'productAttributes' => $this->attr([
                    'entity_type' => 'products',
                    ['code', 'NOTIN', ['price', 'quantity']],
                ]),
                'productPricingAttributes' => $this->attr([
                    'entity_type' => 'products',
                    ['code', 'IN', ['price', 'quantity']],
                ]),
            ]),

            'admin::products.view.attributes' => $view->with([
                'productDefaultAttributes' => $this->sortedAttr([
                    'entity_type' => 'products',
                    ['code', 'IN', ['SKU', 'price', 'quantity', 'status']],
                ]),
                'productCustomAttributes' => $this->sortedAttr([
                    'entity_type' => 'products',
                    ['code', 'NOTIN', ['SKU', 'price', 'quantity', 'status']],
                ]),
            ]),

            'admin::settings.warehouses.create',
            'admin::settings.warehouses.edit' => $view->with([
                'warehouseAttributes' => $this->sortedAttr([
                    ['code', 'NOTIN', ['name', 'description']],
                    'entity_type' => 'warehouses',
                ]),
                'warehouseGeneralAttributes' => $this->sortedAttr([
                    ['code', 'IN', ['name', 'description']],
                    'entity_type' => 'warehouses',
                ]),
            ]),

            'admin::settings.warehouses.view.general-information' => $view->with(
                'warehouseGeneralAttributes',
                $this->attr([
                    'entity_type' => 'warehouses',
                    ['code', 'NOTIN', ['contact_name', 'contact_emails', 'contact_numbers', 'contact_address']],
                ])
            ),

            'admin::settings.warehouses.view.contact-information' => $view->with(
                'warehouseContactAttributes',
                $this->attr([
                    'entity_type' => 'warehouses',
                    ['code', 'IN', ['contact_name', 'contact_emails', 'contact_numbers', 'contact_address']],
                ])
            ),

            'admin::leads.view.attributes' => $view->with(
                'leadAttributes',
                $this->attr([
                    'entity_type' => 'leads',
                    ['code', 'NOTIN', ['title', 'description', 'lead_pipeline_id', 'lead_pipeline_stage_id']],
                ])
            ),

            'admin::leads.view.quotes' => $view->with(
                'leadQuoteRows',
                $this->leadQuoteRows($data['lead'] ?? null)
            ),

            'admin::leads.common.contact' => $view->with(
                'organizationAttribute',
                $this->attributeData->organizationAttribute()
            ),

            'admin::leads.index.kanban',
            'admin::leads.index.view-switcher' => $view->with(
                'pipelines',
                $this->pipelineRepository->all()
            ),

            'admin::quotes.create',
            'admin::quotes.edit' => $view->with([
                'quoteSubjectAttributes' => $this->attr([
                    'entity_type' => 'quotes',
                    ['code', 'IN', ['subject']],
                ]),
                'quoteDescriptionAttributes' => $this->attr([
                    'entity_type' => 'quotes',
                    ['code', 'IN', ['description']],
                ]),
                'quoteOwnerAttributes' => $this->sortedAttr([
                    'entity_type' => 'quotes',
                    ['code', 'IN', ['expired_at', 'user_id']],
                ]),
                'quotePersonAttributes' => $this->sortedAttr([
                    'entity_type' => 'quotes',
                    ['code', 'IN', ['person_id']],
                ]),
                'quoteCustomAttributes' => $this->sortedAttr([
                    'entity_type' => 'quotes',
                    'is_user_defined' => 1,
                ]),
                'quoteBillingAttributes' => $this->attr([
                    'entity_type' => 'quotes',
                    ['code', 'IN', ['billing_address']],
                ]),
                'quoteShippingAttributes' => $this->attr([
                    'entity_type' => 'quotes',
                    ['code', 'IN', ['shipping_address']],
                ]),
            ]),

            'web_form::settings.web-forms.controls' => $view->with(
                'webFormAttributeOptions',
                $this->attributeData->webFormOptions($data['webForm'] ?? null)
            ),

            default => null,
        };
    }

    protected function attr(array $conditions)
    {
        return $this->attributeData->attributes($conditions);
    }

    protected function sortedAttr(array $conditions)
    {
        return $this->attributeData->sortedAttributes($conditions);
    }

    protected function leadQuoteRows($lead): array
    {
        if (! $lead || ! bouncer()->hasPermission('quotes')) {
            return [];
        }

        return $lead->quotes()->with(['person', 'user'])->get()->map(fn ($quote) => [
            'id' => $quote->id,
            'subject' => $quote->subject,
            'expired_at' => $quote->expired_at ? Carbon::parse($quote->expired_at)->format('Y-m-d') : '',
            'sub_total' => $quote->sub_total,
            'discount_amount' => $quote->discount_amount,
            'tax_amount' => $quote->tax_amount,
            'adjustment_amount' => $quote->adjustment_amount,
            'grand_total' => $quote->grand_total,
        ])->values()->all();
    }

    protected function withOptions(View $view, array $data): void
    {
        $attribute = $data['attribute'] ?? null;

        if ($attribute instanceof Attribute) {
            $view->with('options', $this->attributeData->optionsFor($attribute));
        }
    }

    protected function withLookupData(View $view, array $data, bool $useOld): void
    {
        $attribute = $data['attribute'] ?? null;

        if (! $attribute instanceof Attribute) {
            return;
        }

        $value = $useOld
            ? (old($attribute->code) ?: ($data['value'] ?? null))
            : ($data['value'] ?? null);

        $view->with(
            $useOld ? 'lookUpEntityData' : 'lookUpEntity',
            $this->attributeData->lookupEntityFor($attribute, $value)
        );
    }
}
