<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Contact\Models\Person;
use Webkul\Product\Models\Product;
use Webkul\Quote\Models\Quote;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

/**
 * Below `xl` the lead/quote line-item editors stack into labelled cards instead of
 * scrolling sideways. The hooks the stylesheet keys on are the `line-items-table`
 * class on the shared table, a `data-label` on every field cell, and the
 * `line-items-action` class on the cell carrying the remove control. The quote
 * forms now deliver those hooks through the quote-builder island config, so the
 * quote assertions read the island host, its stacked classes and its labels.
 */
function lineItemsStackedActor(): User
{
    $role = Role::create([
        'name' => 'line-items-'.uniqid(),
        'description' => 'test',
        'permission_type' => 'all',
    ]);

    return User::create([
        'name' => 'Line Items Actor',
        'email' => uniqid().'@example.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => $role->id,
    ]);
}

it('marks the lead create form line items for the stacked layout', function () {
    $response = $this->actingAs(lineItemsStackedActor(), 'user')
        ->get(route('admin.leads.create'));

    $response->assertOk();

    $response->assertSee('line-items-table', false)
        ->assertSee('line-items-action', false)
        ->assertSee('data-label="'.trans('admin::app.leads.common.products.product-name').'"', false)
        ->assertSee('data-label="'.trans('admin::app.leads.common.products.quantity').'"', false)
        ->assertSee('data-label="'.trans('admin::app.leads.common.products.price').'"', false)
        ->assertSee('data-label="'.trans('admin::app.leads.common.products.amount').'"', false);
});

it('marks the quote create form line items for the stacked layout', function () {
    $response = $this->actingAs(lineItemsStackedActor(), 'user')
        ->get(route('admin.quotes.create'));

    $response->assertOk();

    $response->assertSee('data-sijilna-island="quote-builder"', false)
        ->assertSee('line-items-table', false)
        ->assertSee('line-items-action', false)
        ->assertSee(trans('admin::app.quotes.create.product-name'), false)
        ->assertSee(trans('admin::app.quotes.create.quantity'), false)
        ->assertSee(trans('admin::app.quotes.create.price'), false)
        ->assertSee(trans('admin::app.quotes.create.amount'), false)
        ->assertSee(trans('admin::app.quotes.create.discount'), false)
        ->assertSee(trans('admin::app.quotes.create.tax'), false)
        ->assertSee(trans('admin::app.quotes.create.total'), false);
});

it('marks the quote edit form line items and keeps submitted totals reconciled', function () {
    $user = lineItemsStackedActor();

    $person = Person::create([
        'name' => 'Line Items Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.com', 'label' => 'work']],
        'user_id' => $user->id,
    ]);

    $product = Product::create([
        'sku' => 'sku-'.uniqid(),
        'name' => 'Line Items Product',
        'price' => 10,
        'quantity' => 5,
    ]);

    $this->actingAs($user, 'user')->post(route('admin.quotes.store'), [
        'subject' => 'Stacked layout quote '.uniqid(),
        'user_id' => $user->id,
        'person_id' => $person->id,
        'sub_total' => 20,
        'discount_amount' => 1,
        'tax_amount' => 2,
        'grand_total' => 21,
        'expired_at' => now()->addMonth()->format('Y-m-d'),
        'billing_address' => ['address' => '1 St', 'country' => 'IN', 'state' => 'UP', 'city' => 'C', 'postcode' => '1'],
        'items' => [[
            'product_id' => $product->id,
            'name' => 'Line Items Product',
            'quantity' => 2,
            'price' => 10,
            'total' => 20,
            'discount_amount' => 1,
            'tax_amount' => 2,
            'final_total' => 21,
        ]],
    ]);

    $quote = Quote::latest('id')->first();

    $item = $quote->items->first();

    expect($quote->items)->toHaveCount(1)
        ->and((float) $quote->sub_total)->toBe(20.0)
        ->and((float) $quote->grand_total)->toBe(21.0)
        ->and((float) $item->total)->toBe(20.0)
        // The line's final total is its amount plus tax minus discount; it reconciles with the grand total.
        ->and((float) $item->total + (float) $item->tax_amount - (float) $item->discount_amount)->toBe((float) $quote->grand_total);

    $response = $this->actingAs($user, 'user')->get(route('admin.quotes.edit', $quote->id));

    $response->assertOk();

    $response->assertSee('data-sijilna-island="quote-builder"', false)
        ->assertSee('line-items-table', false)
        ->assertSee('line-items-action', false)
        ->assertSee(trans('admin::app.quotes.create.product-name'), false)
        ->assertSee(trans('admin::app.quotes.create.total'), false);
});
