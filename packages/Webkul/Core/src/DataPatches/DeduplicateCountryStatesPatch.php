<?php

namespace Webkul\Core\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class DeduplicateCountryStatesPatch implements DataPatch
{
    public const KEY = 'core.deduplicate-country-states';

    protected const COMBINED_NAME = 'Armed Forces Africa, Canada, Europe and Middle East';

    protected const SEEDED_AE_NAMES = [
        'Armed Forces Africa',
        'Armed Forces Canada',
        'Armed Forces Europe',
        'Armed Forces Middle East',
    ];

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('country_states')) {
            return;
        }

        $this->deduplicateArmedForces();
        $this->deduplicateRemainingPairs();
    }

    protected function deduplicateArmedForces(): void
    {
        $rows = DB::table('country_states')
            ->where('country_code', 'US')
            ->where('code', 'AE')
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $keeper = $rows->first();
        $isSeeded = in_array($keeper->name, self::SEEDED_AE_NAMES, true);

        if ($isSeeded && $keeper->name !== self::COMBINED_NAME) {
            DB::table('country_states')
                ->where('id', $keeper->id)
                ->update(['name' => self::COMBINED_NAME]);
        }

        if ($rows->count() > 1) {
            DB::table('country_states')
                ->where('country_code', 'US')
                ->where('code', 'AE')
                ->whereIn('id', $rows->skip(1)->pluck('id')->all())
                ->delete();
        }
    }

    protected function deduplicateRemainingPairs(): void
    {
        $duplicates = DB::table('country_states')
            ->select('country_code', 'code')
            ->groupBy('country_code', 'code')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('country_states')
                ->where('country_code', $duplicate->country_code)
                ->where('code', $duplicate->code)
                ->orderBy('id')
                ->pluck('id');

            if ($ids->count() > 1) {
                DB::table('country_states')
                    ->where('country_code', $duplicate->country_code)
                    ->where('code', $duplicate->code)
                    ->whereIn('id', $ids->skip(1)->all())
                    ->delete();
            }
        }
    }
}
