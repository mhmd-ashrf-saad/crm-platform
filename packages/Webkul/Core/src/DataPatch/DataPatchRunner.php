<?php

namespace Webkul\Core\DataPatch;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DataPatchRunner
{
    public const TABLE = 'data_patches';

    public function __construct(protected DataPatchRegistry $registry) {}

    public function runAll(bool $force = false): array
    {
        $results = [];

        foreach ($this->registry->all() as $patchClass) {
            $patch = app($patchClass);
            $key = $patch->key();

            if (! $force && $this->applied($key)) {
                $results[$key] = 'skipped';

                continue;
            }

            $this->apply($patch);
            $results[$key] = 'applied';
        }

        return $results;
    }

    public function run(string $patchClass): void
    {
        $patch = app($patchClass);

        if ($this->applied($patch->key())) {
            return;
        }

        $this->apply($patch);
    }

    public function apply(DataPatch $patch): void
    {
        $patch->apply();
        $this->record($patch->key());
    }

    public function applied(string $key): bool
    {
        return Schema::hasTable(self::TABLE)
            && DB::table(self::TABLE)->where('patch', $key)->exists();
    }

    protected function record(string $key): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        DB::table(self::TABLE)->updateOrInsert(
            ['patch' => $key],
            ['applied_at' => now()],
        );
    }
}
