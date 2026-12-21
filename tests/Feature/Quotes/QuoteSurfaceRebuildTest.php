<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Webkul\Contact\Models\Person;
use Webkul\Core\ViewRenderEventManager;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Product\Models\Product;
use Webkul\Quote\Models\Quote;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

/**
 * Slice 6 (blueprint §D.10) rebuilt the quotes list chrome, the create/edit line-item builders
 * (quote-builder + quote-lead islands), the lead record view's quote tab (lead-quotes island) and
 * kept the print/PDF blade on its measured geometry.
 */
function quoteSurfaceQuote(User $owner): Quote
{
    $person = Person::create([
        'name' => 'Quote Surface Contact '.bin2hex(random_bytes(4)),
        'user_id' => $owner->id,
        'emails' => [['value' => 'quote-surface-'.bin2hex(random_bytes(4)).'@example.invalid', 'label' => 'work']],
    ]);

    $product = Product::create([
        'sku' => 'QS-'.bin2hex(random_bytes(4)),
        'name' => 'Quote Surface Product',
        'price' => 100,
        'quantity' => 3,
    ]);

    $quote = Quote::create([
        'subject' => 'Quote surface build',
        'description' => 'Slice 6 rebuild fixture.',
        'user_id' => $owner->id,
        'person_id' => $person->id,
        'sub_total' => 200,
        'discount_amount' => 10,
        'tax_amount' => 5,
        'adjustment_amount' => -50,
        'grand_total' => 145,
        'expired_at' => now()->addMonth()->toDateString(),
        'billing_address' => ['address' => '1 St', 'country' => 'IN', 'state' => 'DL', 'city' => 'New Delhi', 'postcode' => '110020'],
    ]);

    $quote->items()->create([
        'product_id' => $product->id,
        'name' => $product->name,
        'quantity' => 2,
        'price' => 100,
        'total' => 200,
        'discount_amount' => 10,
        'tax_amount' => 5,
    ]);

    return $quote;
}

function quoteSurfaceLead(User $owner, Quote $quote): Lead
{
    $pipeline = Pipeline::first();

    $lead = Lead::create([
        'title' => 'Quote surface lead',
        'user_id' => $owner->id,
        'person_id' => $quote->person_id,
        'lead_pipeline_id' => $pipeline->id,
        'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);

    $lead->quotes()->attach($quote->id);

    return $lead;
}

/** Every quote-surface hook the rebuilt views keep firing on the exact original names. */
function quoteSurfacePreservedHooks(): array
{
    return [
        'admin.quotes.index.header.before',
        'admin.quotes.index.header.after',
        'admin.quotes.index.create_button.before',
        'admin.quotes.index.create_button.after',
        'admin.quotes.index.datagrid.before',
        'admin.quotes.index.datagrid.after',
        'admin.contacts.quotes.create.form_controls.before',
        'admin.contacts.quotes.create.form_controls.after',
        'admin.contacts.quotes.create.save_button.before',
        'admin.contacts.quotes.create.save_button.after',
        'admin.contacts.quotes.create.tabs.before',
        'admin.contacts.quotes.create.tabs.after',
        'admin.contacts.quotes.create.quote_information.before',
        'admin.contacts.quotes.create.quote_information.after',
        'admin.contacts.quotes.create.attribute.form_controls.before',
        'admin.contacts.quotes.create.attribute.form_controls.after',
        'admin.contacts.quotes.create.address_information.before',
        'admin.contacts.quotes.create.address_information.after',
        'admin.contacts.quotes.create.address_information.attributes.before',
        'admin.contacts.quotes.create.address_information.attributes.after',
        'admin.contacts.quotes.create.quote_items.before',
        'admin.contacts.quotes.create.quote_items.after',
        'admin.contacts.quotes.create.table.before',
        'admin.contacts.quotes.create.table.after',
        'admin.contacts.quotes.edit.form_controls.before',
        'admin.contacts.quotes.edit.form_controls.after',
        'admin.contacts.quotes.edit.save_button.before',
        'admin.contacts.quotes.edit.save_button.after',
        'admin.contacts.quotes.edit.tags.before',
        'admin.contacts.quotes.edit.tags.after',
        'admin.contacts.quotes.edit.quote_information.before',
        'admin.contacts.quotes.edit.quote_information.after',
        'admin.contacts.quotes.edit.address_information.before',
        'admin.contacts.quotes.edit.address_information.after',
        'admin.leads.view.quotes.before',
        'admin.leads.view.quotes.after',
    ];
}

/** Hooks retired with the inline v-lead-quotes template (docs/design/twenty-hook-exceptions.md). */
function quoteSurfaceRetiredHooks(): array
{
    return [
        'admin.leads.view.quotes.table.before',
        'admin.leads.view.quotes.table.after',
        'admin.leads.view.quotes.table.table_head.before',
        'admin.leads.view.quotes.table.table_head.after',
        'admin.leads.view.quotes.table.table_body.before',
        'admin.leads.view.quotes.table.table_body.after',
        'admin.leads.view.quotes.table.table_body.dropdown.before',
        'admin.leads.view.quotes.table.table_body.dropdown.after',
        'admin.leads.view.quotes.table.table_body.quote.mail.before',
        'admin.leads.view.quotes.table.table_body.quote.mail.after',
        'admin.leads.view.quotes.table.table_body.quote.edit.before',
        'admin.leads.view.quotes.table.table_body.quote.edit.after',
        'admin.leads.view.quotes.table.table_body.quote.download.before',
        'admin.leads.view.quotes.table.table_body.quote.download.after',
        'admin.leads.view.quotes.table.table_body.quote.delete.before',
        'admin.leads.view.quotes.table.table_body.quote.delete.after',
        'admin.leads.view.quotes.table.add_more.before',
        'admin.leads.view.quotes.table.add_more.after',
    ];
}

it('keeps every quote-surface hook and retires only the documented lead-view table hooks', function () {
    $admin = getDefaultAdmin();
    $quote = quoteSurfaceQuote($admin);
    $lead = quoteSurfaceLead($admin, $quote);

    $fired = [];

    foreach (array_merge(quoteSurfacePreservedHooks(), quoteSurfaceRetiredHooks()) as $hook) {
        Event::listen($hook, function (ViewRenderEventManager $manager) use ($hook, &$fired) {
            $fired[] = $hook;
            $manager->addTemplate("<!-- hook:{$hook} -->");
        });
    }

    $create = test()->actingAs($admin, 'user')->get(route('admin.quotes.create'));
    $edit = test()->actingAs($admin, 'user')->get(route('admin.quotes.edit', $quote->id));
    $index = test()->actingAs($admin, 'user')->get(route('admin.quotes.index'));
    $leadView = test()->actingAs($admin, 'user')->get(route('admin.leads.view', $lead->id));

    foreach ([$create, $edit, $index, $leadView] as $response) {
        expect($response->getStatusCode())->toBe(200);
    }

    $markup = $create->getContent().$edit->getContent().$index->getContent().$leadView->getContent();
    $exceptionsDoc = (string) file_get_contents(base_path('docs/design/twenty-hook-exceptions.md'));

    foreach (quoteSurfacePreservedHooks() as $hook) {
        expect($fired)->toContain($hook);
        expect($markup)->toContain("<!-- hook:{$hook} -->");
    }

    foreach (quoteSurfaceRetiredHooks() as $hook) {
        expect($fired)->not->toContain($hook);
        expect($markup)->not->toContain("<!-- hook:{$hook} -->");
        expect($exceptionsDoc)->toContain($hook);
    }
});

it('renders the quote islands in place of the inline Vue templates', function () {
    $admin = getDefaultAdmin();
    $quote = quoteSurfaceQuote($admin);
    $lead = quoteSurfaceLead($admin, $quote);

    $create = test()->actingAs($admin, 'user')->get(route('admin.quotes.create'));
    $edit = test()->actingAs($admin, 'user')->get(route('admin.quotes.edit', $quote->id));
    $index = test()->actingAs($admin, 'user')->get(route('admin.quotes.index'));
    $leadView = test()->actingAs($admin, 'user')->get(route('admin.leads.view', $lead->id));

    expect($create->getContent())
        ->toContain('data-sijilna-island="quote-builder"')
        ->toContain('data-sijilna-island="quote-lead"')
        ->toContain('line-items-table')
        ->toContain('line-items-action')
        ->not->toContain('v-quote-template')
        ->not->toContain('v-quote-item-list-template')
        ->not->toContain('v-quote-item-template');

    expect($edit->getContent())
        ->toContain('data-sijilna-island="quote-builder"')
        ->toContain('data-sijilna-island="quote-lead"')
        ->toContain('line-items-table')
        ->toContain('line-items-action')
        ->not->toContain('v-quote-template');

    expect($index->getContent())
        ->toContain('t-page-header')
        ->toContain('t-btn t-btn--primary')
        ->toContain('data-sijilna-island="record-table"')
        ->not->toContain('v-datagrid-template')
        ->not->toContain('v-qoute-template');

    expect($leadView->getContent())
        ->toContain('data-sijilna-island="lead-quotes"')
        ->not->toContain('v-lead-quotes-template');
});

it('ships the quote column labels the stacked line-item layout keys on', function () {
    $admin = getDefaultAdmin();

    $markup = test()->actingAs($admin, 'user')->get(route('admin.quotes.create'))->getContent();

    foreach (['product-name', 'quantity', 'price', 'amount', 'discount', 'tax', 'total'] as $key) {
        expect($markup)->toContain(trans('admin::app.quotes.create.'.$key));
    }
});

it('keeps the quote totals arithmetic identical to the retired inline templates', function () {
    $module = base_path('packages/Sijilna/Ui/resources/js/lib/quote-totals.js');

    $script = <<<JS
import { pathToFileURL } from 'node:url';
const mod = await import(pathToFileURL('{$module}').href);
const items = [
  { price: 100, quantity: 2, discount_amount: 10, tax_amount: 5 },
  { price: 250, quantity: 1, discount_amount: 0, tax_amount: 15 },
];
console.log(JSON.stringify({
  totals: mod.quoteTotals(items, -50),
  blank: mod.quoteTotals([], 0),
  amount: mod.lineAmount(items[0]),
  total: mod.lineTotal(items[0]),
}));
JS;

    $output = [];
    $exit = 0;
    exec('node --input-type=module -e '.escapeshellarg($script).' 2>&1', $output, $exit);

    expect($exit)->toBe(0, 'node failed: '.implode("\n", $output));

    $result = json_decode(implode("\n", $output), true);

    expect($result['totals'])->toBe([
        'subTotal' => '450.0000',
        'discountAmount' => '10.0000',
        'taxAmount' => '20.0000',
        'grandTotal' => '410.0000',
    ]);
    expect($result['blank'])->toBe([
        'subTotal' => '0.0000',
        'discountAmount' => '0.0000',
        'taxAmount' => '0.0000',
        'grandTotal' => '0.0000',
    ]);
    expect($result['amount'])->toBe('200.0000');
    expect($result['total'])->toBe('195.0000');
});

it('still answers the quote print endpoint with the mPDF document', function () {
    $admin = getDefaultAdmin();
    $quote = quoteSurfaceQuote($admin);

    $response = test()->actingAs($admin, 'user')->get(route('admin.quotes.print', $quote->id));

    expect($response->getStatusCode())->toBe(200);

    if (method_exists($response, 'streamedContent')) {
        expect(substr($response->streamedContent(), 0, 5))->toBe('%PDF-');
    }
});
