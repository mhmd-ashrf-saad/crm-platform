<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\WebForm\Models\WebForm;

/**
 * The anonymous surfaces (login, forget-password, reset-password, the error
 * pages) and the public web form rendered inside layouts that never put the
 * `dark` class on `<html>`, so every `dark:` utility those views already
 * carry stayed dormant and their light and dark visual baselines were
 * byte-identical — discovered from crm-7qu.2 (crm-ei8). The authenticated
 * admin layout server-renders the class from the `dark_mode` cookie the
 * header toggle writes; these layouts now read the same cookie the same way.
 */
uses(DatabaseTransactions::class);

function htmlTagOf(string $body): string
{
    preg_match('/<html(?P<attrs>[^>]*)>/s', $body, $matches);

    return $matches['attrs'] ?? '';
}

it('renders the login page dark when the dark_mode cookie is set', function () {
    $body = (string) test()->withCookie('dark_mode', '1')
        ->get(route('admin.session.create'))
        ->assertOk()
        ->getContent();

    expect(htmlTagOf($body))->toContain('dark');
    expect($body)->toContain('dark:bg-gray-950');
});

it('renders the login page light without the dark_mode cookie', function () {
    $body = (string) test()->get(route('admin.session.create'))
        ->assertOk()
        ->getContent();

    expect(htmlTagOf($body))->not->toContain('dark');
});

it('renders forget-password and reset-password dark with the cookie', function (string $url) {
    $body = (string) test()->withCookie('dark_mode', '1')
        ->get($url)
        ->assertOk()
        ->getContent();

    expect(htmlTagOf($body))->toContain('dark');
})->with([
    'forget-password' => ['/admin/forget-password'],
    'reset-password' => ['/admin/reset-password/c3f1d4e5a6b7c8d9e0f1a2b3c4d5e6f7a8b9c0d1'],
]);

function anonymousDarkModeWebFormUrl(): string
{
    $webForm = WebForm::create([
        'form_id' => bin2hex(random_bytes(8)),
        'title' => 'Contact us',
        'description' => 'Tell us about your project.',
        'submit_button_label' => 'Send',
        'submit_success_action' => 'message',
        'submit_success_content' => 'Thanks.',
        'create_lead' => 1,
    ]);

    return route('admin.settings.web_forms.preview', $webForm->form_id);
}

it('renders the public web form dark when the dark_mode cookie is set', function () {
    $body = (string) test()->withCookie('dark_mode', '1')
        ->get(anonymousDarkModeWebFormUrl())
        ->assertOk()
        ->getContent();

    expect(htmlTagOf($body))->toContain('dark');
});

it('renders the public web form light without the dark_mode cookie', function () {
    $body = (string) test()->get(anonymousDarkModeWebFormUrl())
        ->assertOk()
        ->getContent();

    expect(htmlTagOf($body))->not->toContain('dark');
});
