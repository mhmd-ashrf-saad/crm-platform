<?php

namespace Webkul\Contact\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class BackfillPersonUniqueIdPatch implements DataPatch
{
    public const KEY = 'contact.backfill-person-unique-id';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('persons') || ! Schema::hasColumn('persons', 'unique_id')) {
            return;
        }

        $expression = "CONCAT(user_id, '|', organization_id, '|', "
            ."JSON_UNQUOTE(JSON_EXTRACT(emails, '\$[0].value')), '|', "
            ."JSON_UNQUOTE(JSON_EXTRACT(contact_numbers, '\$[0].value')))";

        DB::table('persons')
            ->whereNull('unique_id')
            ->update(['unique_id' => DB::raw($expression)]);
    }
}
