<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\DataTransfer\Models\Import;
use Webkul\Product\Models\Product;
use Webkul\Quote\Models\Quote;
use Webkul\Tag\Models\Tag;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Webkul\Warehouse\Models\Warehouse;

uses(DatabaseTransactions::class);

function thinControllerCustomRoleUser(array $permissions, string $viewPermission = 'global'): User
{
    $role = Role::create([
        'name' => 'P1 Custom Role '.bin2hex(random_bytes(4)),
        'description' => 'Created by the thin controller request tests.',
        'permission_type' => 'custom',
        'permissions' => $permissions,
    ]);

    return User::create([
        'name' => 'P1 Custom User',
        'email' => 'p1-user-'.bin2hex(random_bytes(5)).'@example.invalid',
        'password' => bcrypt('secret'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => $viewPermission,
    ]);
}

function thinControllerOwnedQuote(User $owner, array $payload): Quote
{
    return Quote::create([
        'subject' => $payload['subject'],
        'description' => 'P1 ownership quote',
        'user_id' => $owner->id,
        'person_id' => $payload['person_id'],
        'sub_total' => 100,
        'grand_total' => 100,
        'expired_at' => now()->addMonth()->toDateString(),
    ]);
}

function thinControllerMarkerAttribute(string $entityType): Attribute
{
    return Attribute::create([
        'code' => 'p1_marker_'.bin2hex(random_bytes(4)),
        'name' => 'P1 Marker',
        'type' => 'text',
        'entity_type' => $entityType,
        'is_required' => 1,
        'is_unique' => 0,
        'quick_add' => 1,
        'sort_order' => 99,
    ]);
}

function thinControllerMarkerValue(Attribute $attribute, int $entityId, string $entityType, string $expected): void
{
    $value = AttributeValue::query()
        ->where('attribute_id', $attribute->id)
        ->where('entity_id', $entityId)
        ->where('entity_type', $entityType)
        ->value('text_value');

    expect($value)->toBe($expected);
}

function thinControllerQuotePayload(Attribute $attribute, string $marker, bool $quickAdd = true): array
{
    $admin = getDefaultAdmin();

    $person = Person::create([
        'name' => 'P1 Quote Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'user_id' => $admin->id,
    ]);

    return [
        'subject' => 'P1 Quote '.uniqid(),
        'description' => 'Characterization quote',
        'user_id' => $admin->id,
        'person_id' => $person->id,
        'sub_total' => 100,
        'grand_total' => 100,
        'expired_at' => now()->addMonth()->format('Y-m-d'),
        'billing_address' => ['address' => '1 St', 'country' => 'IN', 'state' => 'UP', 'city' => 'C', 'postcode' => '1'],
        'items' => $quickAdd ? null : [[
            'product_id' => Product::create([
                'sku' => 'P1-Q-'.uniqid(),
                'name' => 'P1 Quote Product',
                'price' => 100,
                'quantity' => 1,
            ])->id,
            'name' => 'P1 Quote Product',
            'quantity' => 1,
            'price' => 100,
            'total' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_total' => 100,
        ]],
        $attribute->code => $marker,
        ...($quickAdd ? ['quick_add' => 'quote'] : []),
    ];
}

it('validates and persists quote attribute values under quotes without request mutation', function () {
    $attribute = thinControllerMarkerAttribute('quotes');
    $admin = getDefaultAdmin();

    $invalid = thinControllerQuotePayload($attribute, '');
    $invalid[$attribute->code] = '';

    test()->actingAs($admin, 'user')
        ->post(route('admin.quotes.store'), $invalid)
        ->assertSessionHasErrors($attribute->code);

    $payload = thinControllerQuotePayload($attribute, 'quote marker value');
    $payload['entity_type'] = 'leads';

    test()->actingAs($admin, 'user')
        ->post(route('admin.quotes.store'), $payload)
        ->assertSessionHasNoErrors();

    $quote = Quote::query()->latest('id')->firstOrFail();
    $attribute->refresh();

    expect($quote->subject)->toBe($payload['subject']);

    thinControllerMarkerValue($attribute, $quote->id, 'quotes', 'quote marker value');
});

it('validates and persists person attribute values under persons without request mutation', function () {
    $attribute = thinControllerMarkerAttribute('persons');
    $admin = getDefaultAdmin();

    $payload = [
        'name' => 'P1 Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'user_id' => $admin->id,
    ];

    test()->actingAs($admin, 'user')
        ->post(route('admin.contacts.persons.store'), array_merge($payload, [$attribute->code => '']))
        ->assertSessionHasErrors($attribute->code);

    $payload[$attribute->code] = 'person marker value';
    $payload['entity_type'] = 'leads';

    test()->actingAs($admin, 'user')
        ->post(route('admin.contacts.persons.store'), $payload)
        ->assertSessionHasNoErrors();

    $person = Person::query()->where('name', $payload['name'])->firstOrFail();
    $attribute->refresh();

    thinControllerMarkerValue($attribute, $person->id, 'persons', 'person marker value');
});

it('validates and persists organization attribute values under organizations without request mutation', function () {
    $attribute = thinControllerMarkerAttribute('organizations');
    $admin = getDefaultAdmin();

    $payload = ['name' => 'P1 Organization '.uniqid()];

    test()->actingAs($admin, 'user')
        ->post(route('admin.contacts.organizations.store'), array_merge($payload, [$attribute->code => '']))
        ->assertSessionHasErrors($attribute->code);

    $payload[$attribute->code] = 'organization marker value';
    $payload['entity_type'] = 'leads';

    test()->actingAs($admin, 'user')
        ->post(route('admin.contacts.organizations.store'), $payload)
        ->assertSessionHasNoErrors();

    $organization = Organization::query()->where('name', $payload['name'])->firstOrFail();
    $attribute->refresh();

    thinControllerMarkerValue($attribute, $organization->id, 'organizations', 'organization marker value');
});

it('validates and persists product attribute values under products without request mutation', function () {
    $attribute = thinControllerMarkerAttribute('products');
    $admin = getDefaultAdmin();

    $payload = [
        'name' => 'P1 Product '.uniqid(),
        'sku' => 'P1-P-'.uniqid(),
        'quantity' => 2,
        'price' => 150,
    ];

    test()->actingAs($admin, 'user')
        ->post(route('admin.products.store'), array_merge($payload, [$attribute->code => '']))
        ->assertSessionHasErrors($attribute->code);

    $payload[$attribute->code] = 'product marker value';
    $payload['entity_type'] = 'leads';

    test()->actingAs($admin, 'user')
        ->post(route('admin.products.store'), $payload)
        ->assertSessionHasNoErrors();

    $product = Product::query()->where('sku', $payload['sku'])->firstOrFail();
    $attribute->refresh();

    thinControllerMarkerValue($attribute, $product->id, 'products', 'product marker value');
});

it('validates and persists warehouse attribute values under warehouses without request mutation', function () {
    $attribute = thinControllerMarkerAttribute('warehouses');
    $admin = getDefaultAdmin();

    $payload = [
        'name' => 'P1 Warehouse '.uniqid(),
        'contact_name' => 'Warehouse Contact',
        'contact_emails' => [['value' => uniqid().'@example.invalid', 'label' => 'work']],
        'contact_address' => ['address' => '1 St', 'country' => 'IN', 'state' => 'UP', 'city' => 'C', 'postcode' => '1'],
    ];

    test()->actingAs($admin, 'user')
        ->post(route('admin.settings.warehouses.store'), array_merge($payload, [$attribute->code => '']))
        ->assertSessionHasErrors($attribute->code);

    $payload[$attribute->code] = 'warehouse marker value';
    $payload['entity_type'] = 'leads';

    test()->actingAs($admin, 'user')
        ->post(route('admin.settings.warehouses.store'), $payload)
        ->assertSessionHasNoErrors();

    $warehouse = Warehouse::query()->where('name', $payload['name'])->firstOrFail();
    $attribute->refresh();

    thinControllerMarkerValue($attribute, $warehouse->id, 'warehouses', 'warehouse marker value');
});

it('requires quote items for a normal quote and skips them for a quick add', function () {
    $attribute = thinControllerMarkerAttribute('quotes');
    $admin = getDefaultAdmin();

    $payload = thinControllerQuotePayload($attribute, 'quote marker value', false);
    unset($payload['items']);

    test()->actingAs($admin, 'user')
        ->post(route('admin.quotes.store'), $payload)
        ->assertSessionHasErrors('items');

    $quickPayload = thinControllerQuotePayload($attribute, 'quick marker value', true);

    test()->actingAs($admin, 'user')
        ->post(route('admin.quotes.store'), $quickPayload)
        ->assertSessionHasNoErrors();
});

it('rejects invalid inventories through the inventory form request', function () {
    $admin = getDefaultAdmin();

    $product = Product::create([
        'sku' => 'P1-INV-'.uniqid(),
        'name' => 'P1 Inventory Product',
        'price' => 100,
        'quantity' => 1,
    ]);

    test()->actingAs($admin, 'user')
        ->postJson(route('admin.products.inventories.store', ['id' => $product->id]), [
            'inventories' => [['warehouse_id' => null]],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors([
            'inventories.0.warehouse_location_id',
            'inventories.0.warehouse_id',
            'inventories.0.in_stock',
            'inventories.0.allocated',
        ]);
});

it('keeps store validation errors for extracted form requests', function (string $routeName, array $payload, array $errors) {
    test()->actingAs(getDefaultAdmin(), 'user')
        ->post(route($routeName), $payload)
        ->assertSessionHasErrors($errors);
})->with([
    'activity' => ['admin.activities.store', ['type' => 'note'], ['comment']],
    'mail' => ['admin.mail.store', [], ['reply_to', 'reply']],
    'import' => ['admin.settings.data_transfer.imports.store', [], ['type', 'action', 'validation_strategy', 'allowed_errors', 'field_separator', 'file']],
    'tag' => ['admin.settings.tags.store', [], ['name']],
    'role' => ['admin.settings.roles.store', [], ['name', 'permission_type', 'description']],
    'group' => ['admin.settings.groups.store', [], ['name', 'description']],
    'source' => ['admin.settings.sources.store', [], ['name']],
    'type' => ['admin.settings.types.store', [], ['name']],
    'attribute' => ['admin.settings.attributes.store', [], ['code', 'name', 'type']],
    'web form' => ['admin.settings.web_forms.store', [], ['title', 'submit_button_label', 'submit_success_action', 'submit_success_content']],
    'workflow' => ['admin.settings.workflows.store', [], ['name']],
    'email template' => ['admin.settings.email_templates.store', [], ['name', 'subject', 'content']],
    'marketing event' => ['admin.settings.marketing.events.store', [], ['name', 'description', 'date']],
    'campaign' => ['admin.settings.marketing.campaigns.store', [], ['name', 'subject', 'marketing_template_id', 'marketing_event_id']],
    'user' => ['admin.settings.users.store', [], ['email', 'name', 'role_id']],
    'saved filter' => ['admin.datagrid.saved_filters.store', [], ['name']],
    'api token' => ['admin.settings.api_tokens.store', [], ['name', 'abilities']],
]);

it('keeps the tag update unique rule scoped to the edited tag', function () {
    $admin = getDefaultAdmin();

    $tag = Tag::create([
        'name' => 'P1 Tag '.uniqid(),
        'user_id' => $admin->id,
    ]);

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.tags.update', $tag->id), ['name' => $tag->name])
        ->assertOk();

    $other = Tag::create([
        'name' => 'P1 Other Tag '.uniqid(),
        'user_id' => $admin->id,
    ]);

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.tags.update', $tag->id), ['name' => $other->name])
        ->assertSessionHasErrors('name');
});

it('rejects an attribute update whose code duplicates another attribute in the same entity type', function () {
    $admin = getDefaultAdmin();
    $existing = thinControllerMarkerAttribute('persons');
    $target = thinControllerMarkerAttribute('persons');

    $payload = [
        'code' => $existing->code,
        'name' => $target->name,
        'type' => $target->type,
        'entity_type' => 'persons',
    ];

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.attributes.update', $target->id), $payload)
        ->assertSessionHasErrors('code');

    $payload['entity_type'] = 'leads';

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.attributes.update', $target->id), $payload)
        ->assertSessionHasErrors('code');

    expect($target->fresh()->code)->toBe($target->code);
});

it('allows an attribute update that keeps its own code', function () {
    $admin = getDefaultAdmin();
    $attribute = thinControllerMarkerAttribute('leads');

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.attributes.update', $attribute->id), [
            'code' => $attribute->code,
            'name' => 'P1 Renamed Marker',
            'type' => $attribute->type,
            'entity_type' => $attribute->entity_type,
        ])
        ->assertSessionHasNoErrors();

    expect($attribute->fresh()->name)->toBe('P1 Renamed Marker');
});

it('allows the same attribute code in a different entity type', function () {
    $admin = getDefaultAdmin();
    $leads = thinControllerMarkerAttribute('leads');
    $persons = thinControllerMarkerAttribute('persons');

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.attributes.update', $persons->id), [
            'code' => $leads->code,
            'name' => $persons->name,
            'type' => $persons->type,
            'entity_type' => 'persons',
        ])
        ->assertSessionHasNoErrors();

    expect($persons->fresh()->code)->toBe($leads->code);
});

it('checks the higher-privileged target guard before validating a user update', function () {
    $target = getDefaultAdmin();

    $actor = thinControllerCustomRoleUser(['settings.user.users.edit']);

    test()->actingAs($actor, 'user')
        ->put(route('admin.settings.users.update', $target->id), ['email' => 'not-an-email'])
        ->assertStatus(401);
});

it('checks the user exists before validating a user update', function () {
    $actor = thinControllerCustomRoleUser(['settings.user.users.edit']);

    test()->actingAs($actor, 'user')
        ->put(route('admin.settings.users.update', 999999), ['email' => 'not-an-email'])
        ->assertStatus(404);
});

it('checks quote ownership before validating quote update items', function () {
    $attribute = thinControllerMarkerAttribute('quotes');
    $owner = getDefaultAdmin();

    $actor = thinControllerCustomRoleUser(['quotes.edit'], 'individual');

    $payload = thinControllerQuotePayload($attribute, 'quote marker value', false);

    $quote = thinControllerOwnedQuote($owner, $payload);

    $payload['items'] = [];

    test()->actingAs($actor, 'user')
        ->put(route('admin.quotes.update', $quote->id), $payload)
        ->assertStatus(401);
});

it('checks the quote exists before validating quote update items', function () {
    $attribute = thinControllerMarkerAttribute('quotes');

    $actor = thinControllerCustomRoleUser(['quotes.edit'], 'individual');

    $payload = thinControllerQuotePayload($attribute, 'quote marker value', false);

    $payload['items'] = [];

    test()->actingAs($actor, 'user')
        ->put(route('admin.quotes.update', 999999), $payload)
        ->assertStatus(404);
});

it('checks the import exists before validating an import update', function () {
    $admin = getDefaultAdmin();

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.data_transfer.imports.update', 999999), [])
        ->assertStatus(404);

    $import = Import::create([
        'state' => 'pending',
        'process_in_queue' => 0,
        'type' => 'persons',
        'action' => 'append',
        'validation_strategy' => 'skip-errors',
        'allowed_errors' => 0,
        'field_separator' => ',',
        'file_path' => 'imports/p1-import.csv',
    ]);

    test()->actingAs($admin, 'user')
        ->put(route('admin.settings.data_transfer.imports.update', $import->id), [])
        ->assertSessionHasErrors(['type', 'action', 'validation_strategy', 'allowed_errors', 'field_separator']);
});
