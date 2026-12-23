<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatchRunner;
use Webkul\Lead\DataPatches\RenameSeededArabicValuesPatch;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lead_pipeline_stages')) {
            return;
        }

        app(DataPatchRunner::class)->run(RenameSeededArabicValuesPatch::class);
    }

    public function down(): void {}
};
