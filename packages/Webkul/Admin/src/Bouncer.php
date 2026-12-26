<?php

namespace Webkul\Admin;

use Webkul\User\Models\User;
use Webkul\User\Repositories\UserRepository;

class Bouncer
{
    /**
     * Checks if user allowed or not for certain action
     *
     * @param  string  $permission
     * @return void
     */
    public function hasPermission($permission)
    {
        if (auth()->guard('user')->check() && auth()->guard('user')->user()->role->permission_type == 'all') {
            return true;
        } else {
            if (! auth()->guard('user')->check() || ! auth()->guard('user')->user()->hasPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks if user allowed or not for certain action
     *
     * @param  string  $permission
     * @return void
     */
    public static function allow($permission)
    {
        if (! auth()->guard('user')->check() || ! auth()->guard('user')->user()->hasPermission($permission)) {
            abort(401, 'This action is unauthorized');
        }
    }

    public function getAuthorizedUserIds(?User $user = null)
    {
        // API token requests authenticate through their own guard, so they pass the user in.
        $user ??= auth()->guard('user')->user();

        if (! $user) {
            return [];
        }

        if ($user->view_permission == 'global') {
            return null;
        }

        if ($user->view_permission == 'group') {
            return app(UserRepository::class)->getCurrentUserGroupsUserIds($user);
        } else {
            return [$user->id];
        }
    }

    public function constrain($query, string|callable $column, ?User $user = null)
    {
        $userIds = $this->getAuthorizedUserIds($user);

        // null is global; [] must still reach whereIn so it denies every row.
        if ($userIds === null) {
            return $query;
        }

        if (is_string($column)) {
            return $query->whereIn($column, $userIds);
        }

        $column($query, $userIds);

        return $query;
    }
}
