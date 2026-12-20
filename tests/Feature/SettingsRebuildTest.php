<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('renders the settings hub from the Twenty settings kit', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.settings.index'));

    $response->assertOk();

    expect($response->getContent())
        ->toContain('t-settings-page')
        ->toContain('t-page-header')
        ->toContain('t-settings-card-link')
        ->toContain('t-settings-card-link__icon');
});

it('renders the configuration hub with the search island and no inline vue component', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.configuration.index'));

    $response->assertOk();

    expect($response->getContent())
        ->toContain('t-settings-page')
        ->toContain('data-sijilna-island="configuration-search"')
        ->not->toContain('app.component(\'v-configuration-search\'');
});

it('renders the rebuilt products, warehouses, email templates and web forms list shells', function (string $route) {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route($route));

    $response->assertOk();

    $html = $response->getContent();

    expect($html)
        ->toContain('t-page-header')
        ->toContain('t-page-header__title')
        ->toContain('data-sijilna-island="record-table"');
})->with([
    'admin.products.index',
    'admin.settings.warehouses.index',
    'admin.settings.email_templates.index',
    'admin.settings.web_forms.index',
]);

it('renders the settings CRUD list headers through the kit', function (string $route) {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route($route));

    $response->assertOk();

    expect($response->getContent())
        ->toContain('t-page-header')
        ->toContain('t-btn t-btn--primary')
        ->toContain('data-sijilna-island="record-table"');
})->with([
    'admin.settings.pipelines.index',
    'admin.settings.attributes.index',
    'admin.settings.roles.index',
    'admin.settings.webhooks.index',
    'admin.settings.workflows.index',
]);

it('renders the legacy-modal settings list screens with the kit page header', function (string $route) {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route($route));

    $response->assertOk();

    expect($response->getContent())
        ->toContain('t-page-header')
        ->toContain('t-btn t-btn--primary');
})->with([
    'admin.settings.tags.index',
    'admin.settings.sources.index',
    'admin.settings.types.index',
    'admin.settings.users.index',
]);

it('renders the integration settings cards on the kit', function (string $route) {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route($route));

    $response->assertOk();

    expect($response->getContent())->toContain('t-settings-page');
})->with([
    'admin.settings.whatsapp.index',
    'admin.settings.google_contacts.index',
]);

it('offers the table row height preference on the account page and applies it on every admin page', function () {
    $admin = getDefaultAdmin();

    $account = $this->actingAs($admin, 'user')->get(route('admin.user.account.edit'));
    $account->assertOk();
    expect($account->getContent())->toContain('name="ui_row_height"');

    $admin->update(['ui_row_height' => 44]);

    $dashboard = $this->actingAs($admin->fresh(), 'user')->get(route('admin.dashboard.index'));
    $dashboard->assertOk();

    expect($dashboard->getContent())->toContain('--sijilna-ui-row-height: 44px;');
});
