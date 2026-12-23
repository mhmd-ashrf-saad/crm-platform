<?php

namespace Webkul\Admin\Policies;

use Illuminate\Support\Facades\Gate;
use Webkul\Admin\Bouncer;
use Webkul\User\Models\User;

class RecordAccessPolicy
{
    public const ABILITY = 'access-record';

    public function __construct(protected Bouncer $bouncer) {}

    public function authorizedUserIds(?User $user = null): ?array
    {
        return $this->bouncer->getAuthorizedUserIds($user);
    }

    public function allows(?User $user, $ownerIds, bool $allowUnowned = false): bool
    {
        return $this->covers($this->authorizedUserIds($user), $ownerIds, $allowUnowned);
    }

    public function authorize(?User $user, $ownerIds, bool $allowUnowned = false): void
    {
        if (! Gate::forUser($user)->allows(self::ABILITY, [$ownerIds, $allowUnowned])) {
            abort(401, trans('admin::app.errors.unauthorized'));
        }
    }

    public function filter(?User $user, $records, ?callable $ownerIdsResolver = null, bool $allowUnowned = false)
    {
        $userIds = $this->authorizedUserIds($user);

        if ($userIds === null) {
            return $records;
        }

        return $records->filter(function ($record) use ($userIds, $ownerIdsResolver, $allowUnowned) {
            $ownerIds = $ownerIdsResolver ? $ownerIdsResolver($record) : $record->user_id;

            return $this->covers($userIds, $ownerIds, $allowUnowned);
        })->values();
    }

    private function covers(?array $userIds, $ownerIds, bool $allowUnowned): bool
    {
        if ($userIds === null) {
            return true;
        }

        $ownerIds = array_filter((array) $ownerIds, fn ($ownerId) => $ownerId !== null);

        if ($allowUnowned && ! $ownerIds) {
            return true;
        }

        return ! empty(array_intersect($ownerIds, $userIds));
    }
}
