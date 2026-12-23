<?php

namespace Webkul\Email\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class FlattenNestedEmailThreadsPatch implements DataPatch
{
    public const KEY = 'email.flatten-nested-email-threads';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('emails')) {
            return;
        }

        $parentIds = DB::table('emails')
            ->whereNotNull('parent_id')
            ->pluck('parent_id', 'id')
            ->all();

        $rootIds = [];

        foreach ($parentIds as $id => $parentId) {
            $rootId = $parentId;
            $visitedIds = [$id];

            while (isset($parentIds[$rootId]) && ! in_array($rootId, $visitedIds)) {
                $visitedIds[] = $rootId;
                $rootId = $parentIds[$rootId];
            }

            if ($rootId != $parentId) {
                $rootIds[$rootId][] = $id;
            }
        }

        foreach ($rootIds as $rootId => $ids) {
            foreach (array_chunk($ids, 500) as $chunk) {
                DB::table('emails')
                    ->whereIn('id', $chunk)
                    ->update(['parent_id' => $rootId]);
            }
        }
    }
}
