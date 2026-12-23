<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Admin\Queries\DataGrid\OrganizationQuery;
use Webkul\Admin\Queries\DataGrid\PersonQuery;
use Webkul\Admin\Queries\DataGrid\ProductQuery;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Contact\Models\Organization;
use Webkul\Contact\Models\Person;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductInventory;
use Webkul\Warehouse\Models\Warehouse;

uses(DatabaseTransactions::class);

function queryLayerWarehouse(string $name): Warehouse
{
    return Warehouse::create([
        'name' => $name,
        'contact_name' => 'Warehouse Contact',
        'contact_emails' => ['warehouse@example.test'],
        'contact_numbers' => ['+966500000000'],
        'contact_address' => [],
    ]);
}

function queryLayerInventory(Product $product, Warehouse $warehouse, int $inStock, int $allocated): void
{
    ProductInventory::create([
        'product_id' => $product->id,
        'warehouse_id' => $warehouse->id,
        'in_stock' => $inStock,
        'allocated' => $allocated,
    ]);
}

it('sums product inventory across warehouses and narrows to the route warehouse', function () {
    $riyadh = queryLayerWarehouse('Query Riyadh');
    $jeddah = queryLayerWarehouse('Query Jeddah');

    $product = Product::create([
        'sku' => 'QUERY-'.uniqid(),
        'name' => 'Query Product',
        'price' => 100,
        'quantity' => 20,
    ]);

    queryLayerInventory($product, $riyadh, 7, 2);
    queryLayerInventory($product, $jeddah, 5, 1);

    $query = app(ProductQuery::class);

    $row = $query->build()->where('products.id', $product->id)->first();

    expect((int) $row->total_in_stock)->toBe(12)
        ->and((int) $row->total_allocated)->toBe(3)
        ->and((int) $row->total_on_hand)->toBe(9);

    $scoped = $query->build($riyadh->id)->where('products.id', $product->id)->first();

    expect((int) $scoped->total_in_stock)->toBe(7)
        ->and((int) $scoped->total_allocated)->toBe(2)
        ->and((int) $scoped->total_on_hand)->toBe(5);
});

it('counts an organization\'s persons through the grid read model', function () {
    $this->actingAs(getDefaultAdmin(), 'user');

    $organization = Organization::create([
        'name' => 'Query Org '.uniqid(),
        'user_id' => getDefaultAdmin()->id,
    ]);

    foreach (['First', 'Second'] as $name) {
        Person::create([
            'name' => $name.' Query Person '.uniqid(),
            'emails' => [['value' => uniqid().'@example.test', 'label' => 'work']],
            'organization_id' => $organization->id,
            'user_id' => getDefaultAdmin()->id,
        ]);
    }

    $row = app(OrganizationQuery::class)->build()->where('organizations.id', $organization->id)->first();

    expect((int) $row->persons_count)->toBe(2);
});

it('selects custom attribute values for the person export grid query', function () {
    $this->actingAs(getDefaultAdmin(), 'user');

    $admin = getDefaultAdmin();

    $attribute = webFormAttributeFor('persons', 'query_export_note');

    $person = Person::create([
        'name' => 'Export Query Person '.uniqid(),
        'emails' => [['value' => uniqid().'@example.test', 'label' => 'work']],
        'user_id' => $admin->id,
    ]);

    AttributeValue::create([
        'attribute_id' => $attribute->id,
        'entity_id' => $person->id,
        'entity_type' => 'persons',
        'text_value' => 'from the export query',
    ]);

    $row = app(PersonQuery::class)->build(collect([$attribute]))->where('persons.id', $person->id)->first();

    expect($row->{$attribute->code})->toBe('from the export query');
});
