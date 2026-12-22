<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Contact\Models\Person;
use Webkul\Product\Models\Product;

uses(DatabaseTransactions::class);

it('keeps the quote created flash when the quote form product search runs before the redirect', function () {
    $admin = getDefaultAdmin();

    $person = Person::create([
        'name' => 'Flash Race Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'user_id' => $admin->id,
    ]);

    $product = Product::create([
        'sku' => 'FR-'.uniqid(),
        'name' => 'Flash Race Product',
        'price' => 100,
        'quantity' => 3,
    ]);

    $post = test()->actingAs($admin, 'user')->post(route('admin.quotes.store'), [
        'subject' => 'Flash race quote '.uniqid(),
        'user_id' => $admin->id,
        'person_id' => $person->id,
        'sub_total' => 100,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'grand_total' => 100,
        'expired_at' => now()->addMonth()->format('Y-m-d'),
        'billing_address' => ['address' => '1 St', 'country' => 'IN', 'state' => 'UP', 'city' => 'C', 'postcode' => '1'],
        'items' => [[
            'product_id' => $product->id,
            'name' => $product->name,
            'quantity' => 1,
            'price' => 100,
            'total' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_total' => 100,
        ]],
    ]);

    $post->assertRedirect(route('admin.quotes.index'));
    $post->assertSessionHas('success', trans('admin::app.quotes.index.create-success'));

    $cookie = $post->getCookie(config('session.cookie'));

    expect($cookie)->not->toBeNull();

    $sessionId = $cookie->getValue();

    test()->actingAs($admin, 'user')
        ->withCookie(config('session.cookie'), $sessionId)
        ->get(route('admin.products.search', ['query' => 'Flash Race Product']), [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->assertOk();

    $index = test()->actingAs($admin, 'user')
        ->withCookie(config('session.cookie'), $sessionId)
        ->get(route('admin.quotes.index'));

    $index->assertOk();
    expect($index->getContent())->toContain(trans('admin::app.quotes.index.create-success'));
});
