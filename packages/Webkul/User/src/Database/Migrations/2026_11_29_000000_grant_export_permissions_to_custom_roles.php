<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Existing custom roles hold a flat permission list they only extend by hand, so each module's view key
    // must carry its new export key across or those roles silently lose an export they can perform today.
    protected array $exportPermissions = [
        'leads' => 'leads.export',
        'quotes' => 'quotes.export',
        'products' => 'products.export',
        'activities' => 'activities.export',
        'contacts.persons' => 'contacts.persons.export',
        'contacts.organizations' => 'contacts.organizations.export',
    ];

    public function up(): void
    {
        DB::table('roles')
            ->where('permission_type', 'custom')
            ->chunkById(100, function ($roles): void {
                foreach ($roles as $role) {
                    $permissions = json_decode($role->permissions ?? '[]', true);

                    if (! is_array($permissions)) {
                        continue;
                    }

                    $changed = false;

                    foreach ($this->exportPermissions as $viewKey => $exportKey) {
                        if (in_array($viewKey, $permissions) && ! in_array($exportKey, $permissions)) {
                            $permissions[] = $exportKey;

                            $changed = true;
                        }
                    }

                    if ($changed) {
                        DB::table('roles')->where('id', $role->id)->update([
                            'permissions' => json_encode(array_values($permissions)),
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Roles are operator data, and a granted key goes inert once acl.php stops declaring it.
    }
};
