<?php

it('renders the mail chrome right-to-left in Arabic and Persian', function (string $locale) {
    app()->setLocale($locale);

    $html = view('admin::emails.users.create', [
        'user_name' => 'منى',
        'token' => 'test-token',
    ])->render();

    expect($html)
        ->toContain('lang="'.$locale.'"')
        ->toContain('dir="rtl"')
        ->not->toContain('<html xmlns="http://www.w3.org/1999/xhtml">');
})->with(['ar', 'fa']);

it('renders the mail chrome left-to-right in English', function () {
    app()->setLocale('en');

    $html = view('admin::emails.users.create', [
        'user_name' => 'Mona',
        'token' => 'test-token',
    ])->render();

    expect($html)
        ->toContain('lang="en"')
        ->toContain('dir="ltr"');
});

it('renders a stored workflow email body inside the right-to-left chrome', function () {
    app()->setLocale('ar');

    $html = view('admin::emails.common.index', [
        'body' => '<p>مرحبا</p>',
    ])->render();

    expect($html)
        ->toContain('dir="rtl"')
        ->toContain('<p>مرحبا</p>');
});

it('keeps the fallback core mail layout direction-aware', function () {
    $core = file_get_contents(dirname(__DIR__, 3).'/packages/Webkul/Admin/src/Resources/views/emails/layout.blade.php');

    expect($core)->toContain('dir="{{ in_array(app()->getLocale(), [\'fa\', \'ar\']) ? \'rtl\' : \'ltr\' }}"');
});
