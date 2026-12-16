<?php

use Tests\TestCase;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Repositories\AttributeValueRepository;

uses(TestCase::class);

function attributeNamed(string $storedName, string $code = 'subject', string $entityType = 'quotes', int $userDefined = 0): Attribute
{
    $attribute = new Attribute;

    $attribute->setRawAttributes([
        'name' => $storedName,
        'code' => $code,
        'entity_type' => $entityType,
        'is_user_defined' => $userDefined,
    ]);

    return $attribute;
}

it('reads an English-seeded system attribute in Arabic', function () {
    $attribute = attributeNamed('Subject');

    app()->setLocale('ar');

    expect($attribute->name)->toBe('الموضوع');

    app()->setLocale('en');

    expect($attribute->name)->toBe('Subject');
});

it('reads an Arabic-seeded system attribute in English', function () {
    $attribute = attributeNamed('الموضوع');

    app()->setLocale('en');

    expect($attribute->name)->toBe('Subject');

    app()->setLocale('ar');

    expect($attribute->name)->toBe('الموضوع');
});

it('resolves underscored codes through their seeded key', function () {
    $attribute = attributeNamed('Expected Close Date', 'expected_close_date', 'leads');

    app()->setLocale('ar');

    expect($attribute->name)->toBe('تاريخ الإغلاق المتوقع');

    app()->setLocale('en');

    expect($attribute->name)->toBe('Expected Close Date');
});

it('keeps a deliberate rename of a system attribute in every locale', function () {
    $attribute = attributeNamed('Offer regarding renewal');

    app()->setLocale('ar');

    expect($attribute->name)->toBe('Offer regarding renewal');

    app()->setLocale('en');

    expect($attribute->name)->toBe('Offer regarding renewal');
});

it('never translates a user-defined attribute name', function () {
    $attribute = attributeNamed('Subject', userDefined: 1);

    app()->setLocale('ar');

    expect($attribute->name)->toBe('Subject');
});

it('renders activity-log date labels in the active locale, with en unchanged', function () {
    $repository = app(AttributeValueRepository::class);

    $date = attributeNamed('Expired At', 'expired_at', 'quotes');
    $date->setRawAttributes([
        'name' => 'Expired At', 'code' => 'expired_at',
        'entity_type' => 'quotes', 'is_user_defined' => 0, 'type' => 'date',
    ]);

    $datetime = attributeNamed('Expected Close Date', 'expected_close_date', 'leads');
    $datetime->setRawAttributes([
        'name' => 'Expected Close Date', 'code' => 'expected_close_date',
        'entity_type' => 'leads', 'is_user_defined' => 0, 'type' => 'datetime',
    ]);

    app()->setLocale('ar');

    expect($repository->getAttributeLabel('2026-11-25', $date))
        ->toBe('25 نوفمبر 2026')
        ->not->toContain('Nov')
        ->not->toContain('Wed')
        ->and($repository->getAttributeLabel('2026-11-25 09:30:00', $datetime))
        ->toBe('25 نوفمبر 2026 09:30 ص');

    app()->setLocale('en');

    expect($repository->getAttributeLabel('2026-11-25', $date))->toBe('25 Nov 2026')
        ->and($repository->getAttributeLabel('2026-11-25 09:30:00', $datetime))
        ->toBe('25 Nov 2026 09:30 AM');
});
