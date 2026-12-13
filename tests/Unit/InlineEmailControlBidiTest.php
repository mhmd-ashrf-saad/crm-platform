<?php

function inlineEmailControlSource(): string
{
    return file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/form/control-group/controls/inline/email.blade.php');
}

it('isolates each email address in a bdi and keeps its label in paragraph direction', function () {
    $source = inlineEmailControlSource();

    expect($source)
        ->toContain('v-for="(item, index) in (inputValue || [])"')
        ->toContain('<bdi dir="ltr">@{{ displayValue(item) }}</bdi>')
        ->toContain('class="text-gray-500 dark:text-gray-300"');
});

it('no longer joins value and label into one text node', function () {
    $source = inlineEmailControlSource();

    expect($source)->not->toContain('${item.value}(${item.label})');
});

it('truncates the address itself past twenty characters, not the joined label', function () {
    $source = inlineEmailControlSource();

    expect($source)
        ->toContain('hasTruncatedEmail')
        ->toContain('displayValue(item)')
        ->toContain('.length > 20')
        ->toContain(".substring(0, 20) + '...'");
});

it('keeps the valueLabel branch in its own ltr span and in the tooltip when it overflows', function () {
    $source = inlineEmailControlSource();

    expect($source)
        ->toContain('v-if="valueLabel"')
        ->toContain('@{{ valueLabel }}')
        ->toContain('valueLabel.length > 20');
});

it('keeps the editing modal and its component registration', function () {
    $source = inlineEmailControlSource();

    expect($source)
        ->toContain("app.component('v-inline-email-edit'")
        ->toContain('emailModal')
        ->toContain('v-model="email.value"')
        ->toContain('::value="email.label"');
});
