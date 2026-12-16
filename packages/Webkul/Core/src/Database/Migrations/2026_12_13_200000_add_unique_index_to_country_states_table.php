<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected const INDEX = 'country_states_country_code_code_unique';

    protected const COMBINED_NAME = 'Armed Forces Africa, Canada, Europe and Middle East';

    protected const COMBINED_NAME_AR = 'القوات المسلحة في أفريقيا وكندا وأوروبا والشرق الأوسط';

    protected const SEEDED_AE_NAMES = [
        'Armed Forces Africa',
        'Armed Forces Canada',
        'Armed Forces Europe',
        'Armed Forces Middle East',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('country_states')) {
            return;
        }

        $this->deduplicateArmedForces();

        $this->deduplicateRemainingPairs();

        if (! Schema::hasIndex('country_states', self::INDEX)) {
            Schema::table('country_states', function (Blueprint $table) {
                $table->unique(['country_code', 'code'], self::INDEX);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('country_states') && Schema::hasIndex('country_states', self::INDEX)) {
            Schema::table('country_states', function (Blueprint $table) {
                $table->dropUnique(self::INDEX);
            });
        }
    }

    // Addresses store country US + code AE, not a row id, so the keeper must keep that pair.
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

        // Only a keeper still carrying a seeded name is renamed. A keeper
        // a client renamed keeps its name even when siblings still carry
        // seeded names; those siblings are deleted below either way.
        $seeded = in_array($keeper->name, self::SEEDED_AE_NAMES, true);

        if ($seeded && $keeper->name !== self::COMBINED_NAME_AR) {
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
};
