<?php

namespace Webkul\Installer\Database\Seeders\User;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    // Every menu leaf below carries its menu ancestors: a granted leaf without its parent menu key
    // lifts into a nameless container, which the admin menu cannot render at login.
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

    protected array $restrictedUserPermissions = [
        'dashboard',
        'leads', 'leads.view',
        'activities',
        'contacts', 'contacts.persons', 'contacts.persons.view', 'contacts.organizations',
        'products', 'products.view',
        'help',
    ];

    /**
     * Seed the application's database.
     *
     * @param  array  $parameters
     * @return void
     */
    public function run($parameters = [])
    {
        DB::table('users')->delete();

        DB::table('roles')->delete();

        $defaultLocale = $parameters['locale'] ?? config('app.locale');

        DB::table('roles')->insert([
            'id' => 1,
            'name' => trans('installer::app.seeders.user.role.administrator', [], $defaultLocale),
            'description' => trans('installer::app.seeders.user.role.administrator-role', [], $defaultLocale),
            'permission_type' => 'all',
        ]);

        DB::table('roles')->insert([
            'id' => 2,
            'name' => trans('installer::app.seeders.user.role.manager', [], $defaultLocale),
            'description' => trans('installer::app.seeders.user.role.manager-role', [], $defaultLocale),
            'permission_type' => 'custom',
            'permissions' => json_encode($this->managerPermissions),
        ]);

        DB::table('roles')->insert([
            'id' => 3,
            'name' => trans('installer::app.seeders.user.role.restricted-user', [], $defaultLocale),
            'description' => trans('installer::app.seeders.user.role.restricted-user-role', [], $defaultLocale),
            'permission_type' => 'custom',
            'permissions' => json_encode($this->restrictedUserPermissions),
        ]);
    }
}
