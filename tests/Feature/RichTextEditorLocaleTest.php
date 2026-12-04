<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Core\Models\CoreConfig;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

function richTextEditorUser(): User
{
    $role = Role::create([
        'name' => 'Rich Text Editor Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the rich-text editor locale tests.',
        'permission_type' => 'custom',
        'permissions' => [
            'settings.automation.email_templates',
            'settings.automation.email_templates.create',
        ],
    ]);

    return User::create([
        'name' => 'Rich Text Editor Probe',
        'email' => 'rich-text-editor-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

function richTextEditorLocale(string $locale): void
{
    CoreConfig::query()->updateOrCreate(
        ['code' => 'general.general.locale_settings.locale'],
        ['value' => $locale]
    );
}

function richTextEditorMarkup(string $locale): string
{
    richTextEditorLocale($locale);

    $response = test()
        ->actingAs(richTextEditorUser(), 'user')
        ->get(route('admin.settings.email_templates.create'));

    $response->assertOk();

    return $response->getContent();
}

it('drives the editor right to left in an Arabic session', function () {
    $markup = richTextEditorMarkup('ar');

    expect($markup)->toContain("directionality: 'rtl'")
        ->and($markup)->not->toContain("directionality: 'ltr'");
});

it('points the Arabic editor at the vendored language pack', function () {
    $markup = richTextEditorMarkup('ar');

    expect($markup)->toContain("language: 'ar'")
        ->and($markup)->toContain('/tinymce/langs/ar.js');
});

it('keeps the editor left to right in an English session', function () {
    $markup = richTextEditorMarkup('en');

    expect($markup)->toContain("directionality: 'ltr'")
        ->and($markup)->not->toContain("directionality: 'rtl'")
        ->and($markup)->not->toContain('language_url');
});

it('ships the Arabic pack as a first-party file, not a CDN fetch', function () {
    $pack = public_path('tinymce/langs/ar.js');

    expect(file_exists($pack))->toBeTrue()
        ->and(file_get_contents($pack))->toContain('tinymce.addI18n("ar"');
});
