<?php

namespace Webkul\WebForm\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class DetachUserAndSourceAttributesFromWebFormsPatch implements DataPatch
{
    public const KEY = 'webform.detach-user-and-source-attributes';

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! Schema::hasTable('web_form_attributes') || ! Schema::hasTable('attributes')) {
            return;
        }

        $ids = DB::table('attributes')
            ->whereIn('code', ['lead_source_id', 'user_id'])
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('web_form_attributes')->whereIn('attribute_id', $ids)->delete();
        }
    }
}
