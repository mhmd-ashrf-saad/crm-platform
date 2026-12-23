<?php

namespace Webkul\User\DataPatches;

use Illuminate\Support\Facades\DB;
use Webkul\Core\DataPatch\DataPatch;

class GrantExportPermissionsToCustomRolesPatch implements DataPatch
{
    public const KEY = 'user.grant-export-permissions-to-custom-roles';

    // Carry export over only from the matching view key, never grant it to a role without view.
    protected array $exportPermissions = [
        'leads' => 'leads.export',
        'quotes' => 'quotes.export',
        'products' => 'products.export',
        'activities' => 'activities.export',
        'contacts.persons' => 'contacts.persons.export',
        'contacts.organizations' => 'contacts.organizations.export',
    ];

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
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
}
