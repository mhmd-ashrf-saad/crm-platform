<?php

function inlinePhoneControlSource(): string
{
    return file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/form/control-group/controls/inline/phone.blade.php');
}

it('isolates each phone number in a bdi and keeps its label in paragraph direction', function () {
    $source = inlinePhoneControlSource();

    expect($source)
        ->toContain('v-for="(item, index) in (inputValue || [])"')
        ->toContain('<bdi dir="ltr">@{{ displayValue(item) }}</bdi>')
        ->toContain('class="text-gray-500 dark:text-gray-300"');
});

it('no longer joins value and label into one text node', function () {
    $source = inlinePhoneControlSource();

    expect($source)->not->toContain('${item.value}(${item.label})');
});

it('truncates the number itself past twenty characters, not the joined label', function () {
    $source = inlinePhoneControlSource();

    expect($source)
        ->toContain('hasTruncatedNumber')
        ->toContain('displayValue(item)')
        ->toContain('.length > 20')
        ->toContain(".substring(0, 20) + '...'");
});

it('keeps the editing modal and its component registration', function () {
    $source = inlinePhoneControlSource();

    expect($source)
        ->toContain("app.component('v-inline-phone-edit'")
        ->toContain('phoneNumberModal')
        ->toContain('contactNumber.value')
        ->toContain('contactNumber.label');
});
