<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Webkul\Attribute\Models\Attribute;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Source;
use Webkul\Product\Models\Product;
use Webkul\Quote\Models\Quote;
use Webkul\Warehouse\Models\Warehouse;
use Webkul\WebForm\Models\WebForm;
use Webkul\WebForm\Models\WebFormAttribute;

uses(DatabaseTransactions::class);

function adminViewDataAttribute(string $entityType, string $label, array $overrides = []): Attribute
{
    return Attribute::create(array_merge([
        'code' => 'vd_'.strtolower(bin2hex(random_bytes(5))),
        'name' => $label,
        'type' => 'text',
        'entity_type' => $entityType,
        'is_required' => 0,
        'is_unique' => 0,
        'is_user_defined' => 1,
        'quick_add' => 0,
    ], $overrides));
}

function adminViewDataOptionAttribute(string $entityType, string $label, array $optionNames, string $type = 'select'): Attribute
{
    $attribute = adminViewDataAttribute($entityType, $label, ['type' => $type]);

    foreach ($optionNames as $index => $optionName) {
        $attribute->options()->create([
            'name' => $optionName,
            'sort_order' => $index + 1,
        ]);
    }

    return $attribute;
}

function adminViewDataLookupAttribute(string $entityType, string $label, string $lookupType): Attribute
{
    return adminViewDataAttribute($entityType, $label, [
        'type' => 'lookup',
        'lookup_type' => $lookupType,
    ]);
}

function adminViewDataQuote(): Quote
{
    $person = Person::create([
        'name' => 'View Data Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'user_id' => getDefaultAdmin()->id,
    ]);

    return Quote::create([
        'subject' => 'View Data Quote '.uniqid(),
        'user_id' => getDefaultAdmin()->id,
        'person_id' => $person->id,
        'expired_at' => now()->addWeek(),
        'sub_total' => 0,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'adjustment_amount' => 0,
        'grand_total' => 0,
    ]);
}

function adminViewDataWarehouse(): Warehouse
{
    return Warehouse::create([
        'name' => 'View Data Warehouse '.uniqid(),
        'contact_name' => 'Warehouse Contact',
        'contact_emails' => ['warehouse@example.invalid'],
        'contact_numbers' => ['+966500000000'],
        'contact_address' => [],
    ]);
}

function adminViewDataLead(): Lead
{
    $pipeline = securityTestPipeline();
    $stage = $pipeline->stages()->first();

    return Lead::create([
        'title' => 'View Data Lead '.uniqid(),
        'lead_value' => 1000,
        'status' => 1,
        'user_id' => getDefaultAdmin()->id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $stage->id,
    ]);
}

function adminViewDataWebForm(array $attributes): WebForm
{
    $webForm = WebForm::create([
        'form_id' => bin2hex(random_bytes(8)),
        'title' => 'View Data Web Form',
        'description' => 'Composer rendering test',
        'submit_button_label' => 'Submit',
        'submit_success_action' => 'message',
        'submit_success_content' => 'Thanks!',
        'create_lead' => 0,
        'background_color' => '#ffffff',
        'form_background_color' => '#ffffff',
        'form_title_color' => '#000000',
        'form_submit_button_color' => '#000000',
        'attribute_label_color' => '#000000',
    ]);

    foreach ($attributes as $index => $attribute) {
        WebFormAttribute::create([
            'name' => $attribute->name,
            'is_required' => 0,
            'is_hidden' => 0,
            'sort_order' => $index + 1,
            'attribute_id' => $attribute->id,
            'web_form_id' => $webForm->id,
        ]);
    }

    return $webForm;
}

it('renders select, checkbox and lookup attribute components from view data', function () {
    $options = [
        'View Data First Option',
        'View Data Second Option',
    ];

    $selectAttribute = adminViewDataOptionAttribute('leads', 'View Data Select Attribute', $options);

    $editSelect = view('admin::components.attributes.edit.select', [
        'attribute' => $selectAttribute,
        'value' => null,
    ])->render();

    expect($editSelect)
        ->toContain($options[0])
        ->toContain($options[1]);

    expect(strpos($editSelect, $options[0]))->toBeLessThan(strpos($editSelect, $options[1]));

    $checkboxAttribute = adminViewDataOptionAttribute('leads', 'View Data Checkbox Attribute', $options, 'checkbox');

    $editCheckbox = view('admin::components.attributes.edit.checkbox', [
        'attribute' => $checkboxAttribute,
        'value' => null,
    ])->render();

    expect($editCheckbox)
        ->toContain($options[0])
        ->toContain($options[1]);

    $viewSelect = view('admin::components.attributes.view.select', [
        'attribute' => $selectAttribute,
        'value' => $selectAttribute->options()->first()->id,
        'allowEdit' => false,
        'url' => '#',
    ])->render();

    expect($viewSelect)->toContain($options[0])->toContain($options[1]);

    $viewCheckbox = view('admin::components.attributes.view.checkbox', [
        'attribute' => $checkboxAttribute,
        'value' => null,
        'allowEdit' => false,
        'url' => '#',
    ])->render();

    expect($viewCheckbox)->toContain($options[0])->toContain($options[1]);

    $source = Source::create(['name' => 'View Data Lookup Source '.uniqid()]);
    $lookupAttribute = adminViewDataLookupAttribute('leads', 'View Data Lookup Attribute', 'lead_sources');

    $editLookup = view('admin::components.attributes.edit.lookup', [
        'attribute' => $lookupAttribute,
        'value' => $source->id,
        'validations' => '',
    ])->render();

    expect($editLookup)->toContain($source->name);

    $viewLookup = view('admin::components.attributes.view.lookup', [
        'attribute' => $lookupAttribute,
        'value' => $source->id,
        'allowEdit' => false,
        'url' => '#',
    ])->render();

    expect($viewLookup)->toContain($source->name);
});

it('renders admin create, edit and view pages that rely on composer supplied attributes', function () {
    $admin = getDefaultAdmin();

    $leadAttribute = adminViewDataAttribute('leads', 'View Data Lead Custom Field');
    $quoteAttribute = adminViewDataAttribute('quotes', 'View Data Quote Custom Field');
    $personAttribute = adminViewDataAttribute('persons', 'View Data Person Custom Field');
    $organizationAttribute = adminViewDataAttribute('organizations', 'View Data Organization Custom Field');
    $productAttribute = adminViewDataAttribute('products', 'View Data Product Custom Field');
    $warehouseAttribute = adminViewDataAttribute('warehouses', 'View Data Warehouse Custom Field');

    $lead = adminViewDataLead();
    $quote = adminViewDataQuote();
    $person = Person::create([
        'name' => 'View Data Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'user_id' => $admin->id,
    ]);
    $organization = Organization::create([
        'name' => 'View Data Organization '.uniqid(),
        'address' => [],
        'user_id' => $admin->id,
    ]);
    $product = Product::create([
        'sku' => 'VD-'.uniqid(),
        'name' => 'View Data Product '.uniqid(),
        'price' => 100,
        'quantity' => 5,
    ]);
    $warehouse = adminViewDataWarehouse();

    $pages = [
        [route('admin.leads.create'), $leadAttribute->name],
        [route('admin.leads.edit', $lead->id), $leadAttribute->name],
        [route('admin.leads.view', $lead->id), $leadAttribute->name],
        [route('admin.quotes.create'), $quoteAttribute->name],
        [route('admin.quotes.edit', $quote->id), $quoteAttribute->name],
        [route('admin.contacts.persons.create'), $personAttribute->name],
        [route('admin.contacts.persons.edit', $person->id), $personAttribute->name],
        [route('admin.contacts.persons.view', $person->id), $personAttribute->name],
        [route('admin.contacts.organizations.create'), $organizationAttribute->name],
        [route('admin.contacts.organizations.edit', $organization->id), $organizationAttribute->name],
        [route('admin.products.create'), $productAttribute->name],
        [route('admin.products.edit', $product->id), $productAttribute->name],
        [route('admin.products.view', $product->id), $productAttribute->name],
        [route('admin.settings.warehouses.create'), $warehouseAttribute->name],
        [route('admin.settings.warehouses.edit', $warehouse->id), $warehouseAttribute->name],
        [route('admin.settings.warehouses.view', $warehouse->id), $warehouseAttribute->name],
    ];

    foreach ($pages as [$url, $expectedLabel]) {
        $this->actingAs($admin, 'user')
            ->get($url)
            ->assertOk()
            ->assertSee($expectedLabel, false);
    }
});

it('renders the leads board and header quick add from view data', function () {
    $admin = getDefaultAdmin();
    $pipeline = securityTestPipeline();
    $pipeline->update(['is_default' => 1]);

    $quickAddAttribute = adminViewDataAttribute('leads', 'View Data Quick Add Field', ['quick_add' => 1]);

    foreach ([
        route('admin.leads.index'),
        route('admin.leads.index', ['view_type' => 'table']),
    ] as $url) {
        $this->actingAs($admin, 'user')
            ->get($url)
            ->assertOk()
            ->assertSee($pipeline->name, false)
            ->assertSee($quickAddAttribute->name, false);
    }
});

it('renders web form controls options from view data', function () {
    $source = Source::create(['name' => 'View Data Form Source '.uniqid()]);

    $lookup = adminViewDataLookupAttribute('leads', 'View Data Form Lookup', 'lead_sources');
    $select = adminViewDataOptionAttribute('leads', 'View Data Form Select', [
        'View Data Form Select One',
        'View Data Form Select Two',
    ]);
    $checkbox = adminViewDataOptionAttribute('leads', 'View Data Form Checkbox', [
        'View Data Form Checkbox One',
    ], 'checkbox');
    $multiselect = adminViewDataOptionAttribute('leads', 'View Data Form Multiselect', [
        'View Data Form Multiselect One',
        'View Data Form Multiselect Two',
    ], 'multiselect');

    $webForm = adminViewDataWebForm([$lookup, $select, $checkbox, $multiselect]);

    $response = $this->get(route('admin.settings.web_forms.preview', $webForm->form_id));

    $response->assertOk();
    $response->assertSee($source->name, false);
    $response->assertSee('View Data Form Select One', false);
    $response->assertSee('View Data Form Multiselect One', false);
    $response->assertSee('View Data Form Multiselect Two', false);

    $checkboxOptionId = $checkbox->options()->first()->id;

    $response->assertSee('value="'.$checkboxOptionId.'"', false);
});

it('renders lead quote rows supplied by the view composer', function () {
    $admin = getDefaultAdmin();
    $lead = adminViewDataLead();
    $quote = adminViewDataQuote();
    $lead->quotes()->attach($quote->id);

    $response = $this->actingAs($admin, 'user')->get(route('admin.leads.view', $lead->id));

    $response->assertOk();
    $response->assertSee('data-island-config="lead-quotes"', false);
    $response->assertSee('"id":'.$quote->id, false);
    $response->assertSee('"subject":"'.$quote->subject.'"', false);
});

it('renders web form edit attributes supplied by the controller', function () {
    $admin = getDefaultAdmin();
    $attribute = adminViewDataAttribute('leads', 'View Data Web Form Edit Field');
    $webForm = adminViewDataWebForm([$attribute]);

    $response = $this->actingAs($admin, 'user')->get(route('admin.settings.web_forms.edit', $webForm->id));

    $response->assertOk();
    $response->assertSee('addedAttributes: [', false);
    $response->assertSee('"code":"'.$attribute->code.'"', false);
});

function bladeViewDataQueryCount(callable $work): int
{
    $count = 0;
    $counting = false;

    DB::listen(function () use (&$count, &$counting) {
        if ($counting) {
            $count++;
        }
    });

    $counting = true;

    try {
        $work();
    } finally {
        $counting = false;
    }

    return $count;
}

it('keeps create-page and web-form query counts bounded as attribute rows grow', function () {
    $admin = getDefaultAdmin();

    // textarea attributes skip the automation placeholder query, isolating each page's own render.
    $leadAttributes = [];
    $quoteAttributes = [];

    foreach (range(1, 12) as $index) {
        $leadAttributes[] = adminViewDataAttribute('leads', 'View Data Budget Lead '.$index, ['type' => 'textarea']);
        $quoteAttributes[] = adminViewDataAttribute('quotes', 'View Data Budget Quote '.$index, ['type' => 'textarea']);
    }

    $this->actingAs($admin, 'user')->get(route('admin.leads.create'))->assertOk();
    $this->actingAs($admin, 'user')->get(route('admin.quotes.create'))->assertOk();

    $leadQueries = bladeViewDataQueryCount(fn () => test()->actingAs($admin, 'user')->get(route('admin.leads.create'))->assertOk());
    $quoteQueries = bladeViewDataQueryCount(fn () => test()->actingAs($admin, 'user')->get(route('admin.quotes.create'))->assertOk());

    expect($leadQueries)->toBeLessThanOrEqual(55)
        ->and($quoteQueries)->toBeLessThanOrEqual(62);

    $options = ['View Data Budget Option One', 'View Data Budget Option Two'];
    $formAttributes = [];

    foreach (range(1, 8) as $index) {
        $formAttributes[] = adminViewDataOptionAttribute('leads', 'View Data Budget Form '.$index, $options);
    }

    Source::create(['name' => 'View Data Budget Source '.uniqid()]);
    $formAttributes[] = adminViewDataLookupAttribute('leads', 'View Data Budget Lookup', 'lead_sources');
    $webForm = adminViewDataWebForm($formAttributes);

    $this->get(route('admin.settings.web_forms.preview', $webForm->form_id))->assertOk();
    $previewQueries = bladeViewDataQueryCount(fn () => $this->get(route('admin.settings.web_forms.preview', $webForm->form_id))->assertOk());

    $textForm = adminViewDataWebForm($leadAttributes);
    $this->actingAs($admin, 'user')->get(route('admin.settings.web_forms.edit', $textForm->id))->assertOk();
    $editQueries = bladeViewDataQueryCount(fn () => $this->actingAs($admin, 'user')->get(route('admin.settings.web_forms.edit', $textForm->id))->assertOk());

    expect($previewQueries)->toBeLessThanOrEqual(15)
        ->and($editQueries)->toBeLessThanOrEqual(69);
});

it('lints blade views for direct repository calls and relationship query chains', function () {
    $violations = [];

    foreach ([base_path('packages/Webkul'), base_path('packages/Sijilna')] as $packagePath) {
        foreach (File::allFiles($packagePath) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = $file->getContents();

            if (preg_match('/->(?!(?:values|keys|map|filter|collect)\(\))[A-Za-z_][A-Za-z0-9_]*\(\)\s*->\s*(?:with|get|first|pluck|orderBy|where|paginate|count|exists|value|all|find|sum)\b/', $contents)) {
                $violations[] = $file->getRelativePathname().' (relationship query)';
            }

            if (preg_match('/app\(\s*(?:[\'\"]Webkul\\\\[^\'\"]*Repository[\'\"]|\\\\?[A-Za-z_][A-Za-z0-9_\\\\]*Repository::class)\s*\)/', $contents)) {
                $violations[] = $file->getRelativePathname();
            }

            if (preg_match('/\b[A-Z][A-Za-z0-9_]*::(?:query|where|find|findOrFail|all|get|first|count|exists|pluck|paginate|with)\s*\(/', $contents)) {
                $violations[] = $file->getRelativePathname().' (model query)';
            }
        }
    }

    expect($violations)->toBe([]);
});
