<?php

namespace Webkul\Activity\Queries;

use Illuminate\Support\Facades\DB;
use Webkul\Activity\Repositories\ActivityRepository;

class CalendarActivityQuery
{
    public function __construct(protected ActivityRepository $activityRepository) {}

    public function forRange($dateRange)
    {
        $tablePrefix = DB::getTablePrefix();

        return $this->activityRepository
            ->resetModel()
            ->select(
                'activities.id',
                'activities.created_at',
                'activities.title',
                'activities.schedule_from as start',
                'activities.schedule_to as end',
                'users.name as user_name',
            )
            ->addSelect(DB::raw('IF('.$tablePrefix.'activities.is_done, "done", "") as class'))
            ->leftJoin('activity_participants', 'activities.id', '=', 'activity_participants.activity_id')
            ->leftJoin('users', 'activities.user_id', '=', 'users.id')
            ->whereIn('type', ['call', 'meeting', 'lunch'])
            ->whereBetween('activities.schedule_from', $dateRange)
            ->where(function ($query) {
                if (($userIds = bouncer()->getAuthorizedUserIds()) !== null) {
                    $query->whereIn('activities.user_id', $userIds)
                        ->orWhereIn('activity_participants.user_id', $userIds);
                }
            })
            ->distinct()
            ->get();
    }
}
