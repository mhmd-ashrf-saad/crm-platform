<?php

namespace Webkul\Admin\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ActivityTimelineQuery
{
    public function ownerIdFor(string $table, $id): mixed
    {
        return DB::table($table)->where('id', $id)->value('user_id');
    }

    public function references($id, string $type, array $pivot, ?string $emailColumn): Builder
    {
        $references = [];

        if ($type !== 'email') {
            $references[] = DB::table('activities')
                ->join($pivot['table'], 'activities.id', '=', $pivot['table'].'.activity_id')
                ->where($pivot['table'].'.'.$pivot['foreign'], $id)
                ->when($type === 'planned', fn ($query) => $query->where('activities.is_done', 0))
                ->when(
                    ! in_array($type, ['all', 'planned'], true),
                    fn ($query) => $query->where('activities.type', $type)
                )
                ->select('activities.id as ref_id', 'activities.created_at', DB::raw("'activity' as source"));
        }

        if ($emailColumn && in_array($type, ['all', 'email'], true)) {
            $references[] = DB::table('emails')
                ->where($emailColumn, $id)
                ->orWhereIn('parent_id', fn ($query) => $query
                    ->select('id')
                    ->from('emails')
                    ->where($emailColumn, $id)
                )
                ->select('emails.id as ref_id', 'emails.created_at', DB::raw("'email' as source"));
        }

        $union = array_shift($references);

        foreach ($references as $reference) {
            $union->unionAll($reference);
        }

        return DB::query()
            ->fromSub($union, 'timeline')
            ->orderByDesc('created_at')
            ->orderByDesc('ref_id');
    }

    public function emailsByIds(array $emailIds): Collection
    {
        return DB::table('emails')->whereIn('id', $emailIds)->get()->keyBy('id');
    }
}
