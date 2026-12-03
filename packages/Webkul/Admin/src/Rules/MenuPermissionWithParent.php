<?php

namespace Webkul\Admin\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MenuPermissionWithParent implements ValidationRule
{
    // Only menu keys need their parent: an ACL-only child such as `leads.create` is usable alone.
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $missing = $this->missingParents((array) $value);

        if ($missing === []) {
            return;
        }

        $fail(trans('admin::app.settings.roles.index.parent-permission-required', [
            'permission' => implode(', ', $missing),
        ]));
    }

    private function missingParents(array $permissions): array
    {
        $menuKeys = array_flip(array_column(config('menu.admin', []), 'key'));

        $missing = [];

        foreach ($permissions as $permission) {
            if (! isset($menuKeys[(string) $permission])) {
                continue;
            }

            $segments = explode('.', (string) $permission);

            while (count($segments) > 1) {
                array_pop($segments);

                $parent = implode('.', $segments);

                if (isset($menuKeys[$parent]) && ! in_array($parent, $permissions, true)) {
                    $missing[$parent] = $parent;
                }
            }
        }

        return array_values($missing);
    }
}
