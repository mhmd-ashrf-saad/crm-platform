<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;
use Webkul\Warehouse\Models\Warehouse;

uses(DatabaseTransactions::class);

function warehouseProductsActionWarehouse(): Warehouse
{
    return Warehouse::create([
        'name' => 'Products Action Warehouse '.bin2hex(random_bytes(4)),
        'contact_name' => 'Warehouse Contact',
        'contact_emails' => ['warehouse@example.test'],
        'contact_numbers' => ['+966500000000'],
        'contact_address' => [],
    ]);
}

function warehouseProductsActionUser(array $permissions): User
{
    $role = Role::create([
        'name' => 'Warehouse Products Action Role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the warehouse products action tests.',
        'permission_type' => 'custom',
        'permissions' => $permissions,
    ]);

    return User::create([
        'name' => 'Warehouse Products Action Probe',
        'email' => 'warehouse-products-action-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'global',
    ]);
}

function warehouseGridRecordActions($user, int $warehouseId): array
{
    $response = test()
        ->actingAs($user, 'user')
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('admin.settings.warehouses.index'));

    $response->assertOk();

    $record = collect($response->json('records'))->firstWhere('id', $warehouseId);

    expect($record)->not->toBeNull();

    return $record['actions'] ?? [];
}

it('offers a Products action linking each warehouse row to its products page', function () {
    $warehouse = warehouseProductsActionWarehouse();

    $actions = warehouseGridRecordActions(getDefaultAdmin(), $warehouse->id);

    $products = collect($actions)->firstWhere('url', route('admin.settings.warehouses.products.index', $warehouse->id));

    expect($products)->not->toBeNull()
        ->and($products['method'])->toBe('GET')
        ->and($products['icon'])->toBe('icon-product')
        ->and($products['title'])->toBe(trans('admin::app.settings.warehouses.index.datagrid.products'));
});

it('hides the Products action from a role without the base warehouse permission', function () {
    $warehouse = warehouseProductsActionWarehouse();

    $user = warehouseProductsActionUser(['settings.inventory']);

    $actions = warehouseGridRecordActions($user, $warehouse->id);

    expect(collect($actions)->pluck('url'))
        ->not->toContain(route('admin.settings.warehouses.products.index', $warehouse->id));
});
