<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Product\Models\Product;
use Webkul\WebForm\Models\WebForm;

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
        expect($xpath->query('//p[@role="gridcell"]')->length)->toBe(0);
        expect($xpath->query('//*[@role="gridcell"]//p')->length)->toBeGreaterThan(0);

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

        expect($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);

        $rowInputs = $xpath->query('//input[@type="checkbox" and contains(concat(" ", normalize-space(@class), " "), " peer sr-only ") and @aria-label="'.trans('admin::app.components.datagrid.table.select-record').'"]');

        expect($rowInputs->length)->toBeGreaterThan(0);
    }
});

it('renders filter and mass-action toolbar controls as keyboard-operable buttons', function () {
    $html = $this->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/settings/users')
        ->assertOk()
        ->getContent();

    $filter = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-datagrid-filter-template'));

    $trigger = $filter->query('//button[@type="button" and @data-testid="datagrid.filters.toggle"]');
    expect($trigger->length)->toBe(1);

    expect($filter->query('//button[@type="button" and @*[name()="@click" and .="removeAllAppliedFilters()"]]')->length)->toBe(1);
    expect($filter->query('//button[@type="button" and @aria-label="'.trans('admin::app.components.datagrid.toolbar.filter.back-btn').'" and @*[name()="@click" and .="backToFilters"]]')->length)->toBe(1);
    expect($filter->query('//button[@type="button" and @*[name()="@click" and .="applySavedFilter(filter)"]]')->length)->toBe(1);
    expect($filter->query('//button[@type="button" and @aria-label="'.trans('admin::app.components.datagrid.toolbar.filter.delete-filter').'" and @*[name()="@click.stop" and .="deleteSavedFilter(filter)"]]')->length)->toBe(1);
    expect($filter->query('//button[@type="button" and @*[name()="@click" and .="removeAppliedColumnAllValues(column.index)"]]')->length)->toBe(8);
    expect($filter->query('//button[@type="button" and @aria-label="'.trans('admin::app.components.datagrid.filters.remove-filter').'"]')->length)->toBe(12);
    expect($filter->query('//button[@type="button" and @v-text="option.label"]')->length)->toBe(2);

    $clickOnly = $filter->query('//*[(self::div or self::span or self::i or self::p) and not(@role="menuitem") and @*[starts-with(name(), "@click") and (contains(., "backToFilters") or contains(., "removeAllAppliedFilters") or contains(., "removeAppliedColumnAllValues") or contains(., "removeAppliedColumnValue") or contains(., "removeSavedFilterColumnValue") or contains(., "applySavedFilter") or contains(., "deleteSavedFilter") or contains(., "addFilter") or contains(., "selectOption"))]]');

    expect($clickOnly->length)->toBe(0);

    $searchable = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-datagrid-searchable-dropdown-template'));
    $options = $searchable->query('//p[@role="menuitem" and @tabindex="0"]');
    expect($options->length)->toBeGreaterThan(0);

    foreach ($options as $option) {
        expect($option->getAttribute('@click'))->not->toBe('')
            ->and($option->getAttribute('@keydown.enter.prevent'))->toBe('$event.currentTarget.click()')
            ->and($option->getAttribute('@keydown.space.prevent'))->toBe('$event.currentTarget.click()');
    }

    $massAction = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-datagrid-mass-action-template'));

    $clear = $massAction->query('//button[@type="button" and @aria-label="'.trans('admin::app.components.datagrid.table.clear-selection').'" and @*[name()="@click" and .="massActions.indices = []"]]');
    expect($clear->length)->toBe(1);
    expect($massAction->query('//*[(self::i or self::span) and @*[starts-with(name(), "@click")]]')->length)->toBe(0);

    $items = $massAction->query('//a[@role="menuitem"]');
    expect($items->length)->toBeGreaterThan(0);

    foreach ($items as $item) {
        expect($item->getAttribute('@keydown.enter.prevent'))->toBe('$event.currentTarget.click()')
            ->and($item->getAttribute('@keydown.space.prevent'))->toBe('$event.currentTarget.click()');
    }
});

it('renders the accordion header as a native button wired to its panel', function () {
    $html = $this->actingAs(getDefaultAdmin(), 'user')
        ->get('/admin/settings/users')
        ->assertOk()
        ->getContent();

    $filter = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-datagrid-filter-template'));

    $toggles = $filter->query('//button[@type="button" and @*[name()="@click" and .="toggle"] and @*[name()=":aria-expanded" and contains(., "isOpen")] and @*[name()=":aria-controls" and .="contentId"]]');

    expect($toggles->length)->toBe(2);
    expect($filter->query('//*[(self::span or self::div) and @*[name()="@click" and .="toggle"]]')->length)->toBe(0);
    expect($filter->query('//*[@*[name()=":id" and .="contentId"] and @v-show="isOpen"]')->length)->toBe(2);

    $accordion = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, 'v-accordion-template'));

    foreach (['header', 'content'] as $slot) {
        expect($accordion->query('//slot[@name="'.$slot.'" and @*[name()=":contentid" and .="contentId"]]')->length)->toBe(1);
    }
});

it('renders remaining hidden peer controls as focusable sr-only inputs with accessible names', function () {
    $tree = file_get_contents(dirname(__DIR__, 2).'/packages/Webkul/Admin/src/Resources/views/components/tree/checkbox.blade.php');

    expect($tree)->toContain('class="peer sr-only"')->not->toContain('peer hidden');

    $radioHtml = (string) $this->blade('<x-admin::tree.radio />@stack(\'scripts\')');
    $radioXPath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($radioHtml, 'v-tree-radio-template'));
    $radioInput = $radioXPath->query('//input[@type="radio"]')->item(0);

    expect($radioInput)->not->toBeNull();
    expect($radioInput->getAttribute('class'))->toContain('peer sr-only')->not->toContain('hidden');
    expect($radioXPath->query('//*[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);
    expect($radioXPath->query('//label[@*[name()=":for" and .="id"]]//input[@type="radio"]')->length)->toBe(1);

    $rolesHtml = $this->actingAs(getDefaultAdmin(), 'user')->get('/admin/settings/roles/create')->assertOk()->getContent();
    $rolesXPath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($rolesHtml, 'v-tree-checkbox-template'));

    expect($rolesXPath->query('//input[@type="checkbox" and contains(concat(" ", normalize-space(@class), " "), " peer sr-only ")]')->length)->toBe(1);
    expect($rolesXPath->query('//*[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);

    $isDone = view('admin::activities.datagrid.is-done', ['row' => (object) ['id' => 1, 'is_done' => false]])->render();
    $isDoneXPath = keyboardAccessibilityXPath($isDone);
    $isDoneInput = $isDoneXPath->query('//input[@type="checkbox"]')->item(0);

    expect($isDoneInput)->not->toBeNull();
    expect($isDoneInput->getAttribute('class'))->toContain('peer sr-only')->not->toContain('hidden');
    expect($isDoneInput->getAttribute('aria-label'))->toBe(trans('admin::app.activities.index.datagrid.is_done'));
    expect($isDoneXPath->query('//input/following-sibling::span[contains(@class, "peer-checked:")]')->length)->toBe(1);

    $pages = [
        '/admin/settings/web-forms/create' => ['v-webform-template', 'admin::app.settings.attributes.create.is-required'],
        '/admin/settings/users' => ['users-settings-template', 'admin::app.components.datagrid.table.select-record'],
    ];

    foreach ($pages as $url => [$templateId, $labelKey]) {
        $html = $this->actingAs(getDefaultAdmin(), 'user')->get($url)->assertOk()->getContent();
        $xpath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($html, $templateId));

        expect($xpath->query('//input[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);
        expect($xpath->query('//input[@type="checkbox" and contains(concat(" ", normalize-space(@class), " "), " peer sr-only ") and @aria-label="'.trans($labelKey).'"]')->length)->toBeGreaterThan(0);
    }

    $webForm = WebForm::create([
        'form_id' => bin2hex(random_bytes(8)),
        'title' => 'Keyboard web form',
        'submit_button_label' => 'Send',
        'submit_success_action' => 'message',
        'submit_success_content' => 'Thanks.',
        'create_lead' => 1,
    ]);

    $webFormEditHtml = $this->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.settings.web_forms.edit', $webForm->id))
        ->assertOk()
        ->getContent();
    $webFormXPath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($webFormEditHtml, 'v-webform-template'));

    expect($webFormXPath->query('//input[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);
    expect($webFormXPath->query('//input[@type="checkbox" and contains(concat(" ", normalize-space(@class), " "), " peer sr-only ") and @aria-label="'.trans('admin::app.settings.attributes.create.is-required').'"]')->length)->toBeGreaterThan(0);

    $cardSettingsHtml = (string) $this->blade("@include('admin::leads.index.kanban.card-settings')@stack('scripts')");
    $cardSettingsXPath = keyboardAccessibilityXPath(keyboardAccessibilityTemplate($cardSettingsHtml, 'v-kanban-card-settings-template'));
    $cardInput = $cardSettingsXPath->query('//input[@type="checkbox"]')->item(0);

    expect($cardInput)->not->toBeNull();
    expect($cardInput->getAttribute('class'))->toContain('peer sr-only')->not->toContain('hidden');
    expect($cardInput->getAttribute(':aria-label'))->toBe('field.label');
    expect($cardSettingsXPath->query('//*[contains(concat(" ", normalize-space(@class), " "), " peer hidden ")]')->length)->toBe(0);
    expect($cardSettingsHtml)->toContain(trans('admin::app.leads.index.kanban.toolbar.card-settings.contact-person'));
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
