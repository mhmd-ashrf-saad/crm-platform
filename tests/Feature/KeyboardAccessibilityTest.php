<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Product\Models\Product;

uses(DatabaseTransactions::class);

function keyboardAccessibilityTemplate(string $html, string $templateId): string
{
    expect(preg_match('/<script\b[^>]*id="'.preg_quote($templateId, '/').'"[^>]*>(.*?)<\/script>/s', $html, $matches))->toBe(1);

    return $matches[1];
}

function keyboardAccessibilityXPath(string $markup): DOMXPath
{
    $document = new DOMDocument;

    libxml_use_internal_errors(true);
    $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$markup.'</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    return new DOMXPath($document);
}

function keyboardAccessibilitySortState(string $template): Closure
{
    expect(preg_match('/sortState\(column\)\s*\{(.*?)\n\s*\},/s', $template, $matches))->toBe(1);

    $php = str_replace(
        ['this.applied.sort.column', 'this.applied.sort.order', 'column.index'],
        ["\$applied['sort']['column']", "\$applied['sort']['order']", "\$column['index']"],
        $matches[1],
    );

    expect($php)->not->toContain('this.')->not->toContain('column.');

    $evaluator = eval('return function ($column, $applied) { '.$php.' };');

    expect($evaluator)->toBeInstanceOf(Closure::class);

    return $evaluator;
}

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
            ->toContain('input.peer:focus-visible+label')
            ->not->toContain('left:-9999px');
    }
});

it('renders the shared datagrid with grid, columnheader and aria-sort semantics', function () {
    $response = $this->actingAs(getDefaultAdmin(), 'user')->get('/admin/settings/tags');

    $response->assertOk();

    $template = keyboardAccessibilityTemplate($response->getContent(), 'v-datagrid-table-template');
    $xpath = keyboardAccessibilityXPath($template);

    $grids = $xpath->query('//*[@role="grid"]');
    expect($grids->length)->toBe(1);
    expect($grids->item(0)->getAttribute('aria-label'))->toBe(trans('admin::app.components.datagrid.table.label'));
    expect($grids->item(0)->getAttribute(':aria-rowcount'))->not->toBe('');

    expect($xpath->query('//*[@role="grid"]//*[@role="row"]')->length)->toBeGreaterThan(0);
    expect($xpath->query('//*[@role="grid"]//*[@role="gridcell"]')->length)->toBeGreaterThan(0);
    expect($xpath->query('//*[@role="gridcell"]//*[@role="gridcell"]')->length)->toBe(0);

    $sortableHeaders = $xpath->query('//*[@role="columnheader" and @*[name()=":aria-sort" and .="sortState(column)"]]');
    expect($sortableHeaders->length)->toBeGreaterThan(0);

    $sortButtons = $xpath->query('//*[@role="columnheader" and @*[name()=":aria-sort" and .="sortState(column)"]]//button[@type="button"]');
    expect($sortButtons->length)->toBeGreaterThan(0);

    foreach ($sortButtons as $button) {
        expect($button->getAttribute('@click'))->toBe('sort(column)');
    }

    expect($template)
        ->toContain(trans('admin::app.common.sorted-ascending'))
        ->toContain(trans('admin::app.common.sorted-descending'))
        ->not->toContain(':tabindex="column.sortable ? 0 : -1"');

    $actions = $xpath->query('//*[@role="button" and @tabindex="0" and @*[name()=":aria-label" and .="action.title"]]');
    expect($actions->length)->toBeGreaterThan(0);

    foreach ($actions as $action) {
        expect($action->getAttribute('@keydown.enter.prevent'))->toBe('performAction(action)');
        expect($action->getAttribute('@keydown.space.prevent'))->toBe('performAction(action)');
    }

    expect($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);
    expect($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " peer sr-only ")]')->length)->toBeGreaterThan(0);

    $sortState = keyboardAccessibilitySortState($response->getContent());

    expect($sortState(['index' => 'id'], ['sort' => ['column' => 'name', 'order' => 'asc']]))->toBe('none')
        ->and($sortState(['index' => 'name'], ['sort' => ['column' => 'name', 'order' => null]]))->toBe('none')
        ->and($sortState(['index' => 'name'], ['sort' => ['column' => 'name', 'order' => 'asc']]))->toBe('ascending')
        ->and($sortState(['index' => 'name'], ['sort' => ['column' => 'name', 'order' => 'desc']]))->toBe('descending');
});

it('renders grid rows and keyboard-operable card actions on every legacy datagrid page', function () {
    $pages = [
        '/admin/settings/groups' => 'group-settings-template',
        '/admin/settings/marketing/campaigns' => 'v-campaigns-template',
        '/admin/settings/marketing/events' => 'v-marketing-events-template',
        '/admin/settings/sources' => 'sources-settings-template',
        '/admin/settings/tags' => 'tag-settings-template',
        '/admin/settings/types' => 'types-settings-template',
        '/admin/settings/users' => 'users-settings-template',
    ];

    foreach ($pages as $url => $templateId) {
        $response = $this->actingAs(getDefaultAdmin(), 'user')->get($url);

        $response->assertOk();

        $xpath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($response->getContent(), $templateId));

        expect($xpath->query('//*[@role="row"]')->length)->toBeGreaterThanOrEqual(2);
        expect($xpath->query('//*[@role="gridcell"]')->length)->toBeGreaterThan(0);
        expect($xpath->query('//*[@role="gridcell"]//*[@role="gridcell"]')->length)->toBe(0);

        $actions = $xpath->query('//a[@*[starts-with(name(), "@click")]]');
        expect($actions->length)->toBe(4);

        foreach ($actions as $action) {
            $activation = $action->getAttribute('@click') ?: $action->getAttribute('@click.prevent');

            expect($action->getAttribute('role'))->toBe('button');
            expect($action->getAttribute('tabindex'))->toBe('0');
            expect($action->getAttribute('aria-label'))->not->toBe('');
            expect($activation)->not->toBe('');
            expect($action->getAttribute('@keydown.enter.prevent'))->toBe($activation);
            expect($action->getAttribute('@keydown.space.prevent'))->toBe($activation);
        }
    }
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

it('renders the shared dropdown toggle and panel wiring in live templates', function () {
    $product = Product::create([
        'sku' => 'KBD-'.uniqid(),
        'name' => 'Keyboard dropdown product',
        'price' => 10,
        'quantity' => 1,
    ]);

    $html = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.products.view', $product->id))
        ->assertOk()
        ->getContent();

    $xpath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-dropdown-template'));

    $root = $xpath->query('//*[@data-dropdown-root]')->item(0);

    expect($root)->not->toBeNull()
        ->and($root->getAttribute('@keydown'))->toBe('onKeydown');

    $toggle = $xpath->query('//*[@data-dropdown-root]/*[@ref="toggleBlock"]')->item(0);

    expect($toggle)->not->toBeNull()
        ->and($toggle->getAttribute('@keydown'))->toBe('onToggleKeydown')
        ->and($toggle->getAttribute(':role'))->toBe("hasToggleControl ? undefined : 'button'")
        ->and($toggle->getAttribute(':tabindex'))->toBe('hasToggleControl ? undefined : 0')
        ->and($toggle->getAttribute(':aria-haspopup'))->toBe('hasToggleControl ? undefined : popupRole()')
        ->and($toggle->getAttribute(':aria-expanded'))->toBe("hasToggleControl ? undefined : (isActive ? 'true' : 'false')")
        ->and($toggle->getAttribute(':aria-controls'))->toBe('hasToggleControl ? undefined : menuId');

    foreach (['content', 'menu'] as $slotName) {
        $slots = $xpath->query('//*[@data-dropdown-root]//slot[@name="'.$slotName.'" and @*[name()=":panel-id" and .="menuId"] and @*[name()=":toggle-label-id" and .="toggleLabelId"]]');

        expect($slots->length)->toBe(1);
    }

    $tags = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-tags-template'));

    $dialog = $tags->query('//*[@role="dialog"]')->item(0);

    expect($dialog)->not->toBeNull()
        ->and($dialog->getAttribute(':id'))->toBe('panelId')
        ->and($dialog->getAttribute(':aria-labelledby'))->toBe('toggleLabelId')
        ->and($dialog->getAttribute('v-show'))->toBe('isActive');

    $menu = $tags->query('//*[@role="menu"]')->item(0);

    expect($menu)->not->toBeNull()
        ->and($menu->getAttribute(':id'))->toBe('panelId')
        ->and($menu->getAttribute(':aria-labelledby'))->toBe('toggleLabelId');
});

it('renders tags listbox options and menu items with keyboard activation wiring', function () {
    $product = Product::create([
        'sku' => 'KBD-'.uniqid(),
        'name' => 'Keyboard tags product',
        'price' => 10,
        'quantity' => 1,
    ]);

    $html = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.products.view', $product->id))
        ->assertOk()
        ->getContent();

    $tags = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-tags-template'));

    $search = $tags->query('//input[@ref="searchInput"]')->item(0);

    expect($search)->not->toBeNull()
        ->and($search->getAttribute('v-model.lazy'))->toBe('searchTerm');

    $handlers = [];

    foreach ($tags->query('//ul[@role="listbox"]//li[@role="option" and @tabindex="0"]') as $option) {
        $click = $option->getAttribute('@click');

        expect($click)->not->toBe('');
        expect($option->getAttribute('@keydown.enter.prevent'))->toBe($click);
        expect($option->getAttribute('@keydown.space.prevent'))->toBe($click);

        $handlers[] = $click;
    }

    expect($handlers)->toContain('attachToEntity(tag)', 'create');

    $menuItems = $tags->query('//li[@role="menuitem" and @tabindex="0"]');

    expect($menuItems->length)->toBeGreaterThan(0);

    foreach ($menuItems as $item) {
        expect($item->getAttribute('@keydown.enter.prevent'))->toBe('$event.currentTarget.click()')
            ->and($item->getAttribute('@keydown.space.prevent'))->toBe('$event.currentTarget.click()');
    }
});

it('renders live parent view menu items routing Enter and Space through click', function () {
    $this->actingAs(getDefaultAdmin(), 'user');

    $expectMenuItems = function (string $url, string $templateId) {
        $html = $this->get($url)->assertOk()->getContent();
        $xpath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, $templateId));

        $items = $xpath->query('//*[@role="menuitem"]');

        expect($items->length)->toBeGreaterThan(0);

        foreach ($items as $item) {
            expect($item->getAttribute('@click'))->not->toBe('');
            expect($item->getAttribute('@keydown.enter.prevent'))->toBe('$event.currentTarget.click()')
                ->and($item->getAttribute('@keydown.space.prevent'))->toBe('$event.currentTarget.click()');
        }
    };

    $expectMenuItems('/admin/settings/webhooks/create', 'v-webhooks-template');
    $expectMenuItems('/admin/settings/web-forms/create', 'v-webform-template');
    $expectMenuItems('/admin/settings/users', 'v-datagrid-searchable-dropdown-template');
    $expectMenuItems('/admin/settings/users', 'v-datagrid-mass-action-template');
});

it('routes datagrid per-page and sort menu items through the shared menuitem defaults', function () {
    $html = $this->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/settings/users')
        ->assertOk()
        ->getContent();

    foreach (['v-datagrid-pagination-template', 'v-datagrid-table-template'] as $templateId) {
        $xpath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, $templateId));

        $items = $xpath->query('//*[@role="menuitem"]');

        expect($items->length)->toBeGreaterThan(0);

        foreach ($items as $item) {
            expect($item->getAttribute('@click'))->not->toBe('');
            expect($item->getAttribute('@keydown.enter.prevent'))->toBe('$event.currentTarget.click()')
                ->and($item->getAttribute('@keydown.space.prevent'))->toBe('$event.currentTarget.click()');
        }
    }
});
