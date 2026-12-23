<?php

namespace Webkul\User\DataPatches;

use Illuminate\Support\Facades\DB;
use Webkul\Core\DataPatch\DataPatch;

class SeedManagerAndRestrictedRolesPatch implements DataPatch
{
    public const KEY = 'user.seed-manager-and-restricted-roles';

    // Parent module keys sit beside their children because menu and permission checks need the ancestors.
    protected array $managerPermissions = [
        'dashboard',
        'leads', 'leads.create', 'leads.create.quick-create', 'leads.view', 'leads.edit', 'leads.export',
        'quotes', 'quotes.create', 'quotes.create.quick-create', 'quotes.mail', 'quotes.edit', 'quotes.print', 'quotes.export',
        'mail', 'mail.inbox', 'mail.draft', 'mail.outbox', 'mail.sent', 'mail.compose', 'mail.compose.quick-create', 'mail.view', 'mail.edit',
        'activities', 'activities.create', 'activities.edit', 'activities.export',
        'contacts', 'contacts.persons', 'contacts.persons.create', 'contacts.persons.create.quick-create', 'contacts.persons.edit', 'contacts.persons.view', 'contacts.persons.export',
        'contacts.organizations', 'contacts.organizations.create', 'contacts.organizations.create.quick-create', 'contacts.organizations.edit', 'contacts.organizations.export',
        'products', 'products.create', 'products.create.quick-create', 'products.edit', 'products.view', 'products.export',
        'settings', 'settings.other_settings', 'settings.other_settings.tags', 'settings.other_settings.tags.create', 'settings.other_settings.tags.edit',
        'help',
    ];

    // Parent module keys sit beside their children because menu and permission checks need the ancestors.
    protected array $restrictedUserPermissions = [
        'dashboard',
        'leads', 'leads.view',
        'activities',
        'contacts', 'contacts.persons', 'contacts.persons.view', 'contacts.organizations',
        'products', 'products.view',
        'help',
    ];

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        $locale = config('app.locale');

        $roles = [
            [
                'name' => trans('installer::app.seeders.user.role.manager', [], $locale),
                'description' => trans('installer::app.seeders.user.role.manager-role', [], $locale),
                'permissions' => $this->managerPermissions,
            ],
            [
                'name' => trans('installer::app.seeders.user.role.restricted-user', [], $locale),
                'description' => trans('installer::app.seeders.user.role.restricted-user-role', [], $locale),
                'permissions' => $this->restrictedUserPermissions,
            ],
        ];

        foreach ($roles as $role) {
            if (DB::table('roles')->where('name', $role['name'])->exists()) {
                continue;
            }

            DB::table('roles')->insert([
                'name' => $role['name'],
                'description' => $role['description'],
                'permission_type' => 'custom',
                'permissions' => json_encode($role['permissions']),
            ]);
        }
    }

    public function revert(): void
    {
        $locale = config('app.locale');

        $names = [
            trans('installer::app.seeders.user.role.manager', [], $locale),
            trans('installer::app.seeders.user.role.restricted-user', [], $locale),
        ];

        DB::table('roles')
            ->whereIn('name', $names)
            ->whereNotExists(fn ($query) => $query->selectRaw(1)->from('users')->whereColumn('users.role_id', 'roles.id'))
            ->delete();
    }
}
