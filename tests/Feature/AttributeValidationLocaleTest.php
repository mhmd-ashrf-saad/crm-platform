<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Webkul\Admin\Http\Requests\AttributeForm;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;

uses(DatabaseTransactions::class);

it('names a required English-seeded attribute in Arabic in the validation message', function () {
    // The seeded baseline already holds this attribute, stored in the seed locale;
    // rewrite it as an English-seeded row inside this test's transaction.
    Attribute::firstOrNew([
        'code' => 'subject',
        'entity_type' => 'quotes',
    ])->forceFill([
        'name' => 'Subject',
        'type' => 'text',
        'is_required' => 1,
        'is_unique' => 0,
        'quick_add' => 0,
        'is_user_defined' => 0,
    ])->save();

    app()->instance('request', Request::create('/', 'POST', [
        'entity_type' => 'quotes',
        'subject' => '',
    ]));

    // Resolving a FormRequest from the container validates it on the spot, which is the
    // very failure under test; build it directly and drive rules()/attributes() by hand.
    $form = new AttributeForm(app(AttributeRepository::class), app(AttributeValueRepository::class));

    app()->setLocale('ar');

    $validator = Validator::make([], $form->rules(), [], $form->attributes());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('subject'))
        ->toContain('الموضوع')
        ->not->toContain('Subject');

    app()->setLocale('en');

    $validator = Validator::make([], $form->rules(), [], $form->attributes());

    expect($validator->errors()->first('subject'))->toContain('Subject');
});
