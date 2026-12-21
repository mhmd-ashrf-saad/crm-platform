<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

/**
 * Keyboard accessibility pass on the admin UI (crm-uk0).
 *
 * The rendered-page case pins what the browser executes: the skip link must
 * precede the main region it targets, in the Brand layout override that
 * actually renders, and the modal/drawer templates shipped on the page must
 * carry the trap wiring. The remaining cases pin the blade contracts of the
 * click-only controls the pass made keyboard-operable, following the
 * InlineEmail/InlinePhone control tests.
 */
it('renders a skip link to the main region before the sidebar content', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get('/admin/contacts/persons');

    $response->assertOk();

    $html = $response->getContent();

    expect($html)
        ->toContain('href="#main-content" class="skip-to-content"')
        ->toContain('<main id="main-content" tabindex="-1"')
        ->toContain(':focus-visible{')
        ->toContain('.skip-to-content{position:absolute;top:0;inset-inline-start:0;')
        ->toContain('transform:translateY(-150%)')
        ->toContain('.skip-to-content:focus{transform:none;')
        ->not->toContain('left:-9999px');

    expect(strpos($html, 'skip-to-content'))->toBeLessThan(strpos($html, 'id="main-content"'));

    $body = substr($html, strpos($html, '<body'));
    expect(preg_match('/<a\b[^>]*class="skip-to-content"/', $body, $matches, PREG_OFFSET_CAPTURE))->toBe(1);
    expect(substr($body, 0, $matches[0][1]))->not->toMatch('/<(?:a|button|input|select|textarea|summary)\b/i');
});

it('ships focus-trap wiring in the modal and drawer templates', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get('/admin/contacts/persons');

    $html = $response->getContent();

    expect($html)
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('@keydown="onKeydown"')
        ->toContain("event.key === 'Escape'")
        ->toContain('event.key !== \'Tab\'')
        ->toContain('returnFocusTo');
});

it('keeps the skip link and main region in both layout copies', function () {
    foreach ([
        dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/layouts/index.blade.php',
        dirname(__DIR__, 2).'/packages/Sijilna/Brand/resources/views/admin/components/layouts/index.blade.php',
    ] as $layout) {
        $source = file_get_contents($layout);

        expect($source)
            ->toContain('href="#main-content" class="skip-to-content"')
            ->toContain('<main id="main-content" tabindex="-1"')
            ->toContain('</main>')
            ->toContain('.skip-to-content{position:absolute;top:0;inset-inline-start:0;')
            ->toContain('transform:translateY(-150%)')
            ->toContain('.skip-to-content:focus{transform:none;')
            ->not->toContain('left:-9999px');
    }
});

it('makes sortable datagrid headers and row actions keyboard-operable', function () {
    $source = file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/datagrid/table.blade.php');

    expect($source)
        ->toContain(':tabindex="column.sortable ? 0 : -1"')
        ->and($source)->toContain('@keydown.enter.prevent="column.sortable && sort(column)"')
        ->and($source)->toContain('@keydown.space.prevent="column.sortable && sort(column)"')
        ->and($source)->toContain('admin::app.common.sorted-ascending')
        ->and($source)->toContain('admin::app.common.sorted-descending')
        ->and($source)->toContain(':aria-label="action.title"')
        ->and($source)->toContain('@keydown.enter.prevent="performAction(action)"')
        ->and($source)->toContain('@keydown.space.prevent="performAction(action)"')
        ->and($source)->not->toContain('class="peer hidden"')
        ->and($source)->toContain('class="peer sr-only"');
});

it('makes pagination controls and column settings keyboard-operable', function () {
    $pagination = file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/datagrid/toolbar/pagination.blade.php');
    $columns = file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/datagrid/column-settings.blade.php');

    expect($pagination)
        ->toContain('@keydown.enter.prevent="changePage(\'previous\')"')
        ->toContain('@keydown.space.prevent="changePage(\'next\')"')
        ->toContain('admin::app.common.previous-page')
        ->toContain('admin::app.common.next-page')
        ->and($columns)->toContain('class="peer sr-only"')
        ->and($columns)->toContain('tabindex="0"')
        ->and($columns)->toContain('role="button"');
});

it('makes the inline edit and delete icons keyboard-operable', function () {
    foreach (['email', 'phone'] as $control) {
        $source = file_get_contents(dirname(__DIR__, 2)."/packages/Webkul/Admin/src/Resources/views/components/form/control-group/controls/inline/{$control}.blade.php");

        expect($source)
            ->toContain('tabindex="0"')
            ->toContain('role="button"')
            ->toContain('@keydown.enter.prevent="toggle"')
            ->toContain('@keydown.space.prevent="toggle"')
            ->toContain('@keydown.enter.prevent="remove(');
    }
});

it('resolves the rebuilt shell control labels from the admin translations', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.dashboard.index'));

    $response->assertOk();

    $html = $response->getContent();

    foreach (['navigation', 'theme-dark', 'profile-menu'] as $key) {
        expect(trans('admin::app.components.layouts.ui.'.$key))
            ->not->toStartWith('admin::app.')
            ->and($html)->toContain(trans('admin::app.components.layouts.ui.'.$key));
    }

    expect($html)->not->toContain('admin::app.layouts.ui.')
        ->not->toContain('admin::app.components.layouts.ui.');
});
